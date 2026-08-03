<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Setor;
use App\Models\Cliente;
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
                ->whereHas('clientes', fn ($query) => $query->where('clientes.id', session('cliente_id')))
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
            ->with([
                'setor:id,nome,sigla',
                'clientes' => fn ($query) => $query->where('clientes.id', session('cliente_id')),
            ])
            ->whereHas('clientes', fn ($query) => $query->where('clientes.id', session('cliente_id')))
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
        abort_unless(Auth::user()?->isAdmin() || Auth::user()?->isMaster(), 403);

        $clientes = $this->clientesDisponiveis();
        $setores = Setor::orderBy('nome')->get(['id','nome','sigla']);
        return view('users.create', compact('clientes', 'setores'));
    }

    public function store(Request $request)
    {
        $this->forbidCidadao();
        abort_unless(Auth::user()?->isAdmin() || Auth::user()?->isMaster(), 403);

        $auth = Auth::user();
        $canSetTipo = $auth?->isAdmin() || $auth?->isMaster();

        $rules = [
            'name'                  => ['required','string','max:255'],
            'email'                 => ['required','email','max:255', Rule::unique('users','email')],
            'password'              => ['required','string','min:6','confirmed'],
            'setor_id'              => ['nullable','integer'],
            'photo'                 => ['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],

            // novos campos
            'data_nascimento'       => ['nullable','date'],
            'cpf'                   => ['nullable','string','max:14'], // máscara opcional; normalizo para dígitos
            'cargo'                 => ['nullable','string','max:100'],
            'clientes'              => ['required','array','min:1'],
            'clientes.*'            => ['integer','distinct','exists:clientes,id'],
            'permissao'             => ['required', Rule::in(['admin','usuario'])],
        ];
        if ($canSetTipo) {
            $rules['VTipoUser'] = ['required','in:A,S,C'];
        }

        $data = $request->validate($rules);
        $this->validarClientesPermitidos($data['clientes']);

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

        $clienteIds = $data['clientes'];
        $permissao = $data['permissao'];
        unset($data['clientes'], $data['permissao']);

        $user = User::create($data);
        $user->clientes()->sync(collect($clienteIds)->mapWithKeys(
            fn ($clienteId) => [$clienteId => ['permissao' => $permissao]]
        )->all());

        return redirect()->route('users.index')->with('success', 'Usuário criado com sucesso.');
    }

    public function edit(User $user)
    {
        $this->forbidCidadao();
        $this->ensureUserBelongsToCurrentCliente($user);

        abort_unless(Auth::user()?->isAdmin() || Auth::user()?->isMaster() || Auth::id() === $user->id, 403);
        $clientes = $this->clientesDisponiveis();
        $setores = Setor::orderBy('nome')->get(['id','nome','sigla']);
        $user->load('clientes');
        return view('users.create', compact('user','clientes','setores'));
    }

    public function update(Request $request, User $user)
    {
        $this->forbidCidadao();
        $this->ensureUserBelongsToCurrentCliente($user);
        abort_unless(Auth::user()?->isAdmin() || Auth::user()?->isMaster() || Auth::id() === $user->id, 403);

        $auth = Auth::user();
        $canSetTipo = $auth?->isAdmin() || $auth?->isMaster();

        $rules = [
            'name'      => ['required','string','max:255'],
            'email'     => ['required','email','max:255', Rule::unique('users','email')->ignore($user->id)],
            'password'  => ['nullable','string','min:6','confirmed'],
            'setor_id'  => ['nullable','integer'],
            'photo'     => ['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],

            // novos campos
            'data_nascimento'=> ['nullable','date'],
            'cpf'       => ['nullable','string','max:14'],
            'cargo'     => ['nullable','string','max:100'],
            'clientes'  => ['required','array','min:1'],
            'clientes.*'=> ['integer','distinct','exists:clientes,id'],
            'permissao' => ['required', Rule::in(['admin','usuario'])],
        ];
        if ($canSetTipo) {
            $rules['VTipoUser'] = ['required','in:A,S,C'];
        }

        $data = $request->validate($rules);
        $this->validarClientesPermitidos($data['clientes']);
        $clienteIds = $data['clientes'];
        $permissao = $data['permissao'];
        unset($data['clientes'], $data['permissao']);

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

        $vinculos = collect($clienteIds)->mapWithKeys(
            fn ($clienteId) => [$clienteId => ['permissao' => $permissao]]
        )->all();
        if ($auth->isMaster()) {
            $user->clientes()->sync($vinculos);
        } else {
            $user->clientes()->syncWithoutDetaching($vinculos);
        }

        return redirect()->route('users.index')->with('success', 'Usuário atualizado com sucesso.');
    }

    public function destroy(User $user)
    {
        $this->forbidCidadao();
        $this->ensureUserBelongsToCurrentCliente($user);

        // Somente administradores podem remover a liberação no município atual.
        $auth = Auth::user();
        if (!$auth || !$auth->isAdmin()) {
            return back()->with('error', 'Apenas administradores podem excluir usuários.');
        }

        // (Opcional) Impede excluir a si mesmo
        if ($auth->id === $user->id) {
            return back()->with('error', 'Você não pode excluir sua própria conta.');
        }

        $user->clientes()->detach(session('cliente_id'));
        return back()->with('success', 'Acesso do usuário removido deste município.');
    }

    public function updatePermissao(Request $request, User $user)
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Apenas administradores podem alterar permissões.');
        $this->ensureUserBelongsToCurrentCliente($user);

        $data = $request->validate(['permissao' => ['required', Rule::in(['admin', 'usuario'])]]);
        $user->clientes()->updateExistingPivot(session('cliente_id'), $data);

        return back()->with('success', 'Permissão atualizada com sucesso.');
    }

    private function ensureUserBelongsToCurrentCliente(User $user): void
    {
        abort_unless(
            $user->clientes()->where('clientes.id', session('cliente_id'))->exists(),
            404
        );
    }

    private function clientesDisponiveis()
    {
        if (Auth::user()?->isMaster()) {
            return Cliente::where('status', 'ativo')->orderBy('nome')->get();
        }

        return Cliente::whereKey(session('cliente_id'))->where('status', 'ativo')->get();
    }

    private function validarClientesPermitidos(array $clienteIds): void
    {
        $permitidos = $this->clientesDisponiveis()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $solicitados = array_map('intval', $clienteIds);

        abort_unless(empty(array_diff($solicitados, $permitidos)), 403, 'Município não autorizado.');
    }
}
