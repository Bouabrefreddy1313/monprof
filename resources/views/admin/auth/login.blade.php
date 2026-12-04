<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Connexion · Administration MonProfChezMoi</title>
    <link rel="icon" href="{{ asset('asset/img/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="flex min-h-full items-center justify-center bg-marque-bleu bg-[radial-gradient(ellipse_at_top_right,_rgba(255,107,53,0.25),_transparent_55%),radial-gradient(ellipse_at_bottom_left,_rgba(37,99,235,0.25),_transparent_55%)] px-4 py-12 font-admin text-slate-800 antialiased">
    <div class="w-full max-w-md">
        <div class="mb-8 text-center">
            <img src="{{ asset('asset/img/logo.png') }}" alt="" class="mx-auto h-16 w-16 rounded-2xl bg-white p-2 shadow-lg">
            <h1 class="mt-5 text-2xl font-black text-white">Administration</h1>
            <p class="mt-1 text-sm font-semibold text-slate-300">Espaces particuliers et entreprises</p>
        </div>

        <div class="adm-carte p-8">
            @if (session('succes'))
                <div class="mb-5 rounded-xl bg-emerald-50 p-3 text-sm font-semibold text-emerald-800 ring-1 ring-emerald-200">{{ session('succes') }}</div>
            @endif

            <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-5" x-data="{ envoi: false }" @submit="envoi = true">
                @csrf
                <div>
                    <label for="email" class="adm-label">E-mail</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="adm-champ">
                    @error('email')
                        <p class="mt-1.5 text-sm font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div x-data="{ voir: false }">
                    <label for="password" class="adm-label">Mot de passe</label>
                    <div class="relative">
                        <input id="password" name="password" :type="voir ? 'text' : 'password'" type="password" required autocomplete="current-password" class="adm-champ pr-11">
                        <button type="button" @click="voir = !voir" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600" :aria-label="voir ? 'Masquer le mot de passe' : 'Afficher le mot de passe'">
                            <x-admin::icone nom="oeil" class="h-5 w-5" />
                        </button>
                    </div>
                    @error('password')
                        <p class="mt-1.5 text-sm font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-sm font-semibold text-slate-600">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-marque-orange focus:ring-marque-orange">
                    Rester connecté
                </label>

                <button type="submit" class="adm-btn-primaire w-full py-3" :disabled="envoi">
                    <span x-show="!envoi">Se connecter</span>
                    <span x-cloak x-show="envoi">Connexion…</span>
                </button>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-slate-400">
            Comptes administrateurs, super-administrateurs et commerciaux.
        </p>
    </div>
</body>
</html>
