@extends('marketing.layouts.invite')

@section('titre', 'Nouveau mot de passe')

@section('contenu')
    <h1 class="text-2xl font-bold text-slate-900">Nouveau mot de passe</h1>
    <p class="mt-1.5 text-sm text-slate-500">Choisissez un mot de passe d'au moins 8 caractères, avec des lettres et des chiffres.</p>

    <form method="POST" action="{{ route('marketing.password.store') }}" class="mt-8 space-y-5" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="mkt-label">Adresse e-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="username"
                   @class(['mkt-input', 'mkt-input-erreur' => $errors->has('email')])>
            @error('email')<p class="mkt-erreur">{{ $message }}</p>@enderror
            @error('token')<p class="mkt-erreur">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password" class="mkt-label">Nouveau mot de passe</label>
            <input id="password" name="password" type="password" required autofocus autocomplete="new-password"
                   @class(['mkt-input', 'mkt-input-erreur' => $errors->has('password')])>
            @error('password')<p class="mkt-erreur">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password_confirmation" class="mkt-label">Confirmez le mot de passe</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="mkt-input">
        </div>

        <x-marketing::bouton class="w-full">Enregistrer le mot de passe</x-marketing::bouton>
    </form>
@endsection
