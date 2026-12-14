@extends('marketing.layouts.app')

@section('titre', 'Calendrier des envois')
@section('sous-titre', 'Campagnes programmées, en cours et envoyées — heure d\'Abidjan. Glissez une campagne programmée pour la reprogrammer.')

@section('actions')
    <x-marketing::bouton icone="plus" :href="route('marketing.campagnes.create')">Nouvelle campagne</x-marketing::bouton>
@endsection

@push('styles')
    <style>
        #calendrier .fc { --fc-border-color: #e2e8f0; --fc-today-bg-color: #fff7ed; --fc-button-bg-color: #ffffff; --fc-button-border-color: #e2e8f0;
            --fc-button-text-color: #334155; --fc-button-hover-bg-color: #f8fafc; --fc-button-hover-border-color: #cbd5e1;
            --fc-button-active-bg-color: #f97316; --fc-button-active-border-color: #f97316; font-size: .85rem; }
        #calendrier .fc .fc-button { border-radius: .75rem; font-weight: 600; text-transform: none; box-shadow: none; }
        #calendrier .fc .fc-button-primary:not(:disabled).fc-button-active { color: #fff; }
        #calendrier .fc .fc-toolbar-title { font-size: 1.1rem; font-weight: 700; color: #0f172a; text-transform: capitalize; }
        #calendrier .fc-event { border-radius: .5rem; padding: 1px 4px; cursor: pointer; }
        #calendrier .mkt-compteur-jour { cursor: default; font-size: .72rem; font-weight: 600; }
        #calendrier .fc-daygrid-event-harness { margin-bottom: 2px; }
    </style>
@endpush

@section('contenu')
    <div x-data="calendrierEnvois({ evenements: @js(route('marketing.calendrier.evenements')), csrf: @js(csrf_token()) })" x-init="demarrer()">
        <div class="mb-4 flex flex-wrap items-center gap-3 text-xs text-slate-600">
            @foreach (['programmee' => 'Programmée', 'en_cours' => 'En cours', 'terminee' => 'Terminée', 'en_pause' => 'En pause / en retard', 'annulee' => 'Annulée'] as $cle => $libelle)
                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background: {{ \App\Models\Marketing\Campagne::COULEURS_CALENDRIER[$cle] }}"></span>{{ $libelle }}</span>
            @endforeach
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full border border-red-300 bg-red-100"></span>Jour au-delà du plafond ({{ $plafond }} e-mails)</span>
            <span class="ml-auto">Plage d'envoi : <strong>{{ $plage }}</strong></span>
        </div>

        <div class="mkt-carte relative p-3 sm:p-5">
            <div x-show="chargement" class="absolute right-5 top-5 z-10 inline-flex items-center gap-2 text-xs text-slate-500">
                <span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-slate-300 border-t-orange-500"></span> Chargement…
            </div>
            <div id="calendrier"></div>
        </div>

        {{-- Panneau de détail d'une campagne --}}
        <div x-cloak x-show="detail" class="fixed inset-0 z-40 flex justify-end bg-slate-900/40" @click.self="detail = null" @keydown.escape.window="detail = null">
            <aside x-show="detail" x-transition class="h-full w-full max-w-md overflow-y-auto bg-white p-6 shadow-xl" role="dialog" aria-modal="true" aria-labelledby="titre-detail">
                <template x-if="detail">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <h2 id="titre-detail" class="text-lg font-bold text-slate-900" x-text="detail.titre"></h2>
                            <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100" @click="detail = null"><x-marketing::icone nom="croix" class="h-5 w-5" /><span class="sr-only">Fermer</span></button>
                        </div>
                        <span class="mt-2 inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold text-white" :style="'background:' + detail.couleur" x-text="detail.statutLibelle"></span>
                        <dl class="mt-5 space-y-3 text-sm">
                            <div><dt class="text-slate-500">Objet</dt><dd class="font-medium text-slate-800" x-text="detail.objet || '—'"></dd></div>
                            <div><dt class="text-slate-500">Date (heure d'Abidjan)</dt><dd class="font-medium text-slate-800" x-text="detail.date"></dd></div>
                            <div><dt class="text-slate-500">Destinataires</dt><dd class="font-medium text-slate-800"><span x-text="detail.destinataires"></span><span x-show="detail.estimation" class="text-slate-500"> (estimation, recalculée au lancement)</span></dd></div>
                            <div x-show="detail.recurrence"><dt class="text-slate-500">Récurrence</dt><dd class="font-medium text-violet-700" x-text="detail.recurrence"></dd></div>
                        </dl>
                        <div class="mt-6 flex flex-col gap-2">
                            <a x-show="detail.urls.modifier" :href="detail.urls.modifier" class="mkt-btn-secondaire justify-center"><x-marketing::icone nom="crayon" class="h-4 w-4" /> Modifier</a>
                            <a x-show="detail.urls.reprogrammer" :href="detail.urls.reprogrammer" class="mkt-btn-secondaire justify-center"><x-marketing::icone nom="horloge" class="h-4 w-4" /> Reprogrammer</a>
                            <form x-show="detail.urls.annuler" method="POST" :action="detail.urls.annuler"
                                  :data-confirmer="detail.statut === 'en_cours' || detail.statut === 'en_pause' ? 'Les e-mails pas encore partis ne partiront pas.' : 'La campagne redevient un brouillon.'"
                                  data-confirmer-titre="Annuler ?" data-confirmer-bouton="Confirmer l'annulation" data-confirmer-variante="danger">
                                <input type="hidden" name="_token" :value="csrf">
                                <button class="mkt-btn-danger w-full justify-center"><x-marketing::icone nom="croix" class="h-4 w-4" /> Annuler</button>
                            </form>
                            <a :href="detail.urls.resultats" class="mkt-btn-primaire justify-center"><x-marketing::icone nom="graphique" class="h-4 w-4" /> Voir les résultats</a>
                        </div>
                    </div>
                </template>
            </aside>
        </div>

        {{-- Modale de confirmation du glisser-déposer --}}
        <div x-cloak x-show="deplacement" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @keydown.escape.window="annulerDeplacement()">
            <div x-show="deplacement" x-transition class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl" role="dialog" aria-modal="true">
                <template x-if="deplacement">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Reprogrammer la campagne ?</h2>
                        <p class="mt-2 text-sm text-slate-600"><strong x-text="deplacement.titre"></strong> partira le <strong x-text="deplacement.libelle"></strong> (heure d'Abidjan).</p>
                        <div x-show="deplacement.avertissement" class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                            <p x-text="deplacement.avertissement"></p>
                        </div>
                        <p x-show="deplacement.erreur" class="mkt-erreur mt-3" x-text="deplacement.erreur"></p>
                        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <button type="button" class="mkt-btn-secondaire" @click="annulerDeplacement()">Annuler</button>
                            <template x-if="deplacement.proposition">
                                <button type="button" class="mkt-btn-secondaire" :disabled="envoi" @click="confirmerDeplacement(deplacement.proposition, false)">Utiliser le prochain créneau</button>
                            </template>
                            <button type="button" class="mkt-btn-primaire" :disabled="envoi" @click="confirmerDeplacement(deplacement.date, !!deplacement.proposition)">
                                <span x-show="envoi">Enregistrement…</span><span x-show="!envoi" x-text="deplacement.proposition ? 'Garder cette heure' : 'Reprogrammer'"></span>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.15/locales/fr.global.min.js"></script>
<script>
    function calendrierEnvois(o) {
        return {
            ...o, calendrier: null, detail: null, deplacement: null, chargement: false, envoi: false,
            demarrer() {
                const mobile = window.matchMedia('(max-width: 767px)').matches;
                this.calendrier = new FullCalendar.Calendar(document.getElementById('calendrier'), {
                    locale: 'fr', timeZone: 'UTC', // les dates reçues sont déjà en heure d'Abidjan
                    initialView: mobile ? 'listMonth' : 'dayGridMonth',
                    headerToolbar: mobile ? { left: 'prev,next', center: 'title', right: 'today' } : { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,listMonth' },
                    buttonText: { today: "Aujourd'hui", month: 'Mois', week: 'Semaine', list: 'Liste' },
                    height: 'auto', firstDay: 1, nowIndicator: true, editable: true, eventDurationEditable: false,
                    dayMaxEvents: 4, eventOrder: (a, b) => (a.extendedProps.type === 'jour' ? -1 : 1) - (b.extendedProps.type === 'jour' ? -1 : 1) || a.start - b.start,
                    eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
                    events: (info, succes, echec) => {
                        this.chargement = true;
                        fetch(this.evenements + '?start=' + info.startStr.slice(0, 10) + '&end=' + info.endStr.slice(0, 10), { headers: { Accept: 'application/json' } })
                            .then((r) => r.json()).then(succes).catch(echec).finally(() => this.chargement = false);
                    },
                    eventClick: (info) => {
                        if (info.event.extendedProps.type !== 'campagne') return;
                        this.detail = { titre: info.event.title, ...info.event.extendedProps };
                    },
                    eventDrop: (info) => this.demanderDeplacement(info),
                });
                this.calendrier.render();
            },
            demanderDeplacement(info) {
                const p = info.event.extendedProps;
                if (p.type !== 'campagne' || !p.urls.deplacer) { info.revert(); return; }
                const date = info.event.start.toISOString().slice(0, 16);
                this.deplacement = { info, titre: info.event.title, date, libelle: this.libelle(date), url: p.urls.deplacer, avertissement: '', proposition: null, erreur: '' };
            },
            libelle(v) {
                const d = new Date(v + ':00Z');
                return new Intl.DateTimeFormat('fr-FR', { timeZone: 'UTC', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(d) + ' à ' + v.slice(11, 16);
            },
            annulerDeplacement() {
                if (this.deplacement) this.deplacement.info.revert();
                this.deplacement = null;
            },
            confirmerDeplacement(date, forcer) {
                this.envoi = true;
                const corps = new FormData();
                corps.append('programmee_le', date);
                if (forcer) corps.append('confirmer', '1');
                fetch(this.deplacement.url, { method: 'POST', body: corps, headers: { 'X-CSRF-TOKEN': this.csrf, Accept: 'application/json' } })
                    .then(async (r) => ({ statut: r.status, json: await r.json().catch(() => ({})) }))
                    .then(({ statut, json }) => {
                        if (statut === 409 && json.hors_plage) {
                            Object.assign(this.deplacement, { date, libelle: this.libelle(date), avertissement: json.message, proposition: json.proposition, erreur: '' });
                            return;
                        }
                        if (statut >= 400) { this.deplacement.erreur = json.message || 'La campagne n\'a pas pu être reprogrammée.'; return; }
                        this.deplacement = null;
                        this.calendrier.refetchEvents();
                    })
                    .catch(() => { this.deplacement.erreur = 'Erreur réseau : réessayez.'; })
                    .finally(() => this.envoi = false);
            },
        };
    }
</script>
@endpush
