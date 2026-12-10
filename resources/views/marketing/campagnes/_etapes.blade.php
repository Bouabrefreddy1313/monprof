{{-- Indicateur des étapes d'une campagne (cliquables une fois la campagne créée). Variables : $campagne, $etape --}}
<ol class="mkt-carte mb-6 flex items-center gap-2 overflow-x-auto px-5 py-4" aria-label="Étapes de la campagne">
    @foreach (\App\Models\Marketing\Campagne::ETAPES as $numero => $infos)
        @php
            $faite = $campagne->exists && $numero !== $etape && $campagne->etapeCompletee($numero);
            $classesPastille = match (true) {
                $numero === $etape => 'bg-orange-500 text-white ring-4 ring-orange-100',
                $faite => 'bg-emerald-500 text-white',
                default => 'bg-slate-100 text-slate-400 group-hover:bg-slate-200',
            };
        @endphp
        <li class="flex shrink-0 items-center gap-2">
            @if ($campagne->exists && $numero !== $etape)
                <a href="{{ route($infos['route'], $campagne) }}" class="group flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full text-sm font-bold transition {{ $classesPastille }}">
                        @if ($faite)<x-marketing::icone nom="coche" class="h-4 w-4" />@else{{ $numero }}@endif
                    </span>
                    <span class="text-sm font-semibold text-slate-500 group-hover:text-bleu-600">{{ $infos['libelle'] }}</span>
                </a>
            @else
                <span class="flex items-center gap-2" @if ($numero === $etape) aria-current="step" @endif>
                    <span class="flex h-8 w-8 items-center justify-center rounded-full text-sm font-bold {{ $classesPastille }}">{{ $numero }}</span>
                    <span @class(['text-sm font-semibold', 'text-slate-900' => $numero === $etape, 'text-slate-500' => $numero !== $etape])>{{ $infos['libelle'] }}</span>
                </span>
            @endif
        </li>
        @if (! $loop->last)
            <li class="h-px min-w-[1.5rem] flex-1 bg-slate-200" aria-hidden="true"></li>
        @endif
    @endforeach
</ol>
