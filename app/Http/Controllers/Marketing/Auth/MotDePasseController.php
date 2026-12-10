<?php

namespace App\Http\Controllers\Marketing\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\Auth\DemandeLienRequest;
use App\Http\Requests\Marketing\Auth\NouveauMotDePasseRequest;
use App\Models\Marketing\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Mot de passe oublié : demande du lien par e-mail puis choix du nouveau mot de passe.
 */
class MotDePasseController extends Controller
{
    public function demande(): View
    {
        return view('marketing.auth.mot-de-passe-oublie');
    }

    public function envoyerLien(DemandeLienRequest $request): RedirectResponse
    {
        Password::broker('mkt_users')->sendResetLink($request->only('email'));

        // Même message que le compte existe ou non, pour ne pas révéler les adresses enregistrées.
        return back()->with('succes', 'Si un compte correspond à cette adresse, un lien de réinitialisation vient de lui être envoyé.');
    }

    public function formulaire(Request $request, string $token): View
    {
        return view('marketing.auth.nouveau-mot-de-passe', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function reinitialiser(NouveauMotDePasseRequest $request): RedirectResponse
    {
        $statut = Password::broker('mkt_users')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $utilisateur, string $motDePasse) {
                $utilisateur->forceFill([
                    'password' => $motDePasse,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($utilisateur));
            }
        );

        if ($statut !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Ce lien de réinitialisation est invalide ou a expiré. Refaites une demande.']);
        }

        return redirect()->route('marketing.login')
            ->with('succes', 'Votre mot de passe a été modifié. Vous pouvez vous connecter.');
    }
}
