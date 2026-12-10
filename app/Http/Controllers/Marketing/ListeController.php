<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\ListeRequest;
use App\Models\Marketing\Liste;
use Illuminate\Http\RedirectResponse;

/**
 * CRUD des listes (affichées sur la page « Tags & listes »).
 */
class ListeController extends Controller
{
    public function store(ListeRequest $request): RedirectResponse
    {
        $liste = Liste::create($request->validated());

        return redirect()->route('marketing.tags.index')->with('succes', 'Liste « ' . $liste->nom . ' » créée.');
    }

    public function update(ListeRequest $request, Liste $liste): RedirectResponse
    {
        $liste->update($request->validated());

        return redirect()->route('marketing.tags.index')->with('succes', 'Liste « ' . $liste->nom . ' » modifiée.');
    }

    public function destroy(Liste $liste): RedirectResponse
    {
        $liste->delete();

        return redirect()->route('marketing.tags.index')->with('succes', 'Liste « ' . $liste->nom . ' » supprimée (les contacts sont conservés).');
    }
}
