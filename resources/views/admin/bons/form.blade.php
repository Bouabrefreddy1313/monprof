@extends('admin.layouts.app')

@php($entreprise = $type === 'entreprises')
@section('titre', ($bon ? 'Modifier le bon' : 'Ajouter un bon') . ($entreprise ? ' de formation entreprise' : ' cadeau particulier'))

@section('actions')
    <a href="{{ route('admin.bons.index', ['onglet' => 'disponibles']) }}" class="adm-btn-secondaire mr-auto">
        <x-admin::icone nom="fleche-gauche" class="h-4 w-4" /> Retour aux bons disponibles
    </a>
@endsection

@section('contenu')
<form method="POST" enctype="multipart/form-data" action="{{ $bon ? route('admin.bons.update', [$type, $bon->id]) : route('admin.bons.store', $type) }}"
      class="adm-carte mx-auto max-w-2xl space-y-5 p-6 sm:p-8">
    @csrf
    @if ($bon) @method('PUT') @endif

    @if ($bon)
        <p class="rounded-xl bg-slate-50 px-4 py-3 text-sm">Code : <span class="font-mono font-bold text-marque-bleu-vif">{{ $entreprise ? $bon->code_unique : $bon->code }}</span></p>
    @else
        <p class="text-sm text-slate-500">Le code du bon est généré automatiquement.</p>
    @endif

    @if ($entreprise)
        <div>
            <label for="titre" class="adm-label">Titre <span class="text-marque-orange">*</span></label>
            <input id="titre" name="titre" value="{{ old('titre', $bon->titre ?? '') }}" required class="adm-champ">
        </div>
        <div>
            <label for="description" class="adm-label">Description <span class="text-marque-orange">*</span></label>
            <textarea id="description" name="description" rows="4" required class="adm-champ">{{ old('description', $bon->description ?? '') }}</textarea>
        </div>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="montant" class="adm-label">Montant affiché (FCFA) <span class="text-marque-orange">*</span></label>
                <input id="montant" name="montant" type="number" min="0" step="1" value="{{ old('montant', isset($bon) ? (int) $bon->montant : '') }}" required class="adm-champ">
            </div>
            <div>
                <label for="statut" class="adm-label">Statut</label>
                <select id="statut" name="statut" class="adm-champ">
                    @foreach (['actif' => 'Actif (visible sur le site)', 'inactif' => 'Inactif (masqué)'] as $v => $l)
                        <option value="{{ $v }}" @selected(old('statut', $bon->statut ?? 'actif') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    @else
        <div>
            <label for="title" class="adm-label">Titre <span class="text-marque-orange">*</span></label>
            <input id="title" name="title" value="{{ old('title', $bon->title ?? '') }}" required class="adm-champ">
        </div>
        <div>
            <label for="amount" class="adm-label">Montant affiché (FCFA, minimum 5 000) <span class="text-marque-orange">*</span></label>
            <input id="amount" name="amount" type="number" min="5000" step="1" value="{{ old('amount', $bon->amount ?? '') }}" required class="adm-champ">
        </div>
        <div>
            <label for="description" class="adm-label">Description</label>
            <input id="description" name="description" maxlength="255" value="{{ old('description', $bon->description ?? '') }}" class="adm-champ">
        </div>
    @endif

    <div>
        <label for="image" class="adm-label">Image du bon</label>
        @if ($bon && $bon->image)
            <div class="mb-2 flex items-center gap-3">
                <img src="{{ asset('storage/' . $bon->image) }}" alt="" class="h-16 w-24 rounded-lg object-cover">
                <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-600"><input type="checkbox" name="image_supprimer" value="1" class="rounded border-slate-300 text-red-600"> Retirer l'image</label>
            </div>
        @endif
        <input id="image" type="file" name="image" accept="image/*" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-xl file:border-0 file:bg-marque-orange-clair file:px-4 file:py-2 file:text-sm file:font-bold file:text-marque-orange">
    </div>

    <div class="flex justify-end gap-2">
        <a href="{{ route('admin.bons.index', ['onglet' => 'disponibles']) }}" class="adm-btn-secondaire">Annuler</a>
        <button class="adm-btn-primaire">{{ $bon ? 'Enregistrer' : 'Créer le bon' }}</button>
    </div>
</form>
@endsection
