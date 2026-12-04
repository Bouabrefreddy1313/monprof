@extends('admin.layouts.app')

@section('titre', 'Modifier la commande ' . $commande['numero'])

@section('actions')
    <a href="{{ route('admin.commandes.show', [$commande['source'], $commande['id']]) }}" class="adm-btn-secondaire mr-auto">
        <x-admin::icone nom="fleche-gauche" class="h-4 w-4" /> Retour au détail
    </a>
@endsection

@section('contenu')
<div class="adm-carte mx-auto max-w-3xl p-6 sm:p-8">
    <p class="text-sm text-slate-500">{{ $commande['source_nom'] }} · {{ $commande['service'] }}</p>

    @if (! $champs)
        <x-admin::vide titre="Aucun champ modifiable" icone="crayon">Pour ce type de commande, seul le statut de paiement se change, depuis le détail ou le tableau.</x-admin::vide>
    @else
        <form method="POST" action="{{ route('admin.commandes.update', [$commande['source'], $commande['id']]) }}" class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2">
            @csrf @method('PUT')
            @foreach ($champs as $colonne => $libelle)
                @php($long = in_array($colonne, ['notes_admin', 'commentaire', 'message', 'notes', 'besoins'], true))
                <div class="{{ $long ? 'sm:col-span-2' : '' }}">
                    <label for="{{ $colonne }}" class="adm-label">{{ $libelle }}</label>
                    @if ($long)
                        <textarea id="{{ $colonne }}" name="{{ $colonne }}" rows="4" class="adm-champ">{{ old($colonne, $brut->$colonne ?? '') }}</textarea>
                    @else
                        <input id="{{ $colonne }}" name="{{ $colonne }}" value="{{ old($colonne, $brut->$colonne ?? '') }}" class="adm-champ"
                               @if (str_contains($colonne, 'email')) type="email" @elseif (preg_match('/montant|prix_formule|acompte|amount|nombre|places/', $colonne)) type="number" min="0" step="any" @else type="text" @endif>
                    @endif
                    @error($colonne)<p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <div class="flex justify-end gap-2 sm:col-span-2">
                <a href="{{ route('admin.commandes.show', [$commande['source'], $commande['id']]) }}" class="adm-btn-secondaire">Annuler</a>
                <button class="adm-btn-primaire">Enregistrer</button>
            </div>
        </form>
    @endif
</div>
@endsection
