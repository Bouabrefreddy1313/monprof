<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\EmailTestRequest;
use App\Http\Requests\Marketing\ParametresRequest;
use App\Mail\Marketing\EmailTest;
use App\Models\Marketing\Envoi;
use App\Services\Marketing\EnvoiTest;
use App\Services\Marketing\Parametres;
use App\Services\Marketing\QuotaEnvoi;
use Illuminate\Http\RedirectResponse;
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
        ]);
    }

    public function update(ParametresRequest $request): RedirectResponse
    {
        Parametres::enregistrer($request->validated());

        return redirect()->route('marketing.settings.index')->with('succes', 'Les paramètres d\'envoi ont été enregistrés.');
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
