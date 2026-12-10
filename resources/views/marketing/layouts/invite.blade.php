{{--
    Layout des pages publiques du dashboard marketing (connexion, mot de passe oublié).
    Usage : @extends('marketing.layouts.invite') + @section('titre') + @section('contenu')
--}}
<!DOCTYPE html>
<html lang="fr" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('titre') · Marketing MonProfChezMoi</title>
    <link rel="icon" href="{{ asset('asset/img/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/marketing.css', 'resources/js/marketing.js'])
</head>
<body class="h-full font-sans text-slate-800 antialiased">
    <div class="flex min-h-full">
        {{-- Panneau de présentation (grands écrans) --}}
        <div class="relative hidden w-[44%] overflow-hidden bg-bleu-900 lg:flex lg:flex-col lg:justify-between lg:p-12">
            <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-orange-500/20 blur-3xl"></div>
            <div class="absolute -bottom-32 -left-16 h-96 w-96 rounded-full bg-bleu-600/30 blur-3xl"></div>

            <div class="relative flex items-center gap-3">
                <img src="{{ asset('asset/img/logo.png') }}" alt="" class="h-11 w-11 rounded-xl bg-white p-1.5">
                <span class="leading-tight">
                    <span class="block font-bold text-white">MonProfChezMoi</span>
                    <span class="block text-sm font-semibold text-orange-400">Marketing</span>
                </span>
            </div>

            <div class="relative">
                <h2 class="text-3xl font-bold leading-tight text-white">Vos e-mails et vos tunnels de vente,<br>au même endroit.</h2>
                <ul class="mt-8 space-y-4 text-slate-300">
                    @foreach (['Contacts, tags et listes' => 'personnes', 'Campagnes et séquences automatiques' => 'avion', 'Pages de capture, de vente et de remerciement' => 'entonnoir'] as $texte => $icone)
                        <li class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 text-orange-400">
                                <x-marketing::icone :nom="$icone" class="h-5 w-5" />
                            </span>
                            {{ $texte }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <p class="relative text-sm text-slate-400">© {{ date('Y') }} MonProfChezMoi · Espace réservé à l'équipe</p>
        </div>

        {{-- Formulaire --}}
        <div class="flex flex-1 flex-col justify-center px-4 py-12 sm:px-6 lg:px-16">
            <div class="mx-auto w-full max-w-sm">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <img src="{{ asset('asset/img/logo.png') }}" alt="" class="h-10 w-10 rounded-xl border border-slate-200 bg-white p-1">
                    <span class="leading-tight">
                        <span class="block font-bold text-bleu-900">MonProfChezMoi</span>
                        <span class="block text-sm font-semibold text-orange-500">Marketing</span>
                    </span>
                </div>

                <x-marketing::flash />

                @yield('contenu')
            </div>
        </div>
    </div>
</body>
</html>
