<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /** Todos os municípios usam a conexão principal compartilhada. */
    protected function conn()
    {
        return DB::connection();
    }

    /** Aplica filtro de período (YYYY-MM-DD) em d.data_inicio. */
    protected function applyPeriodFilter($q, $ini, $fim)
    {
        $q->where('d.cliente_id', session('cliente_id'));
        if ($ini) $q->whereDate('d.data_inicio', '>=', $ini);
        if ($fim) $q->whereDate('d.data_inicio', '<=', $fim);
        return $q;
    }

    /** Página principal do dashboard (indicadores com filtros). */
    public function index(Request $request)
    {
        $f      = $this->filtros($request);
        $opcoes = $this->opcoesFiltros();

        return view('dashboard.index', $this->indicadores($f) + [
            'filtros'      => $f,
            'opcoes'       => $opcoes,
            'filtrosTexto' => $this->filtrosTexto($f, $opcoes),
        ]);
    }

    /** Calcula todos os indicadores e gráficos com os filtros dados. */
    protected function indicadores(array $f): array
    {
        $db  = $this->conn();
        $ini = $f['ini'];
        $fim = $f['fim'];

        $aberto = "d.status IN ('pendente','standby','encaminhado','iniciada')";
        $tempo  = "CASE WHEN d.status='concluido' AND d.data_inicio IS NOT NULL AND d.data_fim IS NOT NULL
                        THEN DATEDIFF(d.data_fim, d.data_inicio) + 1 END";

        // ===== Totais por status =====
        $row = $this->aplicarFiltros(
            $db->table('demandas as d')->selectRaw("
                COUNT(*) as total,
                SUM(d.status='pendente')    as pendentes,
                SUM(d.status='standby')     as standbys,
                SUM(d.status='encaminhado') as encaminhados,
                SUM(d.status='iniciada')    as iniciadas,
                SUM(d.status='concluido')   as concluidas,
                SUM($aberto)                as abertas,
                AVG($tempo)                 as tmedio
            "),
            $f
        )->first() ?? (object) [];

        $total = (int) ($row->total ?? 0);
        $cards = [
            'total'        => $total,
            'pendentes'    => (int) ($row->pendentes ?? 0),
            'standbys'     => (int) ($row->standbys ?? 0),
            'encaminhados' => (int) ($row->encaminhados ?? 0),
            'iniciadas'    => (int) ($row->iniciadas ?? 0),
            'concluidas'   => (int) ($row->concluidas ?? 0),
            'abertas'      => (int) ($row->abertas ?? 0),
            'pct_concl'    => $total ? round(($row->concluidas / $total) * 100, 1) : 0,
            'tmedio_dias'  => isset($row->tmedio) ? round($row->tmedio, 1) : null,
        ];

        // ===== Por mês (até 12 meses, terminando no fim do filtro ou neste mês) =====
        $fimSerie = ($fim ? Carbon::parse($fim) : now())->endOfMonth();
        $iniSerie = $fimSerie->copy()->startOfMonth()->subMonths(11);
        if ($ini && Carbon::parse($ini)->startOfMonth()->gt($iniSerie)) {
            $iniSerie = Carbon::parse($ini)->startOfMonth();
        }
        $rawMes = $this->aplicarFiltros(
            $db->table('demandas as d')
               ->selectRaw("
                    DATE_FORMAT(d.data_inicio, '%Y-%m') as ym,
                    COUNT(*) as total,
                    SUM(d.status='concluido') as concluido,
                    SUM(d.status IN ('encaminhado','iniciada')) as andamento,
                    SUM(d.status IN ('pendente','standby')) as pendente
               ")
               ->whereBetween('d.data_inicio', [$iniSerie->toDateString(), $fimSerie->toDateString()])
               ->groupBy('ym'),
            $f
        )->get()->keyBy('ym');

        $meses = [];
        for ($m = $iniSerie->copy(); $m->lte($fimSerie); $m->addMonth()) {
            $r = $rawMes[$m->format('Y-m')] ?? null;
            $meses[] = [
                'rotulo'    => $m->locale('pt_BR')->isoFormat('MMM'),
                'ano'       => $m->format('Y'),
                'total'     => (int) ($r->total ?? 0),
                'concluido' => (int) ($r->concluido ?? 0),
                'andamento' => (int) ($r->andamento ?? 0),
                'pendente'  => (int) ($r->pendente ?? 0),
            ];
        }

        // ===== Por secretaria (da demanda ou do setor dela) =====
        $secretarias = $this->aplicarFiltros(
            $db->table('demandas as d')
               ->leftJoin('setores as s', 's.id', '=', 'd.setor_id')
               ->leftJoin('secretarias as sec', function ($j) {
                   $j->on('sec.id', '=', DB::raw('COALESCE(d.secretaria_id, s.secretaria_id)'));
               })
               ->selectRaw("
                    COALESCE(sec.sigla, sec.nome, 'Sem secretaria') as nome,
                    COUNT(*) as total,
                    SUM(d.status='concluido') as concluidas,
                    SUM($aberto) as abertas
               ")
               ->groupBy('sec.id', 'sec.sigla', 'sec.nome')
               ->orderByDesc('total')
               ->limit(10),
            $f
        )->get();

        // ===== Por setor =====
        $setores = $this->aplicarFiltros(
            $db->table('demandas as d')
               ->leftJoin('setores as s', 's.id', '=', 'd.setor_id')
               ->selectRaw("
                    COALESCE(s.nome, 'Sem setor') as nome,
                    COUNT(*) as total,
                    SUM(d.status='concluido') as concluidas,
                    SUM($aberto) as abertas
               ")
               ->groupBy('s.id', 's.nome')
               ->orderByDesc('total')
               ->limit(10),
            $f
        )->get();

        // ===== Responsáveis =====
        $responsaveis = $this->aplicarFiltros(
            $db->table('demandas as d')
               ->leftJoin('users as u', 'u.id', '=', 'd.responsavel_id')
               ->selectRaw("
                    COALESCE(u.name, 'Sem responsável') as nome,
                    (u.id IS NULL) as sem,
                    COUNT(*) as total,
                    SUM($aberto) as abertas,
                    SUM(d.status='concluido') as concluidas,
                    AVG($tempo) as tmedio
               ")
               ->groupBy('u.id', 'u.name')
               ->orderByDesc('total')
               ->limit(12),
            $f
        )->get();

        return [
            'cards'        => $cards,
            'meses'        => $meses,
            'secretarias'  => $secretarias,
            'setores'      => $setores,
            'responsaveis' => $responsaveis,
        ];
    }

    /** Situações aceitas no filtro (chave => status no banco). */
    public const SITUACOES = [
        'aberto'      => ['pendente', 'standby', 'encaminhado', 'iniciada'],
        'pendente'    => ['pendente'],
        'standby'     => ['standby'],
        'encaminhado' => ['encaminhado'],
        'iniciada'    => ['iniciada'],
        'concluido'   => ['concluido'],
    ];

    /** Lê os filtros da tela (só valores válidos). */
    protected function filtros(Request $request): array
    {
        $id = fn($k) => ctype_digit((string) $request->input($k)) ? (int) $request->input($k) : null;
        $sit = $request->input('situacao');
        return [
            'ini'            => $this->dataValida($request->input('ini')),
            'fim'            => $this->dataValida($request->input('fim')),
            'situacao'       => array_key_exists((string) $sit, self::SITUACOES) ? $sit : null,
            'secretaria_id'  => $id('secretaria_id'),
            'setor_id'       => $id('setor_id'),
            'responsavel_id' => $id('responsavel_id'),   // 0 = sem responsável
            'categoria_id'   => $id('categoria_id'),
        ];
    }

    /** Aplica todos os filtros da tela na consulta (tabela demandas com apelido d). */
    protected function aplicarFiltros($q, array $f)
    {
        $this->applyPeriodFilter($q, $f['ini'], $f['fim']);
        if ($f['situacao']) $q->whereIn('d.status', self::SITUACOES[$f['situacao']]);
        if ($f['secretaria_id']) {
            $sec = $f['secretaria_id'];
            $q->where(function ($w) use ($sec) {
                $w->where('d.secretaria_id', $sec)
                  ->orWhere(function ($w2) use ($sec) {
                      $w2->whereNull('d.secretaria_id')
                         ->whereIn('d.setor_id', function ($s) use ($sec) {
                             $s->select('id')->from('setores')->where('secretaria_id', $sec);
                         });
                  });
            });
        }
        if ($f['setor_id'])     $q->where('d.setor_id', $f['setor_id']);
        if ($f['categoria_id']) $q->where('d.categoria_id', $f['categoria_id']);
        if ($f['responsavel_id'] !== null) {
            $f['responsavel_id'] === 0 ? $q->whereNull('d.responsavel_id') : $q->where('d.responsavel_id', $f['responsavel_id']);
        }
        return $q;
    }

    /** Listas para os campos de filtro. */
    protected function opcoesFiltros(): array
    {
        $db = $this->conn();
        $cli = session('cliente_id');
        return [
            'secretarias'  => $db->table('secretarias')->when($cli, fn($q) => $q->where('cliente_id', $cli))->orderBy('nome')->get(['id', 'nome', 'sigla']),
            'setores'      => $db->table('setores')->when($cli, fn($q) => $q->where('cliente_id', $cli))->orderBy('nome')->get(['id', 'nome']),
            'categorias'   => $db->table('categorias')->when($cli, fn($q) => $q->where('cliente_id', $cli))->orderBy('descricao')->get(['id', 'descricao']),
            'responsaveis' => $db->table('users')->whereIn('id', function ($s) use ($cli) {
                                  $s->select('responsavel_id')->from('demandas')->whereNotNull('responsavel_id')
                                    ->when($cli, fn($q) => $q->where('cliente_id', $cli));
                              })->orderBy('name')->get(['id', 'name']),
        ];
    }

    /** Textos dos filtros usados (para a tela e o relatório). */
    protected function filtrosTexto(array $f, array $opcoes): array
    {
        $nomes = ['aberto' => 'Em aberto', 'pendente' => 'Pendentes', 'standby' => 'Em espera',
                  'encaminhado' => 'Encaminhadas', 'iniciada' => 'Iniciadas', 'concluido' => 'Concluídas'];
        $acha = fn($lista, $id, $campo) => optional(collect($lista)->firstWhere('id', $id))->{$campo};
        $periodo = ($f['ini'] || $f['fim'])
            ? ($f['ini'] ? Carbon::parse($f['ini'])->format('d/m/Y') : 'início') . ' a ' . ($f['fim'] ? Carbon::parse($f['fim'])->format('d/m/Y') : 'hoje')
            : 'Todo o período';
        $sec = $f['secretaria_id'] ? collect($opcoes['secretarias'])->firstWhere('id', $f['secretaria_id']) : null;
        return [
            'Período'     => $periodo,
            'Situação'    => $f['situacao'] ? $nomes[$f['situacao']] : 'Todas',
            'Secretaria'  => $sec ? ($sec->sigla ? $sec->sigla . ' · ' . $sec->nome : $sec->nome) : 'Todas',
            'Setor'       => $f['setor_id'] ? ($acha($opcoes['setores'], $f['setor_id'], 'nome') ?? '—') : 'Todos',
            'Responsável' => $f['responsavel_id'] === null ? 'Todos'
                             : ($f['responsavel_id'] === 0 ? 'Sem responsável' : ($acha($opcoes['responsaveis'], $f['responsavel_id'], 'name') ?? '—')),
            'Categoria'   => $f['categoria_id'] ? ($acha($opcoes['categorias'], $f['categoria_id'], 'descricao') ?? '—') : 'Todas',
        ];
    }

    /** Relatório para imprimir / salvar PDF, com os filtros da tela. */
    public function relatorio(Request $request)
    {
        $db     = $this->conn();
        $f      = $this->filtros($request);
        $opcoes = $this->opcoesFiltros();
        $limite = 5000;

        $base = fn() => $this->aplicarFiltros(
            $db->table('demandas as d')
               ->leftJoin('setores as s', 's.id', '=', 'd.setor_id')
               ->leftJoin('secretarias as sec', function ($j) {
                   $j->on('sec.id', '=', DB::raw('COALESCE(d.secretaria_id, s.secretaria_id)'));
               }),
            $f
        );

        $tot = $base()->selectRaw("
                COUNT(*) as total,
                SUM(d.status IN ('pendente','standby','encaminhado','iniciada')) as abertas,
                SUM(d.status='pendente') as pendentes,
                SUM(d.status='concluido') as concluidas,
                AVG(CASE WHEN d.status='concluido' AND d.data_inicio IS NOT NULL AND d.data_fim IS NOT NULL
                         THEN DATEDIFF(d.data_fim, d.data_inicio) + 1 END) as tmedio
            ")->first();
        $total = (int) ($tot->total ?? 0);

        $linhas = $base()
            ->leftJoin('solicitantes as so', 'so.id', '=', 'd.solicitante_id')
            ->leftJoin('users as u', 'u.id', '=', 'd.responsavel_id')
            ->leftJoin('categorias as c', 'c.id', '=', 'd.categoria_id')
            ->selectRaw("
                d.id, d.protocolo, d.titulo, d.status, d.data_inicio, d.data_fim, d.created_at,
                COALESCE(sec.nome, 'Sem secretaria') as secretaria, sec.sigla as secretaria_sigla,
                s.nome as setor, so.nome as solicitante, u.name as responsavel, c.descricao as categoria
            ")
            ->orderByRaw("sec.nome IS NULL, sec.nome, COALESCE(d.data_inicio, d.created_at)")
            ->limit($limite)
            ->get();

        return view('dashboard.relatorio', $this->indicadores($f) + [
            'titulo'   => 'Relatório de demandas',
            'filtros'  => $this->filtrosTexto($f, $opcoes),
            'resumo'   => [
                'Total de demandas' => number_format($total, 0, ',', '.'),
                'Em aberto'         => number_format((int) $tot->abertas, 0, ',', '.'),
                'Pendentes'         => number_format((int) $tot->pendentes, 0, ',', '.'),
                'Concluídas'        => number_format((int) $tot->concluidas, 0, ',', '.'),
                '% concluídas'      => number_format($total ? $tot->concluidas * 100 / $total : 0, 1, ',', '.') . '%',
                'Tempo médio'       => $tot->tmedio !== null ? number_format($tot->tmedio, 1, ',', '.') . ' dias' : '—',
            ],
            'linhas'   => $linhas,
            'total'    => $total,
            'limite'   => $limite,
        ]);
    }

    /** Aceita só datas AAAA-MM-DD válidas. */
    protected function dataValida($v)
    {
        if (!$v || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) return null;
        try { return Carbon::createFromFormat('Y-m-d', $v)->toDateString(); } catch (\Throwable $e) { return null; }
    }

    /** Endpoint JSON para os gráficos do dashboard. */
    public function data(Request $request)
    {
        $db  = $this->conn();
        $ini = $request->input('ini');
        $fim = $request->input('fim');

        // ===== Série mensal geral (com 4 status) =====
        $serieMes = $this->applyPeriodFilter(
            $db->table('demandas as d')
               ->selectRaw("
                    DATE_FORMAT(d.data_inicio, '%Y-%m-01') as ym,
                    COUNT(*) as total,
                    SUM(CASE WHEN d.status='concluido'   THEN 1 ELSE 0 END) as concluido,
                    SUM(CASE WHEN d.status='pendente'    THEN 1 ELSE 0 END) as pendente,
                    SUM(CASE WHEN d.status='standby'     THEN 1 ELSE 0 END) as standby,
                    SUM(CASE WHEN d.status='encaminhado' THEN 1 ELSE 0 END) as encaminhado
               ")
               ->whereNotNull('d.data_inicio')
               ->groupBy('ym')
               ->orderBy('ym','asc'),
            $ini, $fim
        )->get();

        // ===== Distribuição global de status (4 status) =====
        $status = $this->applyPeriodFilter(
            $db->table('demandas as d')
               ->selectRaw("
                    SUM(CASE WHEN d.status='pendente'    THEN 1 ELSE 0 END) as pendente,
                    SUM(CASE WHEN d.status='encaminhado' THEN 1 ELSE 0 END) as encaminhado,
                    SUM(CASE WHEN d.status='standby'     THEN 1 ELSE 0 END) as standby,
                    SUM(CASE WHEN d.status='concluido'   THEN 1 ELSE 0 END) as concluido
               "),
            $ini, $fim
        )->first() ?? (object)['pendente'=>0,'encaminhado'=>0,'standby'=>0,'concluido'=>0];

        // ===== Série mensal por SETOR =====
        $setoresMes = $this->applyPeriodFilter(
            $db->table('demandas as d')
               ->leftJoin('setores as s','s.id','=','d.setor_id')
               ->selectRaw("
                    DATE_FORMAT(d.data_inicio, '%Y-%m-01') as ym,
                    COALESCE(s.nome,'Sem setor') as setor,
                    COUNT(*) as total
               ")
               ->whereNotNull('d.data_inicio')
               ->groupBy('ym','setor')
               ->orderBy('ym','asc')
               ->orderBy('setor','asc'),
            $ini, $fim
        )->get();

        return response()->json([
            'serie_mes'   => $serieMes,
            'status'      => $status,
            'setores_mes' => $setoresMes,
        ]);
    }
}
