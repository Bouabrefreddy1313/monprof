{{-- Layout des pages publiques du module marketing (désinscription…). Usage : @extends('marketing.public.layout') + @section('titre') + @section('contenu') --}}
<!DOCTYPE html>
<html lang="fr" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('titre') · Monprofchezmoi</title>
    <link rel="icon" href="{{ asset('asset/img/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/marketing.css', 'resources/js/marketing.js'])
</head>
<body class="flex min-h-full flex-col font-sans text-slate-800 antialiased">
    <div class="h-1.5 bg-gradient-to-r from-orange-500 via-orange-400 to-bleu-600"></div>

    <main class="flex flex-1 items-center justify-center px-4 py-12">
        <div class="w-full max-w-md">
            <a href="{{ config('marketing.entreprise.site') }}" class="mb-8 flex items-center justify-center gap-3">
                <img src="{{ asset('asset/img/logo.png') }}" alt="" class="h-12 w-12 rounded-xl border border-slate-200 bg-white p-1">
                <span class="text-lg font-bold text-bleu-900">Monprof<span class="text-orange-500">chezmoi</span></span>
            </a>

            @yield('contenu')
        </div>
    </main>

    <footer class="px-4 pb-8 text-center text-xs text-slate-400">
        {{ config('marketing.entreprise.nom') }} · {{ config('marketing.entreprise.adresse') }}
    </footer>
</body>
</html>
