@extends('marketing.layouts.app')

@section('titre', 'Mon profil')

@section('contenu')
    <form method="POST" action="{{ route('marketing.profil.update') }}" novalidate class="mkt-carte max-w-2xl">
        @csrf
        @method('PUT')
        <div class="flex items-center gap-4 border-b border-slate-100 px-5 py-4">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-gradient-to-br from-orange-400 to-orange-600 text-base font-bold text-white">{{ $utilisateur->initiales() }}</span>
            <div>
                <h2 class="font-semibold text-slate-900">{{ $utilisateur->nom }}</h2>
                <p class="text-sm text-slate-500">
                    <x-marketing::badge :couleur="$utilisateur->estAdmin() ? 'orange' : 'bleu'">{{ $utilisateur->libelleRole() }}</x-marketing::badge>
                    @if ($utilisateur->dernier_login) · dernière connexion le {{ $utilisateur->dernier_login->format('d/m/Y à H:i') }} @endif
                </p>
            </div>
        </div>

        <div class="space-y-5 p-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="nom" class="mkt-label">Nom</label>
                    <input id="nom" name="nom" type="text" value="{{ old('nom', $utilisateur->nom) }}" maxlength="255" autocomplete="name" @class(['mkt-input', 'mkt-input-erreur' => $errors->has('nom')])>
                    @error('nom')<p class="mkt-erreur">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="mkt-label">Adresse e-mail de connexion</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $utilisateur->email) }}" maxlength="191" autocomplete="username" @class(['mkt-input', 'mkt-input-erreur' => $errors->has('email')])>
                    @error('email')<p class="mkt-erreur">{{ $message }}</p>@enderror
                </div>
            </div>

            <fieldset class="rounded-xl border border-slate-200 p-4">
                <legend class="px-1 text-sm font-semibold text-slate-700">Changer de mot de passe <span class="font-normal text-slate-400">(facultatif)</span></legend>
                <div class="space-y-4">
                    <div>
                        <label for="mot_de_passe_actuel" class="mkt-label">Mot de passe actuel</label>
                        <input id="mot_de_passe_actuel" name="mot_de_passe_actuel" type="password" autocomplete="current-password" @class(['mkt-input', 'mkt-input-erreur' => $errors->has('mot_de_passe_actuel')])>
                        @error('mot_de_passe_actuel')<p class="mkt-erreur">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="password" class="mkt-label">Nouveau mot de passe</label>
                            <input id="password" name="password" type="password" autocomplete="new-password" @class(['mkt-input', 'mkt-input-erreur' => $errors->has('password')])>
                            @error('password')<p class="mkt-erreur">{{ $message }}</p>@else<p class="mt-1.5 text-xs text-slate-500">8 caractères minimum, lettres et chiffres.</p>@enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="mkt-label">Confirmation</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="mkt-input">
                        </div>
                    </div>
                </div>
            </fieldset>
        </div>

        <div class="flex justify-end border-t border-slate-100 bg-slate-50/60 px-5 py-4">
            <x-marketing::bouton icone="coche">Enregistrer</x-marketing::bouton>
        </div>
    </form>
@endsection
