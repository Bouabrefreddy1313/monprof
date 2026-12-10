<?php

namespace App\Http\Controllers\Marketing\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\Auth\ConnexionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ConnexionController extends Controller
{
    public function create(): View
    {
        return view('marketing.auth.login');
    }

    public function store(ConnexionRequest $request): RedirectResponse
    {
        $request->authentifier();
        $request->session()->regenerate();

        $utilisateur = Auth::guard('marketing')->user();
        $utilisateur->forceFill(['dernier_login' => now()])->save();

        return redirect()->intended(route('marketing.dashboard'))
            ->with('succes', 'Bienvenue, ' . $utilisateur->nom . ' !');
    }

    public function destroy(Request $request): RedirectResponse
    {
        // Seul le guard marketing est déconnecté : la session n'est pas invalidée
        // pour ne pas fermer une éventuelle connexion à /admin ou à l'espace client.
        Auth::guard('marketing')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('marketing.login')->with('succes', 'Vous êtes déconnecté.');
    }
}
