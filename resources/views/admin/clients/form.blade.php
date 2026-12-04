@extends('admin.layouts.app')

@section('titre', $client ? 'Modifier la fiche de ' . $client->name : 'Ajouter un client')

@section('actions')
    <a href="{{ $client ? route('admin.clients.show', [$espace, $client->id]) : route('admin.clients.index') }}" class="adm-btn-secondaire mr-auto"><x-admin::icone nom="fleche-gauche" class="h-4 w-4" /> Retour</a>
@endsection

@section('contenu')
<form method="POST" action="{{ $client ? route('admin.clients.update', [$espace, $client->id]) : route('admin.clients.store') }}"
      class="adm-carte mx-auto max-w-2xl space-y-5 p-6 sm:p-8" x-data="{ espace: @js(old('espace', $espace)) }">
    @csrf
    @if ($client) @method('PUT') @endif

    @unless ($client)
        <div>
            <p class="adm-label">Type de client</p>
            <div class="flex gap-4">
                @foreach (['particuliers' => 'Particulier', 'entreprises' => 'Entreprise'] as $v => $l)
                    <label class="inline-flex items-center gap-2 text-sm font-semibold"><input type="radio" name="espace" value="{{ $v }}" x-model="espace" class="text-marque-orange focus:ring-marque-orange"> {{ $l }}</label>
                @endforeach
            </div>
        </div>
    @endunless

    <div>
        <label for="name" class="adm-label">Nom <span class="text-marque-orange">*</span></label>
        <input id="name" name="name" value="{{ old('name', $client->name ?? '') }}" required class="adm-champ">
    </div>
    <div>
        <label for="email" class="adm-label">E-mail <span class="text-marque-orange">*</span></label>
        <input id="email" type="email" name="email" value="{{ old('email', $client->email ?? '') }}" required class="adm-champ">
    </div>
    <div x-show="espace === 'entreprises'">
        <label for="role" class="adm-label">Rôle</label>
        <select id="role" name="role" class="adm-champ" :disabled="espace !== 'entreprises'">
            @foreach (\App\Http\Controllers\Admin\ClientController::ROLES as $v => $l)
                <option value="{{ $v }}" @selected(old('role', $client->role ?? 'user') === $v)>{{ $l }}</option>
            @endforeach
        </select>
    </div>

    @unless ($client)
        <label class="flex items-start gap-2 text-sm text-slate-600">
            <input type="checkbox" name="envoyer_lien" value="1" checked class="mt-0.5 rounded border-slate-300 text-marque-orange focus:ring-marque-orange">
            Envoyer au client un e-mail pour qu'il choisisse son mot de passe
        </label>
    @endunless

    <div class="flex justify-end gap-2">
        <button class="adm-btn-primaire">{{ $client ? 'Enregistrer la fiche' : 'Créer le compte client' }}</button>
    </div>
</form>
@endsection
