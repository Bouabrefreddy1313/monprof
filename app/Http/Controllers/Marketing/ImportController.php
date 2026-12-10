<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\ImportCorrespondanceRequest;
use App\Http\Requests\Marketing\ImportFichierRequest;
use App\Http\Requests\Marketing\ImportOptionsRequest;
use App\Jobs\Marketing\TraiterImportContacts;
use App\Models\Marketing\Import;
use App\Models\Marketing\Liste;
use App\Models\Marketing\Sequence;
use App\Models\Marketing\Tag;
use App\Services\Marketing\ExportContacts;
use App\Services\Marketing\ImportContacts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Import de contacts en 4 étapes : fichier → correspondance → options → rapport.
 */
class ImportController extends Controller
{
    /** Étape 1 : envoi du fichier + historique. */
    public function index(): View
    {
        return view('marketing.imports.index', [
            'imports' => Import::with('utilisateur')->latest()->paginate(10),
        ]);
    }

    public function store(ImportFichierRequest $request): RedirectResponse
    {
        $fichier = $request->file('fichier');
        $extension = Str::lower($fichier->getClientOriginalExtension()) === 'xlsx' ? 'xlsx' : 'csv';
        $chemin = $fichier->storeAs('mkt-imports', Str::uuid() . '.' . $extension, 'local');

        $import = Import::create([
            'user_id' => auth('marketing')->id(),
            'fichier_original' => Str::limit($fichier->getClientOriginalName(), 250, ''),
            'chemin' => $chemin,
            'statut' => 'brouillon',
        ]);

        try {
            $import->options = ['csv' => ImportContacts::reglagesCsv($chemin)];
            $entetes = ImportContacts::lire($import, 1, 1)[0] ?? [];
            $total = ImportContacts::compterLignes($import);
        } catch (Throwable $e) {
            report($e);
            Storage::disk('local')->delete($chemin);
            $import->delete();

            return back()->with('erreur', 'Ce fichier n\'a pas pu être lu. Vérifiez qu\'il s\'agit bien d\'un CSV ou d\'un fichier Excel (.xlsx) valide.');
        }

        // Retire les colonnes vides en fin de ligne d'en-tête.
        while ($entetes && ($entetes[array_key_last($entetes)] ?? '') === '') {
            array_pop($entetes);
        }

        if (! $entetes || $total < 2) {
            Storage::disk('local')->delete($chemin);
            $import->delete();

            return back()->with('erreur', 'Le fichier est vide ou ne contient que la ligne d\'en-tête.');
        }

        $import->entetes = array_map(fn ($e) => preg_replace('/^\x{FEFF}/u', '', (string) $e), $entetes);
        $import->total_lignes = $total - 1;
        $import->save();

        return redirect()->route('marketing.imports.correspondance', $import);
    }

    /** Étape 2 : correspondance des colonnes. */
    public function correspondance(Import $import): View|RedirectResponse
    {
        if ($redirection = $this->verifierBrouillon($import)) {
            return $redirection;
        }

        $apercu = ImportContacts::lire($import, 2, 5);
        $proposition = $import->correspondance
            ?? array_map(fn ($entete) => ImportContacts::devinerChamp((string) $entete), $import->entetes);

        return view('marketing.imports.correspondance', compact('import', 'apercu', 'proposition'));
    }

    public function enregistrerCorrespondance(ImportCorrespondanceRequest $request, Import $import): RedirectResponse
    {
        if ($redirection = $this->verifierBrouillon($import)) {
            return $redirection;
        }

        $colonnes = $request->validated('colonnes');
        $import->correspondance = array_map(fn ($i) => $colonnes[$i] ?? 'ignorer', array_keys($import->entetes));
        $import->save();

        return redirect()->route('marketing.imports.options', $import);
    }

    /** Étape 3 : options. */
    public function options(Import $import): View|RedirectResponse
    {
        if ($redirection = $this->verifierBrouillon($import)) {
            return $redirection;
        }
        if (! $import->correspondance) {
            return redirect()->route('marketing.imports.correspondance', $import);
        }

        return view('marketing.imports.options', [
            'import' => $import,
            'tags' => Tag::orderBy('nom')->get(),
            'listes' => Liste::orderBy('nom')->get(),
            'sequences' => Sequence::where('actif', true)->orderBy('nom')->get(),
        ]);
    }

    public function lancer(ImportOptionsRequest $request, Import $import): RedirectResponse
    {
        if ($redirection = $this->verifierBrouillon($import)) {
            return $redirection;
        }

        $tags = $request->validated('tags', []);
        foreach ($request->validated('nouveaux_tags_liste', []) as $nom) {
            $tags[] = Tag::firstOrCreate(['nom' => $nom], ['couleur' => 'orange'])->id;
        }

        $import->options = array_merge($import->options ?? [], [
            'tags' => array_values(array_unique(array_map('intval', $tags))),
            'listes' => array_map('intval', $request->validated('listes', [])),
            'sequence_id' => $request->validated('sequence_id'),
            'doublons' => $request->validated('doublons'),
        ]);
        $import->statut = 'en_attente';
        $import->forceFill(['consentement_at' => now()])->save();

        TraiterImportContacts::dispatch($import->id);

        return redirect()->route('marketing.imports.show', $import)
            ->with('succes', 'Import lancé : les contacts sont traités en arrière-plan.');
    }

    /** Étape 4 : avancement puis rapport. */
    public function show(Import $import): View|RedirectResponse
    {
        if ($import->statut === 'brouillon') {
            return redirect()->route('marketing.imports.correspondance', $import);
        }

        return view('marketing.imports.show', [
            'import' => $import,
            'tags' => Tag::whereIn('id', $import->option('tags', []))->get(),
            'listes' => Liste::whereIn('id', $import->option('listes', []))->get(),
        ]);
    }

    public function progression(Import $import): JsonResponse
    {
        return response()->json([
            'statut' => $import->statut,
            'libelle' => $import->libelleStatut(),
            'fini' => $import->estFini(),
            'pourcentage' => $import->pourcentage(),
            'traitees' => $import->lignes_traitees,
            'total' => $import->total_lignes,
            'importes' => $import->nb_importes,
            'mis_a_jour' => $import->nb_mis_a_jour,
            'ignores' => $import->nb_ignores,
            'rejetes' => $import->nb_rejetes,
        ]);
    }

    /** Lignes non importées (rejetées ou ignorées) avec la raison. */
    public function rejets(Import $import): StreamedResponse
    {
        return ExportContacts::csv('import-' . $import->id . '-lignes-non-importees.csv', ['Ligne', 'E-mail', 'Raison'], function ($sortie) use ($import) {
            foreach ($import->rejets ?? [] as $rejet) {
                fputcsv($sortie, [$rejet['ligne'], $rejet['email'] ?? '', $rejet['raison']], ';');
            }
        });
    }

    /** Fichier modèle à remplir. */
    public function modele(): StreamedResponse
    {
        $entetes = ['email', 'prenom', 'nom', 'telephone', 'entreprise', 'poste', 'ville'];

        return ExportContacts::csv('modele-import-contacts.csv', $entetes, function ($sortie) {
            fputcsv($sortie, ['aminata.kone@exemple.ci', 'Aminata', 'Koné', '0707070707', 'École Les Lauriers', 'Directrice', 'Abidjan'], ';');
            fputcsv($sortie, ['jean.yao@exemple.ci', 'Jean', 'Yao', '0505050505', '', 'Parent d\'élève', 'Bouaké'], ';');
        });
    }

    /** Abandon d'un import pas encore lancé. */
    public function destroy(Import $import): RedirectResponse
    {
        if ($import->statut === 'brouillon') {
            if ($import->chemin) {
                Storage::disk('local')->delete($import->chemin);
            }
            $import->delete();
        }

        return redirect()->route('marketing.imports.index')->with('succes', 'Import abandonné.');
    }

    private function verifierBrouillon(Import $import): ?RedirectResponse
    {
        if ($import->statut !== 'brouillon') {
            return redirect()->route('marketing.imports.show', $import);
        }
        if (! $import->chemin || ! Storage::disk('local')->exists($import->chemin)) {
            $import->delete();

            return redirect()->route('marketing.imports.index')->with('erreur', 'Le fichier de cet import n\'est plus disponible. Envoyez-le à nouveau.');
        }

        return null;
    }
}
