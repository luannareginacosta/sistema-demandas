<?php

namespace App\Http\Controllers;

use App\Models\TipoResponsabilidade;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TipoResponsabilidadeController extends Controller
{
    /**
     * Lista com busca e paginação (view: tipos-responsabilidade.index)
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $tipos = TipoResponsabilidade::query()
            ->when($q, fn($w) => $w->where('descricao', 'like', "%{$q}%"))
            ->orderBy('descricao')
            ->paginate(15)
            ->withQueryString();

        return view('tipos-responsabilidade.index', compact('tipos', 'q'));
    }

    /**
     * Formulário de criar (também serve para editar; quando editar use edit())
     * view: tipos-responsabilidade.create
     */
    public function create(Request $request)
    {
        // Para o form, podemos passar uma instância vazia (exists = false)
        $tipo = new TipoResponsabilidade();
        return view('tipos-responsabilidade.create', compact('tipo'));
    }

    /**
     * Persiste novo tipo
     */
    public function store(Request $request)
    {
        $dados = $request->validate([
            'descricao' => ['required', 'string', 'max:120', 'unique:tipos_responsabilidade,descricao'],
    'ativo'     => ['required','boolean'], // se usar o hidden, pode ser required
        ]);

        // Se o checkbox não vier, consideramos true no create (padrão ativo)
        $dados['ativo'] = (bool) ($request->has('ativo') ? $dados['ativo'] : true);

        TipoResponsabilidade::create($dados);

        return redirect()
            ->route('tipos-responsabilidade.index')
            ->with('ok', 'Tipo criado com sucesso!');
    }

    /**
     * Formulário de edição reusando a mesma view do create
     * view: tipos-responsabilidade.create
     */
    public function edit(TipoResponsabilidade $tipo)
    {
        return view('tipos-responsabilidade.create', compact('tipo'));
    }

    /**
     * Atualiza um tipo existente
     */
    public function update(Request $request, TipoResponsabilidade $tipo)
    {
        $dados = $request->validate([
            'descricao' => [
                'required',
                'string',
                'max:120',
                Rule::unique('tipos_responsabilidade', 'descricao')->ignore($tipo->id),
            ],
            'ativo' => ['nullable', 'boolean'],
        ]);

        // Se o checkbox não vier no update, vira false (desmarca)
        $dados['ativo'] = (bool) ($request->has('ativo') ? $dados['ativo'] : false);

        $tipo->update($dados);

        return redirect()
            ->route('tipos-responsabilidade.index')
            ->with('ok', 'Tipo atualizado com sucesso!');
    }

    /**
     * Exclui (hard delete). Se preferir soft deletes, adicionar SoftDeletes no model e migration.
     */
    public function destroy(TipoResponsabilidade $tipo)
    {
        $tipo->delete();

        return redirect()
            ->route('tipos-responsabilidade.index')
            ->with('ok', 'Tipo removido com sucesso!');
    }

    /**
     * (Opcional) Redireciona show -> edit, já que não há página de detalhes.
     */
    public function show(TipoResponsabilidade $tipo)
    {
        return redirect()->route('tipos-responsabilidade.edit', $tipo);
    }
}
