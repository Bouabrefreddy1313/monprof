@extends('marketing.layouts.invite')

@section('titre', 'Mot de passe oublié')

@section('contenu')
    <a href="{{ route('marketing.login') }}" class="mkt-lien inline-flex items-center gap-1.5 text-sm">
        <x-marketing::icone nom="fleche-gauche" class="h-4 w-4" /> Retour à la connexion
    </a>

    <h1 class="mt-6 text-2xl font-bold text-slate-900">Mot de passe oublié</h1>
    <p class="mt-1.5 text-sm text-slate-500">Indiquez votre adresse e-mail : nous vous enverrons un lien pour choisir un nouveau mot de passe.</p>

    <form method="POST" action="{{ route('marketing.password.email') }}" class="mt-8 space-y-5" novalidate>
        @csrf

        <div>
            <label for="email" class="mkt-label">Adresse e-mail</label>
            <div class="relative">
                <x-marketing::icone nom="enveloppe" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       @class(['mkt-input pl-11', 'mkt-input-erreur' => $errors->has('email')])>
            </div>
            @error('email')<p class="mkt-erreur">{{ $message }}</p>@enderror
        </div>

        <x-marketing::bouton class="w-full">Envoyer le lien</x-marketing::bouton>
    </form>
@endsection
