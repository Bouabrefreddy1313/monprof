<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\EtapeTunnelRequest;
use App\Http\Requests\Marketing\NouvelleEtapeTunnelRequest;
use App\Models\Marketing\EtapeTunnel;
use App\Models\Marketing\Sequence;
use App\Models\Marketing\Tag;
use App\Models\Marketing\Tunnel;
use App\Services\Marketing\ContenuTunnel;
use App\Services\Marketing\ModelesTunnel;
use App\Services\Marketing\PageTunnel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Pages (étapes) d'un tunnel : ajout, contenu, ordre, aperçu.
 */
class EtapeTunnelController extends Controller
{
    public function store(NouvelleEtapeTunnelRequest $request, Tunnel $tunnel): RedirectResponse
    {
        $type = $request->validated('type');
        $modele = $request->validated('modele');

        $etape = $tunnel->etapes()->create([
            'ordre' => (int) $tunnel->etapes()->reorder()->max('ordre') + 1,
            'type' => $type,
            'nom' => $request->validated('nom'),
            'slug' => EtapeTunnel::slugDisponible($tunnel->id, $request->validated('nom')),
            'modele' => $modele,
            'contenu' => ModelesTunnel::defauts($type, $modele),
        ]);

        return redirect()->route('marketing.tunnels.etapes.edit', [$tunnel, $etape])->with('succes', 'Page ajoutée avec un contenu d\'exemple : personnalisez-la.');
    }

    public function edit(Tunnel $tunnel, EtapeTunnel $etape): View
    {
        return view('marketing.tunnels.etape', [
            'tunnel' => $tunnel,
            'etape' => $etape,
            'blocs' => ModelesTunnel::champs($etape->type, $etape->modele),
            'tags' => Tag::orderBy('nom')->get(),
            'sequences' => Sequence::orderByDesc('actif')->orderBy('nom')->get(),
        ]);
    }

    public function update(EtapeTunnelRequest $request, Tunnel $tunnel, EtapeTunnel $etape): RedirectResponse
    {
        $modele = $request->validated('modele');

        $etape->fill([
            'nom' => $request->validated('nom'),
            'slug' => $request->validated('slug'),
            'modele' => $modele,
            'meta_titre' => $request->validated('meta_titre'),
            'meta_description' => $request->validated('meta_description'),
            'contenu' => ContenuTunnel::construire($request, $etape, $modele),
        ])->save();
        $tunnel->touch();

        return back()->with('succes', 'Page enregistrée.');
    }

    /** Changement de modèle : les champs communs sont gardés, les nouveaux reçoivent le contenu d'exemple. */
    public function changerModele(Request $request, Tunnel $tunnel, EtapeTunnel $etape): RedirectResponse
    {
        $modele = $request->validate(['modele' => ['required', 'in:A,B']], ['modele.in' => 'Ce modèle n\'existe pas.'])['modele'];

        $contenu = array_merge(ModelesTunnel::defauts($etape->type, $modele), array_filter((array) $etape->contenu, fn ($v) => $v !== null && $v !== '' && $v !== []));
        $etape->forceFill(['modele' => $modele, 'contenu' => $contenu])->save();

        return back()->with('succes', 'Modèle changé : ' . ModelesTunnel::MODELES[$etape->type][$modele]['nom'] . '.');
    }

    /** Déplace la page d'un cran vers la gauche (-1) ou la droite (+1). */
    public function deplacer(Request $request, Tunnel $tunnel, EtapeTunnel $etape): RedirectResponse
    {
        $sens = (int) $request->validate(['sens' => ['required', 'in:-1,1']])['sens'];
        $etapes = $tunnel->etapes()->get()->values();
        $position = $etapes->search(fn ($e) => $e->id === $etape->id);
        $cible = $position + $sens;

        if ($cible >= 0 && $cible < $etapes->count()) {
            $liste = $etapes->all();
            [$liste[$position], $liste[$cible]] = [$liste[$cible], $liste[$position]];
            DB::transaction(function () use ($liste) {
                foreach ($liste as $i => $e) {
                    $e->forceFill(['ordre' => $i + 1])->save();
                }
            });
        }

        return back()->with('succes', 'Ordre des pages mis à jour.');
    }

    public function destroy(Tunnel $tunnel, EtapeTunnel $etape): RedirectResponse
    {
        $etape->delete();
        $tunnel->etapes()->get()->each(fn (EtapeTunnel $e, int $i) => $e->ordre === $i + 1 ?: $e->forceFill(['ordre' => $i + 1])->save());

        return redirect()->route('marketing.tunnels.show', $tunnel)->with('succes', 'Page « ' . $etape->nom . ' » supprimée.');
    }

    /** Aperçu (même rendu que la page publique, sans visite comptée, tunnel publié ou non). */
    public function apercu(Tunnel $tunnel, EtapeTunnel $etape): View
    {
        $etape->setRelation('tunnel', $tunnel->load('etapes'));

        return PageTunnel::vue($etape, apercu: true);
    }
}
