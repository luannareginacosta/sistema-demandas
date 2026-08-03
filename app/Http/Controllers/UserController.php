<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Setor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /** Impede cidadão (C) de acessar rotas administrativas deste controller */
    private function forbidCidadao(): void
    {
        if (Auth::check() && Auth::user()->VTipoUser === 'C') {
            abort(403, 'Acesso negado para cidadãos.');
        }
    }

    public function logados(Request $request)
    {
        $this->forbidCidadao();

        $q       = trim((string) $request->get('q', ''));
        $minutes = 10; // janela para considerar "online"
        $sinceTs = now()->subMinutes($minutes)->timestamp;

        $sessionConn = config('session.connection') ?: config('database.default');

        try {
            // 1) Pega sessões "recentes" (online)
            $rows = DB::connection($sessionConn)
                ->table('sessions')
                ->whereNotNull('user_id')
                ->where('last_activity', '>=', $sinceTs)
                ->get(['user_id','payload','last_activity']);

            if ($rows->isEmpty()) {
                return view('users.logado', [
                    'users' => new \Illuminate\Pagination\LengthAwarePaginator(
                        collect(), 0, 10, (int) $request->get('page', 1),
                        ['path' => $request->url(), 'query' => $request->query()]
                    ),
                ]);
            }

            // 2) Mantém a sessão com maior last_activity por user_id
            $perUser = $rows->groupBy('user_id')->map(function ($items) {
                $r = $items->sortByDesc('last_activity')->first();
                return [
                    'last_activity' => Carbon::createFromTimestamp($r->last_activity),
                    'login_at'      => $this->extractLoginAtFromPayload($r->payload),
                ];
            });

            $ids = $perUser->keys()->all();

            // 3) Busca usuários
            $users = User::query()
                ->whereIn('id', $ids)
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($qq) use ($q) {
                        $qq->where('name', 'like', "%{$q}%")
                           ->orWhere('email', 'like', "%{$q}%");
                    });
                })
                ->orderBy('name')
                ->paginate(10)
                ->withQueryString();

            // 4) Anexa meta
            $users->getCollection()->transform(function ($u) use ($perUser) {
                $meta = $perUser[$u->id] ?? null;
                $u->login_at      = isset($meta['login_at']) && $meta['login_at'] ? Carbon::parse($meta['login_at']) : null;
                $u->last_activity = $meta['last_activity'] ?? null;
                return $u;
            });

            return view('users.logado', compact('users'));

        } catch (\Throwable $e) {
            return view('users.logado', [
                'users' => new \Illuminate\Pagination\LengthAwarePaginator(
                    collect(), 0, 10, (int) $request->get('page', 1),
                    ['path' => $request->url(), 'query' => $request->query()]
                ),
            ]);
        }
    }

    private function extractLoginAtFromPayload(string $payload): ?string
    {
        try {
            $decoded = base64_decode($payload, true);
            if ($decoded === false) return null;

            $data = @unserialize($decoded);
            return is_array($data) ? ($data['login_at'] ?? null) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function index(Request $request)
    {
        $this->forbidCidadao();

        $q = trim((string) $request->get('q', ''));

        $users = User::query()
            ->with('setor:id,nome,sigla')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($qq) use ($q) {
                    $qq->where('name', 'like', "%{$q}%")
                       ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        $this->forbidCidadao();

        $setores = Setor::orderBy('nome')->get(['id','nome','sigla']);
        return view('users.create', compact('setores'));
    }

    public function store(Request $request)
    {
        $this->forbidCidadao();

        $auth = Auth::user();
        $canSetTipo = $auth && in_array($auth->VTipoUser, ['A','S'], true); // quem administra pode escolher tipo

        $rules = [
            'name'                  => ['required','string','max:255'],
            'email'                 => ['required','email','max:255', Rule::unique('users','email')],
            'password'              => ['required','string','min:6','confirmed'],
            'setor_id'              => ['nullable','integer'],
            'photo'                 => ['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],

            // novos campos
            'birth_date'            => ['nullable','date'],
            'cpf'                   => ['nullable','string','max:14'], // máscara opcional; normalizo para dígitos
            'cargo'                 => ['nullable','string','max:100'],
        ];
        if ($canSetTipo) {
            $rules['VTipoUser'] = ['required','in:A,S,C'];
        }

        $data = $request->validate($rules);

        // normalizações
        $data['setor_id'] = $data['setor_id'] ?? null;

        // Força tipo quando não autorizado a setar (default Servidor)
        if (!$canSetTipo) {
            $data['VTipoUser'] = 'S';
        }

        // Normaliza CPF para dígitos
        if (!empty($data['cpf'])) {
            $data['cpf'] = preg_replace('/\D+/', '', (string)$data['cpf']);
        }

        $data['password'] = Hash::make($data['password']);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('users', 'public');
        }

        User::create($data);

        return redirect()->route('users.index')->with('success', 'Usuário criado com sucesso.');
    }

    public function edit(User $user)
    {
        $this->forbidCidadao();

        $setores = Setor::orderBy('nome')->get(['id','nome','sigla']);
        return view('users.create', compact('user','setores'));
    }

    public function update(Request $request, User $user)
    {
        $this->forbidCidadao();

        $auth = Auth::user();
        $canSetTipo = $auth && in_array($auth->VTipoUser, ['A','S'], true);

        $rules = [
            'name'      => ['required','string','max:255'],
            'email'     => ['required','email','max:255', Rule::unique('users','email')->ignore($user->id)],
            'password'  => ['nullable','string','min:6','confirmed'],
            'setor_id'  => ['nullable','integer'],
            'photo'     => ['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],

            // novos campos
            'birth_date'=> ['nullable','date'],
            'cpf'       => ['nullable','string','max:14'],
            'cargo'     => ['nullable','string','max:100'],
        ];
        if ($canSetTipo) {
            $rules['VTipoUser'] = ['required','in:A,S,C'];
        }

        $data = $request->validate($rules);

        $data['setor_id'] = $data['setor_id'] ?? null;

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        if ($request->hasFile('photo')) {
            if (!empty($user->photo) && Storage::disk('public')->exists($user->photo)) {
                Storage::disk('public')->delete($user->photo);
            }
            $data['photo'] = $request->file('photo')->store('users', 'public');
        }

        // Se não pode setar tipo, mantém o atual
        if (!$canSetTipo) {
            unset($data['VTipoUser']);
        }

        // Normaliza CPF para dígitos
        if (!empty($data['cpf'])) {
            $data['cpf'] = preg_replace('/\D+/', '', (string)$data['cpf']);
        }

        $user->update($data);

        return redirect()->route('users.index')->with('success', 'Usuário atualizado com sucesso.');
    }

    public function destroy(User $user)
    {
        $this->forbidCidadao();

        // Somente administradores podem excluir usuários
        $auth = Auth::user();
        if (!$auth || $auth->VTipoUser !== 'A') {
            return back()->with('error', 'Apenas administradores podem excluir usuários.');
        }

        // (Opcional) Impede excluir a si mesmo
        if ($auth->id === $user->id) {
            return back()->with('error', 'Você não pode excluir sua própria conta.');
        }

        if (!empty($user->photo) && Storage::disk('public')->exists($user->photo)) {
            Storage::disk('public')->delete($user->photo);
        }

        $user->delete();
        return back()->with('success', 'Usuário removido com sucesso.');
    }
}
