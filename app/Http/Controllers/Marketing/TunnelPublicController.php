<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\InscriptionTunnelRequest;
use App\Models\Marketing\Contact;
use App\Models\Marketing\Sequence;
use App\Models\Marketing\SoumissionTunnel;
use App\Services\Marketing\EnvoiSequences;
use App\Services\Marketing\PageTunnel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Pages publiques des tunnels (sans authentification) : /p/{tunnel}/{etape}.
 */
class TunnelPublicController extends Controller
{
    public function show(Request $request, string $tunnel, ?string $etape = null): View
    {
        $page = PageTunnel::trouver($tunnel, $etape);
        PageTunnel::enregistrerVisite($page, $request);

        return PageTunnel::vue($page, apercu: false);
    }

    /** Formulaire d'une page de capture. */
    public function inscrire(InscriptionTunnelRequest $request, string $tunnel, string $etape): RedirectResponse
    {
        $page = $request->etape();
        abort_unless($page->type === 'capture', 404);

        $donnees = array_filter($request->safe()->only(['email', 'prenom', 'nom', 'telephone', 'entreprise']), fn ($v) => $v !== null && $v !== '');

        $contact = DB::transaction(function () use ($donnees, $page) {
            $contact = Contact::withTrashed()->where('email', $donnees['email'])->first();

            if (! $contact) {
                return Contact::create($donnees + ['source' => 'tunnel', 'statut' => 'abonne']);
            }

            if ($contact->trashed()) {
                $contact->restore();
            }
            $contact->fill(array_diff_key($donnees, ['email' => true]));
            // Le visiteur vient de cocher la case de consentement : un ancien désabonné redevient abonné.
            if ($contact->statut === 'desabonne') {
                $contact->forceFill(['statut' => 'abonne', 'desabonne_at' => null]);
            }
            $contact->save();

            return $contact;
        });

        // Tags de la page (déclenchent les séquences liées), séquence choisie, séquences « formulaire de tunnel »
        if ($tags = $page->c('reglages.tags', [])) {
            EnvoiSequences::tagsAjoutes([$contact->id], $contact->tags()->syncWithoutDetaching($tags)['attached']);
        }
        if (($sequenceId = $page->c('reglages.sequence_id')) && ($sequence = Sequence::find($sequenceId))) {
            EnvoiSequences::inscrire($contact, $sequence, 'tunnel');
        }
        EnvoiSequences::formulaireTunnel($contact, $page->id);

        SoumissionTunnel::create([
            'funnel_step_id' => $page->id,
            'contact_id' => $contact->id,
            'donnees' => $donnees + PageTunnel::utm(),
        ]);

        session(['mkt_tunnel_prenom' => $contact->prenom]);

        $suivante = $page->suivante();

        return $suivante
            ? redirect()->route('marketing.public.tunnel', [$page->tunnel->slug, $suivante->slug])
            : back()->with('tunnel_merci', true);
    }

    /** Bouton d'une page de vente : clic compté (une fois par session) puis redirection. */
    public function action(Request $request, string $tunnel, string $etape): RedirectResponse
    {
        $page = PageTunnel::trouver($tunnel, $etape);
        abort_unless($page->type === 'vente', 404);

        $cle = 'mkt_clic_' . $page->id;
        if (! $request->session()->has($cle)) {
            $request->session()->put($cle, true);
            SoumissionTunnel::create([
                'funnel_step_id' => $page->id,
                'donnees' => ['action' => 'clic', 'destination' => $page->c('reglages.action', 'suivante')] + PageTunnel::utm(),
            ]);
        }

        return redirect()->away(PageTunnel::destinationAction($page, $page->suivante()));
    }
}
