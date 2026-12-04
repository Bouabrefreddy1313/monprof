@extends('admin.layouts.app')

@section('titre', 'Statistiques')

@section('contenu')
@php
    $S = \App\Services\Admin\Commandes\Statut::class;
    $fcfa = fn ($m) => number_format((float) $m, 0, ',', ' ');
    $maxMois = max(1, $parMois->max(fn ($m) => $m['valide'] + $m['attente']));
@endphp

{{-- Paiements --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ([[$S::VALIDE, 'Paiements validés', 'text-emerald-700'], [$S::ATTENTE, 'En attente', 'text-marque-orange-fonce'], [$S::ANNULE, 'Annulés', 'text-red-700'], ['total', 'Total', 'text-marque-bleu']] as [$cle, $libelle, $couleur])
        <div class="adm-carte p-5">
            <p class="text-xs font-extrabold uppercase tracking-wide text-slate-500">{{ $libelle }}</p>
            <p class="mt-1 text-xl font-black {{ $couleur }}">{{ $fcfa($recap[$cle]['montant']) }} <span class="text-sm">FCFA</span></p>
            <p class="text-xs text-slate-500">{{ $recap[$cle]['nombre'] }} commandes</p>
        </div>
    @endforeach
</div>

<div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
    {{-- Chiffre d'affaires par mois --}}
    <section class="adm-carte p-6 xl:col-span-2">
        <h2 class="text-base font-black text-marque-bleu">Commandes des 12 derniers mois (FCFA)</h2>
        <div class="mt-2 flex gap-4 text-xs font-semibold text-slate-500">
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-emerald-500"></span> Validé</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-orange-300"></span> En attente</span>
        </div>
        <div class="mt-6 flex h-64 items-end gap-2" role="img" aria-label="Montants validés et en attente par mois">
            @foreach ($parMois as $m)
                <div class="group flex h-full flex-1 flex-col items-center justify-end gap-1">
                    <div class="flex w-full flex-col justify-end overflow-hidden rounded-t-lg" style="height: {{ round(($m['valide'] + $m['attente']) / $maxMois * 100) }}%"
                         title="{{ $m['libelle'] }} : {{ $fcfa($m['valide']) }} validé, {{ $fcfa($m['attente']) }} en attente ({{ $m['nombre'] }} commandes)">
                        <div class="w-full bg-orange-300" style="flex: {{ $m['attente'] }}"></div>
                        <div class="w-full bg-emerald-500" style="flex: {{ $m['valide'] }}"></div>
                    </div>
                    <span class="text-[10px] font-bold text-slate-500">{{ $m['libelle'] }}</span>
                </div>
            @endforeach
        </div>
    </section>

    <section class="adm-carte p-6">
        <h2 class="text-base font-black text-marque-bleu">Commandes par section</h2>
        <ul class="mt-4 space-y-3 text-sm">
            @foreach ($parSection as $section => $s)
                <li>
                    <a href="{{ route('admin.commandes.index', ['section' => $section, 'statut' => 'tous']) }}" class="flex justify-between gap-3 hover:text-marque-orange">
                        <span class="font-semibold">{{ $s['libelle'] }}</span>
                        <span><strong>{{ $s['nombre'] }}</strong> · {{ $fcfa($s['valide']) }} F validés</span>
                    </a>
                    @if ($s['attente'])<p class="text-xs text-marque-orange-fonce">{{ $s['attente'] }} à traiter</p>@endif
                </li>
            @endforeach
        </ul>
        <h3 class="mt-6 text-xs font-extrabold uppercase tracking-wide text-slate-500">Commandes par catégorie</h3>
        <ul class="mt-2 space-y-2 text-sm">
            @foreach ($parCategorie as $cat => $n)
                <li class="flex justify-between"><span>{{ $cat }}</span><strong>{{ $n }}</strong></li>
            @endforeach
        </ul>
    </section>
</div>

{{-- Chiffres clés --}}
<div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-4">
    @foreach ($chiffres as [$libelle, $valeur])
        <div class="adm-carte p-4">
            <p class="text-xs font-extrabold uppercase tracking-wide text-slate-500">{{ $libelle }}</p>
            <p class="mt-1 text-2xl font-black text-marque-bleu">{{ number_format($valeur, 0, ',', ' ') }}</p>
        </div>
    @endforeach
</div>

{{-- Conversion des leads --}}
<section class="adm-carte mt-6 p-6">
    <div class="flex flex-wrap items-baseline justify-between gap-3">
        <h2 class="text-base font-black text-marque-bleu">Taux de conversion des leads</h2>
        <p class="text-sm text-slate-600"><strong class="text-2xl font-black text-emerald-700">{{ str_replace('.', ',', $conversion['global']['taux']) }} %</strong>
            · {{ $conversion['global']['convertis'] }} devenus clients sur {{ $conversion['global']['total'] }} leads</p>
    </div>
    <div class="mt-4 grid grid-cols-1 gap-6 md:grid-cols-2">
        @foreach (['canaux' => 'Par canal', 'sources' => 'Par source'] as $cle => $titreConversion)
            <div>
                <h3 class="text-xs font-extrabold uppercase tracking-wide text-slate-500">{{ $titreConversion }}</h3>
                <ul class="mt-2 space-y-2 text-sm">
                    @foreach ($conversion[$cle] as $c)
                        <li>
                            <div class="flex justify-between"><span>{{ $c['libelle'] }}</span><span><strong>{{ str_replace('.', ',', $c['taux']) }} %</strong> <span class="text-slate-500">({{ $c['convertis'] }} / {{ $c['total'] }})</span></span></div>
                            <div class="mt-1 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-emerald-500" style="width: {{ min(100, $c['taux']) }}%"></div></div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
</section>

{{-- Visites et pages vues --}}
@if ($visites)
    <section class="mt-6" x-data="{ periode: 'mois' }">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-black text-marque-bleu">Visites et pages vues {{ $espace ? '— espace ' . $espace : '— tout le site' }}</h2>
            <div class="inline-flex rounded-xl bg-white p-1 ring-1 ring-slate-200">
                @foreach ([null => 'Tout le site', 'particuliers' => 'Particuliers', 'entreprises' => 'Entreprises'] as $cleEspace => $libelleEspace)
                    <a href="{{ route('admin.statistiques', array_filter(['espace' => $cleEspace])) }}" @class(['rounded-lg px-3 py-1.5 text-sm font-bold', 'bg-marque-orange text-white' => $espace === ($cleEspace ?: null), 'text-slate-600' => $espace !== ($cleEspace ?: null)])>{{ $libelleEspace }}</a>
                @endforeach
            </div>
            <div class="inline-flex rounded-xl bg-white p-1 ring-1 ring-slate-200">
                @foreach (['jour' => "Aujourd'hui", 'semaine' => 'Cette semaine', 'mois' => 'Ce mois'] as $cle => $libelle)
                    <button type="button" @click="periode = '{{ $cle }}'" :class="periode === '{{ $cle }}' ? 'bg-marque-bleu text-white' : 'text-slate-600'" class="rounded-lg px-3 py-1.5 text-sm font-bold">{{ $libelle }}</button>
                @endforeach
            </div>
        </div>

        @foreach (['jour', 'semaine', 'mois'] as $p)
            <div x-show="periode === '{{ $p }}'" @if ($p !== 'mois') x-cloak @endif>
                <div class="grid grid-cols-2 gap-4">
                    <div class="adm-carte p-5"><p class="text-xs font-extrabold uppercase text-slate-500">Visiteurs</p><p class="text-2xl font-black text-marque-bleu">{{ $visites['resume'][$p]['visiteurs'] }}</p></div>
                    <div class="adm-carte p-5"><p class="text-xs font-extrabold uppercase text-slate-500">Pages vues</p><p class="text-2xl font-black text-marque-bleu">{{ $visites['resume'][$p]['pages'] }}</p></div>
                </div>
                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                    @foreach (['pages' => 'Pages les plus vues', 'sources' => 'Sources', 'pays' => 'Pays', 'villes' => 'Villes', 'appareils' => 'Appareils', 'navigateurs' => 'Navigateurs', 'systemes' => 'Systèmes'] as $cle => $libelle)
                        <div class="adm-carte p-5">
                            <h3 class="text-xs font-extrabold uppercase tracking-wide text-slate-500">{{ $libelle }}</h3>
                            <ul class="mt-2 space-y-1 text-sm">
                                @forelse ($visites['details'][$p][$cle] ?? [] as $item)
                                    @php($item = (array) $item)
                                    <li class="flex justify-between gap-2"><span class="truncate">{{ $item['nom'] ?? '—' }}</span><strong>{{ $item['visiteurs'] ?? 0 }}</strong></li>
                                @empty
                                    <li class="text-slate-400">Aucune donnée</li>
                                @endforelse
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        @if (! $visites['geo_active'])
            <p class="mt-3 text-xs text-slate-500">Pays et villes : ajoutez la base GeoLite2 dans <code>storage/{{ \App\Support\Entreprises\InfosVisiteur::FICHIER_GEO }}</code>.</p>
        @endif

        <div class="adm-carte mt-4 overflow-x-auto">
            <h3 class="px-5 pt-4 text-xs font-extrabold uppercase tracking-wide text-slate-500">Dernières visites</h3>
            <table class="adm-table mt-2">
                <thead><tr><th>Quand</th><th>Page</th><th>Lieu</th><th>Appareil</th><th>Navigateur</th><th>Source</th></tr></thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($visites['dernieres'] as $v)
                        @php($v = (array) $v)
                        <tr><td class="whitespace-nowrap text-xs">{{ $v['quand'] }}</td><td class="text-xs">{{ $v['page'] }}</td><td class="text-xs">{{ $v['lieu'] }}</td><td class="text-xs">{{ $v['appareil'] }}</td><td class="text-xs">{{ $v['navigateur'] }}</td><td class="text-xs">{{ $v['source'] }}</td></tr>
                    @empty
                        <tr><td colspan="6"><x-admin::vide titre="Aucune visite enregistrée" icone="graphique" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endif

@if ($equipe->estSuperAdmin() && \Illuminate\Support\Facades\Route::has('particuliers.superadmin.diagnostic.analytics'))
    <a href="{{ route('particuliers.superadmin.diagnostic.analytics') }}" class="adm-btn-secondaire mt-6">Analytics du diagnostic</a>
@endif
@endsection
