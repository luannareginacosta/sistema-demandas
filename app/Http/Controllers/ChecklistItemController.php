<?php

namespace App\Http\Controllers;

use App\Models\Checklist;
use App\Models\ChecklistItem;
use Illuminate\Http\Request;

class ChecklistItemController extends Controller
{
  public function store(Request $request, Checklist $checklist)
    {
        $data = $request->validate([
            'titulo' => ['required','string','max:255'],
        ]);

        $ordem = ($checklist->itens()->max('ordem') ?? 0) + 1;
        $checklist->itens()->create([
            'titulo' => $data['titulo'],
            'ordem'  => $ordem,
        ]);

        return back()->with('success', 'Item adicionado.');
    }

    public function update(Request $request, ChecklistItem $item)
    {
        $data = $request->validate([
            'titulo' => ['required','string','max:255'],
        ]);
        $item->update($data);
        return back()->with('success', 'Item atualizado.');
    }

    public function toggle(ChecklistItem $item)
    {
        $item->update(['feito' => !$item->feito]);
        return back()->with('success', $item->feito ? 'Item concluído.' : 'Item reaberto.');
    }

    public function destroy(ChecklistItem $item)
    {
        $item->delete();
        return back()->with('success', 'Item removido.');
    }
}
