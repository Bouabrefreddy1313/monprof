{{-- Formulaire d'une page de capture. Variables : $tunnel, $etape, $apercu --}}
@php
    $erreurs = $errors->getBag('tunnel');
    $config = (array) $etape->c('reglages.champs', []);
    $libelles = ['prenom' => ['Prénom', 'text', 'given-name'], 'nom' => ['Nom', 'text', 'family-name'], 'telephone' => ['Téléphone (WhatsApp)', 'tel', 'tel'], 'entreprise' => ['Entreprise / établissement', 'text', 'organization']];
@endphp

@if (session('tunnel_merci'))
    <div class="rounded-2xl bg-emerald-50 p-6 text-center text-emerald-800">
        <p class="text-lg font-bold">Merci, c'est enregistré !</p>
        <p class="mt-1 text-sm">Vérifiez votre boîte e-mail dans quelques minutes.</p>
    </div>
@else
    <form method="POST" data-tunnel novalidate class="space-y-4"
          action="{{ $apercu ? '#' : route('marketing.public.tunnel.inscription', [$tunnel->slug, $etape->slug]) }}"
          @if ($apercu) onsubmit="event.preventDefault(); this.querySelector('[data-apercu]').hidden = false;" @endif>
        @csrf

        @if ($apercu)
            <p data-apercu hidden class="rounded-xl bg-bleu-50 px-4 py-3 text-sm font-medium text-bleu-800" role="status">Aperçu : le formulaire n'est pas envoyé.</p>
        @endif
        @if ($erreurs->any())
            <div class="rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-700" role="alert">{{ $erreurs->first() }}</div>
        @endif

        @foreach ($libelles as $cle => [$libelle, $type, $autocomplete])
            @if (($config[$cle] ?? 'masque') !== 'masque')
                <div>
                    <label for="t-{{ $cle }}" class="mb-1.5 block text-sm font-semibold text-slate-700">
                        {{ $libelle }} @if ($config[$cle] === 'obligatoire')<span class="text-orange-500">*</span>@endif
                    </label>
                    <input id="t-{{ $cle }}" name="{{ $cle }}" type="{{ $type }}" value="{{ old($cle) }}" autocomplete="{{ $autocomplete }}"
                           @if ($config[$cle] === 'obligatoire') required @endif
                           class="t-champ {{ $erreurs->has($cle) ? 't-champ-erreur' : '' }}">
                </div>
            @endif
        @endforeach

        <div>
            <label for="t-email" class="mb-1.5 block text-sm font-semibold text-slate-700">Adresse e-mail <span class="text-orange-500">*</span></label>
            <input id="t-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required inputmode="email"
                   class="t-champ {{ $erreurs->has('email') ? 't-champ-erreur' : '' }}">
        </div>

        {{-- Pot de miel anti-robots : invisible pour les visiteurs --}}
        <div style="position:absolute; left:-10000px; width:1px; height:1px; overflow:hidden;" aria-hidden="true">
            <label for="t-site">Ne pas remplir</label>
            <input id="t-site" name="site_web" type="text" tabindex="-1" autocomplete="off">
        </div>

        <label class="flex items-start gap-3 text-sm text-slate-600">
            <input type="checkbox" name="consentement" value="1" required @checked(old('consentement'))
                   class="mt-0.5 h-5 w-5 shrink-0 rounded border-slate-300 accent-orange-500">
            <span>{{ $etape->c('reglages.consentement_texte') }}</span>
        </label>

        <button type="submit" class="t-bouton">{{ $etape->c('bouton_texte') }}</button>

        @if ($etape->c('mention'))
            <p class="text-center text-xs text-slate-400">{{ $etape->c('mention') }}</p>
        @endif
    </form>
@endif
