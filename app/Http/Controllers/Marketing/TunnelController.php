<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\TunnelRequest;
use App\Models\Marketing\EtapeTunnel;
use App\Models\Marketing\Tunnel;
use App\Services\Marketing\ModelesTunnel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Tunnels de vente : liste, schéma des étapes, publication, duplication.
 */
class TunnelController extends Controller
{
    public function index(): View
    {
        $tunnels = Tunnel::query()
            ->withCount([
                'etapes',
                'visites',
                'soumissions as contacts_count' => fn ($q) => $q->select(DB::raw('COUNT(DISTINCT mkt_funnel_submissions.contact_id)')),
            ])
            ->latest('updated_at')
            ->paginate(20);

        return view('marketing.tunnels.index', compact('tunnels'));
    }

    public function create(): View
    {
        return view('marketing.tunnels.create', ['tunnel' => new Tunnel()]);
    }

    public function store(TunnelRequest $request): RedirectResponse
    {
        $tunnel = DB::transaction(function () use ($request) {
            $tunnel = Tunnel::create($request->safe()->only(['nom', 'slug']));

            if ($request->boolean('etapes_de_base')) {
                foreach ([['capture', 'Inscription', 'inscription'], ['remerciement', 'Merci', 'merci']] as $i => [$type, $nom, $slug]) {
                    $tunnel->etapes()->create([
                        'ordre' => $i + 1, 'type' => $type, 'nom' => $nom, 'slug' => $slug, 'modele' => 'A',
                        'contenu' => ModelesTunnel::defauts($type, 'A'),
                    ]);
                }
            }

            return $tunnel;
        });

        return redirect()->route('marketing.tunnels.show', $tunnel)->with('succes', 'Tunnel créé : personnalisez ses pages puis publiez-le.');
    }

    /** Schéma du tunnel : étapes reliées par des flèches, avec visites et conversions. */
    public function show(Tunnel $tunnel): View
    {
        $etapes = $tunnel->etapes()
            ->withCount(['visites', 'soumissions as conversions'])
            ->get();

        return view('marketing.tunnels.show', compact('tunnel', 'etapes'));
    }

    public function update(TunnelRequest $request, Tunnel $tunnel): RedirectResponse
    {
        $tunnel->update($request->safe()->only(['nom', 'slug']));

        return back()->with('succes', 'Tunnel enregistré.');
    }

    public function publier(Tunnel $tunnel): RedirectResponse
    {
        if (! $tunnel->etapes()->whereIn('type', EtapeTunnel::TYPES_ACTIFS)->exists()) {
            return back()->with('erreur', 'Ajoutez au moins une page avant de publier le tunnel.');
        }
        $tunnel->forceFill(['statut' => 'publie'])->save();

        return back()->with('succes', 'Tunnel publié : il est accessible à l\'adresse ' . $tunnel->urlPublique());
    }

    public function depublier(Tunnel $tunnel): RedirectResponse
    {
        $tunnel->forceFill(['statut' => 'brouillon'])->save();

        return back()->with('succes', 'Tunnel repassé en brouillon : ses pages ne sont plus accessibles au public.');
    }

    public function dupliquer(Tunnel $tunnel): RedirectResponse
    {
        $copie = DB::transaction(function () use ($tunnel) {
            $copie = $tunnel->replicate(['statut']);
            $copie->nom = mb_substr($tunnel->nom . ' (copie)', 0, 255);
            $copie->slug = Tunnel::slugDisponible($tunnel->slug . '-copie');
            $copie->statut = 'brouillon';
            $copie->save();

            foreach ($tunnel->etapes as $etape) {
                $copie->etapes()->save($etape->replicate(['funnel_id']));
            }

            return $copie;
        });

        return redirect()->route('marketing.tunnels.show', $copie)->with('succes', 'Tunnel dupliqué (en brouillon). Les statistiques repartent de zéro.');
    }

    public function destroy(Tunnel $tunnel): RedirectResponse
    {
        $tunnel->delete();

        return redirect()->route('marketing.tunnels.index')->with('succes', 'Tunnel « ' . $tunnel->nom . ' » supprimé.');
    }
}
