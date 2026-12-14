@extends('admin.layouts.app')

@section('titre', $compte ? 'Modifier le compte de ' . $compte->name : 'Ajouter un compte')

@section('actions')
    <a href="{{ route('admin.comptes.index') }}" class="adm-btn-secondaire mr-auto"><x-admin::icone nom="fleche-gauche" class="h-4 w-4" /> Retour aux comptes</a>
@endsection

@section('contenu')
@include('admin.partials.onglets-rubrique')

<form method="POST" action="{{ $compte ? route('admin.comptes.update', [$table, $compte->id]) : route('admin.comptes.store') }}" class="adm-carte mx-auto max-w-2xl space-y-5 p-6 sm:p-8">
    @csrf
    @if ($compte) @method('PUT') @endif

    <div>
        <label for="name" class="adm-label">Nom <span class="text-marque-orange">*</span></label>
        <input id="name" name="name" value="{{ old('name', $compte->name ?? '') }}" required class="adm-champ">
    </div>
    <div>
        <label for="email" class="adm-label">E-mail de connexion <span class="text-marque-orange">*</span></label>
        <input id="email" type="email" name="email" value="{{ old('email', $compte->email ?? '') }}" required class="adm-champ">
    </div>

    @if ($table === 'admins')
        <fieldset>
            <legend class="adm-label">Rôle <span class="text-marque-orange">*</span></legend>
            <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2">
                @foreach ($roles as $cle => $r)
                    @php($bloque = ($moi ?? false) && ($compte->role ?? 'admin') === 'admin' && $cle !== 'admin')
                    <label @class(['flex cursor-pointer gap-3 rounded-xl p-4 ring-1 ring-slate-200 has-[:checked]:ring-2 has-[:checked]:ring-marque-orange', 'cursor-not-allowed opacity-50' => $bloque])>
                        <input type="radio" name="role" value="{{ $cle }}" class="mt-1 text-marque-orange" @checked(old('role', $compte->role ?? 'commercial') === $cle) @disabled($bloque)>
                        <span><span class="block font-extrabold text-marque-bleu">{{ $r['libelle'] }}</span><span class="text-sm text-slate-600">{{ $r['description'] }}</span></span>
                    </label>
                @endforeach
            </div>
            @if ($moi ?? false)
                <p class="mt-2 text-xs text-slate-500">Vous ne pouvez pas retirer votre propre rôle administrateur.</p>
            @endif
        </fieldset>
    @else
        <p class="rounded-xl bg-slate-50 p-3 text-sm text-slate-600">Ancien compte super-administrateur : il garde le rôle <strong>Administrateur</strong>.</p>
    @endif

    @unless ($compte)
        <p class="text-sm text-slate-500">Un mot de passe provisoire sera envoyé par e-mail à cette adresse. Il n’est jamais affiché ici.</p>
    @endunless

    <div class="flex justify-end gap-2 border-t border-slate-100 pt-5">
        <a href="{{ route('admin.comptes.index') }}" class="adm-btn-secondaire">Annuler</a>
        <button class="adm-btn-primaire"><x-admin::icone nom="coche" class="h-4 w-4" /> {{ $compte ? 'Enregistrer' : 'Créer le compte' }}</button>
    </div>
</form>
@endsection
