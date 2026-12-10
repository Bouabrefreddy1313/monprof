{{--
    Bouton avec indicateur de chargement (activé automatiquement à l'envoi du formulaire).
    Usage : <x-marketing::bouton icone="plus">Créer</x-marketing::bouton>
            <x-marketing::bouton variante="secondaire" href="{{ route(...) }}">Annuler</x-marketing::bouton>
    Variantes : primaire (orange), bleu, secondaire, danger, fantome.
--}}
@props(['variante' => 'primaire', 'type' => 'submit', 'href' => null, 'icone' => null])
@php($classe = 'mkt-btn-' . $variante)

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classe]) }}>
        @if ($icone)<x-marketing::icone :nom="$icone" class="mkt-btn-icone h-4 w-4" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classe]) }}>
        <span class="mkt-spinner" aria-hidden="true"></span>
        @if ($icone)<x-marketing::icone :nom="$icone" class="mkt-btn-icone h-4 w-4" />@endif
        {{ $slot }}
    </button>
@endif
