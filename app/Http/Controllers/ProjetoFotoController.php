<?php

namespace App\Http\Controllers;

use App\Models\FotoProjeto;
use App\Models\Projeto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProjetoFotoController extends Controller
{
         public function index(Projeto $projeto)
    {
        $tag = request('tag');
        $q   = request('q');

        $fotos = FotoProjeto::doProjeto($projeto->id)
            ->tag($tag)
            ->buscar($q)
            ->latest()
            ->get();

        // Carrega relação no objeto projeto para manter compatibilidade com a view existente
        $projeto->setRelation('fotos', $fotos);

        return view('projetos.fotos.index', compact('projeto'));
    }

    /**
     * GET /projetos/{projeto}/fotos/create
     * Formulário para novo upload
     */
    public function create(Projeto $projeto)
    {
        $foto = null; // mesma view para criar/editar
        return view('projetos.fotos.create', compact('projeto', 'foto'));
    }

    /**
     * POST /projetos/{projeto}/fotos
     * Upload múltiplo de imagens
     */
    public function store(Request $request, Projeto $projeto)
    {
        $data = $request->validate([
            'legenda' => 'nullable|string|max:255',
            'tag'     => 'nullable|string|max:50',
            'fotos'   => 'required|array|min:1',
            'fotos.*' => 'required|image|max:5120', // 5MB por imagem
        ], [
            'fotos.required' => 'Selecione ao menos uma imagem.',
            'fotos.*.image'  => 'Todos os arquivos devem ser imagens.',
        ]);

        foreach ($request->file('fotos') as $file) {
            $path = $file->store("projetos/{$projeto->id}/fotos", 'public');

            FotoProjeto::create([
                'projeto_id' => $projeto->id,
                'caminho'    => $path,
                'legenda'    => $data['legenda'] ?? null,
                'tag'        => $data['tag'] ?? null,
                'meta'       => [],
            ]);
        }

        return redirect()
            ->route('projetos.fotos.index', $projeto->id)
            ->with('success', 'Foto(s) anexada(s) com sucesso.');
    }

    /**
     * GET /projetos/{projeto}/fotos/{foto}/edit
     * Formulário de edição (mesma view do create)
     */
    public function edit(Projeto $projeto, FotoProjeto $foto)
    {
        return view('projetos.fotos.create', compact('projeto', 'foto'));
    }

    /**
     * PUT /projetos/{projeto}/fotos/{foto}
     * Atualiza metadados e, opcionalmente, substitui a imagem
     */
    public function update(Request $request, Projeto $projeto, FotoProjeto $foto)
    {
        $data = $request->validate([
            'legenda' => 'nullable|string|max:255',
            'tag'     => 'nullable|string|max:50',
            'nome'    => 'nullable|string|max:255',
            'arquivo' => 'nullable|image|max:5120',
        ]);

        // Metadados
        $foto->legenda = $data['legenda'] ?? $foto->legenda;
        $foto->tag     = $data['tag'] ?? $foto->tag;

        // Se quiser exibir um "nome" na sua view, pode manter numa chave de meta
        if (!empty($data['nome'])) {
            $meta = $foto->meta ?? [];
            $meta['nome'] = $data['nome'];
            $foto->meta = $meta;
        }

        // Substituição do arquivo (opcional)
        if ($request->hasFile('arquivo')) {
            if ($foto->caminho && Storage::disk('public')->exists($foto->caminho)) {
                Storage::disk('public')->delete($foto->caminho);
            }
            $file = $request->file('arquivo');
            $path = $file->store("projetos/{ $projeto->id }/fotos", 'public');
            $foto->caminho = $path;
        }

        $foto->save();

        return redirect()
            ->route('projetos.fotos.index', $projeto->id)
            ->with('success', 'Foto atualizada com sucesso.');
    }

    /**
     * DELETE /projetos/{projeto}/fotos/{foto}
     * Exclui o registro (o arquivo físico é removido no boot do Model)
     */
    public function destroy(Projeto $projeto, FotoProjeto $foto)
    {
        $foto->delete();

        return back()->with('success', 'Foto excluída com sucesso.');
    }

    /**
     * GET /projetos/{projeto}/fotos/relatorio
     * Usa selecionadas (ids[]) ou todas do projeto.
     * Aqui você pode renderizar um PDF/HTML conforme seu fluxo.
     */
public function relatorio(Projeto $projeto)
{
    $ids = (array) request()->input('ids', []);
    $query = \App\Models\FotoProjeto::doProjeto($projeto->id);
    if (!empty($ids)) {
        $query->whereIn('id', $ids);
    }
    $fotos = $query->latest()->get();

    return view('projetos.fotos.relatorio', compact('projeto','fotos'));
}


}
