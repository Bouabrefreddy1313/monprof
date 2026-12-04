@extends('admin.layouts.app')

@section('titre', 'Leads du diagnostic')

@section('actions')
    <a href="{{ route('admin.leads.export', request()->query()) }}" class="adm-btn-secondaire"><x-admin::icone nom="export" class="h-4 w-4" /> Exporter (CSV)</a>
@endsection

@section('contenu')
@include('admin.partials.onglets-rubrique')
@php
    $statuts = \App\Http\Controllers\Admin\LeadController::STATUTS;
    $badges = ['nouveau' => 'bg-marque-bleu-clair text-marque-bleu-vif ring-blue-600/20', 'contacte' => 'bg-orange-50 text-orange-700 ring-orange-600/20',
        'en_discussion' => 'bg-violet-50 text-violet-700 ring-violet-600/20', 'converti' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'perdu' => 'bg-slate-100 text-slate-600 ring-slate-500/20'];
@endphp

<div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
    <a href="{{ route('admin.leads.index') }}" class="adm-carte p-4 hover:shadow-md {{ ! request('statut') ? 'ring-2 ring-marque-orange' : '' }}">
        <p class="text-xs font-extrabold uppercase tracking-wide text-slate-500">Tous</p>
        <p class="mt-1 text-2xl font-black text-marque-bleu">{{ $counts['total'] }}</p>
    </a>
    @foreach ($statuts as $cle => $libelle)
        <a href="{{ route('admin.leads.index', ['statut' => $cle]) }}" class="adm-carte p-4 hover:shadow-md {{ request('statut') === $cle ? 'ring-2 ring-marque-orange' : '' }}">
            <p class="text-xs font-extrabold uppercase tracking-wide text-slate-500">{{ $libelle }}</p>
            <p class="mt-1 text-2xl font-black text-marque-bleu">{{ $counts[$cle] ?? 0 }}</p>
        </a>
    @endforeach
</div>

<section class="adm-carte overflow-hidden">
    <form method="GET" class="grid grid-cols-1 gap-3 border-b border-slate-100 p-4 sm:px-6 md:grid-cols-12" role="search">
        <div class="relative md:col-span-4">
            <x-admin::icone nom="loupe" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
            <input type="search" name="search" value="{{ request('search') }}" class="adm-champ pl-10" placeholder="Prénom, téléphone, e-mail, cours…" aria-label="Rechercher">
        </div>
        <select name="statut" class="adm-champ md:col-span-2" aria-label="Statut">
            <option value="">Tous les statuts</option>
            @foreach ($statuts as $cle => $libelle)<option value="{{ $cle }}" @selected(request('statut') === $cle)>{{ $libelle }}</option>@endforeach
        </select>
        <select name="assigned_to" class="adm-champ md:col-span-2" aria-label="Responsable">
            <option value="">Tous les responsables</option>
            @foreach ($admins as $a)<option value="{{ $a->id }}" @selected((string) request('assigned_to') === (string) $a->id)>{{ $a->name }}</option>@endforeach
        </select>
        <select name="parcours" class="adm-champ md:col-span-2" aria-label="Parcours">
            <option value="">Tous les parcours</option>
            @foreach (['scolaire' => 'Scolaire', 'formation' => 'Formation', 'activite_enfant' => 'Activité enfant', 'activite_adulte' => 'Activité adulte', 'indecis' => 'Indécis'] as $cle => $libelle)
                <option value="{{ $cle }}" @selected(request('parcours') === $cle)>{{ $libelle }}</option>
            @endforeach
        </select>
        <button class="adm-btn-primaire md:col-span-2">Filtrer</button>
        <div class="flex items-center gap-2 md:col-span-6">
            <label class="text-xs font-bold text-slate-500" for="date_debut">Du</label><input id="date_debut" type="date" name="date_debut" value="{{ request('date_debut') }}" class="adm-champ">
            <label class="text-xs font-bold text-slate-500" for="date_fin">au</label><input id="date_fin" type="date" name="date_fin" value="{{ request('date_fin') }}" class="adm-champ">
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="adm-table">
            <thead><tr><th>Prospect</th><th>Contact</th><th>Recommandation</th><th>Parcours</th><th>Responsable</th><th>Statut</th><th>Date</th><th></th></tr></thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($leads as $lead)
                    <tr>
                        <td class="font-bold text-slate-800"><a href="{{ route('admin.leads.show', $lead->id) }}" class="hover:text-marque-orange">{{ $lead->prenom ?: 'Sans prénom' }}</a></td>
                        <td class="text-xs">
                            @if ($lead->telephone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $lead->telephone) }}" class="block font-semibold hover:text-marque-orange">{{ $lead->telephone }}</a>@endif
                            @if ($lead->email)<a href="mailto:{{ $lead->email }}" class="block text-slate-500 hover:text-marque-orange">{{ $lead->email }}</a>@endif
                            @if ($lead->moyen_contact_prefere)<span class="text-slate-400">Préfère : {{ $lead->moyen_contact_prefere }}</span>@endif
                        </td>
                        <td class="max-w-xs text-xs">{{ \Illuminate\Support\Str::limit($lead->titre_recommandation ?? $lead->titre_cours_recommande ?? '—', 70) }}</td>
                        <td class="text-xs">{{ $lead->session?->parcours_choisi ?? '—' }}</td>
                        <td class="text-xs">{{ $lead->assignee?->name ?? '—' }}</td>
                        <td><span class="adm-badge {{ $badges[$lead->statut] ?? '' }}">{{ $statuts[$lead->statut] ?? $lead->statut }}</span></td>
                        <td class="whitespace-nowrap text-xs text-slate-500">{{ $lead->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="text-right"><a href="{{ route('admin.leads.show', $lead->id) }}" class="adm-btn-secondaire adm-btn-sm">Ouvrir</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8"><x-admin::vide titre="Aucun lead" icone="cible">Les prospects ayant rempli le diagnostic en ligne apparaissent ici.</x-admin::vide></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['page' => $leads])
</section>
@endsection
