{{--
    Thème de Noël du site public. Inséré une seule fois juste avant </body> par le middleware
    App\Http\Middleware\ThemeNoel, uniquement si le thème est actif (config/noel.php).
    Tout le décor est placé en JavaScript (public/js/noel.js) sans modifier les pages.
--}}
@php
    $noelVersion = fn (string $fichier) => @filemtime(public_path($fichier)) ?: '1';
@endphp
<div id="noel-config" hidden data-message="{{ config('noel.message_footer') }}" data-accueil="{{ request()->is('/', 'particuliers', 'entreprises', 'choisir-profil') ? '1' : '0' }}"></div>
<template id="noel-chapeau">@include('partials.noel.chapeau')</template>
<link rel="stylesheet" href="{{ asset('css/noel.css') }}?v={{ $noelVersion('css/noel.css') }}">
<script src="{{ asset('js/noel.js') }}?v={{ $noelVersion('js/noel.js') }}" defer></script>
