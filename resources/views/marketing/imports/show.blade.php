@extends('marketing.layouts.app')

@section('titre', 'Importer des contacts')

@php
    $etatInitial = [
        'statut' => $import->statut,
        'libelle' => $import->libelleStatut(),
        'fini' => $import->estFini(),
        'pourcentage' => $import->pourcentage(),
        'traitees' => $import->lignes_traitees,
        'total' => $import->total_lignes,
        'importes' => $import->nb_importes,
        'mis_a_jour' => $import->nb_mis_a_jour,
        'ignores' => $import->nb_ignores,
        'rejetes' => $import->nb_rejetes,
    ];
    $rejets = collect($import->rejets ?? []);
    $resultats = [
        ['cle' => 'importes', 'libelle' => 'Importés', 'icone' => 'ajout-personne', 'classes' => 'bg-emerald-50 text-emerald-600'],
        ['cle' => 'mis_a_jour', 'libelle' => 'Mis à jour', 'icone' => 'crayon', 'classes' => 'bg-bleu-50 text-bleu-600'],
        ['cle' => 'ignores', 'libelle' => 'Ignorés', 'icone' => 'interdit', 'classes' => 'bg-amber-50 text-amber-600'],
        ['cle' => 'rejetes', 'libelle' => 'Rejetés', 'icone' => 'alerte', 'classes' => 'bg-red-50 text-red-600'],
    ];
@endphp

@section('contenu')
    <a href="{{ route('marketing.imports.index') }}" class="mkt-lien mb-4 inline-flex items-center gap-1.5 text-sm">
        <x-marketing::icone nom="fleche-gauche" class="h-4 w-4" /> Tous les imports
    </a>

    @include('marketing.imports._etapes', ['etape' => 4])

    <div x-data="suiviImport(@js(route('marketing.imports.progression', $import)), @js($etatInitial))" class="space-y-6">

        {{-- Avancement --}}
        <div class="mkt-carte p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="truncate font-semibold text-slate-900">{{ $import->fichier_original }}</p>
                    <p class="mt-0.5 text-sm text-slate-500">
                        Lancé le {{ $import->created_at->format('d/m/Y à H:i') }} par {{ $import->utilisateur?->nom ?? '—' }}
                        @if ($import->termine_at) · terminé le {{ $import->termine_at->format('d/m/Y à H:i') }} @endif
                    </p>
                </div>
                <span class="inline-flex items-center gap-2 self-start rounded-full px-3 py-1 text-sm font-semibold"
                      :class="{
                          'bg-amber-50 text-amber-700': etat.statut === 'en_attente',
                          'bg-bleu-50 text-bleu-700': etat.statut === 'en_cours',
                          'bg-emerald-50 text-emerald-700': etat.statut === 'termine',
                          'bg-red-50 text-red-700': etat.statut === 'echec',
                      }">
                    <span x-show="!etat.fini" class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-r-transparent"></span>
                    <span x-text="etat.libelle"></span>
                </span>
            </div>

            <div class="mt-5">
                <div class="mb-1.5 flex justify-between text-sm">
                    <span class="text-slate-600"><span x-text="etat.traitees.toLocaleString('fr-FR')"></span> / <span x-text="etat.total.toLocaleString('fr-FR')"></span> lignes traitées</span>
                    <span class="font-semibold text-slate-800" x-text="etat.pourcentage + ' %'"></span>
                </div>
                <div class="h-2.5 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full transition-all duration-500"
                         :class="etat.statut === 'echec' ? 'bg-red-500' : (etat.fini ? 'bg-emerald-500' : 'bg-orange-500')"
                         :style="`width: ${etat.pourcentage}%`"></div>
                </div>
                <p x-show="etat.statut === 'en_attente'" class="mt-3 text-sm text-slate-500">
                    L'import démarre au prochain passage de la tâche planifiée (moins d'une minute en temps normal). Vous pouvez quitter cette page.
                </p>
                <p x-show="etat.statut === 'en_cours'" class="mt-3 text-sm text-slate-500">Traitement en cours… vous pouvez quitter cette page, l'import continue.</p>
            </div>

            @if ($import->statut === 'echec')
                <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <p class="font-semibold">L'import a échoué.</p>
                    <p class="mt-1">{{ $import->erreur }}</p>
                    <p class="mt-1 text-red-700">Les lignes traitées avant l'erreur ont bien été enregistrées. Corrigez le fichier puis relancez un import (les contacts existants seront reconnus).</p>
                </div>
            @endif
        </div>

        {{-- Résultats --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ($resultats as $resultat)
                <div class="mkt-carte p-5">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">{{ $resultat['libelle'] }}</p>
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg {{ $resultat['classes'] }}">
                            <x-marketing::icone :nom="$resultat['icone']" class="h-5 w-5" />
                        </span>
                    </div>
                    <p class="mt-2 text-3xl font-bold text-slate-900" x-text="etat.{{ $resultat['cle'] }}.toLocaleString('fr-FR')">{{ $etatInitial[$resultat['cle']] }}</p>
                </div>
            @endforeach
        </div>

        @if ($tags->isNotEmpty() || $listes->isNotEmpty())
            <div class="mkt-carte flex flex-wrap items-center gap-2 p-5 text-sm">
                <span class="text-slate-500">Ajoutés à :</span>
                @foreach ($tags as $tag)
                    <x-marketing::badge :couleur="$tag->couleur" :point="false">{{ $tag->nom }}</x-marketing::badge>
                @endforeach
                @foreach ($listes as $liste)
                    <x-marketing::badge couleur="bleu" :point="false"><x-marketing::icone nom="liste" class="h-3 w-3" /> {{ $liste->nom }}</x-marketing::badge>
                @endforeach
            </div>
        @endif

        {{-- Lignes non importées --}}
        @if ($import->estFini())
            <div class="mkt-carte">
                <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="font-semibold text-slate-900">Lignes non importées</h2>
                        <p class="mt-0.5 text-sm text-slate-500">Lignes rejetées ou ignorées, avec la raison.</p>
                    </div>
                    @if ($rejets->isNotEmpty())
                        <x-marketing::bouton variante="secondaire" icone="telechargement" :href="route('marketing.imports.rejets', $import)">Télécharger (CSV)</x-marketing::bouton>
                    @endif
                </div>
                @if ($rejets->isEmpty())
                    <x-marketing::vide icone="coche-cercle" titre="Toutes les lignes ont été importées" texte="Aucune ligne rejetée ni ignorée." />
                @else
                    <div class="max-h-[28rem] overflow-auto">
                        <table class="min-w-full text-sm">
                            <thead class="sticky top-0 bg-white">
                                <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <th class="px-5 py-3">Ligne</th>
                                    <th class="px-3 py-3">E-mail</th>
                                    <th class="px-5 py-3">Raison</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($rejets->take(200) as $rejet)
                                    <tr>
                                        <td class="px-5 py-2.5 text-slate-500">{{ $rejet['ligne'] }}</td>
                                        <td class="max-w-xs truncate px-3 py-2.5 text-slate-700">{{ $rejet['email'] ?: '—' }}</td>
                                        <td class="px-5 py-2.5">
                                            <x-marketing::badge :couleur="in_array($rejet['raison'], ['E-mail manquant', 'E-mail invalide']) ? 'rouge' : 'jaune'">{{ $rejet['raison'] }}</x-marketing::badge>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($rejets->count() > 200)
                        <p class="border-t border-slate-100 px-5 py-3 text-sm text-slate-500">200 premières lignes affichées sur {{ number_format($rejets->count(), 0, ',', ' ') }} : téléchargez le CSV pour la liste complète.</p>
                    @endif
                @endif
            </div>

            <div class="flex flex-wrap justify-end gap-2">
                <x-marketing::bouton variante="secondaire" icone="import" :href="route('marketing.imports.index')">Nouvel import</x-marketing::bouton>
                <x-marketing::bouton icone="personnes" :href="route('marketing.contacts.index')">Voir les contacts</x-marketing::bouton>
            </div>
        @endif
    </div>
@endsection
