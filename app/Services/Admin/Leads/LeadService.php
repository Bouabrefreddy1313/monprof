<?php

namespace App\Services\Admin\Leads;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Couche unique des prospects (rubrique « Nouveaux leads – À relancer »).
 *
 * Sources :
 *  - diagnostic  : leads du diagnostic en ligne (table leads, statut propre)
 *  - rappels     : demandes de rappel (nom + téléphone)
 *  - prestations : demandes de prestation envoyées depuis les pages activités (table contacts)
 *  - newsletter  : abonnés à la newsletter (table subscribers)
 *
 * Canal : « sms » (téléphone, WhatsApp, appel) ou « email ».
 * Le statut et le nombre de relances des sources sans statut propre sont dans prospect_suivis ;
 * l'historique de toutes les relances est dans lead_relances.
 */
class LeadService
{
    public const STATUTS = [
        'nouveau' => 'À relancer',
        'relance' => 'Relancé',
        'en_discussion' => 'En discussion',
        'converti' => 'Devenu client',
        'perdu' => 'Perdu',
    ];

    public const BADGES = [
        'nouveau' => 'bg-orange-50 text-orange-700 ring-orange-600/20',
        'relance' => 'bg-marque-bleu-clair text-marque-bleu-vif ring-blue-600/20',
        'en_discussion' => 'bg-violet-50 text-violet-700 ring-violet-600/20',
        'converti' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'perdu' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
    ];

    public const SOURCES = [
        'diagnostic' => 'Diagnostic en ligne',
        'rappels' => 'Demande de rappel',
        'prestations' => 'Demande de prestation',
        'newsletter' => 'Newsletter',
    ];

    public const CANAUX = ['sms' => 'Leads SMS', 'email' => 'Leads e-mail'];

    private const PREFIXES = ['diagnostic' => 'LEAD', 'rappels' => 'RAP', 'prestations' => 'PRE', 'newsletter' => 'NEWS'];

    /** Statut du diagnostic -> statut commun (et inversement). */
    private const STATUTS_DIAGNOSTIC = ['nouveau' => 'nouveau', 'contacte' => 'relance', 'en_discussion' => 'en_discussion', 'converti' => 'converti', 'perdu' => 'perdu'];

    private ?Collection $cache = null;

    public function tous(): Collection
    {
        if ($this->cache) {
            return $this->cache;
        }

        $suivis = Schema::hasTable('prospect_suivis')
            ? DB::table('prospect_suivis')->get()->keyBy(fn ($s) => $s->source . ':' . $s->source_id)
            : collect();
        $relances = Schema::hasTable('lead_relances')
            ? DB::table('lead_relances')->select('source', 'source_id', DB::raw('count(*) as n'), DB::raw('max(created_at) as derniere'))
                ->groupBy('source', 'source_id')->get()->keyBy(fn ($r) => $r->source . ':' . $r->source_id)
            : collect();
        $clients = DB::table('users')->pluck('id', 'email')->mapWithKeys(fn ($id, $e) => [mb_strtolower((string) $e) => $id]);

        $lignes = collect();

        // ---- Diagnostic en ligne
        if (Schema::hasTable('leads')) {
            $sessions = Schema::hasTable('diagnostic_sessions') ? DB::table('diagnostic_sessions')->pluck('utm_source', 'id') : collect();
            foreach (DB::table('leads')->get() as $l) {
                $canal = in_array(mb_strtolower((string) $l->moyen_contact_prefere), ['email', 'mail', 'e-mail'], true) || ! $l->telephone ? 'email' : 'sms';
                $lignes->push($this->ligne('diagnostic', $l, [
                    'nom' => $l->prenom ?: 'Sans prénom',
                    'telephone' => $l->telephone, 'email' => $l->email, 'canal' => $canal,
                    'preference' => $l->moyen_contact_prefere ? ucfirst($l->moyen_contact_prefere) . ($l->creneau_rappel ? ' · ' . $l->creneau_rappel : '') : null,
                    'origine' => self::SOURCES['diagnostic'] . (($sessions[$l->session_id] ?? null) ? ' (' . $sessions[$l->session_id] . ')' : ''),
                    'interet' => $l->titre_cours_recommande,
                    'statut' => self::STATUTS_DIAGNOSTIC[$l->statut] ?? 'nouveau',
                    'notes' => $l->notes_internes,
                ], $suivis, $relances, $clients));
            }
        }

        // ---- Demandes de rappel
        foreach (DB::table('rappels')->get() as $r) {
            $lignes->push($this->ligne('rappels', $r, [
                'nom' => $r->nom ?: '—', 'telephone' => $r->telephone, 'email' => null, 'canal' => 'sms',
                'preference' => 'Être rappelé', 'origine' => self::SOURCES['rappels'], 'interet' => null,
            ], $suivis, $relances, $clients));
        }

        // ---- Demandes de prestation (pages activités)
        foreach (DB::table('contacts')->get() as $c) {
            $etat = match ($c->etat) {
                'vendue', 'terminée' => 'converti',
                'annulée' => 'perdu',
                default => 'nouveau',
            };
            $lignes->push($this->ligne('prestations', $c, [
                'nom' => $c->nom ?: '—', 'telephone' => $c->numero, 'email' => $c->email,
                'canal' => $c->numero ? 'sms' : 'email', 'preference' => $c->ville,
                'origine' => self::SOURCES['prestations'], 'interet' => $c->part ? Str::ucfirst(str_replace('_', ' ', $c->part)) : null,
                'statut_defaut' => $etat, 'notes_defaut' => $c->commentaire,
            ], $suivis, $relances, $clients));
        }

        // ---- Newsletter
        foreach (DB::table('subscribers')->get() as $s) {
            $lignes->push($this->ligne('newsletter', $s, [
                'nom' => $s->nom ?: $s->email, 'telephone' => null, 'email' => $s->email, 'canal' => 'email',
                'preference' => $s->is_active ? 'Abonné' : 'Désabonné', 'origine' => self::SOURCES['newsletter'],
                'interet' => $s->interest_category ?: ($s->last_visited_page ? 'Page : ' . $s->last_visited_page : null),
                'statut_defaut' => $s->is_active ? 'nouveau' : 'perdu',
                'date' => $s->subscribed_at ?? $s->created_at,
            ], $suivis, $relances, $clients));
        }

        return $this->cache = $lignes;
    }

    private function ligne(string $source, object $r, array $v, Collection $suivis, Collection $relances, Collection $clients): array
    {
        $cle = $source . ':' . $r->id;
        $suivi = $suivis[$cle] ?? null;
        $rel = $relances[$cle] ?? null;
        $date = $v['date'] ?? $r->created_at ?? null;
        $email = mb_strtolower((string) ($v['email'] ?? ''));

        return [
            'source' => $source,
            'id' => (int) $r->id,
            'numero' => self::PREFIXES[$source] . '-' . ($date ? substr((string) $date, 0, 4) . '-' : '') . str_pad((string) $r->id, 4, '0', STR_PAD_LEFT),
            'nom' => $v['nom'],
            'telephone' => $v['telephone'] ?? null,
            'email' => $v['email'] ?? null,
            'canal' => $v['canal'],
            'preference' => $v['preference'] ?? null,
            'origine' => $v['origine'],
            'interet' => $v['interet'] ?? null,
            'date' => $date ? Carbon::parse($date) : null,
            'statut' => $source === 'diagnostic' ? $v['statut'] : ($suivi->statut ?? ($v['statut_defaut'] ?? 'nouveau')),
            'notes' => $source === 'diagnostic' ? ($v['notes'] ?? null) : ($suivi->notes ?? ($v['notes_defaut'] ?? null)),
            'nb_relances' => (int) ($rel->n ?? 0),
            'derniere_relance' => isset($rel->derniere) ? Carbon::parse($rel->derniere) : null,
            'client_id' => $email !== '' ? ($clients[$email] ?? null) : null,
        ];
    }

    public function oublier(): void
    {
        $this->cache = null;
    }

    public function trouver(string $source, int $id): array
    {
        return $this->tous()->first(fn ($l) => $l['source'] === $source && $l['id'] === $id)
            ?? throw new NotFoundHttpException('Prospect introuvable.');
    }

    /** Compteurs « à relancer » par canal (badges). */
    public function aRelancer(): array
    {
        return collect(self::CANAUX)->mapWithKeys(fn ($l, $canal) => [
            $canal => $this->tous()->where('canal', $canal)->where('statut', 'nouveau')->count(),
        ])->all();
    }

    public function filtrer(Collection $lignes, array $f): Collection
    {
        $lignes = $lignes->where('canal', $f['canal']);

        $q = Str::lower(trim((string) ($f['q'] ?? '')));
        if ($q !== '') {
            $lignes = $lignes->filter(fn ($l) => str_contains(Str::lower(implode(' ', [$l['numero'], $l['nom'], $l['telephone'], $l['email'], $l['interet'], $l['origine'], $l['notes']])), $q)
                || ($l['telephone'] && ($chiffres = preg_replace('/\D/', '', $q)) !== '' && str_contains(preg_replace('/\D/', '', $l['telephone']), $chiffres)));
        }
        match ($f['statut'] ?? 'actifs') {
            'tous' => null,
            'actifs' => $lignes = $lignes->whereIn('statut', ['nouveau', 'relance', 'en_discussion']),
            default => $lignes = $lignes->where('statut', $f['statut']),
        };
        if (! empty($f['source'])) {
            $lignes = $lignes->where('source', $f['source']);
        }
        if (! empty($f['du'])) {
            $lignes = $lignes->filter(fn ($l) => $l['date'] && $l['date']->gte(Carbon::parse($f['du'])->startOfDay()));
        }
        if (! empty($f['au'])) {
            $lignes = $lignes->filter(fn ($l) => $l['date'] && $l['date']->lte(Carbon::parse($f['au'])->endOfDay()));
        }

        // Les leads jamais relancés d'abord, puis les plus récents
        return $lignes->sortBy([
            fn ($a, $b) => ($a['statut'] === 'nouveau' ? 0 : 1) <=> ($b['statut'] === 'nouveau' ? 0 : 1),
            fn ($a, $b) => ($b['date']?->timestamp ?? 0) <=> ($a['date']?->timestamp ?? 0),
        ])->values();
    }

    public function paginer(Collection $lignes, int $parPage = 20): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();

        return (new LengthAwarePaginator($lignes->forPage($page, $parPage)->values(), $lignes->count(), $parPage, $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()]))->withQueryString();
    }

    /** Historique : relances enregistrées (+ journal du diagnostic pour ces leads). */
    public function historique(string $source, int $id): Collection
    {
        $h = DB::table('lead_relances')->where('source', $source)->where('source_id', $id)->get()
            ->map(fn ($r) => ['date' => Carbon::parse($r->created_at), 'canal' => $r->canal, 'auteur' => $r->auteur, 'sujet' => $r->sujet, 'message' => $r->message]);

        if ($source === 'diagnostic' && Schema::hasTable('lead_activities')) {
            $h = $h->concat(DB::table('lead_activities')->where('lead_id', $id)->where('type_action', '!=', 'relance')->get()
                ->map(fn ($a) => ['date' => Carbon::parse($a->created_at), 'canal' => 'journal', 'auteur' => $a->auteur_nom,
                    'sujet' => str_replace('_', ' ', $a->type_action), 'message' => $a->details]));
        }

        return $h->sortByDesc('date')->values();
    }

    /** Change le statut d'un prospect. */
    public function changerStatut(string $source, int $id, string $statut): void
    {
        if ($source === 'diagnostic') {
            DB::table('leads')->where('id', $id)->update([
                'statut' => array_search($statut, self::STATUTS_DIAGNOSTIC, true) ?: 'nouveau',
                'updated_at' => now(),
            ]);

            return;
        }
        $this->suivi($source, $id, ['statut' => $statut]);
    }

    public function noter(string $source, int $id, string $notes): void
    {
        $source === 'diagnostic'
            ? DB::table('leads')->where('id', $id)->update(['notes_internes' => $notes, 'updated_at' => now()])
            : $this->suivi($source, $id, ['notes' => $notes]);
    }

    /** Enregistre une relance et passe le prospect en « Relancé » s'il était « À relancer ». */
    public function enregistrerRelance(string $source, int $id, string $canal, ?string $sujet, ?string $message, ?string $auteur): void
    {
        $lead = $this->trouver($source, $id);

        DB::table('lead_relances')->insert([
            'source' => $source, 'source_id' => $id, 'canal' => $canal, 'sujet' => $sujet, 'message' => $message,
            'auteur' => $auteur, 'created_at' => now(), 'updated_at' => now(),
        ]);

        if ($source !== 'diagnostic') {
            $this->suivi($source, $id, [
                'nb_relances' => DB::raw('nb_relances + 1'), 'derniere_relance_at' => now(),
            ]);
        }
        if ($lead['statut'] === 'nouveau') {
            $this->changerStatut($source, $id, 'relance');
        }
        $this->oublier();
    }

    private function suivi(string $source, int $id, array $valeurs): void
    {
        $existe = DB::table('prospect_suivis')->where('source', $source)->where('source_id', $id)->exists();
        if (! $existe) {
            $lead = $this->trouver($source, $id);
            DB::table('prospect_suivis')->insert([
                'source' => $source, 'source_id' => $id, 'statut' => $lead['statut'], 'notes' => $lead['notes'],
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('prospect_suivis')->where('source', $source)->where('source_id', $id)->update($valeurs + ['updated_at' => now()]);
        $this->oublier();
    }
}
