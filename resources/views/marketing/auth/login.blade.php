@extends('marketing.layouts.invite')

@section('titre', 'Connexion')

@section('contenu')
    <h1 class="text-2xl font-bold text-slate-900">Connexion</h1>
    <p class="mt-1.5 text-sm text-slate-500">Accédez au dashboard marketing de MonProfChezMoi.</p>

    <form method="POST" action="{{ route('marketing.login.store') }}" class="mt-8 space-y-5" novalidate>
        @csrf

        <div>
            <label for="email" class="mkt-label">Adresse e-mail</label>
            <div class="relative">
                <x-marketing::icone nom="enveloppe" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       placeholder="vous@monprofchezmoi-ci.com"
                       @class(['mkt-input pl-11', 'mkt-input-erreur' => $errors->has('email')])>
            </div>
            @error('email')<p class="mkt-erreur">{{ $message }}</p>@enderror
        </div>

        <div x-data="{ visible: false }">
            <div class="mb-1.5 flex items-center justify-between">
                <label for="password" class="mkt-label mb-0">Mot de passe</label>
                <a href="{{ route('marketing.password.request') }}" class="mkt-lien text-sm">Mot de passe oublié ?</a>
            </div>
            <div class="relative">
                <x-marketing::icone nom="cadenas" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                <input id="password" name="password" :type="visible ? 'text' : 'password'" type="password" required autocomplete="current-password"
                       @class(['mkt-input pl-11 pr-11', 'mkt-input-erreur' => $errors->has('password')])>
                <button type="button" @click="visible = !visible" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg p-1.5 text-slate-400 hover:text-slate-600"
                        :aria-label="visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe'">
                    <x-marketing::icone nom="oeil" class="h-5 w-5" />
                </button>
            </div>
            @error('password')<p class="mkt-erreur">{{ $message }}</p>@enderror
        </div>

        <label class="flex items-center gap-2.5 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                   class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500">
            Rester connecté
        </label>

        <x-marketing::bouton class="w-full">Se connecter</x-marketing::bouton>
    </form>
@endsection
