<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ChatMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

class ChatController extends Controller
{
   public function index(Request $request)
{
    // --------------------------
    // Filtros (server-side)
    // --------------------------
    $q          = trim((string) $request->get('q', ''));          // termo de busca
    $excludeMe  = $request->boolean('exclude_me', false);         // opcional

    // --------------------------
    // Usuários (com filtro)
    // --------------------------
    $usersQuery = User::select('id', 'name', 'email', 'photo')
        ->whereHas('clientes', fn ($query) => $query->where('clientes.id', session('cliente_id')))
        ->when($q !== '', function ($qq) use ($q) {
            $qq->where(function ($w) use ($q) {
                $w->where('name',  'like', "%{$q}%")
                  ->orWhere('email','like', "%{$q}%");
            });
        })
        ->when($excludeMe && auth()->check(), fn($qq) => $qq->where('id', '!=', auth()->id()))
        ->orderBy('name');

    $servidores = $usersQuery->get();

    // --------------------------
    // Quem está online agora
    // --------------------------
    $onlineUsers = [];
    if (config('session.driver') === 'database') {
        $table     = config('session.table', 'sessions');
        $threshold = now()->subMinutes(3)->timestamp;

        $ids = DB::table($table)
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', $threshold)
            ->pluck('user_id')
            ->unique()
            ->map(fn ($v) => (int) $v)
            ->toArray();

        foreach ($servidores as $u) {
            $onlineUsers[$u->id] = in_array((int) $u->id, $ids, true);
        }
    } else {
        foreach ($servidores as $u) {
            $onlineUsers[$u->id] = (auth()->check() && $u->id === auth()->id());
        }
    }

    return view('chat.index', [
        'servidores'  => $servidores,
        'onlineUsers' => $onlineUsers,
        'q'           => $q,
        'excludeMe'   => $excludeMe,
    ]);
}

    /**
     * GET /chat/messages?user={id}&mode={new|day}&after={id}&before={id}&day=YYYY-MM-DD
     * - mode=new  : polling leve (retorna mensagens > after)
     * - mode=day  : carrega SOMENTE mensagens do dia (ou do 'day' informado), com paginação retroativa por 'before'
     */
  public function messages(Request $request)
{
    $userId   = (int) $request->get('user');    // outro participante
    $afterId  = (int) $request->get('after', 0);
    $beforeId = (int) $request->get('before', 0);
    $mode     = $request->get('mode', 'new');   // new | day

    if (!$userId || !Auth::check()) {
        return response()->json(['ok' => false, 'items' => []], 422);
    }

    $me = (int) Auth::id();

   $pairFilter = function ($q) use ($me, $userId) {
    $q->where(function ($w) use ($me, $userId) {
        $w->where('user_id', $me)
          ->where('destinatario_id', $userId);
    })->orWhere(function ($w) use ($me, $userId) {
        $w->where('user_id', $userId)
          ->where('destinatario_id', $me);
    });
};

    $query = ChatMessage::with([
            'remetente:id,name,photo',
            'destinatario:id,name,photo',
        ])
        ->where($pairFilter);

    if ($mode === 'day') {
        $tz   = config('app.timezone') ?: 'America/Fortaleza';
        $day  = $request->get('day');
        $date = $day ? \Carbon\Carbon::parse($day, $tz)->startOfDay() : \Carbon\Carbon::now($tz)->startOfDay();
        $start = $date->copy();
        $end   = $date->copy()->endOfDay();

        $query->whereBetween('created_at', [$start, $end]);

        if ($beforeId > 0) {
            $query->where('id', '<', $beforeId);
        }

        $messages = $query->orderBy('id', 'desc')->take(30)->get()->sortBy('id')->values();
    } else {
        if ($afterId <= 0) {
            return response()->json(['ok' => true, 'items' => []]);
        }
        $messages = $query->where('id', '>', $afterId)
            ->orderBy('id', 'asc')
            ->take(100)
            ->get();
    }

    return response()->json([
        'ok' => true,
        'items' => $messages->map(function ($m) {
            $rem = $m->remetente; // sempre mostrar o remetente como "quem falou"
            return [
                'id'         => $m->id,
                'body'       => $m->body,
                'user_id'    => $m->user_id,
                'user_name'  => $rem->name ?? 'Usuário',
                'photo'      => ($rem && $rem->photo) ? asset('storage/' . $rem->photo) : asset('assets/images/user1.jpg'),
                'at'         => optional($m->created_at)->format('H:i'),
            ];
        }),
    ]);
}
public function store(Request $request)
{
    $data = $request->validate([
        'body' => 'required|string|max:4000',
        'to'   => 'required|integer|exists:users,id',
    ]);

    abort_unless(
        User::whereKey($data['to'])
            ->whereHas('clientes', fn ($query) => $query->where('clientes.id', session('cliente_id')))
            ->exists(),
        422,
        'Destinatário não pertence ao município selecionado.'
    );

    return DB::transaction(function () use ($data) {

        $msg = ChatMessage::create([
            'user_id'        => Auth::id(),
            'destinatario_id'=> $data['to'], // <- aqui o nome certo
            'body'           => $data['body'],
        ]);

        $notifId = (string) Str::uuid();

        DB::table('notifications')->insert([
            'id'              => $notifId,
            'type'            => 'App\\Notifications\\ChatMessageReceived',
            'notifiable_type' => 'App\\Models\\User',
            'notifiable_id'   => (int) $data['to'],
            'data'            => json_encode([
                'title'       => 'Nova mensagem',
                'body'        => $msg->body,
                'from_id'     => $msg->user_id,
                'from_name'   => Auth::user()->name ?? 'Usuário',
                'message_id'  => $msg->id,
                'thread_with' => (int) Auth::id(),
                'url'         => url('/chat?u=' . Auth::id() . '&today=1'),
            ], JSON_UNESCAPED_UNICODE),
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        $photo = Auth::user()->photo ? asset('storage/' . Auth::user()->photo) : asset('assets/images/user1.jpg');

        return response()->json([
            'ok'       => true,
            'notif_id' => $notifId,
            'item' => [
                'id'         => $msg->id,
                'body'       => $msg->body,
                'user_id'    => $msg->user_id,
                'user_name'  => Auth::user()->name,
                'photo'      => $photo,
                'at'         => optional($msg->created_at)->format('H:i'),
            ],
        ]);
    });
}

}
