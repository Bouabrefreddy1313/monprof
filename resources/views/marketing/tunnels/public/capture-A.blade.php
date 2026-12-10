@extends('marketing.tunnels.public.layout')

{{-- Capture – modèle A : titre + sous-titre + image à gauche, formulaire à droite --}}
@section('contenu')
    <section class="relative overflow-hidden bg-gradient-to-br from-orange-50 via-white to-bleu-50 px-4 py-10 sm:py-16">
        <div class="mx-auto grid max-w-6xl items-center gap-10 lg:grid-cols-2 lg:gap-16">
            <div>
                @if ($etape->c('surtitre'))
                    <p class="inline-block rounded-full bg-orange-100 px-4 py-1 text-sm font-bold uppercase tracking-wide text-orange-700">{{ $etape->c('surtitre') }}</p>
                @endif
                <h1 class="mt-4 text-3xl font-extrabold leading-tight text-bleu-900 sm:text-4xl lg:text-5xl">{{ $texte($etape->c('titre')) }}</h1>
                @if ($etape->c('sous_titre'))
                    <div class="t-riche mt-5 text-lg text-slate-600">{!! $riche($etape->c('sous_titre')) !!}</div>
                @endif

                @if ($etape->c('puces'))
                    <ul class="mt-6 space-y-3">
                        @foreach ($etape->c('puces') as $puce)
                            <li class="flex items-start gap-3 font-semibold text-slate-800">
                                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-orange-500 text-white">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3.5 w-3.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                </span>
                                {{ $puce }}
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($etape->c('image'))
                    <img src="{{ \App\Services\Marketing\ImagesTunnel::url($etape->c('image')) }}" alt="" decoding="async" fetchpriority="high"
                         class="mt-8 w-full rounded-3xl object-cover shadow-xl">
                @endif
            </div>

            <div class="rounded-3xl bg-white p-6 shadow-2xl ring-1 ring-slate-100 sm:p-8 lg:sticky lg:top-8">
                <h2 class="mb-6 text-center text-xl font-extrabold text-bleu-900 sm:text-2xl">{{ $etape->c('formulaire_titre') }}</h2>
                @include('marketing.tunnels.public._formulaire')
            </div>
        </div>
    </section>
@endsection
