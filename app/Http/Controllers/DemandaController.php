<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Demanda;
use App\Models\DemandaChecklist;
use App\Models\DemandaHistorico;
use App\Models\DemandaArquivo;
use App\Models\Setor;
use App\Models\Secretaria;
use App\Models\Solicitante;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Http;


class DemandaController extends Controller
{
    /* =========================
     * HELPERS
     * ========================= */

    /**
     * Insere uma notificação diretamente na tabela notifications.
     * Garante compatibilidade com $user->notifications() no header.
     */
    private function pushNotification(int $userId, array $data, ?string $type = null): void
    {
        DB::table('notifications')->insert([
            'id'              => (string) Str::uuid(),
            'type'            => $type ?: 'App\\Notifications\\GenericNotification',
            'notifiable_type' => 'App\\Models\\User',
            'notifiable_id'   => $userId,
            'data'            => json_encode($data, JSON_UNESCAPED_UNICODE),
            'read_at'         => null,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);
    }

    /**
     * Calcula dias de atraso:
     * - Preferência: coluna data_prevista (deadline).
     * - Alternativa: prazo_dias (int) desde data_inicio (regra inclusiva).
     * - Retorna 0 se não estiver atrasada; null se não dá pra aferir.
     */
    private function calcularAtrasoDias(Demanda $d): ?int
    {
        // 1) data_prevista
        if (Schema::hasColumn('demandas', 'data_prevista') && !empty($d->data_prevista)) {
            $deadline = Carbon::parse($d->data_prevista)->startOfDay();
            $hoje     = Carbon::today();
            if ($hoje->greaterThan($deadline) && $d->status !== 'concluido') {
                return $deadline->diffInDays($hoje);
            }
            return 0;
        }

        // 2) prazo_dias + data_inicio
        if (Schema::hasColumn('demandas', 'prazo_dias') && !empty($d->prazo_dias) && !empty($d->data_inicio)) {
            $inicio = Carbon::parse($d->data_inicio)->startOfDay();
            $hoje   = Carbon::today();
            $diasDecorridos = $inicio->diffInDays($hoje) + 1; // inclusivo
            $prazo          = (int) $d->prazo_dias;
            if ($prazo > 0 && $diasDecorridos > $prazo && $d->status !== 'concluido') {
                return $diasDecorridos - $prazo;
            }
            return 0;
        }

        return null; // sem base para aferir
    }

    private function userRef(?User $u): string
    {
        return $u ? "{$u->name} (ID {$u->id})" : 'N/D';
    }

    private function setorRef(?Setor $s): string
    {
        if (!$s) return 'N/D';
        $rot = $s->sigla ? "{$s->nome} ({$s->sigla})" : $s->nome;
        return "{$rot} [ID {$s->id}]";
    }

    private function secretariaRef(?Secretaria $sec): string
    {
        if (!$sec) return 'N/D';
        $rot = $sec->sigla ? "{$sec->nome} ({$sec->sigla})" : $sec->nome;
        return "{$rot} [ID {$sec->id}]";
    }

    private function logHistorico(Demanda $demanda, string $acao, ?string $obs = null, array $extra = []): void
    {
        DemandaHistorico::create(array_merge([
            'demanda_id' => $demanda->id,
            'user_id'    => auth()->id(),
            'acao'       => $acao,
            'obs'        => $obs,
        ], $extra));
    }

    private function calcularQtdeDias($dataInicio, $dataFim = null): ?int
    {
        if (empty($dataInicio)) return null;

        $ini = $dataInicio instanceof Carbon ? $dataInicio->copy()->startOfDay() : Carbon::parse($dataInicio)->startOfDay();
        $fim = $dataFim
            ? ($dataFim instanceof Carbon ? $dataFim->copy()->startOfDay() : Carbon::parse($dataFim)->startOfDay())
            : Carbon::today();

        return $ini->diffInDays($fim) + 1;
    }

    private function atualizarQtdeDiasAberto(Demanda $demanda): void
    {
        if ($demanda->data_inicio && !$demanda->data_fim) {
            $demanda->qtde_dias = $this->calcularQtdeDias($demanda->data_inicio, null);
        }
    }

    private function gerarProtocoloNumerico(): string
    {
        $prefix  = now()->format('Ymd');
        $maxHoje = Demanda::whereDate('created_at', now()->toDateString())
            ->where('protocolo', 'like', $prefix . '%')
            ->max('protocolo');

        $seq = 1;
        if ($maxHoje) {
            $ultSeq = (int) substr($maxHoje, 8);
            $seq = $ultSeq + 1;
        }
        return $prefix . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }

    /** Datas inclusivas: 1 dia = mesma data */
    private function resolverDatas(?string $dataInicio, ?string $dataFim, ?int $qtdeDias): array
    {
        $di = $dataInicio ? Carbon::parse($dataInicio)->toDateString() : null;

        if ($di && $qtdeDias !== null) {
            $df = Carbon::parse($di)->addDays(max(0, (int)$qtdeDias - 1))->toDateString();
            return [$di, $df, (int)$qtdeDias];
        }

        if ($di && $dataFim) {
            $df = Carbon::parse($dataFim)->toDateString();
            $qd = Carbon::parse($di)->diffInDays(Carbon::parse($df)) + 1;
            return [$di, $df, $qd];
        }

        return [$di, null, null];
    }

    /** Compara e gera diff legível para histórico */
    private function montarDiff(array $antes, array $depois): array
    {
        $camposInteresse = [
            'titulo','descricao','endereco','categoria_id',
            'secretaria_id','setor_id','responsavel_id','solicitante_id',
            'data_inicio','data_fim','qtde_dias','vtipo','status'
        ];
        $diff = [];
        foreach ($camposInteresse as $campo) {
            $old = $antes[$campo] ?? null;
            $new = $depois[$campo] ?? null;
            if ($old != $new) {
                $diff[$campo] = ['de' => $old, 'para' => $new];
            }
        }
        return $diff;
    }

    /* =========================
     * AÇÕES RÁPIDAS
     * ========================= */

    public function os(Demanda $demanda)
    {
        $demanda->load([
            'setor.secretaria',
            'responsavel',
            'solicitante',
            'checklists',
            'arquivos.user',
        ]);

        return view('demanda.os', compact('demanda'));
    }

public function export(Request $request): StreamedResponse
{
    $q               = trim((string) $request->get('q', ''));
    $f_secretaria_id = $request->get('f_secretaria_id');
    $f_setor_id      = $request->get('f_setor_id');
    $f_responsavel   = $request->get('f_responsavel_id');
    $f_solicitante   = $request->get('f_solicitante_id');
    $f_inicio        = $request->get('f_inicio');
    $f_fim           = $request->get('f_fim');
    $f_status        = $request->get('f_status');
    $f_protocolo     = $request->get('f_protocolo');

    $rawVTipoUser = (string) (auth()->user()->VTipoUser ?? '');
    $tipoUser     = strtoupper(trim($rawVTipoUser));
    $isCidadao    = $tipoUser === 'C';
    $cidadaoId    = $isCidadao ? (int) auth()->id() : null;

    $base = Demanda::query()
        ->with([
            'setor:id,nome,sigla,secretaria_id',
            'setor.secretaria:id,nome,sigla',
            'responsavel:id,name',
            'solicitante:id,nome',
        ])
        ->when($isCidadao, fn($q2) => $q2->where('user_id', $cidadaoId))
        ->when($q !== '', fn($query) => $query->where(function ($qq) use ($q) {
            $qq->where('titulo', 'like', "%{$q}%")
               ->orWhere('protocolo', 'like', "%{$q}%");
        }))
        ->when($f_protocolo,   fn($q2) => $q2->where('protocolo', 'like', "%{$f_protocolo}%"))
        ->when($f_setor_id,    fn($q2) => $q2->where('setor_id', $f_setor_id))
        ->when($f_responsavel, fn($q2) => $q2->where('responsavel_id', $f_responsavel))
        ->when($f_solicitante, fn($q2) => $q2->where('solicitante_id', $f_solicitante))
        ->when($f_inicio,      fn($q2) => $q2->whereDate('data_inicio', '>=', $f_inicio))
        ->when($f_fim,         fn($q2) => $q2->whereDate('data_inicio', '<=', $f_fim))
        ->when($f_status,      fn($q2) => $q2->where('status', $f_status))
        ->when($f_secretaria_id, function ($q2) use ($f_secretaria_id) {
            $q2->whereHas('setor', fn($qs) => $qs->where('secretaria_id', $f_secretaria_id));
        })
        ->orderByDesc('id');

    $rows = $base->get();

    $filename = 'demandas-' . now()->format('Ymd-His') . '.csv';

    $headers = [
        'Content-Type'        => 'text/csv; charset=UTF-8',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        'Pragma'              => 'no-cache',
        'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
        'Expires'             => '0',
    ];

    $callback = function () use ($rows) {
        $out = fopen('php://output', 'w');

        // BOM UTF-8 (Excel-friendly)
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

        // Cabeçalhos
        fputcsv($out, [
            'Protocolo',
            'Título',
            'Secretaria (sigla)',
            'Setor',
            'Responsável',
            'Solicitante',
            'Endereço',        // ✅ novo campo
            'Início',
            'Duração (dias)',
            'Status',
            'Observações',
        ], ';');

        foreach ($rows as $d) {
            $secSigla = optional(optional($d->setor)->secretaria)->sigla;
            $setor    = optional($d->setor)->nome;
            $resp     = optional($d->responsavel)->name;
            $soli     = optional($d->solicitante)->nome;

            $inicio   = $d->data_inicio ? \Carbon\Carbon::parse($d->data_inicio)->format('d/m/Y') : '—';
            $dur      = $d->qtde_dias ?: '—';
            $status   = strtoupper((string) $d->status);
            $obs      = $d->obs ?? '—';
            $endereco = $d->endereco ?? '—'; // ✅ campo adicionado

            fputcsv($out, [
                $d->protocolo ?? '—',
                $d->titulo ?? '—',
                $secSigla ?: '—',
                $setor ?: '—',
                $resp ?: '—',
                $soli ?: '—',
                $endereco,         // ✅ incluído na exportação
                $inicio,
                $dur,
                $status,
                $obs,
            ], ';');
        }

        fclose($out);
    };

    return response()->stream($callback, 200, $headers);
}


    /* ========== Ações rápidas ========== */

    public function iniciar(Request $request, Demanda $demanda)
    {
        $user = Auth::user();

        DB::transaction(function () use ($demanda, $user) {
            if (!$demanda->data_inicio) {
                $demanda->data_inicio = Carbon::today();
            }
            $demanda->responsavel_id = $user->id;
            $this->atualizarQtdeDiasAberto($demanda);
            $demanda->status = 'iniciada';
            $demanda->save();

            $this->logHistorico(
                $demanda,
                'iniciou',
                "Usuário {$this->userRef($user)} iniciou a demanda e tornou-se responsável."
            );

            // Notifica o próprio usuário que assumiu
            $this->pushNotification($user->id, [
                'title'     => 'Você iniciou uma demanda',
                'message'   => "Você iniciou e assumiu a demanda #{$demanda->protocolo} — {$demanda->titulo}.",
                'protocolo' => $demanda->protocolo,
                'icon'      => 'play_arrow',
                'color'     => 'primary',
                'url'       => route('demanda.show', $demanda->id),
                'status'    => $demanda->status,
            ], 'App\\Notifications\\DemandStartedNotification');
        });

        return back()->with('success', 'Demanda iniciada e responsável atualizado.');
    }

    public function encaminhar(Request $request, Demanda $demanda)
    {
        $user = Auth::user();

        $data = $request->validate([
            'responsavel_id' => ['required','integer','exists:users,id'],
            'status'         => ['required','in:pendente,encaminhado,standby,concluido'],
            'obs'            => ['nullable','string'],
        ]);

        DB::transaction(function () use ($demanda, $user, $data) {
            $oldResp = $demanda->responsavel;

            // define novo responsável
            $demanda->responsavel_id = (int) $data['responsavel_id'];

            // status + datas
            if ($data['status'] === 'concluido') {
                $demanda->status    = 'concluido';
                $demanda->data_fim  = Carbon::today()->toDateString();
                if (!$demanda->data_inicio) {
                    $demanda->data_inicio = $demanda->data_fim;
                }
                $demanda->qtde_dias = $this->calcularQtdeDias($demanda->data_inicio, $demanda->data_fim);
            } else {
                $demanda->status = $data['status'];
                $this->atualizarQtdeDiasAberto($demanda);
            }

            $demanda->save();

            // histórico
            $novoResp = $demanda->responsavel;
            $msg = "Usuário {$this->userRef($user)} encaminhou";
            if ($oldResp || $novoResp) {
                $msg .= " de {$this->userRef($oldResp)} para {$this->userRef($novoResp)}";
            }
            $msg .= " e definiu status: " . strtoupper($data['status']) . ".";
            if (!empty($data['obs'])) { $msg .= " Obs: {$data['obs']}"; }

            $extra = [];
            if (Schema::hasColumn('demanda_historicos', 'destinatario_id')) {
                $extra['destinatario_id'] = $novoResp?->id;
            }
            $this->logHistorico($demanda, 'encaminhou', $msg, $extra);

            /* =========================
             * NOTIFICAÇÕES
             * ========================= */

            if ($novoResp) {
                // Payload base
                $payloadBase = [
                    'title'     => 'Nova demanda atribuída',
                    'message'   => "Você foi definido como responsável pela demanda #{$demanda->protocolo}.",
                    'icon'      => 'mark_email_unread',
                    'color'     => 'primary',
                    'protocolo' => $demanda->protocolo,
                    'url'       => route('demanda.show', $demanda->id),
                    'demanda_id'=> $demanda->id,
                    'status'    => $demanda->status,
                    'by'        => ['id' => $user->id, 'name' => $user->name],
                ];

                // Se atrasada, promove para "vencida"
                $atraso = $this->calcularAtrasoDias($demanda);
                if (!is_null($atraso) && $atraso > 0) {
                    $payloadBase['title']        = 'Demanda encaminhada (ATENÇÃO: vencida)';
                    $payloadBase['message']      = "A demanda #{$demanda->protocolo} está com {$atraso} dia(s) de atraso e foi encaminhada para você.";
                    $payloadBase['icon']         = 'warning';
                    $payloadBase['color']        = 'danger';
                    $payloadBase['overdue_days'] = $atraso;
                    $this->pushNotification(
                        $novoResp->id,
                        $payloadBase,
                        'App\\Notifications\\DemandOverdueNotification'
                    );
                } else {
                    $this->pushNotification(
                        $novoResp->id,
                        $payloadBase,
                        'App\\Notifications\\NewDemandAssignedNotification'
                    );
                }
            }

            // Notifica o responsável anterior (se houver mudança)
            if ($oldResp && $novoResp && $oldResp->id !== $novoResp->id) {
                $this->pushNotification($oldResp->id, [
                    'title'     => 'Responsabilidade transferida',
                    'message'   => "A demanda #{$demanda->protocolo} foi transferida para {$novoResp->name}.",
                    'icon'      => 'person_remove',
                    'color'     => 'secondary',
                    'protocolo' => $demanda->protocolo,
                    'url'       => route('demanda.show', $demanda->id),
                    'demanda_id'=> $demanda->id,
                    'status'    => $demanda->status,
                    'by'        => ['id' => $user->id, 'name' => $user->name],
                ], 'App\\Notifications\\DemandReassignedNotification');
            }
        });

        return back()->with('success', 'Demanda encaminhada.');
    }

    public function pausar(Request $request, Demanda $demanda)
    {
        $user = Auth::user();

        DB::transaction(function () use ($request, $demanda, $user) {
            $this->atualizarQtdeDiasAberto($demanda);
            $demanda->status = 'standby';
            $demanda->save();

            $obs = trim((string)$request->input('obs')) ?: null;
            $this->logHistorico(
                $demanda,
                'pausou',
                "Usuário {$this->userRef($user)} pausou a demanda." . ($obs ? " Obs: {$obs}" : '')
            );
        });

        return back()->with('success', 'Demanda pausada.');
    }

    public function concluir(Request $request, Demanda $demanda)
    {
        $user = Auth::user();

        $data = $request->validate([
            'data_fim' => ['required','date', 'after_or_equal:'.$demanda->data_inicio],
            'obs'      => ['nullable','string'],
        ]);

        DB::transaction(function () use ($demanda, $user, $data) {
            // usa a data escolhida no modal
            $demanda->data_fim   = Carbon::parse($data['data_fim'])->toDateString();
            $demanda->qtde_dias  = $this->calcularQtdeDias($demanda->data_inicio, $demanda->data_fim);
            $demanda->status     = 'concluido';
            $demanda->save();

            $msg = "Usuário {$this->userRef($user)} concluiu a demanda.";
            if (!empty($data['obs'])) { $msg .= " Obs: {$data['obs']}"; }

            $this->logHistorico($demanda, 'concluiu', $msg);

            // Notifica o responsável (se houver)
            if ($demanda->responsavel_id) {
                $this->pushNotification($demanda->responsavel_id, [
                    'title'     => 'Demanda concluída',
                    'message'   => "A demanda #{$demanda->protocolo} foi concluída.",
                    'protocolo' => $demanda->protocolo,
                    'icon'      => 'task_alt',
                    'color'     => 'success',
                    'url'       => route('demanda.show', $demanda->id),
                    'demanda_id'=> $demanda->id,
                    'status'    => $demanda->status,
                    'by'        => ['id' => $user->id, 'name' => $user->name],
                ], 'App\\Notifications\\DemandClosedNotification');
            }
        });

        return back()->with('success', 'Demanda concluída.');
    }

    /* =========================
     * INDEX
     * ========================= */
public function index(Request $request)
{
    // --------------------------
    // Filtros
    // --------------------------
    $q               = trim((string) $request->get('q', ''));
    $f_secretaria_id = $request->get('f_secretaria_id');
    $f_setor_id      = $request->get('f_setor_id');
    $f_responsavel   = $request->get('f_responsavel_id');
    $f_solicitante   = $request->get('f_solicitante_id');
    $f_inicio        = $request->get('f_inicio');
    $f_fim           = $request->get('f_fim');
    $f_status        = $request->get('f_status');
    $f_protocolo     = $request->get('f_protocolo');

    // --------------------------
    // Tipo do usuário / escopo
    // --------------------------
    $rawVTipoUser = (string) (auth()->user()->VTipoUser ?? '');
    $tipoUser     = strtoupper(trim($rawVTipoUser));
    $canManage    = $tipoUser === 'S';

    $isCidadao = $tipoUser === 'C';
    $loggedId  = (int) auth()->id();

    // --------------------------
    // Query base com filtros
    // --------------------------
    $base = Demanda::query()
        ->with([
            'setor:id,nome,sigla,secretaria_id',
            'setor.secretaria:id,nome,sigla',
            'responsavel:id,name',
            'solicitante:id,nome',
        ])
        // Cidadão vê sempre apenas as dele
        ->when($isCidadao, fn($q2) => $q2->where('user_id', $loggedId))
        ->when($q !== '', fn($query) => $query->where(function ($qq) use ($q) {
            $qq->where('titulo', 'like', "%{$q}%")
               ->orWhere('protocolo', 'like', "%{$q}%");
        }))
        ->when($f_protocolo,   fn($q2) => $q2->where('protocolo', 'like', "%{$f_protocolo}%"))
        ->when($f_setor_id,    fn($q2) => $q2->where('setor_id', $f_setor_id))
        ->when($f_responsavel, fn($q2) => $q2->where('responsavel_id', $f_responsavel))
        ->when($f_solicitante, fn($q2) => $q2->where('solicitante_id', $f_solicitante))
        ->when($f_inicio,      fn($q2) => $q2->whereDate('data_inicio', '>=', $f_inicio))
        ->when($f_fim,         fn($q2) => $q2->whereDate('data_inicio', '<=', $f_fim))
        ->when($f_status,      fn($q2) => $q2->where('status', $f_status))
        ->when($f_secretaria_id, function ($q2) use ($f_secretaria_id) {
            $q2->whereHas('setor', fn($qs) => $qs->where('secretaria_id', $f_secretaria_id));
        });

    // --------------------------
    // KPIs
    // --------------------------
    $totalSolic = (clone $base)->count();

    // Tudo que NÃO é concluído (abertas: pendente/encaminhado/standby/iniciada/etc.)
    $totalPendente = (clone $base)
        ->where(function ($q3) {
            $q3->whereNull('status')
               ->orWhere('status', '!=', 'concluido');
            // Se quiser blindar contra variações de caixa: ->orWhereRaw("LOWER(status) <> 'concluido'")
        })
        ->count();

    $totalConcluida   = (clone $base)->where('status', 'concluido')->count();
    $totalIniciada    = (clone $base)->where('status', 'iniciada')->count();
    $totalEncaminhada = (clone $base)->where('status', 'encaminhado')->count();

    // --------------------------
    // Ticket médio (toda a base filtrada)
    // --------------------------
    $avgAndCnt = (clone $base)->selectRaw("
        AVG(
          CASE
            WHEN qtde_dias IS NOT NULL AND qtde_dias > 0
              THEN qtde_dias
            WHEN data_inicio IS NOT NULL AND data_fim IS NOT NULL
              THEN DATEDIFF(data_fim, data_inicio)
            WHEN data_inicio IS NOT NULL AND data_fim IS NULL
              THEN DATEDIFF(CURRENT_DATE, data_inicio)
            ELSE NULL
          END
        ) AS avg_days,
        SUM(
          CASE
            WHEN (qtde_dias IS NOT NULL AND qtde_dias > 0)
              OR  (data_inicio IS NOT NULL AND data_fim IS NOT NULL)
              OR  (data_inicio IS NOT NULL AND data_fim IS NULL)
            THEN 1 ELSE 0
          END
        ) AS base_count
    ")->first();

    $ticketMedioDias = $avgAndCnt?->avg_days ? round((float)$avgAndCnt->avg_days, 1) : 0.0;
    $ticketBaseCount = (int) ($avgAndCnt?->base_count ?? 0);

    // --------------------------
    // Paginação
    // --------------------------
    $demandas = (clone $base)
        ->orderByDesc('data_inicio')
        ->orderByDesc('id')
        ->paginate(10)
        ->appends($request->query());

    // --------------------------
    // Listas auxiliares
    // --------------------------
    $secretarias = Secretaria::orderBy('nome')->get(['id','nome','sigla']);

    $setores = Setor::with('secretaria:id,nome,sigla')
        ->when($f_secretaria_id, fn($q) => $q->where('secretaria_id', $f_secretaria_id))
        ->orderBy('nome')
        ->get(['id','nome','sigla','secretaria_id']);

    // Responsáveis = TODOS os usuários, sem filtro
    $responsaveis = User::orderBy('name')->get(['id','name']);

    $solicitantes = Solicitante::orderBy('nome')->get(['id','nome']);

    // --------------------------
    // Retorno
    // --------------------------
    return view('demanda.index', compact(
        'demandas', 'setores', 'secretarias',
        'responsaveis', 'solicitantes',
        'totalSolic', 'totalPendente', 'totalConcluida',
        'totalIniciada', 'totalEncaminhada',
        'isCidadao', 'tipoUser', 'canManage',
        'ticketMedioDias', 'ticketBaseCount'
    ));
}

    /* =========================
     * CREATE / EDIT
     * ========================= */
public function create()
{
    $vtipo = old('vtipo', 'I');

    $setores     = Setor::orderBy('nome')->get(['id','nome','sigla','secretaria_id']);
    $categorias  = Categoria::orderBy('descricao')->get(['id','descricao']);
    $secretarias = Secretaria::orderBy('nome')->get(['id','nome','sigla']);

    $usuarios = User::leftJoin('setores','setores.id','=','users.setor_id')
        ->orderBy('users.name')
        ->get([
            'users.id','users.name','users.setor_id',
            DB::raw('COALESCE(setores.nome,"Sem setor") as setor_nome')
        ]);

    $solicitantesExternos = Solicitante::orderBy('nome')->get(['id','nome']);
    $solicitantesInternos = $usuarios->map(fn($u) => (object)[
        'id'   => $u->id,
        'nome' => $u->name,
    ]);

    $solicitantes = $vtipo === 'I' ? $solicitantesInternos : $solicitantesExternos;

    return view('demanda.create', compact(
        'setores','categorias','secretarias','usuarios',
        'solicitantes','solicitantesExternos','solicitantesInternos','vtipo'
    ));
}

public function edit(Demanda $demanda)
{
    $vtipo = old('vtipo', $demanda->vtipo ?? 'I');

    $setores     = Setor::orderBy('nome')->get(['id','nome','sigla','secretaria_id']);
    $categorias  = Categoria::orderBy('descricao')->get(['id','descricao']);
    $secretarias = Secretaria::orderBy('nome')->get(['id','nome','sigla']);

    $usuarios = User::leftJoin('setores','setores.id','=','users.setor_id')
        ->orderBy('users.name')
        ->get([
            'users.id','users.name','users.setor_id',
            DB::raw('COALESCE(setores.nome,"Sem setor") as setor_nome')
        ]);

    $solicitantesExternos = Solicitante::orderBy('nome')->get(['id','nome']);
    $solicitantesInternos = $usuarios->map(fn($u) => (object)[
        'id'   => $u->id,
        'nome' => $u->name,
    ]);

    $solicitantes = $vtipo === 'I' ? $solicitantesInternos : $solicitantesExternos;

    $demanda->load(['arquivos','checklists']);

    return view('demanda.create', compact(
        'demanda','setores','categorias','secretarias','usuarios',
        'solicitantes','solicitantesExternos','solicitantesInternos','vtipo'
    ));
}


    /* =========================
     * STORE / UPDATE
     * ========================= */

    public function store(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'titulo'         => 'required|string|max:255',
            'descricao'      => 'nullable|string',
            'obs'            => 'nullable|string',
            'endereco'       => 'nullable|string|max:255',
            'latitude'       => 'nullable|numeric|between:-90,90',
            'longitude'      => 'nullable|numeric|between:-180,180',
            'categoria_id'   => 'nullable|integer|exists:categorias,id',
            'secretaria_id'  => 'nullable|integer|exists:secretarias,id',
            'setor_id'       => 'nullable|integer|exists:setores,id',
            'responsavel_id' => 'nullable|integer|exists:users,id',
            'solicitante_id' => 'nullable|integer|exists:solicitantes,id',
            'data_inicio'    => 'nullable|date',
            'data_fim'       => 'nullable|date|after_or_equal:data_inicio',
            'qtde_dias'      => 'nullable|integer|min:0',
            'vtipo'          => 'nullable|in:I,E',
            'anexos'         => 'sometimes|array|max:20',
            'anexos.*'       => 'nullable|file|max:15360|mimes:pdf,jpg,jpeg,png,webp,gif,doc,docx,xls,xlsx,csv,txt,rtf',
            'criar_para_mim' => 'nullable|boolean',
        ]);

        $itensChecklist  = $request->input('checklist', []);
        $feitosChecklist = $request->input('checklist_done', []);

        // ===== Fluxo Cidadão =====
        if ($user->VTipoUser === 'C') {
            $data['vtipo']          = 'E';
            $data['data_inicio']    = now();
            $data['data_fim']       = null;
            $data['qtde_dias']      = 0;
            $data['responsavel_id'] = null;

            $solicitante = Solicitante::firstOrCreate(
                ['nome' => $user->name],
                ['email' => $user->email ?? null]
            );
            $data['solicitante_id'] = $solicitante->id;

            // Deriva secretaria se veio só o setor
            if (empty($data['secretaria_id']) && !empty($data['setor_id'])) {
                $data['secretaria_id'] = Setor::whereKey($data['setor_id'])->value('secretaria_id');
            }
        }
        // ===== Fluxo Servidor =====
        else {
            if (empty($data['secretaria_id']) && !empty($data['setor_id'])) {
                $data['secretaria_id'] = Setor::whereKey($data['setor_id'])->value('secretaria_id');
            }

            [$dataInicio, $dataFim, $qtdeDias] = $this->resolverDatas(
                $data['data_inicio'] ?? null,
                $data['data_fim'] ?? null,
                $data['qtde_dias'] ?? null
            );
            $data['data_inicio'] = $dataInicio;
            $data['data_fim']    = $dataFim;
            $data['qtde_dias']   = $qtdeDias;

            if (!empty($data['secretaria_id']) && !empty($data['setor_id'])) {
                $ok = Setor::whereKey($data['setor_id'])
                    ->where('secretaria_id', $data['secretaria_id'])
                    ->exists();
                if (!$ok) {
                    return back()
                        ->withErrors(['setor_id' => 'O setor selecionado não pertence à secretaria escolhida.'])
                        ->withInput();
                }
            }
        }

        if ($request->boolean('criar_para_mim') && $user->VTipoUser !== 'C') {
            $data['responsavel_id'] = $user->id;
        }

        // Protocolo, status e criador
        $data['protocolo'] = $this->gerarProtocoloNumerico();
        $data['status']    = 'pendente';
        $data['user_id']   = $user->id;
        if (isset($data['latitude'], $data['longitude'])) {
            $data['geocode_status'] = 'localizado';
            $data['geocoded_at'] = now();
        }

        DB::transaction(function () use ($data, $user, $request, $itensChecklist, $feitosChecklist, &$demanda) {
            // Persiste
            $demanda = Demanda::create($data);

            // Checklist (apenas servidor cria checklist)
            if ($user->VTipoUser !== 'C') {
                foreach ($itensChecklist as $idx => $texto) {
                    $texto = trim((string)$texto);
                    if ($texto === '') continue;
                    $feito = !empty($feitosChecklist[$idx]) ? 1 : 0;
                    $demanda->checklists()->create(['item' => $texto, 'feito' => $feito]);
                }
            }

            // Anexos
            foreach ((array)$request->file('anexos', []) as $file) {
                if (!$file) continue;
                $orig = $file->getClientOriginalName();
                $name = uniqid().'-'.str_replace(' ', '_', $orig);
                $dir  = "demandas/{$demanda->id}";
                $path = $file->storeAs($dir, $name, 'public');

                DemandaArquivo::create([
                    'demanda_id'    => $demanda->id,
                    'user_id'       => $user->id,
                    'nome_original' => $orig,
                    'path'          => $path,
                ]);
            }

            // Histórico
            $sec  = !empty($data['secretaria_id'])  ? Secretaria::find($data['secretaria_id']) : null;
            $set  = !empty($data['setor_id'])       ? Setor::find($data['setor_id']) : null;
            $resp = !empty($data['responsavel_id']) ? User::find($data['responsavel_id']) : null;

            $msg = "Usuário {$this->userRef($user)} criou a demanda. " .
                   "Secretaria: {$this->secretariaRef($sec)}; " .
                   "Setor: {$this->setorRef($set)}; " .
                   "Responsável: {$this->userRef($resp)}.";
            $this->logHistorico($demanda, 'criou', $msg);
        });

        return redirect()->route('demanda.index')->with('success', 'Demanda criada com sucesso.');
    }

    public function update(Request $request, Demanda $demanda)
    {
        $user = Auth::user();

        $data = $request->validate([
            'titulo'         => 'required|string|max:255',
            'descricao'      => 'nullable|string',
            'obs'            => 'nullable|string',
            'endereco'       => 'nullable|string|max:255',
            'latitude'       => 'nullable|numeric|between:-90,90',
            'longitude'      => 'nullable|numeric|between:-180,180',
            'categoria_id'   => 'nullable|integer|exists:categorias,id',
            'secretaria_id'  => 'nullable|integer|exists:secretarias,id',
            'setor_id'       => 'nullable|integer|exists:setores,id',
            'responsavel_id' => 'nullable|integer|exists:users,id',
            'solicitante_id' => 'nullable|integer|exists:solicitantes,id',
            'data_inicio'    => 'nullable|date',
            'data_fim'       => 'nullable|date|after_or_equal:data_inicio',
            'qtde_dias'      => 'nullable|integer|min:0',
            'vtipo'          => 'nullable|in:I,E',
            'anexos'         => 'sometimes|array|max:20',
            'anexos.*'       => 'nullable|file|max:15360|mimes:pdf,jpg,jpeg,png,webp,gif,doc,docx,xls,xlsx,csv,txt,rtf',
            'criar_para_mim' => 'nullable|boolean',
        ]);

        $itensChecklist  = $request->input('checklist', []);
        $feitosChecklist = $request->input('checklist_done', []);

        // Snapshot antes
        $antes = $demanda->only([
            'titulo','descricao','endereco','categoria_id',
            'secretaria_id','setor_id','responsavel_id','solicitante_id',
            'data_inicio','data_fim','qtde_dias','vtipo','status'
        ]);

        // === CIDADÃO ===
        if ($user->VTipoUser === 'C') {
            $data['vtipo']          = 'E';
            $data['responsavel_id'] = null;
            $data['data_inicio']    = now();
            $data['data_fim']       = null;
            $data['qtde_dias']      = 0;

            $solicitante = Solicitante::firstOrCreate(
                ['nome' => $user->name],
                ['email' => $user->email ?? null]
            );
            $data['solicitante_id'] = $solicitante->id;

            if (empty($data['secretaria_id']) && !empty($data['setor_id'])) {
                $data['secretaria_id'] = Setor::whereKey($data['setor_id'])->value('secretaria_id');
            }
        }
        // === SERVIDOR ===
        else {
            if (empty($data['secretaria_id']) && !empty($data['setor_id'])) {
                $data['secretaria_id'] = Setor::whereKey($data['setor_id'])->value('secretaria_id');
            }

            [$dataInicio, $dataFim, $qtdeDias] = $this->resolverDatas(
                $data['data_inicio'] ?? null,
                $data['data_fim'] ?? null,
                $data['qtde_dias'] ?? null
            );
            $data['data_inicio'] = $dataInicio;
            $data['data_fim']    = $dataFim;
            $data['qtde_dias']   = $qtdeDias;

            if (!empty($data['secretaria_id']) && !empty($data['setor_id'])) {
                $ok = Setor::whereKey($data['setor_id'])
                    ->where('secretaria_id', $data['secretaria_id'])
                    ->exists();

                if (!$ok) {
                    return back()
                        ->withErrors(['setor_id' => 'O setor selecionado não pertence à secretaria escolhida.'])
                        ->withInput();
                }
            }
        }

        if (isset($data['latitude'], $data['longitude'])) {
            $data['geocode_status'] = 'localizado';
            $data['geocoded_at'] = now();
        } elseif (($data['endereco'] ?? null) !== $demanda->endereco) {
            $data['latitude'] = null;
            $data['longitude'] = null;
            $data['geocoded_at'] = null;
            $data['geocode_status'] = null;
        }

        DB::transaction(function () use ($data, $demanda, $user, $request, $itensChecklist, $feitosChecklist, $antes) {
            // Atualiza
            $demanda->update($data);

            // Checklist
            if ($user->VTipoUser !== 'C') {
                $demanda->checklists()->delete();
                foreach ($itensChecklist as $idx => $texto) {
                    $texto = trim((string)$texto);
                    if ($texto === '') continue;
                    $feito = !empty($feitosChecklist[$idx]) ? 1 : 0;
                    $demanda->checklists()->create(['item' => $texto, 'feito' => $feito]);
                }
            }

            // Anexos
            foreach ((array)$request->file('anexos', []) as $file) {
                if (!$file) continue;
                $orig = $file->getClientOriginalName();
                $name = uniqid().'-'.str_replace(' ', '_', $orig);
                $dir  = "demandas/{$demanda->id}";
                $path = $file->storeAs($dir, $name, 'public');

                DemandaArquivo::create([
                    'demanda_id'    => $demanda->id,
                    'user_id'       => $user->id,
                    'nome_original' => $orig,
                    'path'          => $path,
                ]);
            }

            // Histórico de alterações
            $depois = $demanda->only([
                'titulo','descricao','endereco','categoria_id',
                'secretaria_id','setor_id','responsavel_id','solicitante_id',
                'data_inicio','data_fim','qtde_dias','vtipo','status'
            ]);
            $diff = $this->montarDiff($antes, $depois);

            $txt = "Usuário {$this->userRef($user)} atualizou a demanda.";

            if (array_key_exists('secretaria_id', $diff)) {
                $de = $diff['secretaria_id']['de'] ? $this->secretariaRef(Secretaria::find($diff['secretaria_id']['de'])) : 'N/D';
                $pa = $diff['secretaria_id']['para'] ? $this->secretariaRef(Secretaria::find($diff['secretaria_id']['para'])) : 'N/D';
                $txt .= " Secretaria: {$de} → {$pa}.";
                unset($diff['secretaria_id']);
            }
            if (array_key_exists('setor_id', $diff)) {
                $de = $diff['setor_id']['de'] ? $this->setorRef(Setor::find($diff['setor_id']['de'])) : 'N/D';
                $pa = $diff['setor_id']['para'] ? $this->setorRef(Setor::find($diff['setor_id']['para'])) : 'N/D';
                $txt .= " Setor: {$de} → {$pa}.";
                unset($diff['setor_id']);
            }
            if (array_key_exists('responsavel_id', $diff)) {
                $de = $diff['responsavel_id']['de'] ? $this->userRef(User::find($diff['responsavel_id']['de'])) : 'N/D';
                $pa = $diff['responsavel_id']['para'] ? $this->userRef(User::find($diff['responsavel_id']['para'])) : 'N/D';
                $txt .= " Responsável: {$de} → {$pa}.";
                unset($diff['responsavel_id']);
            }

            if (!empty($diff)) {
                $txt .= " Alterações: " . json_encode($diff, JSON_UNESCAPED_UNICODE);
            }

            $this->logHistorico($demanda, 'atualizou', $txt);
        });

        return back()->with('success', 'Demanda atualizada com sucesso.');
    }
public function duplicar(Request $request, Demanda $demanda)
{
    $user = Auth::user();

    // Validação simples: só quantidade (o resto é opcional e pode vir depois se você quiser)
    $data = $request->validate([
        'qtd'               => 'required|integer|min:1|max:50',
        'copiar_checklist'  => 'sometimes|boolean',
        'copiar_anexos'     => 'sometimes|boolean',
        'manter_responsavel'=> 'sometimes|boolean',
        'manter_solicitante'=> 'sometimes|boolean',
        'status'            => 'nullable|in:pendente,encaminhado,concluido,atrasado,executado,previsto',
        'vtipo'             => 'nullable|in:I,E',
        'titulo'            => 'nullable|string|max:255',
        'resetar_datas'     => 'sometimes|boolean', // se um dia quiser usar de novo
    ]);

    $qtd              = $data['qtd'];
    $copiarChecklist  = $request->boolean('copiar_checklist', true);
    $copiarAnexos     = $request->boolean('copiar_anexos', true);
    $manterResp       = $request->boolean('manter_responsavel', true);
    $manterSoli       = $request->boolean('manter_solicitante', true);

    // ATENÇÃO: agora NÃO vamos resetar datas por padrão
    $resetarDatas     = $request->boolean('resetar_datas', false);

    // Base de campos a serem copiados
    $baseClone = $demanda->only([
        'titulo','descricao','obs','endereco','categoria_id',
        'secretaria_id','setor_id','responsavel_id','solicitante_id',
        'data_inicio','data_fim','qtde_dias','vtipo','status',
    ]);

    // Se quiser manter exatamente o mesmo título:
    $tituloBase = $data['titulo'] ?? $demanda->titulo;

    // Se for cidadão, algumas regras mudam (mantive sua lógica)
    $isCidadao = $user->VTipoUser === 'C';

    $ultNovaDemanda = null;

    DB::transaction(function () use (
        $qtd, $demanda, $user, $baseClone, $tituloBase,
        $copiarChecklist, $copiarAnexos, $manterResp, $manterSoli,
        $resetarDatas, $isCidadao, &$ultNovaDemanda
    ) {
        for ($i = 1; $i <= $qtd; $i++) {

            $clone = $baseClone;

            // Título: se quiser diferenciar as cópias, pode fazer "$tituloBase . ' (cópia '.$i.')'"
            $clone['titulo'] = $tituloBase;

            // Usuário atual é o criador da cópia
            $clone['user_id']   = $user->id;
            $clone['protocolo'] = $this->gerarProtocoloNumerico();

            // Status: mantém o mesmo da demanda original, a menos que venha no request
            $clone['status'] = $baseClone['status'] ?? 'pendente';
            if (!empty($data['status'] ?? null)) {
                $clone['status'] = $data['status'];
            }

            // Datas
            if ($resetarDatas) {
                // Se algum dia quiser "a partir de hoje"
                $clone['data_inicio'] = now();
                $clone['data_fim']    = null;
                $clone['qtde_dias']   = 0;
            } else {
                // Mantém exatamente as mesmas datas e qtde_dias da original
                // (se quiser normalizar com helper resolverDatas, pode colocar aqui)
            }

            // Responsável / Solicitante
            if (!$manterResp) {
                $clone['responsavel_id'] = null;
            }
            if (!$manterSoli) {
                $clone['solicitante_id'] = null;
            }

            // Deriva secretaria se vier só o setor
            if (empty($clone['secretaria_id']) && !empty($clone['setor_id'])) {
                $clone['secretaria_id'] = Setor::whereKey($clone['setor_id'])->value('secretaria_id');
            }

            if ($isCidadao) {
                $clone['vtipo']          = 'E';
                $clone['responsavel_id'] = null;
                $clone['data_inicio']    = now();
                $clone['data_fim']       = null;
                $clone['qtde_dias']      = 0;

                $solicitante = Solicitante::firstOrCreate(
                    ['nome' => $user->name],
                    ['email' => $user->email ?? null]
                );
                $clone['solicitante_id'] = $solicitante->id;

                if (empty($clone['secretaria_id']) && !empty($clone['setor_id'])) {
                    $clone['secretaria_id'] = Setor::whereKey($clone['setor_id'])->value('secretaria_id');
                }
            } else {
                // Servidor pode sobrepor vtipo via request (opcional)
                if (!empty($data['vtipo'] ?? null)) {
                    $clone['vtipo'] = $data['vtipo'];
                }

                // Valida relacionamento Setor -> Secretaria
                if (!empty($clone['secretaria_id']) && !empty($clone['setor_id'])) {
                    $ok = Setor::whereKey($clone['setor_id'])
                        ->where('secretaria_id', $clone['secretaria_id'])
                        ->exists();
                    if (!$ok) {
                        throw ValidationException::withMessages([
                            'setor_id' => 'O setor selecionado não pertence à secretaria escolhida.',
                        ]);
                    }
                }
            }

            // Cria a nova demanda
            $novaDemanda = Demanda::create($clone);

            // Copia checklist
            if ($copiarChecklist && method_exists($demanda, 'checklists')) {
                $checks = $demanda->checklists()->get(['item','feito']);
                foreach ($checks as $chk) {
                    $novaDemanda->checklists()->create([
                        'item'  => $chk->item,
                        'feito' => (int) $chk->feito,
                    ]);
                }
            }

            // Copia anexos
            if ($copiarAnexos) {
                $anexosAntigos = DemandaArquivo::where('demanda_id', $demanda->id)->get();
                foreach ($anexosAntigos as $ax) {
                    if (!$ax->path) continue;

                    $origPath  = $ax->path;
                    $origName  = $ax->nome_original ?? basename($origPath);
                    $novoDir   = "demandas/{$novaDemanda->id}";
                    $novoNome  = uniqid().'-'.str_replace(' ', '_', $origName);
                    $novoPath  = "{$novoDir}/{$novoNome}";

                    if (Storage::disk('public')->exists($origPath)) {
                        Storage::disk('public')->makeDirectory($novoDir);
                        Storage::disk('public')->copy($origPath, $novoPath);

                        DemandaArquivo::create([
                            'demanda_id'    => $novaDemanda->id,
                            'user_id'       => $user->id,
                            'nome_original' => $origName,
                            'path'          => $novoPath,
                        ]);
                    }
                }
            }

            // Histórico
            $msg = "Usuário {$this->userRef($user)} duplicou a demanda #{$demanda->id} ({$demanda->protocolo}) " .
                   "para a nova demanda #{$novaDemanda->id} ({$novaDemanda->protocolo}).";
            $this->logHistorico($novaDemanda, 'duplicou', $msg);

            $ultNovaDemanda = $novaDemanda;
        }
    });

    // Se quiser mandar para edição da última cópia:
    // return redirect()->route('demanda.edit', $ultNovaDemanda)
    //     ->with('success', "Demanda duplicada {$qtd} vez(es) com sucesso.");

    // Ou voltar pra listagem:
    return back()->with('success', "Demanda duplicada {$qtd} vez(es) com sucesso.");
}

    /* =========================
     * SHOW / OS / ARQUIVOS / DESTROY
     * ========================= */

    public function show(Demanda $demanda)
    {
        $demanda->load([
            'setor:id,nome,sigla,secretaria_id',
            'setor.secretaria:id,nome,sigla',

            'responsavel:id,name,photo',
            'solicitante:id,nome,apelido,telefone,endereco,cpf',

            'historicos' => function ($q) {
                $cols = Schema::hasColumn('demanda_historicos', 'destinatario_id')
                    ? ['id','demanda_id','user_id','acao','obs','created_at','destinatario_id']
                    : ['id','demanda_id','user_id','acao','obs','created_at'];

                $q->select($cols)
                  ->with([
                      'user:id,name,photo',
                      'destinatario:id,name,photo'
                  ])
                  ->orderByDesc('created_at');
            },

            'checklists:id,demanda_id,item,feito,created_at,updated_at',
            'arquivos:id,demanda_id,path,nome_original,user_id,created_at',
            'arquivos.user:id,name,photo',
        ]);

        return view('demanda.show', compact('demanda'));
    }

    public function imprimirOS(Demanda $demanda)
    {
        $demanda->load([
            'setor:id,nome,sigla',
            'responsavel:id,name,photo',
            'solicitante:id,nome,apelido,telefone,endereco,cpf',
            'checklists:id,demanda_id,item,feito,created_at,updated_at',
            'arquivos:id,demanda_id,path,nome_original,created_at,user_id',
            'arquivos.user:id,name',
        ]);

        return view('demanda.os', compact('demanda'));
    }

    public function destroyArquivo(DemandaArquivo $arquivo)
    {
        DB::transaction(function () use ($arquivo) {
            if ($arquivo->path && Storage::disk('public')->exists($arquivo->path)) {
                Storage::disk('public')->delete($arquivo->path);
            }
            $arquivo->delete();
        });

        return back()->with('success', 'Arquivo removido.');
    }

public function destroy(Demanda $demanda)
{
    $user = auth()->user();

    // Apenas administradores podem excluir
    if (!$user || $user->VTipoUser !== 'A') {
        return back()->with('error', 'Apenas administradores podem excluir demandas.');
    }

    // Coleta caminhos dos arquivos
    $paths = $demanda->arquivos()->pluck('path')->all();

    // Transação para garantir integridade
    DB::transaction(function () use ($demanda, $user) {
        $this->logHistorico(
            $demanda,
            'excluiu',
            "Usuário {$this->userRef($user)} excluiu a demanda."
        );
        $demanda->delete();
    });

    // Remove os arquivos associados
    if (!empty($paths)) {
        foreach (array_chunk($paths, 100) as $lote) {
            try {
                Storage::disk('public')->delete($lote);
            } catch (\Throwable $e) {
                // Ignora erro de exclusão física, mas não interrompe fluxo
            }
        }
    }

    return back()->with('success', 'Demanda excluída com sucesso.');
}



public function calendar(Request $request)
{
    // View simples; os eventos vêm por AJAX em calendarEvents()
    return view('calendar.index');
}

public function mapa()
{
    abort_if(auth()->user()?->VTipoUser === 'C', 403, 'Mapa restrito a servidores e administradores.');

    $demandas = Demanda::query()
        ->with('setor:id,nome')
        ->whereNotNull('latitude')
        ->whereNotNull('longitude')
        ->get(['id','titulo','protocolo','status','endereco','latitude','longitude','setor_id'])
        ->map(fn (Demanda $demanda) => [
            'id' => $demanda->id,
            'titulo' => $demanda->titulo,
            'protocolo' => $demanda->protocolo,
            'status' => $demanda->status,
            'endereco' => $demanda->endereco,
            'latitude' => $demanda->latitude,
            'longitude' => $demanda->longitude,
            'setor' => $demanda->setor?->nome,
            'url' => route('demanda.show', $demanda),
        ]);

    $pendentes = Demanda::whereNotNull('endereco')
        ->where('endereco', '!=', '')
        ->whereNull('latitude')
        ->whereNull('geocode_status')
        ->count();

    return view('demanda.mapa', [
        'demandas' => $demandas,
        'pendentes' => $pendentes,
        'status' => $demandas->pluck('status')->filter()->unique()->sort()->values(),
        'setores' => $demandas->pluck('setor')->filter()->unique()->sort()->values(),
        'googleConfigurado' => filled(config('services.google_maps.key')),
    ]);
}

public function geocodificar(Demanda $demanda)
{
    abort_unless(auth()->user()?->isAdmin() || auth()->user()?->isMaster(), 403);

    if (!$this->geocodificarDemanda($demanda)) {
        return back()->with('error', 'Não foi possível localizar o endereço dessa demanda.');
    }

    return back()->with('success', 'Endereço localizado com sucesso.');
}

public function localizarEndereco(Request $request)
{
    $data = $request->validate([
        'endereco' => ['nullable', 'string', 'max:255', 'required_without_all:latitude,longitude'],
        'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
        'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
    ]);

    $apiKey = config('services.google_maps.key');
    if (!$apiKey) {
        return response()->json(['message' => 'Google Maps não configurado.'], 503);
    }

    $params = ['key' => $apiKey, 'region' => 'br', 'language' => 'pt-BR'];
    if (isset($data['latitude'], $data['longitude'])) {
        $params['latlng'] = $data['latitude'].','.$data['longitude'];
    } else {
        $params['address'] = collect([$data['endereco'], session('cliente_nome'), 'Ceará', 'Brasil'])
            ->filter()->unique()->implode(', ');
    }

    try {
        $response = Http::timeout(20)->get('https://maps.googleapis.com/maps/api/geocode/json', $params);
        $result = $response->successful() && $response->json('status') === 'OK'
            ? $response->json('results.0')
            : null;
        $location = $result['geometry']['location'] ?? null;

        if (!isset($location['lat'], $location['lng'])) {
            return response()->json(['message' => 'Localização não encontrada.'], 404);
        }

        return response()->json([
            'endereco' => $result['formatted_address'] ?? ($data['endereco'] ?? null),
            'latitude' => (float) $location['lat'],
            'longitude' => (float) $location['lng'],
        ]);
    } catch (\Throwable $e) {
        report($e);
        return response()->json(['message' => 'Falha ao consultar o serviço de mapas.'], 502);
    }
}

public function sugerirEnderecos(Request $request)
{
    $data = $request->validate(['busca' => ['required', 'string', 'min:3', 'max:180']]);
    $apiKey = config('services.google_maps.key');
    if (!$apiKey) {
        return response()->json(['message' => 'Google Maps não configurado.'], 503);
    }

    try {
        $response = Http::timeout(15)->get('https://maps.googleapis.com/maps/api/place/autocomplete/json', [
            'input' => $data['busca'],
            'key' => $apiKey,
            'language' => 'pt-BR',
            'components' => 'country:br',
            'types' => 'geocode',
        ]);

        if (!$response->successful() || !in_array($response->json('status'), ['OK', 'ZERO_RESULTS'], true)) {
            return response()->json([
                'message' => 'Não foi possível consultar as sugestões.',
                'status' => $response->json('status'),
            ], 502);
        }

        return response()->json([
            'sugestoes' => collect($response->json('predictions', []))->take(8)->map(fn ($item) => [
                'place_id' => $item['place_id'],
                'descricao' => $item['description'],
            ])->values(),
        ]);
    } catch (\Throwable $e) {
        report($e);
        return response()->json(['message' => 'Falha ao consultar sugestões de endereço.'], 502);
    }
}

public function detalharLocal(Request $request)
{
    $data = $request->validate(['place_id' => ['required', 'string', 'max:255']]);
    $apiKey = config('services.google_maps.key');
    if (!$apiKey) {
        return response()->json(['message' => 'Google Maps não configurado.'], 503);
    }

    try {
        $response = Http::timeout(15)->get('https://maps.googleapis.com/maps/api/place/details/json', [
            'place_id' => $data['place_id'],
            'fields' => 'formatted_address,geometry',
            'key' => $apiKey,
            'language' => 'pt-BR',
        ]);
        $result = $response->successful() && $response->json('status') === 'OK'
            ? $response->json('result')
            : null;
        $location = $result['geometry']['location'] ?? null;

        if (!isset($location['lat'], $location['lng'])) {
            return response()->json(['message' => 'A opção selecionada não possui coordenadas.'], 404);
        }

        return response()->json([
            'endereco' => $result['formatted_address'] ?? null,
            'latitude' => (float) $location['lat'],
            'longitude' => (float) $location['lng'],
        ]);
    } catch (\Throwable $e) {
        report($e);
        return response()->json(['message' => 'Falha ao carregar a localização selecionada.'], 502);
    }
}

public function geocodificarPendentes()
{
    abort_unless(auth()->user()?->isAdmin() || auth()->user()?->isMaster(), 403);

    if (!config('services.google_maps.key')) {
        return back()->with('error', 'Configure GOOGLE_MAPS_KEY antes de localizar os endereços.');
    }

    $demandas = Demanda::whereNotNull('endereco')
        ->where('endereco', '!=', '')
        ->whereNull('latitude')
        ->whereNull('geocode_status')
        ->orderBy('id')
        ->limit(10)
        ->get();

    $localizadas = 0;
    foreach ($demandas as $demanda) {
        $localizadas += $this->geocodificarDemanda($demanda) ? 1 : 0;
    }

    return back()->with('success', "{$localizadas} de {$demandas->count()} endereço(s) localizado(s).");
}

private function geocodificarDemanda(Demanda $demanda): bool
{
    $apiKey = config('services.google_maps.key');
    if (!$apiKey || blank($demanda->endereco)) {
        return false;
    }

    $endereco = collect([$demanda->endereco, session('cliente_nome'), 'Ceará', 'Brasil'])
        ->filter()
        ->unique()
        ->implode(', ');

    try {
        $response = Http::timeout(20)->get('https://maps.googleapis.com/maps/api/geocode/json', [
            'address' => $endereco,
            'key' => $apiKey,
            'region' => 'br',
            'language' => 'pt-BR',
        ]);

        $location = $response->successful() && $response->json('status') === 'OK'
            ? $response->json('results.0.geometry.location')
            : null;

        if (!isset($location['lat'], $location['lng'])) {
            $demanda->update(['geocode_status' => 'nao_encontrado', 'geocoded_at' => now()]);
            return false;
        }

        $demanda->update([
            'latitude' => $location['lat'],
            'longitude' => $location['lng'],
            'geocode_status' => 'localizado',
            'geocoded_at' => now(),
        ]);
        return true;
    } catch (\Throwable $e) {
        report($e);
        return false;
    }
}

public function calendarEvents(Request $request)
{
    $user = auth()->user();
    if (!$user) {
        return Response::json([]);
    }

    $mine = $request->boolean('mine', false);

    $query = Demanda::query()
        ->with(['responsavel:id,name', 'setor.secretaria:id,nome']);

    if ($mine) {
        // Somente as minhas (onde EU sou o responsável)
        $query->where('responsavel_id', $user->id);
    } else {
        // Todas as demandas (sem filtro de usuário)
        // (Se quiser excluir concluídas do calendário, descomente a linha abaixo)
        // $query->where('status', '!=', 'concluido');
    }

    $demandas = $query->get([
        'id','titulo','data_inicio','data_fim','status',
        'responsavel_id','setor_id','protocolo'
    ]);

    $eventos = $demandas->map(function ($d) {
        $ini = $d->data_inicio ? \Carbon\Carbon::parse($d->data_inicio)->toDateString() : null;

        // FullCalendar considera 'end' exclusivo: se quiser mostrar o último dia pintado, soma 1
        $fim = $d->data_fim
            ? \Carbon\Carbon::parse($d->data_fim)->addDay()->toDateString()
            : $ini;

        return [
            'id'    => $d->id,
            'title' => $d->titulo ?: 'Demanda ' . ($d->protocolo ?? $d->id),
            'start' => $ini,
            'end'   => $fim,
            'url'   => route('demanda.show', $d->id),
            'allDay'=> true,
            'color' => match($d->status) {
                'pendente'    => '#ffc107', // amarelo
                'iniciada'    => '#0dcaf0', // azul claro
                'encaminhado' => '#17a2b8', // ciano
                'standby'     => '#6c757d', // cinza
                'concluido'   => '#198754', // verde
                default       => '#0d6efd'  // azul
            },
            'extendedProps' => [
                'status'      => ucfirst($d->status ?? '—'),
                'responsavel' => optional($d->responsavel)->name,
                'setor'       => optional($d->setor)->nome,
                'secretaria'  => optional($d->setor?->secretaria)->nome,
                'inicio'      => $d->data_inicio,
                'fim'         => $d->data_fim,
                'protocolo'   => $d->protocolo,
            ],
        ];
    });

    return Response::json($eventos);
}
}
