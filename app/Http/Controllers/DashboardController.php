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

    /** Página principal do dashboard (indicadores do período). */
    public function index(Request $request)
    {
        $db  = $this->conn();
        $ini = $this->dataValida($request->input('ini'));
        $fim = $this->dataValida($request->input('fim'));

        $aberto = "d.status IN ('pendente','standby','encaminhado','iniciada')";
        $tempo  = "CASE WHEN d.status='concluido' AND d.data_inicio IS NOT NULL AND d.data_fim IS NOT NULL
                        THEN DATEDIFF(d.data_fim, d.data_inicio) + 1 END";

        // ===== Totais por status =====
        $row = $this->applyPeriodFilter(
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
            $ini, $fim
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
        $rawMes = $this->applyPeriodFilter(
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
            $ini, $fim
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
        $secretarias = $this->applyPeriodFilter(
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
            $ini, $fim
        )->get();

        // ===== Por setor =====
        $setores = $this->applyPeriodFilter(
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
            $ini, $fim
        )->get();

        // ===== Responsáveis =====
        $responsaveis = $this->applyPeriodFilter(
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
            $ini, $fim
        )->get();

        return view('dashboard.index', [
            'filtros'      => ['ini' => $ini, 'fim' => $fim],
            'cards'        => $cards,
            'meses'        => $meses,
            'secretarias'  => $secretarias,
            'setores'      => $setores,
            'responsaveis' => $responsaveis,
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
