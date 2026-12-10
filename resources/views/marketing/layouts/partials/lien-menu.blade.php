@php($actif = request()->routeIs($item['actif']))
<li>
    @if ($item['route'])
        <a href="{{ route($item['route']) }}" @if ($actif) aria-current="page" @endif
           @class([
               'group relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
               'bg-orange-50 text-orange-600' => $actif,
               'text-slate-600 hover:bg-slate-50 hover:text-bleu-600' => ! $actif,
           ])>
            @if ($actif)
                <span class="absolute inset-y-2 left-0 w-1 rounded-r-full bg-orange-500"></span>
            @endif
            <x-marketing::icone :nom="$item['icone']" :class="$actif ? 'h-5 w-5 text-orange-500' : 'h-5 w-5 text-slate-400 group-hover:text-bleu-600'" />
            {{ $item['libelle'] }}
        </a>
    @else
        <span class="flex cursor-not-allowed items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-400" title="Disponible prochainement">
            <x-marketing::icone :nom="$item['icone']" class="h-5 w-5 text-slate-300" />
            {{ $item['libelle'] }}
            <span class="ml-auto rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Bientôt</span>
        </span>
    @endif
</li>
