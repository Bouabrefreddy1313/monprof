@extends('marketing.tunnels.public.layout')

{{-- Remerciement – modèle B : message, vidéo et bouton WhatsApp --}}
@php
    $numero = preg_replace('/\D/', '', (string) $etape->c('whatsapp_numero'));
    $lienWhatsapp = $numero ? 'https://wa.me/' . $numero . '?text=' . rawurlencode((string) $etape->c('whatsapp_message', '')) : null;
@endphp

@section('contenu')
    <section class="bg-gradient-to-b from-emerald-50 to-white px-4 py-12 sm:py-16">
        <div class="mx-auto max-w-2xl text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-500 text-white shadow-lg">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-8 w-8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
            </span>
            <h1 class="mt-5 text-3xl font-extrabold text-bleu-900 sm:text-4xl">{{ $texte($etape->c('titre')) }}</h1>
            <div class="t-riche mt-4 text-lg text-slate-600">{!! $riche($etape->c('message')) !!}</div>
        </div>
    </section>

    <section class="px-4 pb-16">
        <div class="mx-auto max-w-2xl space-y-8 text-center">
            @include('marketing.tunnels.public._video')

            @if ($lienWhatsapp)
                <div class="mx-auto max-w-sm">
                    <a href="{{ $lienWhatsapp }}" target="_blank" rel="noopener" class="t-bouton" style="--bouton: #25D366">
                        <svg viewBox="0 0 24 24" fill="currentColor" class="h-6 w-6" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38a9.9 9.9 0 0 0 4.74 1.21h.01c5.46 0 9.91-4.45 9.91-9.91A9.85 9.85 0 0 0 12.04 2Zm5.8 14.03c-.25.69-1.44 1.32-1.98 1.37-.51.05-1 .23-3.35-.7-2.83-1.12-4.63-4.03-4.77-4.21-.14-.19-1.14-1.52-1.14-2.9 0-1.38.72-2.06.98-2.34.25-.28.55-.35.74-.35l.53.01c.17 0 .4-.06.62.48.25.6.84 2.06.92 2.21.07.15.12.32.02.51-.1.19-.15.31-.29.48-.15.17-.31.38-.44.51-.15.15-.3.31-.13.6.17.28.76 1.25 1.63 2.03 1.12 1 2.07 1.31 2.36 1.46.29.15.46.12.63-.07.17-.2.72-.84.91-1.13.19-.28.38-.24.64-.14.26.1 1.66.78 1.94.92.29.15.48.22.55.34.07.12.07.69-.18 1.38Z"/></svg>
                        {{ $etape->c('bouton_texte') }}
                    </a>
                </div>
            @endif
        </div>
    </section>
@endsection
