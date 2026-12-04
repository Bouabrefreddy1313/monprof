<?php

namespace App\Http\Controllers\Particuliers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Pages publiques des activités ajoutées depuis le dashboard (Activités extrascolaires › Activités du site).
 * Les pages d'activités historiques (musique, codage...) restent des pages écrites en dur.
 */
class ActiviteController extends Controller
{
    public function index(): View
    {
        return view('activites.index', ['activites' => $this->visibles()->get()]);
    }

    public function show(string $slug): View
    {
        $activite = $this->visibles()->where('slug', $slug)->first();
        abort_unless($activite, 404);
        $activite->points_forts = json_decode((string) $activite->points_forts, true) ?: [];

        return view('activites.show', [
            'activite' => $activite,
            'page' => 'activite-' . $activite->slug,
            'autres' => $this->visibles()->where('slug', '!=', $slug)->limit(3)->get(),
        ]);
    }

    private function visibles()
    {
        abort_unless(Schema::hasTable('activites'), 404);

        return DB::table('activites')->where('actif', true)->orderBy('ordre')->orderBy('titre');
    }
}
