@extends('admin.layouts.app')

@php($entreprise = $type === 'entreprises')
@section('titre', ($bon ? 'Modifier le bon' : 'Ajouter un bon') . ($entreprise ? ' entreprise' : ' cadeau'))

@section('actions')
    <a href="{{ route('admin.bons.index', ['onglet' => $type]) }}" class="adm-btn-secondaire mr-auto">
        <x-admin::icone nom="fleche-gauche" class="h-4 w-4" /> Retour aux bons
    </a>
@endsection

@section('contenu')
<form method="POST" action="{{ $bon ? route('admin.bons.update', [$type, $bon->id]) : route('admin.bons.store', $type) }}"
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
                <label for="montant" class="adm-label">Montant (FCFA) <span class="text-marque-orange">*</span></label>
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
            <label for="amount" class="adm-label">Montant (FCFA, minimum 5 000) <span class="text-marque-orange">*</span></label>
            <input id="amount" name="amount" type="number" min="5000" step="1" value="{{ old('amount', $bon->amount ?? '') }}" required class="adm-champ">
        </div>
        <div>
            <label for="description" class="adm-label">Description</label>
            <input id="description" name="description" maxlength="255" value="{{ old('description', $bon->description ?? '') }}" class="adm-champ">
        </div>
    @endif

    <div class="flex justify-end gap-2">
        <a href="{{ route('admin.bons.index', ['onglet' => $type]) }}" class="adm-btn-secondaire">Annuler</a>
        <button class="adm-btn-primaire">{{ $bon ? 'Enregistrer' : 'Créer le bon' }}</button>
    </div>
</form>
@endsection
