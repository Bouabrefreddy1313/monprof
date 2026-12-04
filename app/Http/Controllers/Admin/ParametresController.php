<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Menu;
use Illuminate\View\View;

/** Pages « Paramètres › Diagnostic » et « Paramètres › Liens utiles ». */
class ParametresController extends Controller
{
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
