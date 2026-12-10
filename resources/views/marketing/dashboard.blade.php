@extends('marketing.layouts.app')

@section('titre', 'Tableau de bord')

@php
    $couleurs = [
        'orange' => 'bg-orange-50 text-orange-500',
        'bleu' => 'bg-bleu-50 text-bleu-600',
        'violet' => 'bg-violet-50 text-violet-600',
        'vert' => 'bg-emerald-50 text-emerald-600',
    ];
    $iconesPerformances = ['avion', 'oeil', 'cible', 'ajout-personne'];
@endphp

@section('contenu')
    {{-- Bandeau d'accueil --}}
    <div class="mkt-carte relative mb-6 overflow-hidden p-6 sm:p-8">
        <div class="absolute -right-10 -top-16 h-48 w-48 rounded-full bg-orange-100/70"></div>
        <div class="absolute -bottom-20 right-24 h-40 w-40 rounded-full bg-bleu-50"></div>
        <div class="relative">
            <p class="text-sm font-medium text-orange-600">{{ now()->locale('fr')->translatedFormat('l j F Y') }}</p>
            <h2 class="mt-1 text-2xl font-bold text-slate-900">Bonjour {{ auth('marketing')->user()->nom }} 👋</h2>
            <p class="mt-2 max-w-xl text-sm text-slate-500">
                Bienvenue dans votre espace marketing. Gérez vos contacts, envoyez vos campagnes et construisez vos tunnels de vente.
            </p>
        </div>
    </div>

    {{-- Chiffres clés --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($chiffres as $chiffre)
            <div class="mkt-carte p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        @if ($chiffre['route'])
                            <a href="{{ route($chiffre['route']) }}" class="text-sm font-medium text-slate-500 hover:text-bleu-600">{{ $chiffre['libelle'] }}</a>
                        @else
                            <p class="text-sm font-medium text-slate-500">{{ $chiffre['libelle'] }}</p>
                        @endif
                        <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ number_format($chiffre['valeur'], 0, ',', ' ') }}</p>
                    </div>
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl {{ $couleurs[$chiffre['couleur']] }}">
                        <x-marketing::icone :nom="$chiffre['icone']" class="h-6 w-6" />
                    </span>
                </div>
                <p class="mt-3 text-xs text-slate-400">{{ $chiffre['aide'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Performances e-mail --}}
        <div class="mkt-carte xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h3 class="font-semibold text-slate-900">Performances e-mail</h3>
                <x-marketing::badge couleur="gris">30 derniers jours</x-marketing::badge>
            </div>
            <div class="grid grid-cols-2 divide-slate-100 sm:grid-cols-4 sm:divide-x">
                @foreach ($performances as $i => $perf)
                    <div class="px-5 py-5">
                        <div class="flex items-center gap-2 text-slate-400">
                            <x-marketing::icone :nom="$iconesPerformances[$i]" class="h-4 w-4" />
                            <p class="text-xs font-medium uppercase tracking-wide">{{ $perf['libelle'] }}</p>
                        </div>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ $perf['valeur'] }}</p>
                    </div>
                @endforeach
            </div>
            <div class="border-t border-slate-100">
                <x-marketing::vide icone="graphique" titre="Pas encore de statistiques"
                                   texte="Les ouvertures et les clics de vos campagnes apparaîtront ici dès le premier envoi." />
            </div>
        </div>

        {{-- Pour bien démarrer --}}
        <div class="mkt-carte">
            <div class="border-b border-slate-100 px-5 py-4">
                <h3 class="font-semibold text-slate-900">Pour bien démarrer</h3>
                @php($faites = collect($etapes)->where('fait', true)->count())
                <p class="mt-0.5 text-sm text-slate-500">{{ $faites }} sur {{ count($etapes) }} étapes terminées</p>
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full bg-orange-500" style="width: {{ round($faites / count($etapes) * 100) }}%"></div>
                </div>
            </div>
            <ol class="divide-y divide-slate-100">
                @foreach ($etapes as $i => $etape)
                    <li class="flex items-start gap-3 px-5 py-4">
                        @if ($etape['fait'])
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white"><x-marketing::icone nom="coche" class="h-4 w-4" /></span>
                        @else
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border-2 border-slate-200 text-xs font-bold text-slate-400">{{ $i + 1 }}</span>
                        @endif
                        <div class="min-w-0">
                            @if ($etape['route'] && ! $etape['fait'])
                                <a href="{{ route($etape['route']) }}" class="text-sm font-semibold text-slate-800 hover:text-bleu-600">{{ $etape['titre'] }}</a>
                            @else
                                <p @class(['text-sm font-semibold', 'text-slate-400 line-through' => $etape['fait'], 'text-slate-800' => ! $etape['fait']])>{{ $etape['titre'] }}</p>
                            @endif
                            <p class="mt-0.5 text-sm text-slate-500">{{ $etape['texte'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>

    {{-- Activité récente --}}
    <div class="mkt-carte mt-6">
        <div class="border-b border-slate-100 px-5 py-4">
            <h3 class="font-semibold text-slate-900">Activité récente</h3>
        </div>
        <x-marketing::vide icone="horloge" titre="Aucune activité pour le moment"
                           texte="Les nouveaux contacts, les envois de campagnes et les inscriptions via vos tunnels s'afficheront ici." />
    </div>
@endsection
