{{-- En-tête de colonne triable. Usage : <x-admin::tri colonne="montant" :filtres="$filtres">Montant</x-admin::tri> --}}
@props(['colonne', 'filtres'])
@php
    $actif = ($filtres['tri'] ?? 'date') === $colonne;
    $sens = $actif && ($filtres['sens'] ?? 'desc') === 'desc' ? 'asc' : 'desc';
    $url = request()->fullUrlWithQuery(['tri' => $colonne, 'sens' => $sens, 'page' => null]);
@endphp
<a href="{{ $url }}" class="group inline-flex items-center gap-1 {{ $actif ? 'text-marque-bleu' : 'hover:text-slate-700' }}">
    {{ $slot }}
    @if ($actif)
        <x-admin::icone :nom="($filtres['sens'] ?? 'desc') === 'desc' ? 'fleche-bas' : 'fleche-haut'" class="h-3.5 w-3.5 text-marque-orange" />
    @else
        <x-admin::icone nom="tri" class="h-3.5 w-3.5 opacity-0 transition group-hover:opacity-60" />
    @endif
</a>
