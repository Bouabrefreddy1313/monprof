{{-- Valeur d'une cellule. Paramètres : $r, $l (ligne), $col, $c (définition), $relations --}}
@php
    $v = isset($c['valeur']) ? $c['valeur']($l) : ($l->$col ?? null);
    $limite = $c['limite'] ?? 80;
@endphp
@switch($c['type'] ?? 'texte')
    @case('image')
        @if ($url = \App\Services\Admin\Ressources\Ressource::urlFichier($c, $v))
            <img src="{{ $url }}" alt="" loading="lazy" class="h-10 w-14 rounded-lg object-cover ring-1 ring-slate-200">
        @else
            <span class="flex h-10 w-14 items-center justify-center rounded-lg bg-slate-100 text-slate-300"><x-admin::icone nom="grille" class="h-4 w-4" /></span>
        @endif
        @break
    @case('fichier')
        @if ($url = \App\Services\Admin\Ressources\Ressource::urlFichier($c, $v))
            <a href="{{ $url }}" target="_blank" class="inline-flex items-center gap-1 text-xs font-bold text-marque-bleu-vif hover:underline"><x-admin::icone nom="telechargement" class="h-4 w-4" /> Ouvrir</a>
        @else
            <span class="text-slate-400">—</span>
        @endif
        @break
    @case('bool')
        <span class="adm-badge {{ $v ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-100 text-slate-500 ring-slate-500/20' }}">{{ $v ? 'Oui' : 'Non' }}</span>
        @break
    @case('fcfa')
        <span class="whitespace-nowrap font-extrabold">{{ $v === null ? '—' : number_format((float) $v, 0, ',', ' ') }}</span>
        @break
    @case('nombre')
        <span class="font-bold">{{ $v ?? '—' }}</span>
        @break
    @case('date')
        <span class="whitespace-nowrap text-xs text-slate-500">{{ $v ? \Illuminate\Support\Carbon::parse($v)->format('d/m/Y H:i') : '—' }}</span>
        @break
    @case('email')
        @if ($v)<a href="mailto:{{ $v }}" class="hover:text-marque-orange">{{ $v }}</a>@else<span class="text-slate-400">—</span>@endif
        @break
    @case('telephone')
        @if ($v)<a href="tel:{{ preg_replace('/[^\d+]/', '', $v) }}" class="font-semibold hover:text-marque-orange">{{ $v }}</a>@else<span class="text-slate-400">—</span>@endif
        @break
    @case('relation')
        <span class="text-slate-600">{{ \Illuminate\Support\Str::limit((string) ($relations[$col][$v] ?? ($v ? '#' . $v : '—')), $limite) }}</span>
        @break
    @case('badge')
        @if ($v !== null && $v !== '')
            @foreach (explode(',', (string) $v) as $morceau)
                <span class="adm-badge bg-marque-bleu-clair text-marque-bleu-vif ring-blue-600/20">{{ \App\Services\Admin\Ressources\Ressource::options($c)[$morceau] ?? $morceau }}</span>
            @endforeach
        @else
            <span class="text-slate-400">—</span>
        @endif
        @break
    @case('copier')
        <div class="flex items-center gap-2" x-data="{ copie: false }">
            <input type="text" readonly value="{{ $v }}" class="adm-champ w-72 py-1.5 font-mono text-xs" onclick="this.select()">
            <button type="button" class="adm-btn-secondaire adm-btn-sm" @click="navigator.clipboard.writeText(@js($v)); copie = true; setTimeout(() => copie = false, 2000)">
                <span x-show="!copie">Copier</span><span x-cloak x-show="copie" class="text-emerald-600">Copié !</span>
            </button>
        </div>
        @break
    @default
        @if ($v === null || $v === '')
            <span class="text-slate-400">—</span>
        @elseif (! empty($c['principal']))
            <span class="font-bold text-slate-800">{{ \Illuminate\Support\Str::limit((string) $v, $limite) }}</span>
        @else
            {{ \Illuminate\Support\Str::limit(is_scalar($v) ? (string) $v : json_encode($v), $limite) }}
        @endif
@endswitch
