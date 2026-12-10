{{-- Blocs communs aux pages de vente. Variable $bloc : benefices | temoignages | offre | faq --}}
@php
    $image = fn (?string $chemin) => \App\Services\Marketing\ImagesTunnel::url($chemin);
@endphp

@switch($bloc)
    @case('benefices')
        @if ($etape->c('benefices'))
            <section class="bg-slate-50 px-4 py-14 sm:py-20">
                <div class="mx-auto max-w-3xl">
                    <h2 class="text-center text-2xl font-extrabold text-bleu-900 sm:text-3xl">{{ $etape->c('benefices_titre') }}</h2>
                    <ul class="mt-8 grid gap-4 sm:grid-cols-2">
                        @foreach ($etape->c('benefices') as $benefice)
                            <li class="flex items-start gap-3 rounded-2xl bg-white p-5 shadow-sm">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-orange-100 text-orange-600">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-4 w-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                </span>
                                <span class="font-semibold text-slate-800">{{ $benefice }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif
        @break

    @case('temoignages')
        @if ($etape->c('temoignages'))
            <section class="px-4 py-14 sm:py-20">
                <div class="mx-auto max-w-5xl">
                    <h2 class="text-center text-2xl font-extrabold text-bleu-900 sm:text-3xl">Ils nous font confiance</h2>
                    <div class="mt-10 grid gap-6 md:grid-cols-2">
                        @foreach ($etape->c('temoignages') as $temoignage)
                            <figure class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
                                <p class="text-orange-500" aria-label="5 étoiles">★★★★★</p>
                                <blockquote class="mt-3 text-slate-700">« {{ $temoignage['texte'] ?? '' }} »</blockquote>
                                <figcaption class="mt-5 flex items-center gap-3">
                                    @if (! empty($temoignage['photo']))
                                        <img src="{{ $image($temoignage['photo']) }}" alt="" width="48" height="48" loading="lazy" decoding="async" class="h-12 w-12 rounded-full object-cover">
                                    @else
                                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-bleu-100 font-bold text-bleu-700">{{ mb_strtoupper(mb_substr($temoignage['nom'] ?? '?', 0, 1)) }}</span>
                                    @endif
                                    <span>
                                        <span class="block font-bold text-bleu-900">{{ $temoignage['nom'] ?? '' }}</span>
                                        <span class="block text-sm text-slate-500">{{ $temoignage['role'] ?? '' }}</span>
                                    </span>
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
        @break

    @case('offre')
        <section id="offre" class="px-4 py-14 sm:py-20">
            <div class="mx-auto max-w-lg rounded-3xl border-2 border-orange-200 bg-gradient-to-b from-orange-50 to-white p-8 text-center shadow-xl sm:p-10">
                @if ($etape->c('prix_barre'))
                    <p class="text-lg text-slate-400 line-through">{{ $etape->c('prix_barre') }}</p>
                @endif
                <p class="text-4xl font-extrabold text-bleu-900 sm:text-5xl">{{ $etape->c('prix') }}</p>
                @if ($etape->c('prix_mention'))
                    <p class="mt-2 text-slate-500">{{ $etape->c('prix_mention') }}</p>
                @endif
                <a href="{{ $urlAction }}" class="t-bouton mt-8" rel="nofollow">{{ $etape->c('bouton_texte') }}</a>
                @if ($etape->c('garantie'))
                    <p class="mt-4 flex items-center justify-center gap-2 text-sm text-slate-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5 text-emerald-500" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
                        {{ $etape->c('garantie') }}
                    </p>
                @endif
            </div>
        </section>
        @break

    @case('faq')
        @if ($etape->c('faq'))
            <section class="bg-slate-50 px-4 py-14 sm:py-20">
                <div class="mx-auto max-w-3xl">
                    <h2 class="text-center text-2xl font-extrabold text-bleu-900 sm:text-3xl">Questions fréquentes</h2>
                    <div class="mt-8 space-y-3">
                        @foreach ($etape->c('faq') as $question)
                            <details class="group rounded-2xl bg-white p-5 shadow-sm open:shadow-md">
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-bold text-bleu-900">
                                    {{ $question['question'] ?? '' }}
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-orange-100 text-orange-600 transition group-open:rotate-45" aria-hidden="true">+</span>
                                </summary>
                                <p class="mt-3 whitespace-pre-line text-slate-600">{{ $question['reponse'] ?? '' }}</p>
                            </details>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
        @break
@endswitch
