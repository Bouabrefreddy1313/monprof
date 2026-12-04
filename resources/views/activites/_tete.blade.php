{{-- <head> commun des pages d'activités ajoutées depuis le dashboard. Paramètres : $titrePage, $descriptionPage --}}
<head>
    <meta charset="utf-8">
    <title>Monprofchezmoi-ci.com - {{ $titrePage }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta content="{{ $descriptionPage }}" name="description">
    <link href="/asset/img/favicon.png" rel="icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&family=Rubik:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="/asset/css/courscss/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('asset/css/activite-page.css') }}?v={{ @filemtime(public_path('asset/css/activite-page.css')) }}" rel="stylesheet">
    <style>
        .activite-cartes { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 24px; }
        .activite-carte { background: #fff; border-radius: 20px; overflow: hidden; box-shadow: var(--shadow-md); transition: transform .3s; text-decoration: none; color: var(--blue); display: block; }
        .activite-carte:hover { transform: translateY(-6px); color: var(--blue); }
        .activite-carte img { width: 100%; height: 190px; object-fit: cover; background: var(--gray-100); }
        .activite-carte div { padding: 20px; }
        .activite-carte h3 { font-size: 1.2rem; font-weight: 800; margin: 0 0 6px; }
        .activite-carte p { color: var(--gray-600); font-size: .95rem; margin: 0; }
        .activite-carte .section-label-orange { margin-bottom: 8px; }
        .activite-description { white-space: pre-line; }
    </style>
</head>
