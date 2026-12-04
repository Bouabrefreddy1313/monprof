<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Menu;
use App\Support\ParametresSite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Pages « Paramètres › Informations du site », « Diagnostic » et « Liens utiles ». */
class ParametresController extends Controller
{
    public function site(): View
    {
        return view('admin.parametres.site', ['champs' => ParametresSite::CHAMPS, 'valeurs' => ParametresSite::tous()]);
    }

    public function enregistrerSite(Request $request): RedirectResponse
    {
        $regles = [];
        foreach (ParametresSite::CHAMPS as $cle => $c) {
            $regles[$cle] = match (true) {
                $cle === 'logo' => ['nullable', 'image', 'max:2048'],
                in_array($cle, ['email', 'email_entreprises'], true) => ['nullable', 'email', 'max:255'],
                in_array($cle, ['facebook', 'linkedin', 'instagram', 'youtube'], true) => ['nullable', 'url', 'max:255'],
                default => ['nullable', 'string', 'max:255'],
            };
        }
        $v = $request->validate($regles);

        $valeurs = collect($v)->except('logo')->map(fn ($x) => $x === null ? null : trim($x))->all();
        if ($request->hasFile('logo')) {
            $valeurs['logo'] = '/storage/' . $request->file('logo')->store('parametres', 'public');
        } elseif ($request->boolean('logo_reinitialiser')) {
            $valeurs['logo'] = null;
        }
        ParametresSite::enregistrer($valeurs);

        return back()->with('succes', 'Informations du site enregistrées : elles s’affichent déjà sur les pages publiques.');
    }

    /**
     * Le module de diagnostic (questionnaire, règles, tags des cours, réglages) garde ses écrans
     * dédiés : ils sont réservés aux super-administrateurs et regroupés ici.
     */
    public function diagnostic(): View
    {
        return view('admin.parametres.diagnostic', [
            'liens' => [
                ['Questions et options du questionnaire', 'particuliers.superadmin.diagnostic.questions', "Ajouter, modifier ou désactiver les questions posées aux visiteurs."],
                ['Cours et tags', 'particuliers.superadmin.diagnostic.courses', 'Activer les cours dans le diagnostic, valider les tags suggérés, règles et correspondances.'],
                ['Réglages', 'particuliers.superadmin.diagnostic.settings', 'Paramètres généraux du diagnostic et effacement des données.'],
                ['Analytics', 'particuliers.superadmin.diagnostic.analytics', 'Taux de complétion, parcours choisis, conversions.'],
            ],
        ]);
    }

    public function liens(): View
    {
        return view('admin.parametres.liens', ['liens' => Menu::liensUtiles()]);
    }
}
