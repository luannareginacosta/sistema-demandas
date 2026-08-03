<?php

namespace App\Http\Controllers;

use App\Models\Municipio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MunicipioController extends Controller
{
    /**
     * Listagem com busca e paginação.
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $municipios = Municipio::when($q, function ($query) use ($q) {
                $query->where('nome', 'like', "%{$q}%")
                      ->orWhere('endereco', 'like', "%{$q}%");
            })
            ->orderBy('nome')
            ->paginate(12)
            ->withQueryString();

        return view('municipios.index', compact('municipios'));
    }

    /**
     * Formulário de criação.
     */
    public function create()
    {
        return view('municipios.create');
    }

    /**
     * Salvar novo registro.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'nome'     => ['required','string','max:255'],
            'endereco' => ['nullable','string','max:255'],
            'foto'     => ['nullable','image','mimes:jpg,jpeg,png,webp','max:4096'],
        ]);

        if ($request->hasFile('foto')) {
            // garante a pasta
            if (!Storage::disk('public')->exists('municipios')) {
                Storage::disk('public')->makeDirectory('municipios');
            }
            $data['foto'] = $request->file('foto')->store('municipios', 'public');
        }

        Municipio::create($data);

        return redirect()->route('municipios.index')->with('success', 'Município cadastrado com sucesso!');
    }

    /**
     * Formulário de edição.
     */
    public function edit(Municipio $municipio)
    {
        return view('municipios.create', compact('municipio'));
    }

    /**
     * Atualizar registro.
     */
    public function update(Request $request, Municipio $municipio)
    {
        $data = $request->validate([
            'nome'     => ['required','string','max:255'],
            'endereco' => ['nullable','string','max:255'],
            'foto'     => ['nullable','image','mimes:jpg,jpeg,png,webp','max:4096'],
        ]);

        if ($request->hasFile('foto')) {
            // remove a antiga se existir
            if (!empty($municipio->foto) && Storage::disk('public')->exists($municipio->foto)) {
                Storage::disk('public')->delete($municipio->foto);
            }
            // garante a pasta
            if (!Storage::disk('public')->exists('municipios')) {
                Storage::disk('public')->makeDirectory('municipios');
            }
            $data['foto'] = $request->file('foto')->store('municipios', 'public');
        }

        $municipio->update($data);

        return redirect()->route('municipios.index')->with('success', 'Município atualizado com sucesso!');
    }

    /**
     * Excluir registro.
     */
public function destroy(Municipio $municipio)
{
    $user = auth()->user();

    // Apenas administradores podem excluir municípios
    if (!$user || $user->VTipoUser !== 'A') {
        return back()->with('error', 'Apenas administradores podem excluir municípios.');
    }

    // Exclui foto se existir
    if (!empty($municipio->foto) && Storage::disk('public')->exists($municipio->foto)) {
        Storage::disk('public')->delete($municipio->foto);
    }

    // Exclui o registro
    $municipio->delete();

    return redirect()->route('municipios.index')->with('success', 'Município excluído com sucesso!');
}

}
