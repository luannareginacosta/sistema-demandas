<?php

namespace App\Http\Controllers;

use App\Models\Endereco;

class MapaObrasController extends Controller
{
    public function index()
    {
        $enderecos = Endereco::with(['obra'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get()
            ->map(function ($endereco) {
                // Buscamos a primeira imagem da obra (Capa)
                // Ajuste o nome da Model se for diferente de ArquivoProjeto
                $capa = \App\Models\ArquivoProjeto::where('vinculo_id', $endereco->obra_id)
                    ->where('tag', 'Obra')
                    // Se você tiver uma coluna para identificar a capa, use aqui,
                    // senão ele pega a foto mais recente.
                    ->orderByDesc('id')
                    ->first();

                // Adicionamos o link da imagem diretamente no objeto para o JS ler fácil
                $endereco->obra_capa_url = $capa ? \Storage::url($capa->caminho) : null;

                return $endereco;
            });

        return view('obras.mapa_geral', compact('enderecos'));
    }
}
