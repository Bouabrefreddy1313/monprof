<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\ProfilRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Profil de l'utilisateur connecté au dashboard marketing.
 */
class ProfilController extends Controller
{
    public function edit(): View
    {
        return view('marketing.profil', ['utilisateur' => auth('marketing')->user()]);
    }

    public function update(ProfilRequest $request): RedirectResponse
    {
        $utilisateur = $request->user('marketing');
        $utilisateur->fill($request->safe()->only(['nom', 'email']));

        if ($request->filled('password')) {
            $utilisateur->password = $request->validated('password');
        }
        $utilisateur->save();

        return back()->with('succes', $request->filled('password') ? 'Profil et mot de passe enregistrés.' : 'Profil enregistré.');
    }
}
