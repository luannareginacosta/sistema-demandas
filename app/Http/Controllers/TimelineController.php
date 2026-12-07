<?php

namespace App\Http\Controllers;

use App\Models\Municipio;
use App\Models\Timeline;
use App\Models\User;
use Illuminate\Http\Request;

class TimelineController extends Controller
{
    public function index(Request $request)
    {
        $fTipo      = $request->input('f_tipo');
        $fVinculoId = $request->input('f_vinculo_id');
        $fUsuarioId = $request->input('f_usuario_id');
        $fAcao      = $request->input('f_acao');
        $fDataIni   = $request->input('f_data_ini');
        $fDataFim   = $request->input('f_data_fim');
        $q          = trim((string)$request->input('q', ''));

        $query = Timeline::with('usuario')
            ->when($fTipo, fn($q2, $tipo) => $q2->where('vinculo_tipo', $tipo))
            ->when($fVinculoId, fn($q2, $id) => $q2->where('vinculo_id', $id))
            ->when($fUsuarioId, fn($q2, $uid) => $q2->where('usuario_id', $uid))
            ->when($fAcao, fn($q2, $acao) => $q2->where('acao', $acao))
            ->when($fDataIni, fn($q2, $d) => $q2->whereDate('created_at', '>=', $d))
            ->when($fDataFim, fn($q2, $d) => $q2->whereDate('created_at', '<=', $d))
            ->when($q, fn($q2, $texto) => $q2->where('descricao', 'like', "%{$texto}%"));

        $timeline = $query
            ->orderByDesc('created_at')
            ->paginate(50)
            ->withQueryString();

        // selects para filtro
        $tipos    = Timeline::select('vinculo_tipo')->distinct()->orderBy('vinculo_tipo')->pluck('vinculo_tipo');
        $acoes    = Timeline::select('acao')->distinct()->orderBy('acao')->pluck('acao');
        $usuarios = User::orderBy('name')->get();

        return view('timeline.index', [
            'timeline'  => $timeline,
            'tipos'     => $tipos,
            'acoes'     => $acoes,
            'usuarios'  => $usuarios,
            'fTipo'     => $fTipo,
            'fVinculoId'=> $fVinculoId,
            'fUsuarioId'=> $fUsuarioId,
            'fAcao'     => $fAcao,
            'fDataIni'  => $fDataIni,
            'fDataFim'  => $fDataFim,
            'q'         => $q,
        ]);
    }

    public function relatorio(Request $request)
    {
        // Filtros recebidos
        $fTipo      = $request->input('f_tipo');
        $fVinculoId = $request->input('f_vinculo_id');
        $fUsuarioId = $request->input('f_usuario_id');
        $fAcao      = $request->input('f_acao');
        $fDataIni   = $request->input('f_data_ini');
        $fDataFim   = $request->input('f_data_fim');
        $q          = $request->input('q');

        // Query base
        $query = Timeline::with('usuario')
            ->orderBy('created_at', 'desc');

        // Aplicar filtros
        if ($fTipo) {
            $query->where('vinculo_tipo', $fTipo);
        }

        if ($fVinculoId) {
            $query->where('vinculo_id', $fVinculoId);
        }

        if ($fUsuarioId) {
            $query->where('usuario_id', $fUsuarioId);
        }

        if ($fAcao) {
            $query->where('acao', $fAcao);
        }

        if ($fDataIni) {
            $query->whereDate('created_at', '>=', $fDataIni);
        }

        if ($fDataFim) {
            $query->whereDate('created_at', '<=', $fDataFim);
        }

        if ($q) {
            $query->where('descricao', 'like', "%{$q}%");
        }

        // Resultado final SEM paginação (relatório exige lista completa)
        $timeline = $query->get();

        // Carrega dados do município para cabeçalho
        $municipio = Municipio::first();

        return view('timeline.relatorios.geral', compact(
            'timeline',
            'municipio',
            'fTipo', 'fVinculoId', 'fUsuarioId', 'fAcao', 'fDataIni', 'fDataFim', 'q'
        ));
    }

}
