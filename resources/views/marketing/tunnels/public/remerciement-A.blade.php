@extends('marketing.tunnels.public.layout')

{{-- Remerciement – modèle A : message de confirmation + prochaine étape --}}
@section('contenu')
    <section class="bg-gradient-to-b from-emerald-50 to-white px-4 py-14 sm:py-20">
        <div class="mx-auto max-w-2xl text-center">
            <span class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-emerald-500 text-white shadow-lg">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-10 w-10" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
            </span>
            <h1 class="mt-6 text-3xl font-extrabold text-bleu-900 sm:text-4xl">{{ $texte($etape->c('titre')) }}</h1>
            <div class="t-riche mt-5 text-lg text-slate-600">{!! $riche($etape->c('message')) !!}</div>
        </div>
    </section>

    @if ($etape->c('etape_titre') || $etape->c('etape_texte'))
        <section class="px-4 pb-16">
            <div class="mx-auto max-w-2xl rounded-3xl border-2 border-orange-100 bg-white p-8 text-center shadow-lg">
                <p class="text-sm font-bold uppercase tracking-wide text-orange-600">Prochaine étape</p>
                <h2 class="mt-2 text-2xl font-extrabold text-bleu-900">{{ $etape->c('etape_titre') }}</h2>
                <div class="t-riche mt-4 text-slate-600">{!! $riche($etape->c('etape_texte')) !!}</div>
                @if ($etape->c('bouton_texte') && ($etape->c('bouton_url') || $urlSuivante))
                    <a href="{{ $etape->c('bouton_url') ?: $urlSuivante }}" class="t-bouton mt-8 sm:w-auto">{{ $etape->c('bouton_texte') }}</a>
                @endif
            </div>
        </section>
    @endif
@endsection
