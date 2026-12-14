{{--
    Layout unique du dashboard /admin.
    Usage :
        @extends('admin.layouts.app')
        @section('titre', 'Commandes')                  (nom de la page, barre du haut + onglet du navigateur)
        @section('actions') ... @endsection             (boutons en haut à droite, facultatif)
        @section('contenu') ... @endsection
--}}
@php
    $groupesMenu = \App\Services\Admin\Menu::groupes($equipe);
    $notificationsNonLues = \Illuminate\Support\Facades\Schema::hasTable('notifications')
        ? \Illuminate\Support\Facades\DB::table('notifications')->whereNull('read_at')->count()
        : 0;
@endphp
<!DOCTYPE html>
<html lang="fr" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('titre', 'Dashboard') · Administration MonProfChezMoi</title>
    <link rel="icon" href="{{ asset('asset/img/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    @stack('styles')
</head>
<body class="h-full font-admin text-slate-800 antialiased" x-data="{ menuOuvert: false }" @keydown.escape.window="menuOuvert = false">

    {{-- Fond sombre derrière le menu sur mobile --}}
    <div x-cloak x-show="menuOuvert" x-transition.opacity @click="menuOuvert = false"
         class="adm-pas-imprimer fixed inset-0 z-40 bg-marque-bleu/60 backdrop-blur-sm lg:hidden"></div>

    {{-- ===== SIDEBAR ===== --}}
    <aside class="adm-pas-imprimer fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col bg-marque-bleu transition-transform duration-200 lg:translate-x-0"
           :class="menuOuvert ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'" aria-label="Menu du dashboard">
        <div class="flex h-16 shrink-0 items-center justify-between gap-3 border-b border-white/10 px-5">
            <a href="{{ route('admin.accueil') }}" class="flex items-center gap-3">
                <img src="{{ asset('asset/img/logo.png') }}" alt="" class="h-9 w-9 rounded-xl bg-white p-1">
                <span class="leading-tight">
                    <span class="block text-sm font-black text-white">MonProfChezMoi</span>
                    <span class="block text-xs font-semibold text-marque-orange">Administration</span>
                </span>
            </a>
            <button type="button" class="rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white lg:hidden" @click="menuOuvert = false">
                <x-admin::icone nom="croix" />
                <span class="sr-only">Fermer le menu</span>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4">
            @foreach ($groupesMenu as $groupe)
                @if ($groupe['titre'])
                    <div class="mx-3 mb-3 mt-5 border-t border-white/10 pt-4">
                        <p class="text-[11px] font-black uppercase tracking-[0.14em] text-marque-orange">{{ $groupe['titre'] }}</p>
                        <p class="mt-0.5 text-xs font-semibold text-slate-400">{{ $groupe['sous_titre'] }}</p>
                    </div>
                @endif
                <ul class="space-y-1">
                    @foreach ($groupe['items'] as $item)
                        <li>
                            <a href="{{ $item['url'] }}"
                               @class([
                                   'group relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold transition',
                                   'bg-white/10 text-white' => $item['actif'],
                                   'text-slate-300 hover:bg-white/5 hover:text-white' => ! $item['actif'],
                               ])
                               @if ($item['actif']) aria-current="page" @endif>
                                @if ($item['actif'])
                                    <span class="absolute inset-y-2 left-0 w-1 rounded-r-full bg-marque-orange"></span>
                                @endif
                                <x-admin::icone :nom="$item['icone']" @class(['h-5 w-5', 'text-marque-orange' => $item['actif'], 'text-slate-400 group-hover:text-slate-200' => ! $item['actif']]) />
                                <span class="flex-1">{{ $item['libelle'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </nav>

        <div class="border-t border-white/10 p-4 text-xs text-slate-400">
            <a href="{{ url('/') }}" target="_blank" class="inline-flex items-center gap-1.5 font-semibold hover:text-white">
                <x-admin::icone nom="lien" class="h-4 w-4" /> Voir le site
            </a>
        </div>
    </aside>

    {{-- ===== ZONE PRINCIPALE ===== --}}
    <div class="lg:pl-72">
        {{-- Barre du haut --}}
        <header class="adm-pas-imprimer sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6">
            <button type="button" class="-ml-1 rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" @click="menuOuvert = true">
                <x-admin::icone nom="menu" class="h-6 w-6" />
                <span class="sr-only">Ouvrir le menu</span>
            </button>

            <h1 class="min-w-0 flex-1 truncate text-lg font-black text-marque-bleu sm:text-xl">@yield('titre', 'Dashboard')</h1>

            @if ($equipe->estAdmin())
                <a href="{{ route('admin.ressources.index', ['notifications', 'f' => ['read_at' => '0']]) }}" class="relative rounded-xl p-2 text-slate-500 hover:bg-slate-100 hover:text-marque-bleu" title="Notifications">
                    <x-admin::icone nom="cloche" class="h-6 w-6" />
                    @if ($notificationsNonLues)
                        <span class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-marque-orange px-1 text-[10px] font-black text-white">{{ $notificationsNonLues }}</span>
                    @endif
                    <span class="sr-only">{{ $notificationsNonLues }} notification(s) non lue(s)</span>
                </a>
            @endif

            <div class="flex items-center gap-3 border-l border-slate-200 pl-3">
                <span class="hidden h-9 w-9 items-center justify-center rounded-full bg-marque-orange-clair text-sm font-black text-marque-orange sm:flex">{{ $equipe->initiales() }}</span>
                <span class="hidden leading-tight sm:block">
                    <span class="block max-w-[12rem] truncate text-sm font-extrabold text-marque-bleu">{{ $equipe->nom() }}</span>
                    <span @class([
                        'mt-0.5 inline-flex rounded-full px-2 py-0.5 text-[11px] font-extrabold ring-1',
                        'bg-marque-bleu-clair text-marque-bleu-vif ring-blue-600/20' => $equipe->estAdmin(),
                        'bg-marque-orange-clair text-marque-orange-fonce ring-orange-600/20' => ! $equipe->estAdmin(),
                    ])>{{ $equipe->roleLibelle() }}</span>
                </span>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="adm-btn-secondaire adm-btn-sm" title="Se déconnecter">
                        <x-admin::icone nom="sortie" class="h-4 w-4" />
                        <span class="hidden md:inline">Déconnexion</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="adm-zone-impression mx-auto max-w-[96rem] px-4 py-6 sm:px-6 lg:px-8">
            {{-- Messages --}}
            @php($stylesMessages = ['ok' => 'bg-emerald-50 text-emerald-800 ring-emerald-200', 'ko' => 'bg-red-50 text-red-800 ring-red-200'])
            @foreach (['succes' => 'ok', 'success' => 'ok', 'erreur' => 'ko', 'error' => 'ko'] as $cle => $genre)
                @if (session($cle))
                    <div x-data="{ v: true }" x-show="v" x-transition
                         class="adm-pas-imprimer mb-5 flex items-start gap-3 rounded-2xl p-4 text-sm font-semibold ring-1 {{ $stylesMessages[$genre] }}" role="status">
                        <x-admin::icone :nom="$genre === 'ko' ? 'interdit' : 'coche'" class="mt-0.5 h-5 w-5" />
                        <span class="flex-1">{{ session($cle) }}</span>
                        <button type="button" @click="v = false" class="opacity-60 hover:opacity-100"><x-admin::icone nom="croix" class="h-4 w-4" /><span class="sr-only">Fermer</span></button>
                    </div>
                @endif
            @endforeach

            @if ($errors->any())
                <div class="adm-pas-imprimer mb-5 rounded-2xl bg-red-50 p-4 text-sm text-red-800 ring-1 ring-red-200" role="alert">
                    <p class="font-extrabold">Merci de corriger les points suivants :</p>
                    <ul class="mt-1 list-inside list-disc">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @hasSection('actions')
                <div class="adm-pas-imprimer mb-6 flex flex-wrap items-center justify-end gap-2">@yield('actions')</div>
            @endif

            @yield('contenu')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
