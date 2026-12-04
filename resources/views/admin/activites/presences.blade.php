@extends('admin.layouts.app')

@section('titre', 'Feuille de présence')

@section('contenu')
@include('admin.partials.onglets-rubrique')

<form method="GET" class="adm-carte mb-6 flex flex-wrap items-end gap-3 p-4">
    <div class="min-w-[16rem] flex-1">
        <label for="activite" class="adm-label">Activité</label>
        <select id="activite" name="activite" class="adm-champ" onchange="this.form.submit()">
            <option value="">Choisir une activité…</option>
            @foreach ($activites as $a)
                <option value="{{ $a }}" @selected($activite === $a)>{{ $a }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="date" class="adm-label">Date de la séance</label>
        <input id="date" type="date" name="date" value="{{ $date }}" class="adm-champ" onchange="this.form.submit()">
    </div>
    <button class="adm-btn-secondaire">Afficher la liste</button>
</form>

@if ($activite)
    <form method="POST" action="{{ route('admin.activites.presences.store') }}" class="adm-carte overflow-hidden">
        @csrf
        <input type="hidden" name="activite" value="{{ $activite }}">
        <input type="hidden" name="date" value="{{ $date }}">
        <header class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-base font-black text-marque-bleu">{{ $activite }}</h2>
            <p class="text-xs text-slate-500">Séance du {{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }} · {{ $inscrits->count() }} inscrit{{ $inscrits->count() > 1 ? 's' : '' }}</p>
        </header>
        <div class="overflow-x-auto">
            <table class="adm-table">
                <thead><tr><th class="w-24 text-center">Présent</th><th>Participant</th><th>Parent / téléphone</th><th>Remarque</th><th class="text-right">Suivi</th></tr></thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($inscrits as $i)
                        @php($p = $presences->get($i->id))
                        <tr>
                            <td class="text-center">
                                <input type="checkbox" name="present[{{ $i->id }}]" value="1" aria-label="Présent : {{ $i->nom_enfant }}"
                                       class="h-5 w-5 rounded border-slate-300 text-marque-orange" @checked($p ? $p->present : true)>
                            </td>
                            <td class="font-bold text-slate-800">{{ $i->nom_enfant }} @if ($i->age_enfant)<span class="font-normal text-slate-500">({{ $i->age_enfant }} ans)</span>@endif</td>
                            <td class="text-xs">{{ $i->nom_parent }}<div class="text-slate-500">{{ $i->telephone }}</div></td>
                            <td><input name="remarque[{{ $i->id }}]" value="{{ $p->remarque ?? '' }}" class="adm-champ" placeholder="Facultatif" aria-label="Remarque pour {{ $i->nom_enfant }}"></td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ route('admin.ressources.create', ['progressions', 'inscription_id' => $i->id]) }}" class="adm-btn-secondaire adm-btn-sm">Noter la progression</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-admin::vide titre="Aucun inscrit" icone="personnes">Aucune inscription pour cette activité.</x-admin::vide></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($inscrits->isNotEmpty())
            <div class="flex justify-end border-t border-slate-100 p-4">
                <button class="adm-btn-primaire"><x-admin::icone nom="coche" class="h-4 w-4" /> Enregistrer les présences</button>
            </div>
        @endif
    </form>
@else
    <p class="rounded-2xl bg-marque-bleu-clair px-4 py-3 text-sm text-marque-bleu ring-1 ring-blue-100">Choisissez une activité et la date de la séance pour cocher les présences.</p>
@endif

@if ($dernieres->isNotEmpty())
    <section class="adm-carte mt-6 overflow-hidden">
        <h2 class="border-b border-slate-100 px-5 py-4 text-sm font-extrabold uppercase tracking-wide text-slate-500">Dernières séances enregistrées</h2>
        <ul class="divide-y divide-slate-100 text-sm">
            @foreach ($dernieres as $d)
                <li>
                    <a href="{{ route('admin.activites.presences', ['activite' => $d->activite, 'date' => $d->date_seance]) }}" class="flex justify-between gap-4 px-5 py-3 hover:bg-slate-50">
                        <span><strong>{{ \Illuminate\Support\Carbon::parse($d->date_seance)->format('d/m/Y') }}</strong> · {{ $d->activite }}</span>
                        <span class="text-slate-500">{{ (int) $d->presents }} présent{{ $d->presents > 1 ? 's' : '' }} sur {{ $d->total }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
@endsection
