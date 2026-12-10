@extends('marketing.layouts.app')

@section('titre', $campagne->nom)

@php
    $depasse = $nombre > $parCampagne;
    $parJour = min($parCampagne, $plafond);
    $quand = old('quand', $campagne->statut === 'programmee' ? 'programmer' : 'maintenant');
    $dateDefaut = old('programmee_le', ($campagne->programmee_le ?? now()->addDay()->setTime(9, 0))->format('Y-m-d\TH:i'));
@endphp

@section('contenu')
    @include('marketing.campagnes._etapes', ['etape' => 5])

    @if ($campagne->statut === 'programmee')
        <div class="mb-6 flex flex-col gap-3 rounded-xl border border-violet-200 bg-violet-50 px-4 py-3 text-sm text-violet-800 sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-2 font-medium"><x-marketing::icone nom="horloge" class="h-5 w-5" /> Programmée le {{ $campagne->programmee_le->format('d/m/Y à H:i') }}.</p>
            <form method="POST" action="{{ route('marketing.campagnes.annuler', $campagne) }}">
                @csrf
                <x-marketing::bouton variante="secondaire" class="px-3 py-1.5">Annuler la programmation</x-marketing::bouton>
            </form>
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
              x-data="{ quand: @js($quand), depassement: @js(old('depassement', $campagne->cible('limiter', false) ? 'limiter' : 'etaler')) }"
              data-confirmer="La campagne « {{ $campagne->nom }} » va être envoyée. Les e-mails partiront un par un, en respectant vos limites d'envoi."
              data-confirmer-titre="Confirmer l'envoi ?" data-confirmer-bouton="Confirmer" data-confirmer-variante="primaire">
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
                    <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">Quand envoyer ?</h2></div>
                    <div class="space-y-2 p-5">
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-4 py-3 text-sm transition" :class="quand === 'maintenant' ? 'border-orange-300 bg-orange-50/60' : 'border-slate-200 hover:bg-slate-50'">
                            <input type="radio" name="quand" value="maintenant" x-model="quand" class="h-4 w-4 border-slate-300 text-orange-500 focus:ring-orange-500">
                            <x-marketing::icone nom="avion" class="h-5 w-5 text-orange-500" />
                            <span class="font-semibold text-slate-800">Maintenant</span>
                        </label>
                        <label class="flex cursor-pointer flex-wrap items-center gap-3 rounded-xl border px-4 py-3 text-sm transition" :class="quand === 'programmer' ? 'border-orange-300 bg-orange-50/60' : 'border-slate-200 hover:bg-slate-50'">
                            <input type="radio" name="quand" value="programmer" x-model="quand" class="h-4 w-4 border-slate-300 text-orange-500 focus:ring-orange-500">
                            <x-marketing::icone nom="horloge" class="h-5 w-5 text-bleu-600" />
                            <span class="font-semibold text-slate-800">Programmer</span>
                            <input type="datetime-local" name="programmee_le" value="{{ $dateDefaut }}" min="{{ now()->format('Y-m-d\TH:i') }}"
                                   x-show="quand === 'programmer'" :disabled="quand !== 'programmer'"
                                   @class(['mkt-input w-full sm:ml-auto sm:w-auto', 'mkt-input-erreur' => $errors->has('programmee_le')])>
                        </label>
                        @error('quand')<p class="mkt-erreur">{{ $message }}</p>@enderror
                        @error('programmee_le')<p class="mkt-erreur">{{ $message }}</p>@enderror
                        <p class="pt-1 text-xs text-slate-500">Heure du serveur (Abidjan, GMT).</p>
                    </div>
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
