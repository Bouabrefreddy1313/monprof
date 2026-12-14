@extends('admin.layouts.app')

@php($S = \App\Services\Admin\Leads\LeadService::class)
@section('titre', 'Nouveaux leads – À relancer')

@section('actions')
    @if ($filtres['canal'] === 'email' && $equipe->estAdmin())
        <a href="{{ route('admin.newsletter.campagne') }}" class="adm-btn-secondaire"><x-admin::icone nom="document" class="h-4 w-4" /> Envoyer une campagne à la newsletter</a>
    @endif
    <a href="{{ route('admin.prospects.export', request()->query()) }}" class="adm-btn-secondaire"><x-admin::icone nom="export" class="h-4 w-4" /> Exporter ces leads (CSV)</a>
@endsection

@section('contenu')
{{-- Leads SMS / Leads e-mail --}}
<nav class="mb-6 flex flex-wrap gap-3" aria-label="Type de leads">
    @foreach ($S::CANAUX as $canal => $libelle)
        <a href="{{ route('admin.prospects.index', ['canal' => $canal]) }}" @if ($filtres['canal'] === $canal) aria-current="page" @endif
           @class(['inline-flex items-center gap-2 rounded-2xl px-5 py-3 text-sm font-extrabold transition',
                   'bg-marque-bleu text-white shadow' => $filtres['canal'] === $canal,
                   'bg-white text-slate-600 ring-1 ring-slate-200 hover:text-marque-bleu' => $filtres['canal'] !== $canal])>
            <x-admin::icone :nom="$canal === 'sms' ? 'bulle' : 'document'" class="h-5 w-5" /> {{ $libelle }}
            @if ($aRelancer[$canal])
                <span class="rounded-full bg-marque-orange px-2 py-0.5 text-xs font-black text-white" title="À relancer">{{ $aRelancer[$canal] }} à relancer</span>
            @endif
        </a>
    @endforeach
</nav>

<p class="mb-4 text-sm text-slate-500">
    @if ($filtres['canal'] === 'sms')
        Prospects à contacter par téléphone, SMS ou WhatsApp : diagnostic en ligne, demandes de rappel, demandes de prestation.
    @else
        Prospects à contacter par e-mail : diagnostic en ligne, demandes de prestation sans téléphone, abonnés à la newsletter.
    @endif
</p>

{{-- Statuts de relance --}}
<div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-5">
    @foreach ($S::STATUTS as $cle => $libelle)
        <a href="{{ request()->fullUrlWithQuery(['statut' => $filtres['statut'] === $cle ? 'actifs' : $cle, 'page' => null]) }}"
           @class(['adm-carte p-4 transition hover:shadow-md', 'ring-2 ring-marque-orange' => $filtres['statut'] === $cle])>
            <p class="text-xs font-extrabold uppercase tracking-wide text-slate-500">{{ $libelle }}</p>
            <p class="mt-1 text-2xl font-black text-marque-bleu">{{ $parStatut[$cle] ?? 0 }}</p>
        </a>
    @endforeach
</div>

<section class="adm-carte overflow-hidden">
    <form method="GET" class="grid grid-cols-1 gap-3 border-b border-slate-100 p-4 sm:px-6 md:grid-cols-12" role="search">
        <input type="hidden" name="canal" value="{{ $filtres['canal'] }}">
        <div class="relative md:col-span-4">
            <x-admin::icone nom="loupe" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $filtres['q'] }}" class="adm-champ pl-10" placeholder="Nom, téléphone, e-mail, intérêt, référence…" aria-label="Rechercher un lead">
        </div>
        <select name="statut" class="adm-champ md:col-span-2" aria-label="Statut de relance">
            <option value="actifs" @selected($filtres['statut'] === 'actifs')>Leads en cours</option>
            @foreach ($S::STATUTS as $cle => $libelle)<option value="{{ $cle }}" @selected($filtres['statut'] === $cle)>{{ $libelle }}</option>@endforeach
            <option value="tous" @selected($filtres['statut'] === 'tous')>Tous les leads</option>
        </select>
        <select name="source" class="adm-champ md:col-span-2" aria-label="Origine">
            <option value="">Toutes les origines</option>
            @foreach ($S::SOURCES as $cle => $libelle)<option value="{{ $cle }}" @selected($filtres['source'] === $cle)>{{ $libelle }}</option>@endforeach
        </select>
        <div class="flex items-center gap-2 md:col-span-3">
            <label class="text-xs font-bold text-slate-500" for="du">Du</label><input id="du" type="date" name="du" value="{{ $filtres['du'] }}" class="adm-champ">
            <label class="text-xs font-bold text-slate-500" for="au">au</label><input id="au" type="date" name="au" value="{{ $filtres['au'] }}" class="adm-champ">
        </div>
        <button class="adm-btn-primaire md:col-span-1">Filtrer</button>
    </form>

    <p class="px-4 py-2 text-xs text-slate-500 sm:px-6"><strong class="text-marque-bleu">{{ $total }}</strong> lead(s) — les leads jamais relancés sont affichés en premier.</p>

    <div class="overflow-x-auto">
        <table class="adm-table">
            <thead><tr><th>Référence</th><th>Prospect</th><th>Contact</th><th>Origine et intérêt</th><th>Reçu le</th><th>Relances</th><th>Statut</th><th class="text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($leads as $l)
                    <tr>
                        <td class="whitespace-nowrap font-mono text-xs font-bold"><a href="{{ route('admin.prospects.show', [$l['source'], $l['id']]) }}" class="text-marque-bleu-vif hover:underline">{{ $l['numero'] }}</a></td>
                        <td class="min-w-[9rem]">
                            <a href="{{ route('admin.prospects.show', [$l['source'], $l['id']]) }}" class="font-bold text-slate-800 hover:text-marque-orange">{{ $l['nom'] }}</a>
                            @if ($l['client_id'])<div><span class="adm-badge bg-emerald-50 text-emerald-700 ring-emerald-600/20">A un compte client</span></div>@endif
                        </td>
                        <td class="text-xs">
                            @if ($l['telephone'])<a href="tel:{{ preg_replace('/[^\d+]/', '', $l['telephone']) }}" class="block font-semibold hover:text-marque-orange">{{ $l['telephone'] }}</a>@endif
                            @if ($l['email'])<a href="mailto:{{ $l['email'] }}" class="block text-slate-500 hover:text-marque-orange">{{ $l['email'] }}</a>@endif
                            @if ($l['preference'])<span class="text-slate-400">{{ $l['preference'] }}</span>@endif
                        </td>
                        <td class="min-w-[12rem] text-xs">
                            <div class="font-semibold text-slate-700">{{ $l['origine'] }}</div>
                            @if ($l['interet'])<div class="text-slate-500">{{ \Illuminate\Support\Str::limit($l['interet'], 70) }}</div>@endif
                        </td>
                        <td class="whitespace-nowrap text-xs text-slate-500">{{ $l['date']?->format('d/m/Y') ?? '—' }}</td>
                        <td class="whitespace-nowrap text-xs">
                            @if ($l['nb_relances'])
                                <strong>{{ $l['nb_relances'] }}</strong> fois<div class="text-slate-400">dernière le {{ $l['derniere_relance']?->format('d/m/Y') }}</div>
                            @else
                                <span class="font-bold text-marque-orange">Jamais relancé</span>
                            @endif
                        </td>
                        <td><span class="adm-badge {{ $S::BADGES[$l['statut']] ?? '' }}">{{ $S::STATUTS[$l['statut']] ?? $l['statut'] }}</span></td>
                        <td class="whitespace-nowrap text-right">
                            <a href="{{ route('admin.prospects.show', [$l['source'], $l['id']]) }}#relancer" class="adm-btn-primaire adm-btn-sm">Relancer</a>
                            <a href="{{ route('admin.prospects.show', [$l['source'], $l['id']]) }}" class="adm-btn-secondaire adm-btn-sm">Voir la fiche</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8"><x-admin::vide titre="Aucun lead dans cette vue" icone="cible">Changez le statut ou l'origine pour voir d'autres leads.</x-admin::vide></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['page' => $leads])
</section>
@endsection
