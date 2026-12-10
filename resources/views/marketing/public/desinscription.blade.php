@extends('marketing.public.layout')

@section('titre', 'Gestion de vos e-mails')

@php
    // Adresse partiellement masquée : a•••@exemple.com
    [$local, $domaine] = array_pad(explode('@', $contact->email, 2), 2, '');
    $emailMasque = mb_substr($local, 0, 1) . str_repeat('•', max(2, min(6, mb_strlen($local) - 1))) . '@' . $domaine;
    $etat = session('etat') ?? ($contact->statut === 'desabonne' ? 'deja' : 'abonne');
@endphp

@section('contenu')
    <div class="mkt-carte p-8 text-center">
        @if ($etat === 'abonne')
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-orange-100 text-orange-500">
                <x-marketing::icone nom="enveloppe" class="h-7 w-7" />
            </span>
            <h1 class="mt-5 text-xl font-bold text-slate-900">Ne plus recevoir nos e-mails ?</h1>
            <p class="mt-2 text-sm text-slate-500">
                L'adresse <strong class="text-slate-700">{{ $emailMasque }}</strong> ne recevra plus les e-mails d'information de Monprofchezmoi.
            </p>
            <form method="POST" action="{{ route('marketing.public.desinscription.confirmer', $contact->unsubscribe_token) }}" class="mt-6">
                @csrf
                <x-marketing::bouton class="w-full">Me désinscrire</x-marketing::bouton>
            </form>
            <a href="{{ config('marketing.entreprise.site') }}" class="mkt-lien mt-4 inline-block text-sm">Non, je reste abonné(e)</a>

        @elseif ($etat === 'reabonne')
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                <x-marketing::icone nom="coche-cercle" class="h-7 w-7" />
            </span>
            <h1 class="mt-5 text-xl font-bold text-slate-900">Ravi de vous revoir !</h1>
            <p class="mt-2 text-sm text-slate-500">Vous êtes de nouveau abonné(e) : vous recevrez nos prochaines actualités.</p>
            <a href="{{ config('marketing.entreprise.site') }}" class="mkt-btn-primaire mt-6 w-full">Visiter le site</a>

        @else
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                <x-marketing::icone nom="coche-cercle" class="h-7 w-7" />
            </span>
            <h1 class="mt-5 text-xl font-bold text-slate-900">Vous êtes désinscrit(e)</h1>
            <p class="mt-2 text-sm text-slate-500">
                L'adresse <strong class="text-slate-700">{{ $emailMasque }}</strong> ne recevra plus nos e-mails d'information.
                Les messages liés à vos commandes ou inscriptions restent envoyés normalement.
            </p>

            @if ($contact->statut === 'desabonne')
                <div class="mt-6 rounded-xl bg-slate-50 p-4">
                    <p class="text-sm text-slate-600">Vous vous êtes désinscrit(e) par erreur ?</p>
                    <form method="POST" action="{{ route('marketing.public.desinscription.reabonner', $contact->unsubscribe_token) }}" class="mt-3">
                        @csrf
                        <x-marketing::bouton variante="bleu" class="w-full">Me réabonner</x-marketing::bouton>
                    </form>
                </div>
            @endif
        @endif
    </div>
@endsection
