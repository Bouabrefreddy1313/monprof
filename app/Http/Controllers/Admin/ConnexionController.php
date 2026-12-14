<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Equipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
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
            return redirect()->route('admin.accueil');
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
        $email = $identifiants['email'];

        // Compte désactivé dans Paramètres › Comptes du dashboard : refusé, sans essayer les autres tables
        // (un commercial repris de l'ancienne table comm ne doit pas pouvoir y revenir).
        foreach (['admins', 'super_admins'] as $table) {
            $inactif = Schema::hasColumn($table, 'actif') ? DB::table($table)->where('email', $email)->where('actif', false)->first() : null;
            // Message explicite seulement si le mot de passe est bon (sinon : erreur générique, rien n'est révélé)
            if ($inactif && Hash::check($identifiants['password'], $inactif->password)) {
                RateLimiter::hit($cle, 60);
                throw ValidationException::withMessages(['email' => 'Ce compte est désactivé. Contactez un administrateur.']);
            }
        }
        $dansAdmins = DB::table('admins')->where('email', $email)->exists();

        foreach (Equipe::GARDES as $garde) {
            // Un compte pro_users n'est essayé que s'il est commercial (on ne connecte pas un client entreprise ici).
            if ($garde === 'entreprise' && ! DB::table('pro_users')->where('email', $email)->where('role', 'commercial')->exists()) {
                continue;
            }
            // Ancienne table comm : seulement si le compte n'a pas été repris dans admins.
            if ($garde === 'comm' && $dansAdmins) {
                continue;
            }

            // La table comm n'a pas de colonne remember_token.
            if (Auth::guard($garde)->attempt($identifiants, $souvenir && $garde !== 'comm')) {
                RateLimiter::clear($cle);
                $request->session()->regenerate();
                $table = ['admin' => 'admins', 'superadmin' => 'super_admins'][$garde] ?? null;
                if ($table && Schema::hasColumn($table, 'derniere_connexion_at')) {
                    DB::table($table)->where('id', Auth::guard($garde)->id())->update(['derniere_connexion_at' => now()]);
                }

                return redirect()->intended(route('admin.accueil'));
            }
        }

        RateLimiter::hit($cle, 60);

        throw ValidationException::withMessages([
            'email' => 'E-mail ou mot de passe incorrect.',
        ]);
    }

    public function deconnecter(Request $request): RedirectResponse
    {
        foreach (Equipe::GARDES as $garde) {
            $compte = Auth::guard($garde)->user();
            if ($compte && Equipe::compteAutorise($garde, $compte)) {
                Auth::guard($garde)->logout();
            }
        }

        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('succes', 'Vous êtes déconnecté.');
    }
}
