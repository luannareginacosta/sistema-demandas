<?php

namespace App\Http\Controllers;

use App\Models\Demanda;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $user      = auth()->user();
        $isCitizen = ($user?->VTipoUser === 'C');

        $hoje    = now();
        $ini12m  = $hoje->copy()->startOfMonth()->subMonths(11);
        $fim12m  = $hoje->copy()->endOfMonth();
        $ini30d  = $hoje->copy()->startOfDay()->subDays(29);
        $fim30d  = $hoje->copy()->endOfDay();
        $ini3y   = $hoje->copy()->startOfYear()->subYears(2);
        $fim3y   = $hoje->copy()->endOfYear();

        // Status considerados "em aberto"
        $abertos = ['pendente','standby','encaminhado','iniciada'];

        // ====== ESCOPO BASE (se cidadão, filtra por user_id dele)
        $base = Demanda::query()
            ->when($isCitizen, fn($q) => $q->where('user_id', $user->id));

        // --- Totais por status (snapshot atual)
        $totaisPorStatus = (clone $base)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total','status')
            ->toArray();

        // --- KPIs base
        $totalAbertas = (clone $base)->whereIn('status', $abertos)->count();
        $totalPendentes = (clone $base)->where('status', 'pendente')->count();

        // Responsáveis com demanda aberta (para cidadão isso perde sentido,
        // mas deixamos calculado normalmente no escopo)
        $operadoresAtivos = (clone $base)->whereIn('status', $abertos)
            ->whereNotNull('responsavel_id')
            ->distinct('responsavel_id')
            ->count('responsavel_id');

        // Helper: COALESCE(data_fim, updated_at)
        $coalesceFim = DB::raw("DATE(COALESCE(data_fim, updated_at))");

        $concl12m = (clone $base)->where('status','concluido')
            ->whereBetween($coalesceFim, [$ini12m->toDateString(), $fim12m->toDateString()])
            ->count();

        $concl30d = (clone $base)->where('status','concluido')
            ->whereBetween($coalesceFim, [$ini30d->toDateString(), $fim30d->toDateString()])
            ->count();

        $concl3y = (clone $base)->where('status','concluido')
            ->whereBetween($coalesceFim, [$ini3y->toDateString(), $fim3y->toDateString()])
            ->count();

        // Médias
        $mediaMes = $concl12m / 12;
        $mediaDia = $concl30d / 30;
        $mediaAno = $concl3y / 3;

        // Série: Demandas criadas por mês (últimos 12 meses)
        $rawCriadas = (clone $base)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as total")
            ->where('created_at', '>=', $ini12m->copy()->startOfMonth())
            ->groupBy('ym')
            ->orderBy('ym')
            ->pluck('total','ym');

        $labelsMes = [];
        $valoresMes = [];
        $cursor = $ini12m->copy();
        for ($i=0; $i<12; $i++) {
            $ym = $cursor->format('Y-m');
            $labelsMes[]  = $cursor->isoFormat('MMM/YYYY');
            $valoresMes[] = (int)($rawCriadas[$ym] ?? 0);
            $cursor->addMonth();
        }

        // Pendentes há mais tempo (para a tabela da tela inicial)
        $pendentesAntigas = $isCitizen ? collect() : (clone $base)
            ->where('status', 'pendente')
            ->with(['solicitante:id,nome', 'secretaria:id,nome,sigla', 'setor:id,nome,secretaria_id', 'setor.secretaria:id,nome,sigla'])
            ->orderByRaw('COALESCE(data_inicio, created_at) asc')
            ->limit(5)
            ->get(['id', 'protocolo', 'titulo', 'solicitante_id', 'secretaria_id', 'setor_id', 'data_inicio', 'created_at']);

        $dashboard = [
            'pendentesAntigas' => $pendentesAntigas,
            'kpi' => [
                'totais'         => $totaisPorStatus,
                'abertasTotal'   => $totalAbertas,
                'pendentesTotal' => $totalPendentes,
                'operadores'     => $operadoresAtivos,
                'medias'         => [
                    'mes' => $mediaMes,
                    'dia' => $mediaDia,
                    'ano' => $mediaAno,
                ],
            ],
            'series' => [
                'meses12' => [
                    'labels'  => $labelsMes,
                    'criadas' => $valoresMes,
                ],
            ],
            // Flag para a view mudar os textos
            'isCitizen' => $isCitizen,
        ];

        return view('home', compact('dashboard'));
    }
}
