<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tarifs\Formule;
use App\Models\Tarifs\Groupe;
use App\Models\Tarifs\Offre;
use App\Support\Tarifs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * « Tarifs et programmes » (Soutien scolaire) et « Ateliers et tarifs » (Petits Bilingues).
 * Les offres et formules modifiées ici sont affichées directement sur les pages publiques.
 */
class TarifController extends Controller
{
    public const RUBRIQUES = ['soutien' => 'Soutien scolaire', 'bilingues' => 'Les Petits Bilingues'];

    /** Dégradés proposés pour l'en-tête des cartes (ceux déjà utilisés sur le site). */
    public const COULEURS = [
        'linear-gradient(135deg, #FF8200 0%, #FF9933 100%)' => 'Orange',
        'linear-gradient(135deg, var(--orange) 0%, var(--orange-light) 100%)' => 'Orange du site',
        'linear-gradient(135deg, #0055A4 0%, #3B82F6 100%)' => 'Bleu',
        'linear-gradient(135deg, #B22234 0%, #3C3B6E 100%)' => 'Rouge et bleu',
        'linear-gradient(135deg, #0F766E 0%, #14B8A6 100%)' => 'Vert',
        'linear-gradient(135deg, #7C3AED 0%, #A78BFA 100%)' => 'Violet',
    ];

    public function index(string $rubrique): View
    {
        $pages = $this->pages($rubrique);

        return view('admin.tarifs.index', [
            'rubrique' => $rubrique,
            'titre' => $rubrique === 'soutien' ? 'Tarifs et programmes' : 'Ateliers et tarifs',
            'pages' => $pages,
            'offres' => Offre::with(['formules', 'groupe'])->whereIn('page', array_keys($pages))
                ->orderBy('page')->orderBy('groupe_id')->orderBy('ordre')->get()->groupBy('page'),
        ]);
    }

    public function create(Request $request, string $rubrique): View
    {
        $pages = $this->pages($rubrique);
        $page = array_key_exists((string) $request->query('page'), $pages) ? $request->query('page') : array_key_first($pages);
        $offre = new Offre([
            'page' => $page, 'type' => $rubrique === 'bilingues' ? 'atelier' : 'carte', 'actif' => true,
            'unite' => 'FCFA / séance', 'libelle_choix' => $rubrique === 'bilingues' ? 'Formules' : 'Choisir votre formule :',
            'couleur' => array_key_first(self::COULEURS), 'icone' => $rubrique === 'bilingues' ? 'fa-tags' : 'fa-flag',
            'ordre' => (int) Offre::where('page', $page)->max('ordre') + 1,
        ]);
        $offre->setRelation('formules', collect());

        return $this->formulaire($rubrique, $offre);
    }

    public function store(Request $request, string $rubrique): RedirectResponse
    {
        $offre = new Offre();
        $this->enregistrer($request, $rubrique, $offre);

        return redirect()->route('admin.tarifs.index', $rubrique)->with('succes', "« {$offre->titre} » ajouté. Il est déjà visible sur le site s'il est actif.");
    }

    public function edit(string $rubrique, Offre $offre): View
    {
        $this->verifier($rubrique, $offre);
        $offre->load('formules');

        return $this->formulaire($rubrique, $offre);
    }

    public function update(Request $request, string $rubrique, Offre $offre): RedirectResponse
    {
        $this->verifier($rubrique, $offre);
        $this->enregistrer($request, $rubrique, $offre);

        return redirect()->route('admin.tarifs.index', $rubrique)->with('succes', "« {$offre->titre} » enregistré : la page publique est à jour.");
    }

    public function visibilite(string $rubrique, Offre $offre): RedirectResponse
    {
        $this->verifier($rubrique, $offre);
        $offre->update(['actif' => ! $offre->actif]);

        return back()->with('succes', "« {$offre->titre} » " . ($offre->actif ? 'affiché' : 'masqué') . ' sur le site.');
    }

    public function destroy(string $rubrique, Offre $offre): RedirectResponse
    {
        $this->verifier($rubrique, $offre);
        $titre = $offre->titre;
        $offre->delete(); // les formules sont supprimées en cascade

        return back()->with('succes', "« {$titre} » supprimé.");
    }

    // ---------------------------------------------------------------

    private function formulaire(string $rubrique, Offre $offre): View
    {
        return view('admin.tarifs.form', [
            'rubrique' => $rubrique,
            'offre' => $offre,
            'pages' => $this->pages($rubrique),
            'groupes' => Groupe::where('page', 'petit')->orderBy('ordre')->get(),
            'couleurs' => self::COULEURS,
        ]);
    }

    private function enregistrer(Request $request, string $rubrique, Offre $offre): void
    {
        $pages = array_keys($this->pages($rubrique));
        $bilingues = $rubrique === 'bilingues';

        $v = $request->validate([
            'page' => ['required', Rule::in($pages)],
            'type' => ['required', Rule::in($bilingues ? ['atelier', 'stage'] : ['carte'])],
            'groupe_id' => [$bilingues ? 'required' : 'nullable', 'nullable', 'exists:tarif_groupes,id'],
            'titre' => 'required|string|max:255',
            'libelle_inscription' => 'nullable|string|max:255',
            'badge' => 'nullable|string|max:255',
            'icone' => 'nullable|string|max:60',
            'couleur' => 'nullable|string|max:255',
            'prix_reference' => 'nullable|integer|min:0',
            'unite' => 'nullable|string|max:255',
            'duree' => 'nullable|string|max:255',
            'libelle_choix' => 'nullable|string|max:255',
            'caracteristiques' => 'nullable|string|max:5000',
            'image_alt' => 'nullable|string|max:255',
            'image_fichier' => 'nullable|image|max:4096',
            'ordre' => 'nullable|integer|min:0',
            'meta' => 'nullable|array',
            'meta.*.label' => 'nullable|string|max:255',
            'meta.*.texte' => 'nullable|string|max:1000',
            'meta.*.icone' => 'nullable|string|max:60',
            'formules' => 'required|array|min:1',
            'formules.*.id' => 'nullable|integer',
            'formules.*.libelle' => 'required|string|max:255',
            'formules.*.prix' => 'required|integer|min:0',
            'formules.*.quantite' => 'nullable|integer|min:1',
            'formules.*.detail' => 'nullable|string|max:255',
            'formules.*.sous_titre' => 'nullable|string|max:255',
            'formules.*.prix_affiche' => 'nullable|integer|min:0',
            'formules.*.unite_affichee' => 'nullable|string|max:50',
            'formules.*.badge' => 'nullable|string|max:255',
            'formules.*.badge_icone' => 'nullable|string|max:60',
            'formules.*.note' => 'nullable|string|max:255',
            'formules.*.libelle_inscription' => 'nullable|string|max:255',
        ], [
            'formules.required' => 'Ajoutez au moins une formule avec son prix.',
            'formules.*.libelle.required' => 'Chaque formule doit avoir un nom.',
            'formules.*.prix.required' => 'Chaque formule doit avoir un prix.',
        ]);

        DB::transaction(function () use ($request, $v, $offre, $bilingues) {
            $donnees = collect($v)->only(['page', 'type', 'titre', 'libelle_inscription', 'badge', 'icone', 'couleur', 'prix_reference',
                'unite', 'duree', 'libelle_choix', 'image_alt', 'ordre'])->all();
            $donnees['groupe_id'] = $bilingues ? $v['groupe_id'] : null;
            $donnees['actif'] = $request->boolean('actif');
            $donnees['populaire'] = $request->boolean('populaire');
            $donnees['ordre'] = (int) ($v['ordre'] ?? 0);
            $donnees['caracteristiques'] = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($v['caracteristiques'] ?? '')))));
            $donnees['meta'] = collect($v['meta'] ?? [])->filter(fn ($m) => trim(($m['label'] ?? '') . ($m['texte'] ?? '')) !== '')
                ->map(fn ($m) => ['icone' => $m['icone'] ?: 'fa-check', 'label' => (string) $m['label'], 'texte' => (string) $m['texte']])->values()->all();

            if ($request->hasFile('image_fichier')) {
                if ($offre->image && ! str_starts_with($offre->image, '/')) {
                    Storage::disk('public')->delete($offre->image);
                }
                $donnees['image'] = $request->file('image_fichier')->store('tarifs', 'public');
            }

            $offre->fill($donnees)->save();

            // Formules : mises à jour, ajoutées, et celles retirées du formulaire sont supprimées
            $gardees = [];
            $parDefaut = (int) $request->input('formule_par_defaut', 0);
            foreach (array_values($v['formules']) as $i => $f) {
                $formule = ! empty($f['id']) ? $offre->formules()->find($f['id']) : null;
                $formule ??= new Formule(['offre_id' => $offre->id]);
                $formule->fill([
                    'libelle' => $f['libelle'], 'prix' => (int) $f['prix'], 'quantite' => $f['quantite'] ?? null,
                    'detail' => $f['detail'] ?? null, 'sous_titre' => $f['sous_titre'] ?? null,
                    'prix_affiche' => $f['prix_affiche'] ?? null, 'unite_affichee' => $f['unite_affichee'] ?? null,
                    'badge' => $f['badge'] ?? null, 'badge_icone' => $f['badge_icone'] ?? null, 'note' => $f['note'] ?? null,
                    'libelle_inscription' => $f['libelle_inscription'] ?? null,
                    'mise_en_avant' => ! empty($request->input("formules.$i.mise_en_avant")),
                    'actif' => ! empty($request->input("formules.$i.actif")),
                    'par_defaut' => $i === $parDefaut,
                    'ordre' => $i + 1,
                ]);
                $formule->offre_id = $offre->id;
                $formule->save();
                $gardees[] = $formule->id;
            }
            $offre->formules()->whereNotIn('id', $gardees)->delete();
        });
    }

    private function pages(string $rubrique): array
    {
        abort_unless(array_key_exists($rubrique, self::RUBRIQUES), 404);

        return collect(Tarifs::PAGES)->filter(fn ($p) => $p[0] === $rubrique)->all();
    }

    private function verifier(string $rubrique, Offre $offre): void
    {
        abort_unless(array_key_exists($offre->page, $this->pages($rubrique)), 404);
    }
}
