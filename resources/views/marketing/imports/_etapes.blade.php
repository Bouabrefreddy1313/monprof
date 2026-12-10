{{-- Indicateur des étapes de l'import. Variable : $etape (1 à 4) --}}
@php
    $etapes = [1 => 'Fichier', 2 => 'Correspondance', 3 => 'Options', 4 => 'Rapport'];
@endphp
<ol class="mkt-carte mb-6 flex items-center gap-2 overflow-x-auto px-5 py-4" aria-label="Étapes de l'import">
    @foreach ($etapes as $numero => $libelle)
        <li class="flex shrink-0 items-center gap-2">
            <span @class([
                'flex h-8 w-8 items-center justify-center rounded-full text-sm font-bold',
                'bg-emerald-500 text-white' => $numero < $etape,
                'bg-orange-500 text-white ring-4 ring-orange-100' => $numero === $etape,
                'bg-slate-100 text-slate-400' => $numero > $etape,
            ]) @if ($numero === $etape) aria-current="step" @endif>
                @if ($numero < $etape)
                    <x-marketing::icone nom="coche" class="h-4 w-4" />
                @else
                    {{ $numero }}
                @endif
            </span>
            <span @class(['text-sm font-semibold', 'text-slate-900' => $numero === $etape, 'text-slate-500' => $numero !== $etape])>{{ $libelle }}</span>
        </li>
        @if (! $loop->last)
            <li class="h-px min-w-[1.5rem] flex-1 {{ $numero < $etape ? 'bg-emerald-300' : 'bg-slate-200' }}" aria-hidden="true"></li>
        @endif
    @endforeach
</ol>
