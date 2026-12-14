{{--
    Layout du dashboard /marketing.
    Usage :
        @extends('marketing.layouts.app')
        @section('titre', 'Contacts')                   (barre du haut + onglet du navigateur)
        @section('sous-titre', 'Gérez vos abonnés')     (facultatif)
        @section('actions') ... @endsection             (boutons en haut à droite, facultatif)
        @section('contenu') ... @endsection
--}}
@php
    $utilisateur = auth('marketing')->user();

    // Menu : une entrée sans route est affichée « Bientôt » jusqu'à l'étape qui la construit.
    $menu = [
        ['libelle' => 'Tableau de bord', 'icone' => 'accueil', 'route' => 'marketing.dashboard', 'actif' => 'marketing.dashboard'],
        ['libelle' => 'Contacts', 'icone' => 'personnes', 'route' => 'marketing.contacts.index', 'actif' => ['marketing.contacts.*', 'marketing.imports.*']],
        ['libelle' => 'Tags & listes', 'icone' => 'etiquette', 'route' => 'marketing.tags.index', 'actif' => 'marketing.tags.*'],
        ['libelle' => 'Campagnes', 'icone' => 'avion', 'route' => 'marketing.campagnes.index', 'actif' => 'marketing.campagnes.*'],
        ['libelle' => 'Calendrier', 'icone' => 'calendrier', 'route' => 'marketing.calendrier', 'actif' => 'marketing.calendrier*'],
        ['libelle' => 'Séquences', 'icone' => 'eclair', 'route' => 'marketing.sequences.index', 'actif' => 'marketing.sequences.*'],
        ['libelle' => 'Tunnels', 'icone' => 'entonnoir', 'route' => 'marketing.tunnels.index', 'actif' => 'marketing.tunnels.*'],
    ];
    $menuBas = [
        ['libelle' => 'Paramètres', 'icone' => 'reglages', 'route' => 'marketing.settings.index', 'actif' => 'marketing.settings.*'],
    ];
@endphp
<!DOCTYPE html>
<html lang="fr" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('titre', 'Tableau de bord') · Marketing MonProfChezMoi</title>
    <link rel="icon" href="{{ asset('asset/img/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/marketing.css', 'resources/js/marketing.js'])
    @stack('styles')
</head>
<body class="h-full font-sans text-slate-800 antialiased" x-data="{ menuOuvert: false }" @keydown.escape.window="menuOuvert = false">

    {{-- Fond sombre derrière le menu sur mobile --}}
    <div x-cloak x-show="menuOuvert" x-transition.opacity @click="menuOuvert = false"
         class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-sm lg:hidden"></div>

    {{-- ===== SIDEBAR ===== --}}
    <aside class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:translate-x-0"
           :class="menuOuvert ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'" aria-label="Menu du dashboard marketing">
        <div class="flex h-16 shrink-0 items-center justify-between gap-3 border-b border-slate-100 px-5">
            <a href="{{ route('marketing.dashboard') }}" class="flex items-center gap-3">
                <img src="{{ asset('asset/img/logo.png') }}" alt="" class="h-9 w-9 rounded-xl border border-slate-100 bg-white p-1">
                <span class="leading-tight">
                    <span class="block text-sm font-bold text-bleu-900">MonProfChezMoi</span>
                    <span class="block text-xs font-semibold text-orange-500">Marketing</span>
                </span>
            </a>
            <button type="button" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 lg:hidden" @click="menuOuvert = false">
                <x-marketing::icone nom="croix" />
                <span class="sr-only">Fermer le menu</span>
            </button>
        </div>

        <nav class="flex flex-1 flex-col overflow-y-auto px-3 py-4">
            <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Menu</p>
            <ul class="space-y-1">
                @foreach ($menu as $item)
                    @include('marketing.layouts.partials.lien-menu', ['item' => $item])
                @endforeach
            </ul>

            <ul class="mt-auto space-y-1 border-t border-slate-100 pt-4">
                @foreach ($menuBas as $item)
                    @include('marketing.layouts.partials.lien-menu', ['item' => $item])
                @endforeach
            </ul>
        </nav>
    </aside>

    {{-- ===== CONTENU ===== --}}
    <div class="flex min-h-full flex-col lg:pl-64">

        {{-- Barre du haut --}}
        <header class="sticky top-0 z-30 flex h-16 shrink-0 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6 lg:px-8">
            <button type="button" class="-ml-1 rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden" @click="menuOuvert = true">
                <x-marketing::icone nom="menu" class="h-6 w-6" />
                <span class="sr-only">Ouvrir le menu</span>
            </button>

            <h1 class="min-w-0 flex-1 truncate text-base font-semibold text-slate-900 sm:text-lg">@yield('titre', 'Tableau de bord')</h1>

            {{-- Menu profil --}}
            <div class="relative" x-data="{ ouvert: false }" @click.outside="ouvert = false" @keydown.escape="ouvert = false">
                <button type="button" @click="ouvert = !ouvert" :aria-expanded="ouvert"
                        class="flex items-center gap-2.5 rounded-xl p-1 pr-2 transition hover:bg-slate-100">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-orange-400 to-orange-600 text-sm font-bold text-white">
                        {{ $utilisateur->initiales() }}
                    </span>
                    <span class="hidden text-left leading-tight sm:block">
                        <span class="block max-w-[10rem] truncate text-sm font-semibold text-slate-800">{{ $utilisateur->nom }}</span>
                        <span class="block text-xs text-slate-500">{{ $utilisateur->libelleRole() }}</span>
                    </span>
                    <x-marketing::icone nom="chevron-bas" class="hidden h-4 w-4 text-slate-400 sm:block" />
                </button>

                <div x-cloak x-show="ouvert" x-transition.origin.top.right
                     class="absolute right-0 mt-2 w-64 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-flottant">
                    <div class="border-b border-slate-100 px-4 py-3">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $utilisateur->nom }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $utilisateur->email }}</p>
                        <x-marketing::badge :couleur="$utilisateur->estAdmin() ? 'orange' : 'bleu'" class="mt-2">{{ $utilisateur->libelleRole() }}</x-marketing::badge>
                    </div>
                    <div class="p-1.5">
                        <a href="{{ route('marketing.profil') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 hover:text-bleu-600">
                            <x-marketing::icone nom="utilisateur" class="h-4 w-4" /> Mon profil
                        </a>
                        <a href="{{ route('marketing.settings.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 hover:text-bleu-600">
                            <x-marketing::icone nom="reglages" class="h-4 w-4" /> Paramètres email
                        </a>
                        <form method="POST" action="{{ route('marketing.logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-red-600 transition hover:bg-red-50">
                                <x-marketing::icone nom="sortie" class="h-4 w-4" /> Se déconnecter
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-7xl">
                <x-marketing::flash />

                @hasSection('actions')
                    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm text-slate-500">@yield('sous-titre')</p>
                        <div class="flex flex-wrap gap-2">@yield('actions')</div>
                    </div>
                @elseif (View::hasSection('sous-titre'))
                    <p class="mb-6 text-sm text-slate-500">@yield('sous-titre')</p>
                @endif

                @yield('contenu')
            </div>
        </main>
    </div>

    <x-marketing::modale-confirmation />

    @stack('scripts')
</body>
</html>
