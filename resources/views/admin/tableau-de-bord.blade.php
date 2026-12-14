@extends('admin.layouts.app')

@section('titre', 'Tableau de bord')

@section('contenu')
@php
    $fcfa = fn ($m) => number_format((float) $m, 0, ',', ' ');
    $L = \App\Services\Admin\Leads\LeadService::class;
@endphp

<p class="mb-6 text-sm text-slate-600">Bonjour <strong class="text-marque-bleu">{{ $equipe->nom() }}</strong>, voici ce qui vous attend aujourd’hui.</p>

{{-- ===== Chiffres commerciaux (admin + commercial) ===== --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <a href="{{ route('admin.commandes.index') }}" class="adm-carte block p-5 transition hover:ring-marque-orange">
        <p class="text-xs font-extrabold uppercase tracking-wide text-slate-500">Commandes en attente à traiter</p>
        <p class="mt-1 text-3xl font-black text-marque-orange-fonce">{{ $attente['nombre'] }}</p>
        <p class="text-sm font-bold text-slate-600">{{ $fcfa($attente['montant']) }} FCFA</p>
    </a>
    @foreach ($leadsARelancer as $canal => $l)
        <a href="{{ route('admin.prospects.index', ['canal' => $canal]) }}" class="adm-carte block p-5 transition hover:ring-marque-orange">
            <p class="text-xs font-extrabold uppercase tracking-wide text-slate-500">{{ $l['libelle'] }} à relancer aujourd’hui</p>
            <p class="mt-1 text-3xl font-black text-marque-bleu">{{ $l['nombre'] }}</p>
            <p class="text-sm text-slate-500">Voir la liste</p>
        </a>
    @endforeach
    <a href="{{ route('admin.bons.index', ['onglet' => 'achetes']) }}" class="adm-carte block p-5 transition hover:ring-marque-orange">
        <p class="text-xs font-extrabold uppercase tracking-wide text-slate-500">Bons vendus ce mois-ci</p>
        <p class="mt-1 text-3xl font-black text-marque-bleu">{{ $bonsDuMois }}</p>
        <p class="text-sm text-slate-500">{{ ucfirst(now()->translatedFormat('F Y')) }}</p>
    </a>
</div>

{{-- ===== Chiffres réservés aux administrateurs ===== --}}
@if ($admin)
    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        <section class="adm-carte p-6 xl:col-span-2">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="text-base font-black text-marque-bleu">Revenus validés</h2>
                    <p class="text-sm text-slate-500">Ce mois : <strong class="text-emerald-700">{{ $fcfa($admin['revenusMois']) }} FCFA</strong> · Total : <strong>{{ $fcfa($admin['revenusTotal']) }} FCFA</strong></p>
                </div>
                <a href="{{ route('admin.statistiques') }}" class="adm-btn-secondaire adm-btn-sm">Voir les statistiques</a>
            </div>
            @php($maxRevenu = max(1, collect($admin['revenusParMois'])->max('montant')))
            <div class="mt-6 flex h-40 items-end gap-3" role="img" aria-label="Évolution des revenus validés sur 6 mois">
                @foreach ($admin['revenusParMois'] as $m)
                    <div class="flex flex-1 flex-col items-center gap-1">
                        <span class="text-[10px] font-bold text-slate-500">{{ $m['montant'] ? $fcfa(round($m['montant'] / 1000)) . ' k' : '' }}</span>
                        <div class="w-full rounded-t-lg bg-emerald-500" style="height: {{ max(2, round(110 * $m['montant'] / $maxRevenu)) }}px" title="{{ $m['libelle'] }} : {{ $fcfa($m['montant']) }} FCFA"></div>
                        <span class="text-xs font-semibold text-slate-600">{{ $m['libelle'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="adm-carte p-6">
            <h2 class="text-base font-black text-marque-bleu">Ce mois-ci</h2>
            <ul class="mt-4 space-y-3 text-sm">
                @foreach ($admin['inscriptions'] as [$libelle, $nombre, $lien])
                    <li><a href="{{ $lien }}" class="flex justify-between hover:text-marque-orange"><span>Nouvelles inscriptions — {{ $libelle }}</span><strong>{{ $nombre }}</strong></a></li>
                @endforeach
                <li><a href="{{ route('admin.ressources.index', 'avis') }}" class="flex justify-between hover:text-marque-orange"><span>Avis reçus (30 derniers jours) à vérifier</span><strong>{{ $admin['avisRecents'] }}</strong></a></li>
                @if ($admin['visites'])
                    <li><a href="{{ route('admin.statistiques') }}" class="flex justify-between hover:text-marque-orange"><span>Visites du site ce mois</span><strong>{{ $fcfa($admin['visites']['visiteurs']) }} visiteurs · {{ $fcfa($admin['visites']['pages']) }} pages vues</strong></a></li>
                @endif
            </ul>
        </section>
    </div>
@endif

{{-- ===== Listes rapides ===== --}}
<div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
    <section class="adm-carte overflow-hidden">
        <header class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="text-base font-black text-marque-bleu">5 dernières commandes</h2>
            <a href="{{ route('admin.commandes.index', ['statut' => 'tous']) }}" class="text-sm font-bold text-marque-bleu-vif hover:underline">Toutes les commandes</a>
        </header>
        <ul class="divide-y divide-slate-100 text-sm">
            @forelse ($dernieresCommandes as $c)
                <li>
                    <a href="{{ route('admin.commandes.show', [$c['source'], $c['id']]) }}" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50">
                        <span class="min-w-0">
                            <span class="font-mono text-xs font-bold text-marque-bleu-vif">{{ $c['numero'] }}</span>
                            <span class="block truncate font-semibold text-slate-800">{{ $c['client'] }} — {{ $c['service'] }}</span>
                            <span class="text-xs text-slate-500">{{ $c['date']?->format('d/m/Y H:i') }}</span>
                        </span>
                        <span class="shrink-0 text-right">
                            <span class="block font-extrabold">{{ $fcfa($c['montant']) }} F</span>
                            <x-admin::statut :statut="$c['statut']" />
                        </span>
                    </a>
                </li>
            @empty
                <li class="px-5 py-6 text-slate-500">Aucune commande pour le moment.</li>
            @endforelse
        </ul>
    </section>

    <section class="adm-carte overflow-hidden">
        <header class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="text-base font-black text-marque-bleu">5 leads les plus urgents</h2>
            <a href="{{ route('admin.prospects.index') }}" class="text-sm font-bold text-marque-bleu-vif hover:underline">Tous les leads</a>
        </header>
        <ul class="divide-y divide-slate-100 text-sm">
            @forelse ($leadsUrgents as $l)
                <li>
                    <a href="{{ route('admin.prospects.show', [$l['source'], $l['id']]) }}" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50">
                        <span class="min-w-0">
                            <span class="font-mono text-xs font-bold text-marque-bleu-vif">{{ $l['numero'] }}</span>
                            <span class="block truncate font-semibold text-slate-800">{{ $l['nom'] }}</span>
                            <span class="text-xs text-slate-500">{{ $L::CANAUX[$l['canal']] ?? '' }} · en attente depuis {{ $l['date']?->diffForHumans(null, true) ?? '—' }}</span>
                        </span>
                        <span class="adm-btn-primaire adm-btn-sm shrink-0">Relancer</span>
                    </a>
                </li>
            @empty
                <li class="px-5 py-6 text-slate-500">Aucun lead à relancer. Bravo !</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
