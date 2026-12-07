<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FaturaAgrupadaController extends Controller
{
    public function index()
    {
        $clienteId = session('cliente_id');

        // Buscando os agrupamentos e calculando a soma real entrando na tabela de faturas
        $agrupamentos = DB::table('faturas_agrupadas')
            ->select('faturas_agrupadas.id', 'faturas_agrupadas.cliente_agrupador', 'faturas_agrupadas.mes_ano')
            ->selectSub(function ($query) use ($clienteId) {
                $query->from('faturas_energia')
                    ->whereColumn('faturas_energia.fatura_agrupada_id', 'faturas_agrupadas.id')
                    ->where('faturas_energia.cliente_id', $clienteId)
                    // REMOVIDO O FILTRO FIXO DE 'A' PARA CONTAR TODAS AS FATURAS REAIS DO LOTE
                    ->selectRaw('count(*)');
            }, 'faturas_count')
            ->selectSub(function ($query) use ($clienteId) {
                $query->from('faturas_energia')
                    ->whereColumn('faturas_energia.fatura_agrupada_id', 'faturas_agrupadas.id')
                    ->where('faturas_energia.cliente_id', $clienteId)
                    // SOMA REAL DO CAMPO total_pagar DAS FATURAS DESSE LOTE
                    ->selectRaw('coalesce(sum(total_pagar), 0)');
            }, 'faturas_sum_total_pagar')
            // Garante que só lista agrupamentos que possuam faturas associadas a este cliente
            ->whereExists(function ($query) use ($clienteId) {
                $query->from('faturas_energia')
                    ->whereColumn('faturas_energia.fatura_agrupada_id', 'faturas_agrupadas.id')
                    ->where('faturas_energia.cliente_id', $clienteId);
            })
            ->orderBy('faturas_agrupadas.mes_ano', 'desc')
            ->get();

        return view('faturas.agrupadas.index', compact('agrupamentos'));
    }
}
