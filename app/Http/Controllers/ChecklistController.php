<?php

namespace App\Http\Controllers;

use App\Models\Checklist;
use App\Models\Demanda;
use Illuminate\Http\Request;

class ChecklistController extends Controller
{
    public function store(Request $request, Demanda $demanda)
    {
        $data = $request->validate([
            'titulo' => ['required','string','max:255'],
        ]);

        $ordem = ($demanda->checklists()->max('ordem') ?? 0) + 1;
        $demanda->checklists()->create([
            'titulo' => $data['titulo'],
            'ordem'  => $ordem,
        ]);

        return back()->with('success', 'Checklist criado.');
    }

    public function update(Request $request, Checklist $checklist)
    {
        $data = $request->validate([
            'titulo' => ['required','string','max:255'],
        ]);
        $checklist->update($data);
        return back()->with('success', 'Checklist atualizado.');
    }

    public function destroy(Checklist $checklist)
    {
        $checklist->delete();
        return back()->with('success', 'Checklist removido.');
    }

}
