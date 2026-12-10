@extends('marketing.layouts.app')

@section('titre', 'Nouvelle séquence')

@section('contenu')
    <a href="{{ route('marketing.sequences.index') }}" class="mkt-lien mb-4 inline-flex items-center gap-1.5 text-sm">
        <x-marketing::icone nom="fleche-gauche" class="h-4 w-4" /> Toutes les séquences
    </a>

    <form method="POST" action="{{ route('marketing.sequences.store') }}" novalidate class="mkt-carte max-w-3xl">
        @csrf
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Paramètres de la séquence</h2>
            <p class="mt-0.5 text-sm text-slate-500">Vous ajouterez les e-mails (J+0, J+2…) à l'étape suivante. La séquence reste inactive tant que vous ne l'activez pas.</p>
        </div>
        <div class="p-5">
            @include('marketing.sequences._parametres')
        </div>
        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-4 sm:flex-row sm:justify-between">
            <a href="{{ route('marketing.sequences.index') }}" class="mkt-btn-fantome">Annuler</a>
            <x-marketing::bouton icone="fleche-droite">Créer et ajouter les e-mails</x-marketing::bouton>
        </div>
    </form>
@endsection
