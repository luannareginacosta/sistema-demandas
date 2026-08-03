<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /** Usa conexão dinâmica se existir; senão, a default. */
    protected function conn()
    {
        try {
            DB::connection('municipio_dinamico')->getPdo();
            return DB::connection('municipio_dinamico');
        } catch (\Throwable $e) {
            return DB::connection();
        }
    }

    /** Aplica filtro de período (YYYY-MM-DD) em d.data_inicio. */
    protected function applyPeriodFilter($q, $ini, $fim)
    {
        if ($ini) $q->whereDate('d.data_inicio', '>=', $ini);
        if ($fim) $q->whereDate('d.data_inicio', '<=', $fim);
        return $q;
    }

    /** Página principal do dashboard (cards, tabelas). */
    public function index(Request $request)
    {
        $db  = $this->conn();
        $ini = $request->input('ini');
        $fim = $request->input('fim');

        // ===== Cards (contagens por status) =====
        $row = $this->applyPeriodFilter(
            $db->table('demandas as d')
               ->selectRaw("
                    COUNT(*) as total,
                    SUM(CASE WHEN d.status='concluido'   THEN 1 ELSE 0 END) as concluidas,
                    SUM(CASE WHEN d.status='pendente'    THEN 1 ELSE 0 END) as pendentes,
                    SUM(CASE WHEN d.status='encaminhado' THEN 1 ELSE 0 END) as encaminhados,
                    SUM(CASE WHEN d.status='standby'     THEN 1 ELSE 0 END) as standbys,
                    SUM(CASE WHEN d.status IN ('pendente','encaminhado','standby') THEN 1 ELSE 0 END) as abertas,
                    AVG(CASE
                        WHEN d.status='concluido' AND d.data_inicio IS NOT NULL AND d.data_fim IS NOT NULL
                        THEN DATEDIFF(d.data_fim, d.data_inicio) + 1
                    END) as tmedio
               "),
            $ini, $fim
        )->first() ?? (object)[];

        // Ticket médio percentual = concluidas / total * 100
        $ticketPercent = ($row->total ?? 0) > 0
            ? round(((int)$row->concluidas / (int)$row->total) * 100, 2)
            : 0;

        // Exporta chaves em singular e plural (retrocompatibilidade)
        $cards = [
            'total'         => (int)($row->total        ?? 0),

            'pendentes'     => (int)($row->pendentes    ?? 0),
            'pendente'      => (int)($row->pendentes    ?? 0),

            'encaminhados'  => (int)($row->encaminhados ?? 0),
            'encaminhado'   => (int)($row->encaminhados ?? 0),

            'standbys'      => (int)($row->standbys     ?? 0),
            'standby'       => (int)($row->standbys     ?? 0),

            'concluidas'    => (int)($row->concluidas   ?? 0),
            'concluido'     => (int)($row->concluidas   ?? 0),

            'abertas'       => (int)($row->abertas      ?? 0),

            'ticket_medio'  => $ticketPercent,
            'tmedio_dias'   => isset($row->tmedio) && $row->tmedio !== null ? round($row->tmedio, 2) : null,
        ];

        // ===== Série mensal (últimos 12 meses do período) =====
        $demandasMes = $this->applyPeriodFilter(
            $db->table('demandas as d')
               ->selectRaw("
                    DATE_FORMAT(d.data_inicio, '%Y-%m') as mes,
                    COUNT(*) as total
               ")
               ->whereNotNull('d.data_inicio')
               ->groupBy('mes')
               ->orderBy('mes', 'asc')
               ->limit(12),
            $ini, $fim
        )->get();

        // ===== Agents (exemplo) =====
        $agents = $this->applyPeriodFilter(
            $db->table('demandas as d')
               ->leftJoin('users as u', 'u.id', '=', 'd.responsavel_id')
               ->selectRaw("
                    COALESCE(u.id,0) as id,
                    COALESCE(u.name,'Sem responsável') as nome,
                    COUNT(*) as total,
                    SUM(CASE WHEN d.status='pendente'  THEN 1 ELSE 0 END) as open_tickets,
                    SUM(CASE WHEN d.status='concluido' THEN 1 ELSE 0 END) as resolved,
                    AVG(CASE
                        WHEN d.status='concluido' AND d.data_inicio IS NOT NULL AND d.data_fim IS NOT NULL
                        THEN DATEDIFF(d.data_fim, d.data_inicio) + 1
                    END) as avg_resolution
               ")
               ->groupBy('u.id','u.name')
               ->orderByDesc('resolved')
               ->limit(50),
            $ini, $fim
        )->get()->map(function($r){
            $r->avg_resolution = $r->avg_resolution ? round($r->avg_resolution, 2) : null;
            return $r;
        });

        // ===== Ranking por Setor =====
        $setores = $this->applyPeriodFilter(
            $db->table('demandas as d')
               ->leftJoin('setores as s','s.id','=','d.setor_id')
               ->selectRaw("
                    COALESCE(s.id,0) as id,
                    COALESCE(s.nome,'Sem setor') as setor,
                    COUNT(*) as total,
                    SUM(CASE WHEN d.status='concluido' THEN 1 ELSE 0 END) as concluidas
               ")
               ->groupBy('s.id','s.nome')
               ->orderByDesc('total')
               ->limit(10),
            $ini, $fim
        )->get();

        return view('dashboard.index', [
            'filtros'          => ['ini' => $ini, 'fim' => $fim],
            'cards'            => $cards,
            'demandasMes'      => $demandasMes,
            'agents'           => $agents,
            'setores'          => $setores,
        ]);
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
