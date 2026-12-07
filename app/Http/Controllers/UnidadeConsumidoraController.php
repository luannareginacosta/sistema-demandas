<?php

namespace App\Http\Controllers;

use App\Models\UnidadeConsumidora;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class UnidadeConsumidoraController extends Controller
{
    public function index(Request $request)
    {
        $query = UnidadeConsumidora::query();

        if ($request->filled('busca')) {
            $busca = $request->busca;
            $query->where(function ($q) use ($busca) {
                $q->where('conta_contrato', 'like', "%{$busca}%")
                    ->orWhere('razao_social', 'like', "%{$busca}%")
                    ->orWhere('Medidor', 'like', "%{$busca}%");
            });
        }

        if ($request->filled('bairro')) {
            $query->where('bairro', 'like', "%" . $request->bairro . "%");
        }

        if ($request->filled('gps')) {
            if ($request->gps === 'sim') {
                $query->whereNotNull('coord_lat_gps_lida')->where('coord_lat_gps_lida', '!=', '');
            } else {
                $query->where(function($q) {
                    $q->whereNull('coord_lat_gps_lida')->orWhere('coord_lat_gps_lida', '');
                });
            }
        }

        $statsQuery = clone $query;
        $totalGeral = $statsQuery->count();
        $totalMapeado = (clone $statsQuery)->whereNotNull('coord_lat_gps_lida')->where('coord_lat_gps_lida', '!=', '')->count();
        $totalSemGps = $totalGeral - $totalMapeado;
        $totalBairros = (clone $statsQuery)->whereNotNull('bairro')->distinct()->count('bairro');

        $unidades = $query->orderBy('razao_social')->paginate(15)->withQueryString();

        return view('unidades_consumidoras.index', compact(
            'unidades', 'totalGeral', 'totalMapeado', 'totalSemGps', 'totalBairros'
        ));
    }

    public function show($id)
    {
        $unidade = UnidadeConsumidora::with(['faturas' => function ($q) {
            $q->orderBy('vencimento', 'desc')->take(10);
        }])->findOrFail($id);

        return view('unidades_consumidoras.show', compact('unidade'));
    }

    public function create()
    {
        return view('unidades_consumidoras.create', ['unidade' => new UnidadeConsumidora()]);
    }

    public function edit($id)
    {
        $unidade = UnidadeConsumidora::findOrFail($id);
        return view('unidades_consumidoras.create', compact('unidade'));
    }

    public function store(Request $request)
    {
        $id = $request->input('id');
        $request->validate(['conta_contrato' => 'required', 'razao_social' => 'required']);

        UnidadeConsumidora::updateOrCreate(['id' => $id], $request->all());

        return redirect()->route('unidades-consumidoras.index')->with('success', 'Unidade salva com sucesso!');
    }

    public function destroy($id)
    {
        UnidadeConsumidora::findOrFail($id)->delete();
        return redirect()->route('unidades-consumidoras.index')->with('success', 'Unidade excluída.');
    }

    public function geolocalizar($id)
    {
        $unidade = UnidadeConsumidora::findOrFail($id);
        $endereco = "{$unidade->endereco_detalhado}, {$unidade->bairro}, {$unidade->municipio}, Brasil";

        $response = Http::get("https://maps.googleapis.com/maps/api/geocode/json", [
            'address' => $endereco,
            'key' => env('GOOGLE_MAPS_KEY')
        ]);

        $data = $response->json();
        if (isset($data['results'][0]['geometry']['location'])) {
            $loc = $data['results'][0]['geometry']['location'];
            $unidade->update(['coord_lat_gps_lida' => $loc['lat'], 'coord_lon_gps_lida' => $loc['lng']]);
            return back()->with('success', 'Coordenadas obtidas.');
        }
        return back()->with('error', 'Endereço não localizado.');
    }

    public function importar(Request $request)
    {
        set_time_limit(300);
        $handle = fopen($request->file('arquivo')->getRealPath(), "r");
        fgetcsv($handle, 0, ","); // Pula header

        DB::beginTransaction();
        try {
            while (($data = fgetcsv($handle, 0, ",")) !== FALSE) {
                UnidadeConsumidora::updateOrCreate(
                    ['conta_contrato' => trim($data[2])],
                    [
                        'ponto_fornecimento' => $data[1] ?? null,
                        'razao_social'       => $data[4] ?? null,
                        'endereco_detalhado' => $data[7] ?? null,
                        'bairro'             => $data[9] ?? null,
                        'coord_lat_gps_lida' => isset($data[21]) ? (float)$data[21] / 1000000 : null,
                        'coord_lon_gps_lida' => isset($data[22]) ? (float)$data[22] / 1000000 : null,
                    ]
                );
            }
            DB::commit();
            fclose($handle);
            return back()->with('success', 'Importação concluída.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Erro: ' . $e->getMessage());
        }
    }
}
