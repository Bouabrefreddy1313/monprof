@extends('marketing.layouts.app')

@section('titre', 'Tableau de bord')

@push('styles')
    @vite('resources/js/marketing-graphique.js')
@endpush

@php
    $couleurs = [
        'orange' => 'bg-orange-50 text-orange-500',
        'bleu' => 'bg-bleu-50 text-bleu-600',
        'violet' => 'bg-violet-50 text-violet-600',
        'vert' => 'bg-emerald-50 text-emerald-600',
    ];
    $totalSerie = $serie->sum('n');
    $faites = collect($etapes)->where('fait', true)->count();
@endphp

@section('contenu')
    {{-- Bienvenue + raccourcis --}}
    <div class="mkt-carte relative mb-6 overflow-hidden p-5 sm:p-6">
        <div class="absolute -right-10 -top-16 h-48 w-48 rounded-full bg-orange-100/70" aria-hidden="true"></div>
        <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-sm font-medium text-orange-600">{{ now()->locale('fr')->translatedFormat('l j F Y') }}</p>
                <h2 class="mt-1 text-2xl font-bold text-slate-900">Bonjour {{ auth('marketing')->user()->nom }}</h2>
                <p class="mt-1 text-sm text-slate-500">Voici l'activité de votre marketing sur les 30 derniers jours.</p>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row">
                <x-marketing::bouton icone="avion" :href="route('marketing.campagnes.create')">Nouvelle campagne</x-marketing::bouton>
                <x-marketing::bouton variante="bleu" icone="import" :href="route('marketing.imports.index')">Importer des contacts</x-marketing::bouton>
                <x-marketing::bouton variante="secondaire" icone="entonnoir" :href="route('marketing.tunnels.create')">Nouveau tunnel</x-marketing::bouton>
            </div>
        </div>
    </div>

    {{-- Campagnes programmées qui ne sont pas parties (cron arrêté plus de 24 h) --}}
    @foreach ($enRetard as $campagne)
        <div class="mb-4 flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between" role="alert">
            <p class="flex items-start gap-2"><x-marketing::icone nom="alerte" class="mt-0.5 h-5 w-5 shrink-0 text-amber-500" />
                <span>« {{ $campagne->nom }} » aurait dû partir le {{ \App\Services\Marketing\Fuseau::long($campagne->programmee_le) }} — l'envoyer maintenant ?</span></p>
            <x-marketing::bouton variante="secondaire" class="shrink-0 px-3 py-1.5" :href="route('marketing.campagnes.show', $campagne)">Voir la campagne</x-marketing::bouton>
        </div>
    @endforeach

    {{-- Prochains envois --}}
    <div class="mkt-carte mb-6" x-data="{ maintenant: Date.now() }" x-init="setInterval(() => maintenant = Date.now(), 30000)">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <h2 class="flex items-center gap-2 font-semibold text-slate-900"><x-marketing::icone nom="calendrier" class="h-5 w-5 text-orange-500" /> Prochains envois</h2>
            <a href="{{ route('marketing.calendrier') }}" class="mkt-lien text-sm">Voir le calendrier</a>
        </div>
        @if ($prochains->isEmpty())
            <p class="px-5 py-6 text-sm text-slate-500">Aucune campagne programmée. <a href="{{ route('marketing.campagnes.create') }}" class="mkt-lien">Créer une campagne</a></p>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($prochains as $campagne)
                    <li>
                        <a href="{{ route('marketing.campagnes.show', $campagne) }}" class="flex flex-col gap-1 px-5 py-3 hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between">
                            <span class="min-w-0">
                                <span class="block truncate font-medium text-slate-800">{{ $campagne->estRecurrente() ? '↻ ' : '' }}{{ $campagne->nom }}</span>
                                <span class="text-xs text-slate-500">{{ \App\Services\Marketing\Fuseau::long($campagne->programmee_le) }} · {{ $campagne->estimation }} destinataire{{ $campagne->estimation > 1 ? 's' : '' }}</span>
                            </span>
                            <x-marketing::badge couleur="violet" :point="false" class="shrink-0" x-data="{ cible: {{ $campagne->programmee_le->getTimestamp() * 1000 }} }"
                                x-text="(() => { const m = Math.round((cible - maintenant) / 60000); if (m < 1) return 'imminent'; if (m < 60) return 'dans ' + m + ' min'; if (m < 1440) return 'dans ' + Math.floor(m / 60) + ' h ' + String(m % 60).padStart(2, '0'); return 'dans ' + Math.floor(m / 1440) + ' j ' + Math.floor((m % 1440) / 60) + ' h'; })()">
                                {{ \App\Services\Marketing\Fuseau::compteARebours($campagne->programmee_le) }}
                            </x-marketing::badge>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">
        @foreach ($indicateurs as $indicateur)
            <a href="{{ route($indicateur['route']) }}" class="mkt-carte group flex items-start justify-between gap-3 p-4 transition hover:border-orange-200 sm:p-5">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500 group-hover:text-bleu-600 sm:text-sm">{{ $indicateur['libelle'] }}</p>
                    <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ $indicateur['valeur'] }}</p>
                    <p class="mt-1 text-xs text-slate-400 sm:truncate">{{ $indicateur['detail'] }}</p>
                </div>
                <span class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-xl sm:flex {{ $couleurs[$indicateur['couleur']] }}">
                    <x-marketing::icone :nom="$indicateur['icone']" class="h-6 w-6" />
                </span>
            </a>
        @endforeach
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Graphique --}}
        <div class="mkt-carte {{ $faites < count($etapes) ? 'xl:col-span-2' : 'xl:col-span-3' }}">
            <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-slate-100 px-5 py-4">
                <h3 class="font-semibold text-slate-900">Nouveaux contacts par jour</h3>
                <p class="text-sm text-slate-500">30 derniers jours · <strong class="text-slate-800">{{ number_format($totalSerie, 0, ',', ' ') }}</strong> au total</p>
            </div>
            <div class="p-5">
                <div class="relative h-64">
                    <canvas data-graphique-contacts="{{ json_encode($serie->values()) }}" role="img"
                            aria-label="Diagramme en barres : {{ $totalSerie }} nouveaux contacts sur les 30 derniers jours"></canvas>
                </div>
                @if ($totalSerie === 0)
                    <p class="mt-3 text-center text-sm text-slate-400">Aucun nouveau contact sur la période : importez des contacts ou publiez un tunnel.</p>
                @endif
                <details class="mt-4 text-sm">
                    <summary class="cursor-pointer font-medium text-bleu-600 hover:underline">Voir les données jour par jour</summary>
                    <div class="mt-3 max-h-60 overflow-y-auto rounded-xl border border-slate-100">
                        <table class="min-w-full text-sm">
                            <thead class="sticky top-0 bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr><th class="px-4 py-2">Jour</th><th class="px-4 py-2 text-right">Nouveaux contacts</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($serie->reverse() as $point)
                                    <tr><td class="px-4 py-1.5 text-slate-600">{{ ucfirst($point['libelle_long']) }}</td><td class="px-4 py-1.5 text-right font-medium text-slate-800">{{ $point['n'] }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </div>
        </div>

        {{-- Pour bien démarrer (masqué une fois tout fait) --}}
        @if ($faites < count($etapes))
            <div class="mkt-carte">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="font-semibold text-slate-900">Pour bien démarrer</h3>
                    <p class="mt-0.5 text-sm text-slate-500">{{ $faites }} sur {{ count($etapes) }} étapes terminées</p>
                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-orange-500" style="width: {{ round($faites / count($etapes) * 100) }}%"></div>
                    </div>
                </div>
                <ol class="divide-y divide-slate-100">
                    @foreach ($etapes as $i => $etape)
                        <li class="flex items-center gap-3 px-5 py-3">
                            @if ($etape['fait'])
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white"><x-marketing::icone nom="coche" class="h-4 w-4" /></span>
                                <span class="text-sm font-medium text-slate-400 line-through">{{ $etape['titre'] }}</span>
                            @else
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 border-slate-200 text-xs font-bold text-slate-400">{{ $i + 1 }}</span>
                                <a href="{{ route($etape['route']) }}" class="text-sm font-medium text-slate-800 hover:text-bleu-600">{{ $etape['titre'] }}</a>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-5">
        {{-- Dernières campagnes --}}
        <div class="mkt-carte xl:col-span-3">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h3 class="font-semibold text-slate-900">Dernières campagnes</h3>
                <a href="{{ route('marketing.campagnes.index') }}" class="mkt-lien text-sm">Toutes</a>
            </div>
            @if ($campagnes->isEmpty())
                <x-marketing::vide icone="avion" titre="Aucune campagne envoyée" texte="Vos campagnes et leurs résultats apparaîtront ici.">
                    <x-marketing::bouton icone="plus" :href="route('marketing.campagnes.create')">Créer une campagne</x-marketing::bouton>
                </x-marketing::vide>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <th class="px-5 py-3">Campagne</th>
                                <th class="hidden px-3 py-3 sm:table-cell">Statut</th>
                                <th class="hidden px-3 py-3 text-right sm:table-cell">Envoyés</th>
                                <th class="px-3 py-3 text-right">Ouv.</th>
                                <th class="px-5 py-3 text-right">Clic</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($campagnes as $campagne)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="max-w-[8.5rem] px-5 py-3 sm:max-w-[14rem]">
                                        <a href="{{ route('marketing.campagnes.show', $campagne) }}" class="block truncate font-semibold text-slate-800 hover:text-bleu-600">{{ $campagne->nom }}</a>
                                        <span class="block text-xs text-slate-500">{{ ($campagne->envoyee_le ?? $campagne->programmee_le)?->format('d/m/Y') }}</span>
                                    </td>
                                    <td class="hidden px-3 py-3 sm:table-cell"><x-marketing::badge :couleur="$campagne->couleurStatut()">{{ $campagne->libelleStatut() }}</x-marketing::badge></td>
                                    <td class="hidden px-3 py-3 text-right text-slate-700 sm:table-cell">{{ $campagne->nb_envoyes }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right font-medium text-slate-800">{{ \App\Services\Marketing\Format::pourcent($campagne->nb_ouverts, $campagne->nb_envoyes) }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right font-medium text-slate-800">{{ \App\Services\Marketing\Format::pourcent($campagne->nb_cliques, $campagne->nb_envoyes) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Tunnels les plus performants --}}
        <div class="mkt-carte xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h3 class="font-semibold text-slate-900">Tunnels les plus performants</h3>
                <a href="{{ route('marketing.tunnels.index') }}" class="mkt-lien text-sm">Tous</a>
            </div>
            @if ($tunnels->isEmpty())
                <x-marketing::vide icone="entonnoir" titre="Aucun tunnel publié" texte="Publiez une page de capture pour collecter des contacts.">
                    <x-marketing::bouton icone="plus" :href="route('marketing.tunnels.create')">Créer un tunnel</x-marketing::bouton>
                </x-marketing::vide>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($tunnels as $ligne)
                        <li class="px-5 py-3">
                            <div class="flex items-center justify-between gap-3">
                                <a href="{{ route('marketing.tunnels.show', $ligne->tunnel) }}" class="min-w-0 truncate text-sm font-semibold text-slate-800 hover:text-bleu-600">{{ $ligne->tunnel->nom }}</a>
                                @if ($ligne->taux !== null)
                                    <span class="shrink-0 text-sm font-bold text-orange-600" title="Taux de conversion">{{ $ligne->taux }}</span>
                                @endif
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $ligne->visiteurs }} visiteur(s) · {{ $ligne->contacts }} contact(s) sur 30 jours</p>
                            @if ($ligne->taux !== null)
                                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                    <div class="h-full rounded-full bg-orange-500" style="width: {{ $ligne->largeur }}%"></div>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endsection
