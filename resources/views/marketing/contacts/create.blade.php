@extends('marketing.layouts.app')

@section('titre', 'Ajouter un contact')

@section('contenu')
    <a href="{{ route('marketing.contacts.index') }}" class="mkt-lien mb-4 inline-flex items-center gap-1.5 text-sm">
        <x-marketing::icone nom="fleche-gauche" class="h-4 w-4" /> Retour aux contacts
    </a>

    @include('marketing.contacts._formulaire', [
        'action' => route('marketing.contacts.store'),
        'methode' => 'POST',
    ])
@endsection
