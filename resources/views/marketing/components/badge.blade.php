{{-- Badge de statut. Usage : <x-marketing::badge couleur="vert">Envoyée</x-marketing::badge> --}}
@props(['couleur' => 'gris', 'point' => true])
@php
    $classes = [
        'orange' => 'bg-orange-50 text-orange-700 ring-orange-600/20',
        'bleu' => 'bg-bleu-50 text-bleu-700 ring-bleu-600/20',
        'vert' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'rouge' => 'bg-red-50 text-red-700 ring-red-600/20',
        'jaune' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'violet' => 'bg-violet-50 text-violet-700 ring-violet-600/20',
        'gris' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
    ];
    $points = [
        'orange' => 'bg-orange-500', 'bleu' => 'bg-bleu-600', 'vert' => 'bg-emerald-500', 'rouge' => 'bg-red-500',
        'jaune' => 'bg-amber-500', 'violet' => 'bg-violet-500', 'gris' => 'bg-slate-400',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ' . ($classes[$couleur] ?? $classes['gris'])]) }}>
    @if ($point)
        <span class="h-1.5 w-1.5 rounded-full {{ $points[$couleur] ?? $points['gris'] }}"></span>
    @endif
    {{ $slot }}
</span>
