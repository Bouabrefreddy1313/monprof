<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Equipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Connexion unique au dashboard /admin.
 * Accepte les comptes admins, super_admins, comm et les pro_users commerciaux (voir Equipe).
 */
class ConnexionController extends Controller
{
    public function formulaire(): View|RedirectResponse
    {
        if (Equipe::connecte()) {
            return redirect()->route('admin.commandes.index');
        }

        return view('admin.auth.login');
    }

    public function connecter(Request $request): RedirectResponse
    {
        $identifiants = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [], ['email' => 'e-mail', 'password' => 'mot de passe']);

        $cle = 'admin-login|' . Str::lower($identifiants['email']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($cle, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Trop de tentatives. Réessayez dans ' . RateLimiter::availableIn($cle) . ' secondes.',
            ]);
        }

        $souvenir = $request->boolean('remember');

        foreach (Equipe::GARDES as $garde => $role) {
            // Un compte pro_users n'est essayé que s'il est commercial (on ne connecte pas un client entreprise ici).
            if ($garde === 'entreprise' && ! DB::table('pro_users')->where('email', $identifiants['email'])->where('role', 'commercial')->exists()) {
                continue;
            }

            // La table comm n'a pas de colonne remember_token.
            if (Auth::guard($garde)->attempt($identifiants, $souvenir && $garde !== 'comm')) {
                RateLimiter::clear($cle);
                $request->session()->regenerate();

                return redirect()->intended(route('admin.commandes.index'));
            }
        }

        RateLimiter::hit($cle, 60);

        throw ValidationException::withMessages([
            'email' => 'E-mail ou mot de passe incorrect.',
        ]);
    }

    public function deconnecter(Request $request): RedirectResponse
    {
        foreach (array_keys(Equipe::GARDES) as $garde) {
            $compte = Auth::guard($garde)->user();
            if ($compte && Equipe::compteAutorise($garde, $compte)) {
                Auth::guard($garde)->logout();
            }
        }

        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('succes', 'Vous êtes déconnecté.');
    }
}
