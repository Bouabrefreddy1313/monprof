<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\EmailTestRequest;
use App\Http\Requests\Marketing\ParametresRequest;
use App\Mail\Marketing\EmailTest;
use App\Models\Marketing\Envoi;
use App\Services\Marketing\EnvoiTest;
use App\Services\Marketing\Parametres;
use App\Services\Marketing\PlageEnvoi;
use App\Services\Marketing\QuotaEnvoi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Page « Paramètres email » du dashboard marketing.
 */
class SettingsController extends Controller
{
    public function index(): View
    {
        $smtp = config('mail.mailers.smtp');

        $configuration = [
            'Méthode d\'envoi' => strtoupper((string) config('mail.default')),
            'Serveur SMTP' => $smtp['host'] ?? '—',
            'Port' => $smtp['port'] ?? '—',
            'Chiffrement' => strtoupper((string) ($smtp['encryption'] ?? 'aucun')),
            'Identifiant' => $smtp['username'] ?? '—',
            'Expéditeur' => trim(config('mail.from.name') . ' <' . config('mail.from.address') . '>'),
        ];

        // Dernier passage du planificateur (cron) : voir App\Console\Kernel.
        $dernierPassage = Cache::get('mkt_planificateur_vu');
        $dernierPassage = $dernierPassage ? Carbon::parse($dernierPassage) : null;

        return view('marketing.settings.index', [
            'configuration' => $configuration,
            'motDePasseDefini' => filled($smtp['password'] ?? null),
            'parametres' => Parametres::tous(),
            'personnalises' => Parametres::personnalises(),
            'definitions' => Parametres::DEFINITIONS,
            'envoyesAujourdhui' => QuotaEnvoi::envoyesAujourdhui(),
            'limite' => QuotaEnvoi::limite(),
            'file' => [
                'connexion' => config('queue.default'),
                'en_attente' => Schema::hasTable('jobs') ? DB::table('jobs')->count() : null,
                'en_echec' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : null,
                'dernier_passage' => $dernierPassage,
                'cron_actif' => $dernierPassage && $dernierPassage->gt(now()->subMinutes(3)),
            ],
            'derniersTests' => Envoi::where('type', 'test')->latest('envoye_at')->limit(5)->get(),
            'programmation' => [
                'debut' => PlageEnvoi::debut(), 'fin' => PlageEnvoi::fin(), 'jours' => PlageEnvoi::jours(),
                'email' => Parametres::texte('email_notifications'), 'libelle' => PlageEnvoi::libelle(),
            ],
        ]);
    }

    public function update(ParametresRequest $request): RedirectResponse
    {
        Parametres::enregistrer($request->validated());

        return redirect()->route('marketing.settings.index')->with('succes', 'Les paramètres d\'envoi ont été enregistrés.');
    }

    /** Plage horaire, jours d'envoi et adresse des notifications (administrateurs). */
    public function programmation(Request $request): RedirectResponse
    {
        if (! $request->user('marketing')?->estAdmin()) {
            return back()->with('erreur', 'Seul un administrateur peut modifier les paramètres d\'envoi.');
        }

        $v = $request->validate([
            'plage_debut' => ['required', 'date_format:H:i'],
            'plage_fin' => ['required', 'date_format:H:i', 'after:plage_debut'],
            'jours_envoi' => ['required', 'array', 'min:1'],
            'jours_envoi.*' => ['integer', 'between:1,7'],
            'email_notifications' => ['nullable', 'email', 'max:191'],
        ], [
            'plage_debut.required' => 'Indiquez l\'heure de début.',
            'plage_fin.required' => 'Indiquez l\'heure de fin.',
            'plage_fin.after' => 'L\'heure de fin doit être après l\'heure de début.',
            'date_format' => 'Heure invalide (format HH:MM).',
            'jours_envoi.required' => 'Cochez au moins un jour d\'envoi.',
            'jours_envoi.min' => 'Cochez au moins un jour d\'envoi.',
            'email_notifications.email' => 'L\'adresse des notifications n\'est pas valide.',
        ]);

        $jours = collect($v['jours_envoi'])->map(fn ($j) => (int) $j)->unique()->sort()->implode(',');
        Parametres::enregistrerTextes([
            'plage_debut' => $v['plage_debut'], 'plage_fin' => $v['plage_fin'], 'jours_envoi' => $jours,
            'email_notifications' => $v['email_notifications'] ?? null,
        ]);

        return redirect()->route('marketing.settings.index')->with('succes', 'Programmation enregistrée : ' . PlageEnvoi::libelle() . '.');
    }

    public function test(EmailTestRequest $request): RedirectResponse
    {
        // Envoi immédiat (pas de file d'attente) pour afficher le résultat SMTP tout de suite.
        [$succes, $message] = EnvoiTest::envoyer(
            $request->validated('email_test'),
            new EmailTest(auth('marketing')->user()->nom)
        );

        return $succes ? back()->with('succes', $message) : back()->withInput()->with('erreur', $message);
    }
}
