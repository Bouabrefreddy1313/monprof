@extends('marketing.layouts.app')

@section('titre', 'Modifier le contact')

@section('contenu')
    <a href="{{ route('marketing.contacts.show', $contact) }}" class="mkt-lien mb-4 inline-flex items-center gap-1.5 text-sm">
        <x-marketing::icone nom="fleche-gauche" class="h-4 w-4" /> Retour à la fiche
    </a>

    @include('marketing.contacts._formulaire', [
        'action' => route('marketing.contacts.update', $contact),
        'methode' => 'PUT',
    ])
@endsection
