{{--
    Layout des pages publiques des tunnels : léger (logo seul, CSS dédié, quelques lignes de JS),
    balises meta et Open Graph pour le partage Facebook / WhatsApp.
--}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $meta['titre'] }}</title>
    @if ($meta['description'])<meta name="description" content="{{ $meta['description'] }}">@endif
    @if ($apercu)
        <meta name="robots" content="noindex, nofollow">
    @else
        <link rel="canonical" href="{{ $meta['url'] }}">
    @endif

    <meta property="og:type" content="website">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:site_name" content="Monprofchezmoi">
    <meta property="og:title" content="{{ $meta['titre'] }}">
    @if ($meta['description'])<meta property="og:description" content="{{ $meta['description'] }}">@endif
    <meta property="og:url" content="{{ $meta['url'] }}">
    @if ($meta['image'])
        <meta property="og:image" content="{{ $meta['image'] }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="{{ $meta['image'] }}">
    @else
        <meta name="twitter:card" content="summary">
    @endif
    <meta name="twitter:title" content="{{ $meta['titre'] }}">

    <link rel="icon" href="{{ asset('asset/img/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    @vite('resources/css/tunnel.css')
</head>
<body class="min-h-screen bg-white font-sans text-slate-700 antialiased" style="--bouton: {{ $etape->c('couleur_bouton', '#FF6B35') }}">

    @if ($apercu)
        <div class="sticky top-0 z-50 bg-bleu-900 px-4 py-2 text-center text-sm font-semibold text-white">
            Aperçu {{ $tunnel->estPublie() ? '' : '(tunnel non publié)' }} · les visites et les formulaires ne sont pas enregistrés
        </div>
    @endif

    <header class="border-b border-slate-100 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-center px-4 py-3">
            <img src="{{ asset('asset/img/logo.png') }}" alt="Monprofchezmoi" width="44" height="44" class="h-11 w-11">
        </div>
    </header>

    <main>
        @yield('contenu')
    </main>

    <footer class="border-t border-slate-100 px-4 py-6 text-center text-xs text-slate-400">
        © {{ date('Y') }} Monprofchezmoi · {{ config('marketing.entreprise.adresse') }}
    </footer>

    <script>
        // Vidéo YouTube chargée au clic seulement
        document.querySelectorAll('[data-youtube]').forEach(function (bouton) {
            bouton.addEventListener('click', function () {
                var iframe = document.createElement('iframe');
                iframe.src = 'https://www.youtube-nocookie.com/embed/' + bouton.dataset.youtube + '?autoplay=1&rel=0';
                iframe.title = 'Vidéo';
                iframe.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture';
                iframe.allowFullscreen = true;
                iframe.className = 'absolute inset-0 h-full w-full';
                bouton.replaceChildren(iframe);
            }, { once: true });
        });
        // Un seul envoi du formulaire
        document.querySelectorAll('form[data-tunnel]').forEach(function (formulaire) {
            formulaire.addEventListener('submit', function () {
                var bouton = formulaire.querySelector('button[type=submit]');
                if (bouton) { bouton.disabled = true; bouton.textContent = 'Envoi en cours…'; }
            });
        });
    </script>
</body>
</html>
