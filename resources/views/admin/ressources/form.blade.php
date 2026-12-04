@extends('admin.layouts.app')

@section('titre', $ligne ? 'Modifier : ' . $r->singulier() : 'Ajouter : ' . $r->singulier())

@section('actions')
    <a href="{{ $ligne ? route('admin.ressources.show', [$r->cle(), $ligne->id]) : route('admin.ressources.index', $r->cle()) }}" class="adm-btn-secondaire mr-auto">
        <x-admin::icone nom="fleche-gauche" class="h-4 w-4" /> Retour
    </a>
@endsection

@section('contenu')
@include('admin.partials.onglets-rubrique')

<form method="POST" enctype="multipart/form-data"
      action="{{ $ligne ? route('admin.ressources.update', [$r->cle(), $ligne->id]) : route('admin.ressources.store', $r->cle()) }}"
      class="adm-carte mx-auto grid max-w-4xl grid-cols-1 gap-5 p-6 sm:grid-cols-2 sm:p-8"
      x-data="{ envoi: false }" @submit="envoi = true">
    @csrf
    @if ($ligne) @method('PUT') @endif

    @foreach ($r->champs() as $col => $c)
        @continue(($c['type'] ?? '') === 'lecture')
        @include('admin.ressources._champ')
    @endforeach

    <div class="flex justify-end gap-2 border-t border-slate-100 pt-5 sm:col-span-2">
        <a href="{{ $ligne ? route('admin.ressources.show', [$r->cle(), $ligne->id]) : route('admin.ressources.index', $r->cle()) }}" class="adm-btn-secondaire">Annuler</a>
        <button class="adm-btn-primaire" :disabled="envoi">
            <span x-show="!envoi">{{ $ligne ? 'Enregistrer' : 'Ajouter' }}</span>
            <span x-cloak x-show="envoi">Enregistrement…</span>
        </button>
    </div>
</form>
@endsection
