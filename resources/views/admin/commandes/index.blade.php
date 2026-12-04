@extends('admin.layouts.app')

@section('titre', 'Commandes – À traiter')

@section('contenu')
@php
    $S = \App\Services\Admin\Commandes\Statut::class;
    $fcfa = fn ($m) => number_format((float) $m, 0, ',', ' ');
    $cartes = [
        [$S::VALIDE, 'Paiements validés', 'coche', 'bg-emerald-50 text-emerald-600', 'text-emerald-700'],
        [$S::ATTENTE, 'Paiements en attente', 'horloge', 'bg-orange-50 text-marque-orange', 'text-marque-orange-fonce'],
        [$S::ANNULE, 'Annulés ou échoués', 'interdit', 'bg-red-50 text-red-600', 'text-red-700'],
        ['total', 'Total général', 'monnaie', 'bg-marque-bleu-clair text-marque-bleu-vif', 'text-marque-bleu'],
    ];
    $filtresActifs = array_filter(\Illuminate\Support\Arr::only($filtres, ['q', 'du', 'au'])) || $filtres['statut'] !== \App\Services\Admin\Commandes\Statut::ATTENTE;
@endphp

{{-- A. Récapitulatif des paiements (tout le dashboard) --}}
<section aria-labelledby="titre-recap">
    <h2 id="titre-recap" class="sr-only">Récapitulatif des paiements</h2>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cartes as [$cle, $libelle, $icone, $pastille, $couleurMontant])
            @php($cliquable = $cle !== 'total')
            <a @if ($cliquable) href="{{ request()->fullUrlWithQuery(['statut' => $filtres['statut'] === $cle ? 'tous' : $cle, 'page' => null]) }}" @endif
               @class(['adm-carte flex items-center gap-4 p-5 transition', 'hover:-translate-y-0.5 hover:shadow-md' => $cliquable, 'ring-2 ring-marque-orange' => $cliquable && $filtres['statut'] === $cle])
               @if ($cliquable) title="Filtrer le tableau : {{ $libelle }}" @endif>
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl {{ $pastille }}">
                    <x-admin::icone :nom="$icone" class="h-6 w-6" />
                </span>
                <span class="min-w-0">
                    <span class="block text-xs font-extrabold uppercase tracking-wide text-slate-500">{{ $libelle }}</span>
                    <span class="block truncate text-xl font-black {{ $couleurMontant }}">{{ $fcfa($recap[$cle]['montant']) }} <span class="text-sm font-bold">FCFA</span></span>
                    <span class="block text-xs font-semibold text-slate-500">{{ $recap[$cle]['nombre'] }} commande{{ $recap[$cle]['nombre'] > 1 ? 's' : '' }}</span>
                </span>
            </a>
        @endforeach
    </div>
    <p class="mt-2 text-xs text-slate-400">Calculé sur toutes les commandes des deux espaces. Cliquez sur une carte pour filtrer le tableau.</p>
</section>

{{-- B. Recherche et filtres --}}
<form method="GET" action="{{ route('admin.commandes.index') }}" class="adm-carte mt-6 p-4" role="search">
    <input type="hidden" name="section" value="{{ $section }}">
    @if ($filtres['categorie'])<input type="hidden" name="categorie" value="{{ $filtres['categorie'] }}">@endif
    <input type="hidden" name="tri" value="{{ $filtres['tri'] }}">
    <input type="hidden" name="sens" value="{{ $filtres['sens'] }}">
    <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
        <div class="md:col-span-5">
            <label for="q" class="sr-only">Rechercher</label>
            <div class="relative">
                <x-admin::icone nom="loupe" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                <input id="q" type="search" name="q" value="{{ $filtres['q'] }}" class="adm-champ pl-10"
                       placeholder="Client, entreprise, e-mail, téléphone, n° de commande, formation…">
            </div>
        </div>
        <div class="md:col-span-2">
            <label for="statut" class="sr-only">Statut de paiement</label>
            <select id="statut" name="statut" class="adm-champ">
                <option value="tous" @selected($filtres['statut'] === null)>Tous les statuts</option>
                @foreach ($S::TOUS as $s)
                    <option value="{{ $s }}" @selected($filtres['statut'] === $s)>{{ $S::libelle($s) }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-2 md:col-span-5">
            <label for="du" class="shrink-0 text-xs font-bold text-slate-500">Du</label>
            <input id="du" type="date" name="du" value="{{ $filtres['du'] }}" class="adm-champ">
            <label for="au" class="shrink-0 text-xs font-bold text-slate-500">au</label>
            <input id="au" type="date" name="au" value="{{ $filtres['au'] }}" class="adm-champ">
        </div>
    </div>
    <div class="mt-3 flex flex-wrap items-center justify-end gap-2">
        @if ($filtresActifs)
            <a href="{{ route('admin.commandes.index', array_filter(['section' => $section, 'categorie' => $filtres['categorie']])) }}" class="adm-btn-secondaire adm-btn-sm">Revenir aux commandes à traiter</a>
        @endif
        <button type="submit" class="adm-btn-primaire adm-btn-sm"><x-admin::icone nom="loupe" class="h-4 w-4" /> Rechercher</button>
    </div>
</form>

{{-- C. Onglets + D. Tableau --}}
<section class="adm-carte mt-6 overflow-hidden" aria-labelledby="titre-tableau">
    <div class="flex flex-col gap-4 border-b border-slate-200 px-4 pt-4 sm:flex-row sm:items-end sm:justify-between sm:px-6">
        <nav class="-mb-px flex gap-6" aria-label="Sections">
            @foreach ($sections as $cle => $libelle)
                <a href="{{ route('admin.commandes.index', array_merge(array_filter(['statut' => $filtres['statut'] ?? 'tous'] + \Illuminate\Support\Arr::except($filtres, ['categorie'])), ['section' => $cle])) }}"
                   class="adm-onglet {{ $section === $cle ? 'adm-onglet-actif' : 'adm-onglet-inactif' }}"
                   @if ($section === $cle) aria-current="page" @endif>
                    {{ $libelle }}
                    <span class="rounded-full px-2 py-0.5 text-xs font-black {{ $section === $cle ? 'bg-marque-orange text-white' : 'bg-slate-100 text-slate-600' }}">{{ $compteurs[$cle] }}</span>
                </a>
            @endforeach
        </nav>
        <div class="flex flex-wrap items-center gap-3 pb-3">
            <h2 id="titre-tableau" class="text-sm text-slate-500">
                @if ($filtres['categorie'])<span class="font-extrabold text-marque-bleu">{{ $categories[$filtres['categorie']] }}</span> · @endif
                <span class="font-extrabold text-marque-bleu">{{ $totalFiltre['nombre'] }}</span> résultat{{ $totalFiltre['nombre'] > 1 ? 's' : '' }}
                · <span class="font-extrabold text-marque-bleu">{{ $fcfa($totalFiltre['montant']) }} FCFA</span>
            </h2>
            <a href="{{ route('admin.commandes.export', request()->except('page') + ['section' => $section]) }}" class="adm-btn-secondaire adm-btn-sm" title="Exporter les commandes affichées (tous les résultats, pas seulement cette page)">
                <x-admin::icone nom="export" class="h-4 w-4" /> Exporter (Excel / CSV)
            </a>
        </div>
    </div>

    {{-- Sous-onglets : un par type de commande, avec son nombre de commandes --}}
    @php($filtresSansCategorie = array_filter(['statut' => $filtres['statut'] ?? 'tous'] + \Illuminate\Support\Arr::except($filtres, ['categorie'])) + ['section' => $section])
    <nav class="flex gap-2 overflow-x-auto border-b border-slate-100 bg-slate-50/70 px-4 py-3 sm:px-6" aria-label="Types de commande">
        <a href="{{ route('admin.commandes.index', $filtresSansCategorie) }}"
           @class(['inline-flex shrink-0 items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-bold transition',
                   'bg-marque-bleu text-white shadow-sm' => ! $filtres['categorie'],
                   'bg-white text-slate-600 ring-1 ring-slate-200 hover:text-marque-bleu' => $filtres['categorie']])
           @if (! $filtres['categorie']) aria-current="page" @endif>
            Tout
            <span @class(['rounded-full px-1.5 text-xs font-black', 'bg-white/20' => ! $filtres['categorie'], 'bg-slate-100' => $filtres['categorie']])>{{ $compteurs[$section] }}</span>
        </a>
        @foreach ($categories as $cle => $libelle)
            @php($actif = $filtres['categorie'] === $cle)
            <a href="{{ route('admin.commandes.index', $filtresSansCategorie + ['categorie' => $cle]) }}"
               @class(['inline-flex shrink-0 items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-bold transition',
                       'bg-marque-bleu text-white shadow-sm' => $actif,
                       'bg-white text-slate-600 ring-1 ring-slate-200 hover:text-marque-bleu' => ! $actif,
                       'opacity-60' => ! $actif && ! $compteursCategories[$cle]])
               @if ($actif) aria-current="page" @endif>
                <x-admin::icone :nom="\App\Services\Admin\Commandes\Categorie::ICONES[$cle] ?? 'grille'" class="h-4 w-4" />
                {{ $libelle }}
                <span @class(['rounded-full px-1.5 text-xs font-black', 'bg-white/20' => $actif, 'bg-marque-orange-clair text-marque-orange-fonce' => ! $actif && $compteursCategories[$cle], 'bg-slate-100' => ! $actif && ! $compteursCategories[$cle]])>{{ $compteursCategories[$cle] }}</span>
            </a>
        @endforeach
    </nav>

    @include('admin.commandes._tableau', ['commandes' => $commandes, 'filtres' => $filtres, 'section' => $section, 'colonnes' => $colonnes])
</section>
@endsection
