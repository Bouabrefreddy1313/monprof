@extends('marketing.layouts.app')

@section('titre', $campagne->nom)

@php
    $depasse = $nombre > $parCampagne;
    $parJour = min($parCampagne, $plafond);
    $quand = old('quand', $campagne->statut === 'programmee' ? 'programmer' : 'maintenant');
    $dateDefaut = old('programmee_le', $campagne->programmee_le ? \App\Services\Marketing\Fuseau::pourChamp($campagne->programmee_le) : \App\Services\Marketing\Fuseau::maintenant()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i'));
    $repeter = (bool) old('repeter', $campagne->recurrence_active);
@endphp

@section('contenu')
    @include('marketing.campagnes._etapes', ['etape' => 5])

    @if ($campagne->statut === 'programmee')
        <div class="mb-6 flex flex-col gap-3 rounded-xl border border-violet-200 bg-violet-50 px-4 py-3 text-sm text-violet-800 sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-2 font-medium"><x-marketing::icone nom="horloge" class="h-5 w-5" />
                Programmée le {{ \App\Services\Marketing\Fuseau::long($campagne->programmee_le) }} ({{ \App\Services\Marketing\Fuseau::compteARebours($campagne->programmee_le) }}).
                @if ($campagne->libelleRecurrence()) <span class="font-normal">{{ $campagne->libelleRecurrence() }}.</span> @endif
            </p>
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('marketing.campagnes.envoyer-maintenant', $campagne) }}"
                      data-confirmer="La campagne part maintenant (ciblage recalculé à l'instant)." data-confirmer-titre="Envoyer maintenant ?" data-confirmer-bouton="Envoyer maintenant" data-confirmer-variante="primaire">
                    @csrf
                    <x-marketing::bouton class="px-3 py-1.5" icone="avion">Envoyer maintenant</x-marketing::bouton>
                </form>
                <form method="POST" action="{{ route('marketing.campagnes.annuler', $campagne) }}"
                      data-confirmer="La campagne redevient un brouillon{{ $campagne->estRecurrente() ? ' et la récurrence est arrêtée' : '' }}." data-confirmer-titre="Annuler la programmation ?" data-confirmer-bouton="Annuler la programmation" data-confirmer-variante="danger">
                    @csrf
                    <x-marketing::bouton variante="secondaire" class="px-3 py-1.5">Annuler la programmation</x-marketing::bouton>
                </form>
            </div>
        </div>
    @endif

    @if ($etapesManquantes)
        <div class="mkt-carte">
            <x-marketing::vide icone="alerte" titre="La campagne n'est pas complète" texte="Complétez les étapes suivantes avant l'envoi.">
                @foreach ($etapesManquantes as $etape)
                    <x-marketing::bouton variante="secondaire" :href="route(\App\Models\Marketing\Campagne::ETAPES[$etape]['route'], $campagne)">{{ \App\Models\Marketing\Campagne::ETAPES[$etape]['libelle'] }}</x-marketing::bouton>
                @endforeach
            </x-marketing::vide>
        </div>
    @elseif ($nombre === 0)
        <div class="mkt-carte">
            <x-marketing::vide icone="personnes" titre="Aucun destinataire" texte="Aucun contact abonné ne correspond au ciblage.">
                <x-marketing::bouton :href="route('marketing.campagnes.ciblage', $campagne)">Modifier le ciblage</x-marketing::bouton>
            </x-marketing::vide>
        </div>
    @else
        <form method="POST" action="{{ route('marketing.campagnes.lancer', $campagne) }}" novalidate class="grid grid-cols-1 gap-6 xl:grid-cols-3"
              x-data="programmationCampagne({ quand: @js($quand), depassement: @js(old('depassement', $campagne->cible('limiter', false) ? 'limiter' : 'etaler')),
                        date: @js($dateDefaut), maintenant: @js($maintenantLocal), max: @js($maxLocal), nombre: {{ $nombre }}, duree: @js($duree),
                        plage: @js($plage), repeter: @js($repeter), frequence: @js(old('frequence', $campagne->recurrence['frequence'] ?? 'semaine')) })"
              :data-confirmer="resume()"
              data-confirmer-titre="Confirmer ?" data-confirmer-bouton="Confirmer" data-confirmer-variante="primaire">
            @csrf
            <div class="space-y-6 xl:col-span-2">

                @if ($depasse)
                    <div class="mkt-carte overflow-hidden ring-1 ring-amber-200">
                        <div class="flex items-start gap-3 bg-amber-50 px-5 py-4 text-amber-900">
                            <x-marketing::icone nom="alerte" class="mt-0.5 h-5 w-5 text-amber-500" />
                            <div>
                                <p class="font-semibold">{{ number_format($nombre, 0, ',', ' ') }} destinataires : plus que la limite de {{ $parCampagne }} par envoi</p>
                                <p class="mt-1 text-sm">Pour protéger la réputation de votre adresse d'envoi, choisissez comment procéder :</p>
                            </div>
                        </div>
                        <div class="space-y-2 p-5">
                            <label class="flex cursor-pointer gap-3 rounded-xl border px-4 py-3 text-sm transition" :class="depassement === 'etaler' ? 'border-orange-300 bg-orange-50/60' : 'border-slate-200 hover:bg-slate-50'">
                                <input type="radio" name="depassement" value="etaler" x-model="depassement" class="mt-0.5 h-4 w-4 border-slate-300 text-orange-500 focus:ring-orange-500">
                                <span>
                                    <span class="block font-semibold text-slate-800">Tout envoyer, étalé sur environ {{ $jours }} jours</span>
                                    <span class="block text-slate-500">{{ $parJour }} e-mails par jour au maximum, le reste part automatiquement les jours suivants.</span>
                                </span>
                            </label>
                            <label class="flex cursor-pointer gap-3 rounded-xl border px-4 py-3 text-sm transition" :class="depassement === 'limiter' ? 'border-orange-300 bg-orange-50/60' : 'border-slate-200 hover:bg-slate-50'">
                                <input type="radio" name="depassement" value="limiter" x-model="depassement" class="mt-0.5 h-4 w-4 border-slate-300 text-orange-500 focus:ring-orange-500">
                                <span>
                                    <span class="block font-semibold text-slate-800">N'envoyer qu'aux {{ $parCampagne }} premiers contacts</span>
                                    <span class="block text-slate-500">Les plus anciens contacts du ciblage. Les autres ne recevront pas cette campagne.</span>
                                </span>
                            </label>
                            @error('depassement')<p class="mkt-erreur">{{ $message }}</p>@enderror
                        </div>
                    </div>
                @endif

                <div class="mkt-carte">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h2 class="font-semibold text-slate-900">Quand envoyer ?</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Heure d'Abidjan (GMT). Plage d'envoi : {{ $plage['libelle'] }}.</p>
                    </div>
                    <div class="space-y-3 p-5">
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-4 py-3 text-sm transition" :class="quand === 'maintenant' ? 'border-orange-300 bg-orange-50/60' : 'border-slate-200 hover:bg-slate-50'">
                            <input type="radio" name="quand" value="maintenant" x-model="quand" class="h-4 w-4 border-slate-300 text-orange-500 focus:ring-orange-500">
                            <x-marketing::icone nom="avion" class="h-5 w-5 text-orange-500" />
                            <span class="font-semibold text-slate-800">Envoyer maintenant</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-4 py-3 text-sm transition" :class="quand === 'programmer' ? 'border-orange-300 bg-orange-50/60' : 'border-slate-200 hover:bg-slate-50'">
                            <input type="radio" name="quand" value="programmer" x-model="quand" class="h-4 w-4 border-slate-300 text-orange-500 focus:ring-orange-500">
                            <x-marketing::icone nom="horloge" class="h-5 w-5 text-bleu-600" />
                            <span class="font-semibold text-slate-800">Programmer l'envoi</span>
                        </label>

                        <div x-cloak x-show="quand === 'programmer'" x-transition class="space-y-4 rounded-xl bg-slate-50 p-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                                <div class="flex-1">
                                    <label for="programmee_le" class="mkt-label">Date et heure d'envoi</label>
                                    <input id="programmee_le" type="datetime-local" name="programmee_le" x-model="date" :min="maintenant" :max="max" :disabled="quand !== 'programmer'"
                                           @class(['mkt-input', 'mkt-input-erreur' => $errors->has('programmee_le')])>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" class="mkt-btn-secondaire px-3 py-2 text-xs" @click="raccourci('demain')">Demain 9h</button>
                                    <button type="button" class="mkt-btn-secondaire px-3 py-2 text-xs" @click="raccourci('lundi')">Lundi prochain 9h</button>
                                    <button type="button" class="mkt-btn-secondaire px-3 py-2 text-xs" @click="raccourci('heure')">Dans 1 heure</button>
                                </div>
                            </div>
                            @error('programmee_le')<p class="mkt-erreur">{{ $message }}</p>@enderror
                            <p x-show="erreurDate()" x-text="erreurDate()" class="mkt-erreur"></p>

                            <div x-show="!erreurDate() && horsPlage()" class="flex flex-col gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between">
                                <p class="flex items-start gap-2"><x-marketing::icone nom="alerte" class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" />
                                    <span>Cette heure est hors de la plage d'envoi : les e-mails attendront le <strong x-text="libelle(prochainCreneau())"></strong>.</span></p>
                                <button type="button" class="mkt-btn-secondaire shrink-0 px-3 py-1.5 text-xs" @click="date = prochainCreneau()">Utiliser ce créneau</button>
                            </div>

                            {{-- Récurrence --}}
                            <div class="border-t border-slate-200 pt-4">
                                <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-semibold text-slate-800">
                                    <input type="hidden" name="repeter" value="0">
                                    <input type="checkbox" name="repeter" value="1" x-model="repeter" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                                    Répéter cette campagne
                                </label>
                                <div x-show="repeter" x-transition class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label for="frequence" class="mkt-label">Fréquence</label>
                                        <select id="frequence" name="frequence" x-model="frequence" class="mkt-input" :disabled="!repeter">
                                            <option value="semaine">Chaque semaine (même jour, même heure)</option>
                                            <option value="mois">Chaque mois (même jour du mois, même heure)</option>
                                        </select>
                                        @error('frequence')<p class="mkt-erreur">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label for="fin_recurrence" class="mkt-label">Jusqu'au (facultatif)</label>
                                        <input id="fin_recurrence" type="date" name="fin_recurrence" value="{{ old('fin_recurrence', $campagne->recurrence['fin'] ?? '') }}" :min="date.slice(0, 10)" :disabled="!repeter" class="mkt-input">
                                        @error('fin_recurrence')<p class="mkt-erreur">{{ $message }}</p>@enderror
                                    </div>
                                    <p class="text-xs text-slate-500 sm:col-span-2">À chaque occurrence, une copie « {{ $campagne->nom }} — jj/mm/aaaa » est créée et envoyée, avec ses propres statistiques. Vous pouvez arrêter la récurrence à tout moment.</p>
                                </div>
                            </div>
                        </div>
                        @error('quand')<p class="mkt-erreur">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Résumé --}}
                <div class="flex items-start gap-3 rounded-xl border border-bleu-200 bg-bleu-50 px-4 py-3 text-sm text-bleu-800">
                    <x-marketing::icone nom="info" class="mt-0.5 h-5 w-5 shrink-0 text-bleu-600" />
                    <p x-text="resume()"></p>
                </div>
            </div>

            <div class="space-y-6">
                <div class="mkt-carte p-5">
                    <h2 class="font-semibold text-slate-900">Récapitulatif</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Objet</dt><dd class="truncate text-right font-medium text-slate-800">{{ $campagne->objet }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Destinataires</dt><dd class="font-medium text-slate-800">{{ number_format($nombre, 0, ',', ' ') }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Rythme</dt><dd class="text-right font-medium text-slate-800">1 e-mail toutes les {{ $delai }} s minimum</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Plafond du jour</dt><dd class="font-medium text-slate-800">{{ $plafond }} e-mails</dd></div>
                    </dl>
                </div>
                <x-marketing::bouton icone="avion" class="w-full">
                    <span x-text="quand === 'programmer' ? 'Programmer l\'envoi' : 'Envoyer la campagne'">Envoyer la campagne</span>
                </x-marketing::bouton>
                <x-marketing::bouton variante="secondaire" icone="oeil" :href="route('marketing.campagnes.apercu', $campagne)" class="w-full">Revoir l'aperçu</x-marketing::bouton>
            </div>
        </form>
    @endif
@endsection

@push('scripts')
<script>
    // Dates « naïves » en heure d'Abidjan (AAAA-MM-JJTHH:MM) : calculs en UTC pour ne pas dépendre du fuseau du navigateur.
    function programmationCampagne(o) {
        const lire = (v) => { const [d, h] = v.split('T'); const [a, m, j] = d.split('-').map(Number); const [hh, mm] = h.split(':').map(Number); return new Date(Date.UTC(a, m - 1, j, hh, mm)); };
        const ecrire = (d) => d.toISOString().slice(0, 16);
        const isoJour = (d) => ((d.getUTCDay() + 6) % 7) + 1; // 1 = lundi
        const hm = (d) => d.toISOString().slice(11, 16);
        return {
            ...o,
            raccourci(type) {
                const n = lire(this.maintenant);
                let d = new Date(n);
                if (type === 'heure') { d = new Date(n.getTime() + 3600000); d.setUTCMinutes(Math.ceil(d.getUTCMinutes() / 5) * 5, 0, 0); }
                else if (type === 'demain') { d.setUTCDate(d.getUTCDate() + 1); d.setUTCHours(9, 0, 0, 0); }
                else { const ecart = ((8 - isoJour(n)) % 7) || 7; d.setUTCDate(d.getUTCDate() + ecart); d.setUTCHours(9, 0, 0, 0); }
                this.date = ecrire(d);
            },
            erreurDate() {
                if (this.quand !== 'programmer') return '';
                if (!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/.test(this.date || '')) return 'Indiquez la date et l\'heure d\'envoi.';
                if (this.date <= this.maintenant) return 'La date d\'envoi doit être dans le futur.';
                if (this.date > this.max) return 'La date d\'envoi ne peut pas dépasser 6 mois.';
                return '';
            },
            horsPlage() {
                const d = lire(this.date);
                return !(this.plage.jours.includes(isoJour(d)) && hm(d) >= this.plage.debut && hm(d) < this.plage.fin);
            },
            prochainCreneau() {
                const d = lire(this.date);
                const [h, m] = this.plage.debut.split(':').map(Number);
                for (let i = 0; i <= 8; i++) {
                    const j = new Date(d); j.setUTCDate(j.getUTCDate() + i); j.setUTCHours(h, m, 0, 0);
                    if (this.plage.jours.includes(isoJour(j)) && j > d) return ecrire(j);
                }
                return this.date;
            },
            libelle(v) {
                const d = lire(v);
                const texte = new Intl.DateTimeFormat('fr-FR', { timeZone: 'UTC', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(d);
                return texte + ' à ' + hm(d);
            },
            resume() {
                const contacts = this.nombre + ' contact' + (this.nombre > 1 ? 's' : '');
                if (this.quand !== 'programmer') return 'Cette campagne sera envoyée maintenant à ' + contacts + '. Durée estimée de l\'envoi : ' + this.duree + '.';
                if (this.erreurDate()) return this.erreurDate();
                let texte = 'Cette campagne sera envoyée le ' + this.libelle(this.date) + ' à ' + contacts + ' (nombre recalculé au moment de l\'envoi). Durée estimée de l\'envoi : ' + this.duree + '.';
                if (this.horsPlage()) texte += ' Hors plage : premiers e-mails le ' + this.libelle(this.prochainCreneau()) + '.';
                if (this.repeter) texte += this.frequence === 'mois' ? ' Elle sera répétée chaque mois.' : ' Elle sera répétée chaque semaine.';
                return texte;
            },
        };
    }
</script>
@endpush
