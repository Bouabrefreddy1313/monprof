@extends('admin.layouts.app')

@php($principale = collect($r->colonnes())->search(fn ($c) => ! empty($c['principal'])))
@section('titre', ucfirst($r->singulier()) . ($principale ? ' : ' . \Illuminate\Support\Str::limit(strip_tags((string) (isset($r->colonnes()[$principale]['valeur']) ? $r->colonnes()[$principale]['valeur']($ligne) : ($ligne->$principale ?? ''))), 60) : ''))

@section('actions')
    <a href="{{ route('admin.ressources.index', $r->cle()) }}" class="adm-btn-secondaire mr-auto">
        <x-admin::icone nom="fleche-gauche" class="h-4 w-4" /> {{ $r->titre() }}
    </a>
    @foreach (array_filter(($r->actions_ligne ? ($r->actions_ligne)($ligne) : [])) as [$libelle, $url, $icone])
        <form method="POST" action="{{ $url }}" class="inline">@csrf
            <button class="adm-btn-secondaire text-emerald-700"><x-admin::icone :nom="$icone" class="h-4 w-4" /> {{ $libelle }}</button>
        </form>
    @endforeach
    @foreach (array_filter(($r->liens ? ($r->liens)($ligne) : [])) as [$libelle, $url, $icone])
        <a href="{{ $url }}" target="{{ str_starts_with($url, url('/admin')) ? '_self' : '_blank' }}" class="adm-btn-secondaire"><x-admin::icone :nom="$icone" class="h-4 w-4" /> {{ $libelle }}</a>
    @endforeach
    @if ($r->peutModifier())
        <a href="{{ route('admin.ressources.edit', [$r->cle(), $ligne->id]) }}" class="adm-btn-bleu"><x-admin::icone nom="crayon" class="h-4 w-4" /> Modifier</a>
    @endif
@endsection

@section('contenu')
@include('admin.partials.onglets-rubrique')

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <article class="adm-carte p-6 sm:p-8 xl:col-span-2">
        @if ($principale)
            <h2 class="mb-6 text-xl font-black text-marque-bleu">
                @php($c = $r->colonnes()[$principale])
                {{ isset($c['valeur']) ? $c['valeur']($ligne) : ($ligne->$principale ?? '') }}
            </h2>
        @endif
        <dl class="grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2">
            @foreach ($r->colonnes() + $r->champs() as $col => $c)
                @continue(in_array($col, $r->masquer_dans_detail ?? [], true) || ($c['type'] ?? '') === 'motdepasse' || $col === $principale)
                @php($long = in_array($c['type'] ?? '', ['zone', 'lignes'], true))
                <div class="{{ $long ? 'sm:col-span-2' : '' }}">
                    <dt class="text-xs font-extrabold uppercase tracking-wide text-slate-500">{{ $c['label'] ?: $col }}</dt>
                    <dd class="mt-1 whitespace-pre-line break-words text-sm text-slate-800">
                        @if (in_array($c['type'] ?? '', ['image', 'fichier', 'bool', 'relation', 'badge', 'fcfa', 'date', 'email', 'telephone', 'copier'], true) || isset($c['valeur']))
                            @include('admin.ressources._cellule', ['l' => $ligne, 'c' => $c + ['limite' => 100000]])
                        @elseif (($c['type'] ?? '') === 'select' || ($c['type'] ?? '') === 'multi')
                            {{ collect(explode(',', (string) $ligne->$col))->map(fn ($v) => \App\Services\Admin\Ressources\Ressource::options($c)[$v] ?? $v)->filter()->implode(', ') ?: '—' }}
                        @elseif (($c['type'] ?? '') === 'recherche')
                            {{ $relations[$col][$ligne->$col] ?? ($ligne->$col ?: '—') }}
                        @else
                            {{ ($ligne->$col ?? null) === null || $ligne->$col === '' ? '—' : $ligne->$col }}
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
        @if ($r->detail_supplementaire)
            @include($r->detail_supplementaire, ['ligne' => $ligne])
        @endif
    </article>

    <aside class="space-y-6">
        <div class="adm-carte p-5 text-sm text-slate-600">
            <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Informations</h2>
            <dl class="mt-3 space-y-2">
                @isset($ligne->created_at)<div class="flex justify-between"><dt>Créé le</dt><dd>{{ $ligne->created_at ? \Illuminate\Support\Carbon::parse($ligne->created_at)->format('d/m/Y H:i') : '—' }}</dd></div>@endisset
                @isset($ligne->updated_at)<div class="flex justify-between"><dt>Modifié le</dt><dd>{{ $ligne->updated_at ? \Illuminate\Support\Carbon::parse($ligne->updated_at)->format('d/m/Y H:i') : '—' }}</dd></div>@endisset
            </dl>
        </div>
        @if ($r->peutSupprimer() && $equipe->estAdmin())
            <form method="POST" action="{{ route('admin.ressources.destroy', [$r->cle(), $ligne->id]) }}" class="adm-carte p-5"
                  onsubmit="return confirm(@js($r->confirmation ?? 'Supprimer définitivement cet élément ? Cette action est irréversible.'))">
                @csrf @method('DELETE')
                <button class="adm-btn w-full text-red-600 hover:bg-red-50"><x-admin::icone nom="corbeille" class="h-4 w-4" /> Supprimer</button>
            </form>
        @endif
    </aside>
</div>
@endsection
