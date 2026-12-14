<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Marketing\Campagne;
use App\Models\Marketing\Envoi;
use App\Services\Marketing\Ciblage;
use App\Services\Marketing\Fuseau;
use App\Services\Marketing\Parametres;
use App\Services\Marketing\PlageEnvoi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Calendrier des envois (/marketing/calendrier) : campagnes programmées, en cours et envoyées,
 * occurrences à venir des campagnes récurrentes, e-mails prévus par jour (alerte au-delà du plafond).
 * Toutes les dates sont en heure d'Abidjan (le calendrier affiche les heures telles quelles).
 */
class CalendrierController extends Controller
{
    public function index(): View
    {
        return view('marketing.calendrier', [
            'plafond' => Parametres::get('daily_limit'),
            'plage' => PlageEnvoi::libelle(),
            'aVenir' => Campagne::where('statut', 'programmee')->count(),
        ]);
    }

    /** Événements de la période affichée (paramètres start / end envoyés par le calendrier). */
    public function evenements(Request $request): JsonResponse
    {
        $debut = Fuseau::depuisSaisie(substr((string) $request->query('start', now()->startOfMonth()->toDateString()), 0, 10) . 'T00:00');
        $fin = Fuseau::depuisSaisie(substr((string) $request->query('end', now()->endOfMonth()->toDateString()), 0, 10) . 'T00:00');
        $plafond = Parametres::get('daily_limit');
        $parJour = max(1, min(Parametres::get('emails_per_campaign'), $plafond));

        $evenements = [];
        $prevus = []; // date locale => e-mails prévus
        $estimations = [];
        $estimer = function (Campagne $c) use (&$estimations): int {
            return $estimations[$c->id] ??= $c->cible('limiter', false)
                ? min(Ciblage::compter($c->ciblage ?? []), Parametres::get('emails_per_campaign'))
                : Ciblage::compter($c->ciblage ?? []);
        };
        // Répartit N e-mails sur les jours autorisés à partir d'une date (au plus $parJour par jour)
        $repartir = function (Carbon $depart, int $nombre) use (&$prevus, $parJour) {
            $jour = Fuseau::local(PlageEnvoi::prochainCreneau($depart))->copy()->startOfDay();
            for ($i = 0; $nombre > 0 && $i < 90; $i++, $jour->addDay()) {
                if (! in_array($jour->dayOfWeekIso, PlageEnvoi::jours(), true)) {
                    continue;
                }
                $lot = min($nombre, $parJour);
                $prevus[$jour->toDateString()] = ($prevus[$jour->toDateString()] ?? 0) + $lot;
                $nombre -= $lot;
            }
        };

        $campagnes = Campagne::where('statut', '!=', 'brouillon')
            ->where(fn ($q) => $q->whereBetween('programmee_le', [$debut, $fin])->orWhereBetween('envoyee_le', [$debut, $fin])
                ->orWhereIn('statut', ['programmee', 'en_cours']))
            ->withCount(['envois as restants' => fn ($q) => $q->where('statut', 'en_attente')])
            ->get();

        foreach ($campagnes as $c) {
            $date = in_array($c->statut, ['programmee'], true) || $c->estEnRetard() ? $c->programmee_le : ($c->envoyee_le ?? $c->programmee_le);
            if (! $date) {
                continue;
            }
            $destinataires = $c->statut === 'programmee' || $c->estEnRetard() ? $estimer($c) : $c->total_destinataires;

            if ($c->statut === 'programmee') {
                $repartir($c->programmee_le, $destinataires);
            } elseif ($c->statut === 'en_cours' && $c->restants) {
                $repartir(now(), $c->restants);
            }

            if ($date->betweenIncluded($debut, $fin)) {
                $evenements[] = $this->evenement($c, $date, $destinataires);
            }

            // Occurrences suivantes d'une campagne récurrente (non déplaçables : on déplace la prochaine)
            if ($c->statut === 'programmee' && $c->estRecurrente()) {
                $suivante = $c->occurrenceSuivante($c->programmee_le);
                for ($i = 0; $suivante && $suivante->lte($fin) && $i < 60; $i++) {
                    $repartir($suivante, $destinataires);
                    if ($suivante->gte($debut)) {
                        $evenements[] = $this->evenement($c, $suivante, $destinataires, true);
                    }
                    $suivante = $c->occurrenceSuivante($suivante);
                }
            }
        }

        // E-mails marketing déjà envoyés par jour (campagnes, séquences, tests)
        $envoyes = Envoi::where('statut', 'envoye')->whereBetween('envoye_at', [$debut, $fin])->get(['envoye_at'])
            ->countBy(fn ($e) => Fuseau::local($e->envoye_at)->toDateString());

        $aujourdhui = Fuseau::maintenant()->toDateString();
        $jours = [];
        foreach (array_unique(array_merge(array_keys($prevus), $envoyes->keys()->all())) as $jour) {
            $total = ($envoyes[$jour] ?? 0) + ($jour >= $aujourdhui ? ($prevus[$jour] ?? 0) : 0);
            if ($total <= 0 || $jour < Fuseau::local($debut)->toDateString() || $jour >= Fuseau::local($fin)->toDateString()) {
                continue;
            }
            $depasse = $total > $plafond;
            $evenements[] = [
                'id' => 'jour-' . $jour,
                'title' => ($depasse ? '⚠ ' : '') . $total . ' e-mail' . ($total > 1 ? 's' : '') . ($jour >= $aujourdhui ? ' prévus' : ' envoyés'),
                'start' => $jour, 'allDay' => true, 'editable' => false, 'display' => 'block',
                'backgroundColor' => $depasse ? '#fee2e2' : '#f1f5f9', 'borderColor' => $depasse ? '#fca5a5' : '#e2e8f0',
                'textColor' => $depasse ? '#b91c1c' : '#475569', 'classNames' => ['mkt-compteur-jour'],
                'extendedProps' => ['type' => 'jour', 'depasse' => $depasse, 'plafond' => $plafond, 'total' => $total],
            ];
        }

        return response()->json($evenements);
    }

    private function evenement(Campagne $c, Carbon $date, int $destinataires, bool $occurrenceFuture = false): array
    {
        $statut = $c->estEnRetard() ? 'en_retard' : ($occurrenceFuture ? 'programmee' : $c->statut);
        $couleur = $c->estEnRetard() ? '#f59e0b' : (Campagne::COULEURS_CALENDRIER[$c->statut] ?? '#94a3b8');

        return [
            'id' => ($occurrenceFuture ? 'occ-' . $c->id . '-' : 'c-') . ($occurrenceFuture ? $date->timestamp : $c->id),
            'title' => ($c->estRecurrente() ? '↻ ' : '') . $c->nom,
            'start' => Fuseau::local($date)->format('Y-m-d\TH:i:s'),
            'allDay' => false,
            'editable' => ! $occurrenceFuture && ($c->statut === 'programmee' || $c->estEnRetard()),
            'backgroundColor' => $occurrenceFuture ? '#ede9fe' : $couleur,
            'borderColor' => $couleur,
            'textColor' => $occurrenceFuture ? '#5b21b6' : '#ffffff',
            'extendedProps' => [
                'type' => 'campagne',
                'objet' => $c->objet,
                'statut' => $statut,
                'statutLibelle' => $c->estEnRetard() ? 'En retard (non partie)' : ($occurrenceFuture ? 'Occurrence à venir' : $c->libelleStatut()),
                'couleur' => $couleur,
                'date' => Fuseau::long($date),
                'destinataires' => $destinataires,
                'estimation' => $c->statut === 'programmee' || $c->estEnRetard() || $occurrenceFuture,
                'recurrence' => $c->libelleRecurrence(),
                'urls' => [
                    'modifier' => in_array($c->statut, ['programmee'], true) || $c->estEnRetard() ? route('marketing.campagnes.parametres', $c) : null,
                    'reprogrammer' => $c->statut === 'programmee' || $c->estEnRetard() ? route('marketing.campagnes.envoi', $c) : null,
                    'deplacer' => route('marketing.campagnes.reprogrammer', $c),
                    'annuler' => $c->statut === 'programmee' || $c->estEnRetard() ? route('marketing.campagnes.annuler', $c)
                        : (in_array($c->statut, ['en_cours', 'en_pause'], true) ? route('marketing.campagnes.annuler-envoi', $c) : null),
                    'resultats' => route('marketing.campagnes.show', $c),
                ],
            ],
        ];
    }
}
