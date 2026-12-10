@extends('marketing.tunnels.public.layout')

{{-- Vente – modèle A : accroche, bénéfices, témoignages, prix + bouton, FAQ --}}
@section('contenu')
    <section class="bg-gradient-to-br from-orange-50 via-white to-bleu-50 px-4 py-12 sm:py-20">
        <div class="mx-auto grid max-w-6xl items-center gap-10 lg:grid-cols-2">
            <div class="text-center lg:text-left">
                @if ($etape->c('surtitre'))
                    <p class="inline-block rounded-full bg-orange-100 px-4 py-1 text-sm font-bold uppercase tracking-wide text-orange-700">{{ $etape->c('surtitre') }}</p>
                @endif
                <h1 class="mt-4 text-3xl font-extrabold leading-tight text-bleu-900 sm:text-4xl lg:text-5xl">{{ $texte($etape->c('titre')) }}</h1>
                @if ($etape->c('sous_titre'))
                    <div class="t-riche mt-5 text-lg text-slate-600">{!! $riche($etape->c('sous_titre')) !!}</div>
                @endif
                <div class="mx-auto mt-8 max-w-sm lg:mx-0">
                    <a href="#offre" class="t-bouton">{{ $etape->c('bouton_texte') }}</a>
                    @if ($etape->c('prix'))
                        <p class="mt-3 text-sm text-slate-500">À partir de <strong class="text-bleu-900">{{ $etape->c('prix') }}</strong></p>
                    @endif
                </div>
            </div>
            @if ($etape->c('image'))
                <img src="{{ \App\Services\Marketing\ImagesTunnel::url($etape->c('image')) }}" alt="" decoding="async" fetchpriority="high" class="w-full rounded-3xl object-cover shadow-2xl">
            @endif
        </div>
    </section>

    @include('marketing.tunnels.public._blocs-vente', ['bloc' => 'benefices'])
    @include('marketing.tunnels.public._blocs-vente', ['bloc' => 'temoignages'])
    @include('marketing.tunnels.public._blocs-vente', ['bloc' => 'offre'])
    @include('marketing.tunnels.public._blocs-vente', ['bloc' => 'faq'])
@endsection
