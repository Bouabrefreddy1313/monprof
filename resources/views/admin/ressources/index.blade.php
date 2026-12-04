@extends('admin.layouts.app')

@section('titre', $r->titre())

@section('actions')
    <a href="{{ route('admin.ressources.export', [$r->cle()] + request()->query()) }}" class="adm-btn-secondaire"><x-admin::icone nom="export" class="h-4 w-4" /> Exporter</a>
    @if ($r->peutAjouter())
        <a href="{{ route('admin.ressources.create', $r->cle()) }}" class="adm-btn-primaire"><x-admin::icone nom="plus" class="h-4 w-4" /> {{ $r->bouton ?: 'Ajouter' }}</a>
    @endif
@endsection

@section('contenu')
@include('admin.partials.onglets-rubrique')

@if ($r->aide)
    <p class="mb-4 rounded-2xl bg-marque-bleu-clair px-4 py-3 text-sm text-marque-bleu ring-1 ring-blue-100">{{ $r->aide }}</p>
@endif

@if ($resume)
    <div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        @foreach ($resume as [$libelle, $valeur])
            <div class="adm-carte p-4">
                <p class="truncate text-xs font-extrabold uppercase tracking-wide text-slate-500" title="{{ $libelle }}">{{ $libelle }}</p>
                <p class="mt-1 text-2xl font-black text-marque-bleu">{{ is_numeric($valeur) ? number_format((float) $valeur, 0, ',', ' ') : $valeur }}</p>
            </div>
        @endforeach
    </div>
@endif

<section class="adm-carte overflow-hidden">
    {{-- Recherche et filtres --}}
    <form method="GET" class="flex flex-col gap-3 border-b border-slate-100 p-4 lg:flex-row sm:px-6" role="search">
        @if ($r->recherche)
            <div class="relative flex-1">
                <x-admin::icone nom="loupe" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                <input type="search" name="q" value="{{ $filtres['q'] }}" class="adm-champ pl-10" aria-label="Rechercher"
                       placeholder="Rechercher : {{ collect($r->recherche)->map(fn ($c) => mb_strtolower($r->colonnes()[$c]['label'] ?? $r->champs()[$c]['label'] ?? $c))->unique()->take(4)->implode(', ') }}…">
            </div>
        @endif
        @foreach ($r->filtres() as $col => $f)
            <select name="f[{{ $col }}]" class="adm-champ lg:w-56" aria-label="{{ $f['label'] }}" onchange="this.form.submit()">
                <option value="">{{ $f['label'] }} : tous</option>
                @foreach (\App\Services\Admin\Ressources\Ressource::options($f) as $valeur => $libelle)
                    <option value="{{ $valeur }}" @selected(($filtres['f'][$col] ?? '') === (string) $valeur)>{{ \Illuminate\Support\Str::limit($libelle, 60) }}</option>
                @endforeach
            </select>
        @endforeach
        <input type="hidden" name="tri" value="{{ $filtres['tri'] }}"><input type="hidden" name="sens" value="{{ $filtres['sens'] }}">
        @if ($r->recherche)
            <button class="adm-btn-primaire">Rechercher</button>
        @endif
        @if ($filtres['q'] || array_filter($filtres['f']))
            <a href="{{ route('admin.ressources.index', $r->cle()) }}" class="adm-btn-secondaire">Effacer</a>
        @endif
    </form>

    <div class="flex items-center justify-between px-4 py-2 text-xs text-slate-500 sm:px-6">
        <span><span class="font-extrabold text-marque-bleu">{{ $lignes->total() }}</span> élément{{ $lignes->total() > 1 ? 's' : '' }}</span>
    </div>

    <div class="overflow-x-auto">
        <table class="adm-table">
            <thead>
                <tr>
                    @foreach ($r->colonnes() as $col => $c)
                        <th>
                            @if (empty($c['calcule']) && ($c['type'] ?? '') !== 'image')
                                <x-admin::tri :colonne="$col" :filtres="['tri' => $filtres['tri'] ?: ($r->tri[0] ?? 'id'), 'sens' => $filtres['sens'] ?: ($r->tri[1] ?? 'desc')]">{{ $c['label'] }}</x-admin::tri>
                            @else
                                {{ $c['label'] }}
                            @endif
                        </th>
                    @endforeach
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($lignes as $l)
                    <tr>
                        @foreach ($r->colonnes() as $col => $c)
                            <td @class(['min-w-[12rem]' => ! empty($c['principal'])])>
                                @if (! empty($c['principal']))
                                    <a href="{{ route('admin.ressources.show', [$r->cle(), $l->id]) }}" class="hover:text-marque-orange">@include('admin.ressources._cellule')</a>
                                @else
                                    @include('admin.ressources._cellule')
                                @endif
                            </td>
                        @endforeach
                        <td class="whitespace-nowrap text-right">
                            <div class="inline-flex items-center gap-0.5">
                                @foreach (array_filter(($r->actions_ligne ? ($r->actions_ligne)($l) : [])) as [$libelle, $url, $icone])
                                    <form method="POST" action="{{ $url }}" class="inline">@csrf
                                        <button class="rounded-lg p-2 text-emerald-600 hover:bg-emerald-50" title="{{ $libelle }}"><x-admin::icone :nom="$icone" class="h-4 w-4" /><span class="sr-only">{{ $libelle }}</span></button>
                                    </form>
                                @endforeach
                                @foreach (array_filter(($r->liens ? ($r->liens)($l) : [])) as [$libelle, $url, $icone])
                                    <a href="{{ $url }}" target="{{ str_starts_with($url, url('/admin')) ? '_self' : '_blank' }}" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-marque-bleu" title="{{ $libelle }}">
                                        <x-admin::icone :nom="$icone" class="h-4 w-4" /><span class="sr-only">{{ $libelle }}</span>
                                    </a>
                                @endforeach
                                <a href="{{ route('admin.ressources.show', [$r->cle(), $l->id]) }}" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-marque-bleu" title="Voir"><x-admin::icone nom="oeil" class="h-4 w-4" /><span class="sr-only">Voir</span></a>
                                @if ($r->peutModifier())
                                    <a href="{{ route('admin.ressources.edit', [$r->cle(), $l->id]) }}" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-marque-bleu" title="Modifier"><x-admin::icone nom="crayon" class="h-4 w-4" /><span class="sr-only">Modifier</span></a>
                                @endif
                                @if ($r->peutSupprimer() && $equipe->estAdmin())
                                    <form method="POST" action="{{ route('admin.ressources.destroy', [$r->cle(), $l->id]) }}" class="inline"
                                          onsubmit="return confirm(@js($r->confirmation ?? 'Supprimer définitivement cet élément ? Cette action est irréversible.'))">
                                        @csrf @method('DELETE')
                                        <button class="rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-red-600" title="Supprimer"><x-admin::icone nom="corbeille" class="h-4 w-4" /><span class="sr-only">Supprimer</span></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($r->colonnes()) + 1 }}">
                            <x-admin::vide titre="Aucun élément">
                                {{ $filtres['q'] || array_filter($filtres['f']) ? 'Aucun résultat pour cette recherche.' : ($r->peutAjouter() ? 'Ajoutez le premier avec le bouton en haut à droite.' : 'Rien pour le moment.') }}
                            </x-admin::vide>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['page' => $lignes])
</section>
@endsection
