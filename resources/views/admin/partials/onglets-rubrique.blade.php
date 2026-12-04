{{-- Onglets de la rubrique courante (Formations, Soutien scolaire, Prospection...). --}}
@php
    $rubriqueCourante = \App\Services\Admin\Menu::rubriqueCourante();
    $ongletsRubrique = $rubriqueCourante ? \App\Services\Admin\Menu::onglets($rubriqueCourante, $equipe) : [];
    $groupesOnglets = collect($ongletsRubrique)->groupBy(fn ($o) => $o['groupe'] ?? '');
@endphp
@if (count($ongletsRubrique) > 1)
    <nav class="adm-pas-imprimer mb-6 space-y-2" aria-label="Sections de la rubrique">
        @foreach ($groupesOnglets as $groupe => $onglets)
            <div class="flex flex-wrap items-center gap-2">
                @if ($groupe)
                    <span class="mr-1 w-full text-xs sm:w-40 font-extrabold uppercase tracking-wide text-slate-400">{{ $groupe }}</span>
                @endif
                @foreach ($onglets as $o)
                    <a href="{{ $o['url'] }}" @if ($o['actif']) aria-current="page" @endif
                       @class([
                           'inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-sm font-bold transition',
                           'bg-marque-bleu text-white shadow-sm' => $o['actif'],
                           'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50 hover:text-marque-bleu' => ! $o['actif'],
                       ])>
                        {{ $o['libelle'] }}
                        @if (! empty($o['raccourci']))
                            <x-admin::icone nom="lien" class="h-3.5 w-3.5 opacity-60" />
                        @endif
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>
@endif
