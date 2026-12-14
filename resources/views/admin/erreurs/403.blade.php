{{-- Page 403 du dashboard : accès refusé (rôle insuffisant). Autonome : n'a pas besoin du menu. --}}
<!DOCTYPE html>
<html lang="fr" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Accès refusé · Administration MonProfChezMoi</title>
    <link rel="icon" href="{{ asset('asset/img/logo.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/admin.css'])
</head>
<body class="flex h-full items-center justify-center p-6 font-admin text-slate-800 antialiased">
    <main class="adm-carte w-full max-w-lg p-8 text-center sm:p-10">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-marque-orange-clair text-marque-orange">
            <x-admin::icone nom="interdit" class="h-8 w-8" />
        </div>
        <p class="mt-6 text-xs font-extrabold uppercase tracking-widest text-slate-400">Erreur 403</p>
        <h1 class="mt-1 text-2xl font-black text-marque-bleu">{{ $message ?? "Vous n'avez pas accès à cette page." }}</h1>
        <p class="mt-3 text-sm text-slate-600">Cette page ou cette action est réservée à un autre rôle. Si vous pensez qu'il s'agit d'une erreur, contactez un administrateur.</p>
        <a href="{{ route('admin.accueil') }}" class="adm-btn-primaire mt-8">
            <x-admin::icone nom="fleche-gauche" class="h-4 w-4" /> Retour au tableau de bord
        </a>
    </main>
</body>
</html>
