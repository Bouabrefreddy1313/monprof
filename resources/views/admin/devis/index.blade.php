@extends('admin.layouts.app')

@section('titre', 'Demandes de devis')

@section('actions')
    <a href="{{ route('admin.devis.export', ['type' => $type]) }}" class="adm-btn-secondaire"><x-admin::icone nom="export" class="h-4 w-4" /> Exporter</a>
    <a href="{{ route('admin.devis.create', $type) }}" class="adm-btn-primaire"><x-admin::icone nom="plus" class="h-4 w-4" /> Ajouter une demande</a>
@endsection

@section('contenu')
@php
    $badgeStatut = ['nouvelle' => 'bg-marque-bleu-clair text-marque-bleu-vif ring-blue-600/20', 'en_cours' => 'bg-amber-50 text-amber-700 ring-amber-600/20', 'envoyee' => 'bg-violet-50 text-violet-700 ring-violet-600/20', 'acceptee' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'refusee' => 'bg-slate-100 text-slate-600 ring-slate-500/20'];
@endphp

<section class="adm-carte overflow-hidden">
    <div class="border-b border-slate-200 px-4 pt-4 sm:px-6">
        <nav class="-mb-px flex flex-wrap gap-6" aria-label="Types de demande">
            @foreach ($types as $cle => $libelle)
                <a href="{{ route('admin.devis.index', ['type' => $cle]) }}" class="adm-onglet {{ $type === $cle ? 'adm-onglet-actif' : 'adm-onglet-inactif' }}">
                    {{ $libelle }}
                    @if ($compteurs[$cle])
                        <span class="rounded-full bg-marque-orange px-2 py-0.5 text-xs font-black text-white" title="Nouvelles demandes">{{ $compteurs[$cle] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
    </div>

    <form method="GET" class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:px-6" role="search">
        <input type="hidden" name="type" value="{{ $type }}">
        <div class="relative flex-1">
            <x-admin::icone nom="loupe" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $filtres['q'] }}" class="adm-champ pl-10" placeholder="Nom, e-mail, téléphone, entreprise, formation…" aria-label="Rechercher">
        </div>
        <select name="statut" class="adm-champ sm:w-56" aria-label="Statut">
            <option value="">Tous les statuts</option>
            @foreach ($statuts as $cle => $libelle)
                <option value="{{ $cle }}" @selected($filtres['statut'] === $cle)>{{ $libelle }}</option>
            @endforeach
        </select>
        <button class="adm-btn-primaire">Rechercher</button>
    </form>

    <div class="overflow-x-auto">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Demandeur</th>
                    <th>Contact</th>
                    <th>Formation</th>
                    @if ($type === 'sur-mesure')<th>Participants</th>@endif
                    <th>Statut</th>
                    <th>Date</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($demandes as $d)
                    <tr>
                        <td class="whitespace-nowrap font-mono text-xs font-bold">
                            <a href="{{ route('admin.devis.show', [$type, $d->id]) }}" class="text-marque-bleu-vif hover:underline">{{ $cfg['prefixe'] }}-{{ str_pad($d->id, 4, '0', STR_PAD_LEFT) }}</a>
                        </td>
                        <td>
                            <div class="font-bold text-slate-800">{{ trim(($d->civilite ?? '') . ' ' . ($d->prenom ?? '') . ' ' . $d->nom) }}</div>
                            @if (! empty($d->entreprise))<div class="text-xs font-semibold text-marque-bleu-vif">{{ $d->entreprise }}</div>@endif
                            @if (! empty($d->ville))<div class="text-xs text-slate-500">{{ $d->ville }}</div>@endif
                        </td>
                        <td class="text-xs">
                            <a href="mailto:{{ $d->email }}" class="block hover:text-marque-orange">{{ $d->email }}</a>
                            <span class="text-slate-500">{{ $d->numero ?? $d->telephone }}</span>
                        </td>
                        <td class="min-w-[14rem] font-semibold">{{ $d->cours_titre ?? $d->titre ?? '—' }}</td>
                        @if ($type === 'sur-mesure')<td class="text-center font-bold">{{ $d->nombre_personnes }}</td>@endif
                        <td>
                            <span class="adm-badge {{ $badgeStatut[$d->statut] ?? '' }}">{{ $statuts[$d->statut] ?? $d->statut }}</span>
                            @if ($d->statut === 'acceptee')
                                <a href="{{ route('admin.commandes.show', [$type, $d->id]) }}" class="mt-1 block text-xs font-bold text-marque-bleu-vif hover:underline">Voir dans Commandes</a>
                            @endif
                        </td>
                        <td class="whitespace-nowrap text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($d->created_at)->format('d/m/Y H:i') }}</td>
                        <td class="whitespace-nowrap text-right">
                            <a href="{{ route('admin.devis.show', [$type, $d->id]) }}" class="adm-btn-secondaire adm-btn-sm">
                                {{ $d->statut === 'nouvelle' ? 'Traiter' : 'Voir' }}
                            </a>
                            <a href="{{ route('admin.devis.edit', [$type, $d->id]) }}" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100" title="Modifier">
                                <x-admin::icone nom="crayon" class="inline h-4 w-4" /><span class="sr-only">Modifier</span>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $type === 'sur-mesure' ? 8 : 7 }}">
                            <x-admin::vide titre="Aucune demande" icone="document">
                                {{ $filtres['q'] || $filtres['statut'] ? 'Aucune demande ne correspond à la recherche.' : 'Les demandes envoyées depuis le site entreprises apparaîtront ici.' }}
                            </x-admin::vide>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['page' => $demandes])
</section>
@endsection
