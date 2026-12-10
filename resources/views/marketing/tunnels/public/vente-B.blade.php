@extends('marketing.tunnels.public.layout')

{{-- Vente – modèle B : version longue (vidéo, introduction, sections détaillées, offre, FAQ, dernier mot) --}}
@section('contenu')
    <section class="bg-gradient-to-b from-bleu-900 to-bleu-800 px-4 pb-16 pt-12 text-center text-white sm:pt-16">
        <div class="mx-auto max-w-3xl">
            @if ($etape->c('surtitre'))
                <p class="inline-block rounded-full bg-white/10 px-4 py-1 text-sm font-bold uppercase tracking-wide text-orange-400">{{ $etape->c('surtitre') }}</p>
            @endif
            <h1 class="mt-4 text-3xl font-extrabold leading-tight sm:text-4xl lg:text-5xl">{{ $texte($etape->c('titre')) }}</h1>
            @if ($etape->c('sous_titre'))
                <div class="t-riche mx-auto mt-5 max-w-2xl text-lg text-slate-200 [&_a]:text-orange-300">{!! $riche($etape->c('sous_titre')) !!}</div>
            @endif
        </div>
        <div class="mx-auto mt-10 max-w-3xl">
            @if ($video)
                @include('marketing.tunnels.public._video')
            @elseif ($etape->c('image'))
                <img src="{{ \App\Services\Marketing\ImagesTunnel::url($etape->c('image')) }}" alt="" decoding="async" fetchpriority="high" class="w-full rounded-2xl object-cover shadow-2xl">
            @endif
            <div class="mx-auto mt-8 max-w-sm"><a href="#offre" class="t-bouton">{{ $etape->c('bouton_texte') }}</a></div>
        </div>
    </section>

    @if ($etape->c('intro'))
        <section class="px-4 py-14 sm:py-20">
            <div class="t-riche mx-auto max-w-3xl text-lg leading-relaxed text-slate-700">{!! $riche($etape->c('intro')) !!}</div>
        </section>
    @endif

    @foreach ($etape->c('sections', []) as $i => $section)
        <section class="px-4 py-12 sm:py-16 {{ $i % 2 === 0 ? 'bg-slate-50' : '' }}">
            <div class="mx-auto grid max-w-5xl items-center gap-10 {{ ! empty($section['image']) ? 'md:grid-cols-2' : 'max-w-3xl' }}">
                <div class="{{ ! empty($section['image']) && $i % 2 === 1 ? 'md:order-2' : '' }}">
                    <span class="text-sm font-bold uppercase tracking-wide text-orange-600">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <h2 class="mt-2 text-2xl font-extrabold text-bleu-900 sm:text-3xl">{{ $section['titre'] ?? '' }}</h2>
                    <p class="mt-4 whitespace-pre-line text-lg text-slate-600">{{ $section['texte'] ?? '' }}</p>
                </div>
                @if (! empty($section['image']))
                    <img src="{{ \App\Services\Marketing\ImagesTunnel::url($section['image']) }}" alt="" loading="lazy" decoding="async" class="w-full rounded-2xl object-cover shadow-lg">
                @endif
            </div>
        </section>
    @endforeach

    @include('marketing.tunnels.public._blocs-vente', ['bloc' => 'benefices'])
    @include('marketing.tunnels.public._blocs-vente', ['bloc' => 'temoignages'])
    @include('marketing.tunnels.public._blocs-vente', ['bloc' => 'offre'])
    @include('marketing.tunnels.public._blocs-vente', ['bloc' => 'faq'])

    @if ($etape->c('conclusion'))
        <section class="px-4 py-14 text-center sm:py-20">
            <div class="mx-auto max-w-2xl">
                <div class="t-riche text-xl text-slate-700">{!! $riche($etape->c('conclusion')) !!}</div>
                <a href="{{ $urlAction }}" class="t-bouton mt-8 sm:w-auto" rel="nofollow">{{ $etape->c('bouton_texte') }}</a>
            </div>
        </section>
    @endif
@endsection
