<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Marketing\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Pages publiques de désinscription (sans authentification) : /desinscription/{token}.
 */
class DesinscriptionController extends Controller
{
    public function show(string $token): View
    {
        return view('marketing.public.desinscription', ['contact' => $this->contact($token)]);
    }

    /**
     * Désinscription en un clic. Reçoit aussi le POST « List-Unsubscribe=One-Click »
     * envoyé par Gmail / Outlook (route exclue de la protection CSRF).
     */
    public function confirmer(string $token): RedirectResponse|Response
    {
        $contact = $this->contact($token);
        $contact->desabonner();

        if (request()->input('List-Unsubscribe') === 'One-Click') {
            return response('', 200);
        }

        return redirect()->route('marketing.public.desinscription', $token)->with('etat', 'desabonne');
    }

    public function reabonner(string $token): RedirectResponse
    {
        $contact = $this->contact($token);

        // Seul un contact désabonné peut se réabonner (pas un rebond ni une adresse invalide).
        if ($contact->statut === 'desabonne') {
            $contact->forceFill(['statut' => 'abonne', 'desabonne_at' => null])->save();
        }

        return redirect()->route('marketing.public.desinscription', $token)->with('etat', 'reabonne');
    }

    private function contact(string $token): Contact
    {
        abort_unless(strlen($token) >= 20 && strlen($token) <= 64, 404);

        // withTrashed : un contact supprimé du dashboard doit pouvoir se désinscrire aussi.
        return Contact::withTrashed()->where('unsubscribe_token', $token)->firstOrFail();
    }
}
