@extends('marketing.tunnels.public.layout')

{{-- Capture – modèle B : page centrée, vidéo YouTube facultative au-dessus du formulaire --}}
@section('contenu')
    <section class="bg-gradient-to-b from-bleu-900 to-bleu-800 px-4 pb-32 pt-12 text-center text-white sm:pt-16">
        <div class="mx-auto max-w-3xl">
            @if ($etape->c('surtitre'))
                <p class="inline-block rounded-full bg-white/10 px-4 py-1 text-sm font-bold uppercase tracking-wide text-orange-400">{{ $etape->c('surtitre') }}</p>
            @endif
            <h1 class="mt-4 text-3xl font-extrabold leading-tight sm:text-4xl lg:text-5xl">{{ $texte($etape->c('titre')) }}</h1>
            @if ($etape->c('sous_titre'))
                <div class="t-riche mx-auto mt-5 max-w-2xl text-lg text-slate-200 [&_a]:text-orange-300">{!! $riche($etape->c('sous_titre')) !!}</div>
            @endif
        </div>
    </section>

    <section class="-mt-24 px-4 pb-16">
        <div class="mx-auto max-w-2xl space-y-8">
            @include('marketing.tunnels.public._video')

            <div class="rounded-3xl bg-white p-6 shadow-2xl ring-1 ring-slate-100 sm:p-8">
                <h2 class="mb-6 text-center text-xl font-extrabold text-bleu-900 sm:text-2xl">{{ $etape->c('formulaire_titre') }}</h2>
                @include('marketing.tunnels.public._formulaire')
            </div>
        </div>
    </section>
@endsection
