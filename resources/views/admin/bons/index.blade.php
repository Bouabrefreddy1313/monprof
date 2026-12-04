@extends('admin.layouts.app')

@section('titre', 'Bons de formation')

@section('actions')
    @if ($onglet === 'entreprises')
        <a href="{{ route('admin.bons.create', 'entreprises') }}" class="adm-btn-primaire"><x-admin::icone nom="plus" class="h-4 w-4" /> Ajouter un bon entreprise</a>
    @elseif ($onglet === 'cadeaux')
        <a href="{{ route('admin.bons.create', 'cadeaux') }}" class="adm-btn-primaire"><x-admin::icone nom="plus" class="h-4 w-4" /> Ajouter un bon cadeau</a>
    @elseif ($onglet === 'utilisations')
        <a href="{{ route('admin.bons.utilisations.create') }}" class="adm-btn-primaire"><x-admin::icone nom="plus" class="h-4 w-4" /> Enregistrer une utilisation</a>
    @endif
@endsection

@section('contenu')
@php($fcfa = fn ($m) => number_format((float) $m, 0, ',', ' '))

<section class="adm-carte overflow-hidden">
    @include('admin.bons._onglets', ['actif' => $onglet])

    <form method="GET" class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:px-6" role="search">
        <input type="hidden" name="onglet" value="{{ $onglet }}">
        <div class="relative flex-1">
            <x-admin::icone nom="loupe" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $q }}" class="adm-champ pl-10" aria-label="Rechercher"
                   placeholder="{{ $onglet === 'utilisations' ? 'Client, formation, code du bon…' : ($onglet === 'commandes' ? 'Client, e-mail, téléphone, n° de commande, code…' : 'Titre, code, e-mail…') }}">
        </div>
        @if ($onglet === 'commandes')
            <select name="statut" class="adm-champ sm:w-48" aria-label="Statut de paiement">
                <option value="">Tous les statuts</option>
                @foreach (\App\Services\Admin\Commandes\Statut::TOUS as $s)
                    <option value="{{ $s }}" @selected(($filtres['statut'] ?? null) === $s)>{{ \App\Services\Admin\Commandes\Statut::libelle($s) }}</option>
                @endforeach
            </select>
        @endif
        <button class="adm-btn-primaire">Rechercher</button>
    </form>

    @switch($onglet)
        {{-- ===== Bons entreprises ===== --}}
        @case('entreprises')
            <div class="overflow-x-auto">
                <table class="adm-table">
                    <thead><tr><th>Code</th><th>Titre</th><th>Description</th><th class="text-right">Montant (FCFA)</th><th>Statut</th><th>Créé le</th><th class="text-right">Actions</th></tr></thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($bons as $b)
                            <tr>
                                <td class="whitespace-nowrap font-mono text-xs font-bold text-marque-bleu-vif">{{ $b->code_unique }}</td>
                                <td class="font-bold text-slate-800">{{ $b->titre }}</td>
                                <td class="max-w-md text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($b->description, 120) }}</td>
                                <td class="whitespace-nowrap text-right font-extrabold">{{ $fcfa($b->montant) }}</td>
                                <td><span class="adm-badge {{ $b->statut === 'actif' ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-100 text-slate-600 ring-slate-500/20' }}">{{ ucfirst($b->statut) }}</span></td>
                                <td class="whitespace-nowrap text-xs text-slate-500">{{ $b->created_at?->format('d/m/Y') }}</td>
                                <td class="whitespace-nowrap text-right">@include('admin.bons._actions', ['type' => 'entreprises', 'id' => $b->id, 'nom' => $b->titre])</td>
                            </tr>
                        @empty
                            <tr><td colspan="7"><x-admin::vide titre="Aucun bon entreprise" icone="ticket">Créez un bon avec le bouton « Ajouter un bon entreprise ».</x-admin::vide></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @include('admin.partials.pagination', ['page' => $bons])
            @break

        {{-- ===== Bons cadeaux particuliers ===== --}}
        @case('cadeaux')
            @php($statutsCadeau = ['active' => ['Actif', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'], 'used' => ['Utilisé', 'bg-slate-100 text-slate-600 ring-slate-500/20'], 'pending_payment' => ['Paiement en attente', 'bg-orange-50 text-orange-700 ring-orange-600/20']])
            <div class="overflow-x-auto">
                <table class="adm-table">
                    <thead><tr><th>Code</th><th>Titre</th><th class="text-right">Montant (FCFA)</th><th>Acheteur / Bénéficiaire</th><th>Statut</th><th>Expire le</th><th class="text-right">Actions</th></tr></thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($bons as $b)
                            <tr>
                                <td class="whitespace-nowrap font-mono text-xs font-bold text-marque-bleu-vif">{{ $b->code }}</td>
                                <td>
                                    <div class="font-bold text-slate-800">{{ $b->title }}</div>
                                    @if ($b->description)<div class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($b->description, 80) }}</div>@endif
                                </td>
                                <td class="whitespace-nowrap text-right font-extrabold">{{ $fcfa($b->amount) }}</td>
                                <td class="text-xs">
                                    @if ($b->purchaser_email)<div>Acheteur : {{ $b->purchaser_email }}</div>@endif
                                    @if ($b->beneficiary_email)<div class="text-slate-500">Bénéficiaire : {{ $b->beneficiary_email }}</div>@endif
                                    @if (! $b->purchaser_email && ! $b->beneficiary_email)<span class="text-slate-400">—</span>@endif
                                </td>
                                <td><span class="adm-badge {{ $statutsCadeau[$b->status][1] ?? 'bg-slate-100 text-slate-600 ring-slate-500/20' }}">{{ $statutsCadeau[$b->status][0] ?? $b->status }}</span></td>
                                <td class="whitespace-nowrap text-xs text-slate-500">{{ $b->expires_at ? \Illuminate\Support\Carbon::parse($b->expires_at)->format('d/m/Y') : '—' }}</td>
                                <td class="whitespace-nowrap text-right">@include('admin.bons._actions', ['type' => 'cadeaux', 'id' => $b->id, 'nom' => $b->title])</td>
                            </tr>
                        @empty
                            <tr><td colspan="7"><x-admin::vide titre="Aucun bon cadeau" icone="ticket">Créez un bon avec le bouton « Ajouter un bon cadeau ».</x-admin::vide></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @include('admin.partials.pagination', ['page' => $bons])
            @break

        {{-- ===== Commandes de bons (entreprises + particuliers) ===== --}}
        @case('commandes')
            <p class="border-b border-slate-100 bg-slate-50 px-6 py-3 text-xs text-slate-500">
                Achats de bons des deux espaces. Ces commandes figurent aussi dans la page <a href="{{ route('admin.commandes.index') }}" class="font-bold text-marque-bleu-vif hover:underline">Commandes</a>.
            </p>
            @include('admin.commandes._tableau', ['commandes' => $commandes, 'filtres' => $filtres, 'section' => null])
            @break

        {{-- ===== Utilisations des bons entreprises ===== --}}
        @case('utilisations')
            <div class="overflow-x-auto">
                <table class="adm-table">
                    <thead><tr><th>Bon</th><th>Client</th><th>Formation</th><th class="text-right">Montant du bon</th><th>Date</th><th class="text-right">Actions</th></tr></thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($utilisations as $u)
                            <tr>
                                <td>
                                    <div class="font-mono text-xs font-bold text-marque-bleu-vif">{{ $u->bon?->code_unique ?? 'Bon supprimé' }}</div>
                                    <div class="text-xs text-slate-500">{{ $u->bon?->titre }}</div>
                                </td>
                                <td class="font-bold text-slate-800">{{ $u->nom_client }}</td>
                                <td>{{ $u->formation }}</td>
                                <td class="whitespace-nowrap text-right font-extrabold">{{ $u->bon ? $fcfa($u->bon->montant) : '—' }}</td>
                                <td class="whitespace-nowrap text-xs text-slate-500">{{ $u->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="whitespace-nowrap text-right">
                                    @if ($equipe->estAdmin())
                                        <form method="POST" action="{{ route('admin.bons.utilisations.destroy', $u->id) }}" class="inline"
                                              onsubmit="return confirm('Supprimer cette utilisation ? Le bon pourra de nouveau être utilisé.')">
                                            @csrf @method('DELETE')
                                            <button class="rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-red-600" title="Supprimer"><x-admin::icone nom="corbeille" class="h-4 w-4" /><span class="sr-only">Supprimer</span></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-admin::vide titre="Aucune utilisation enregistrée" icone="ticket">Quand un client utilise un bon entreprise, enregistrez-le avec « Enregistrer une utilisation ».</x-admin::vide></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @include('admin.partials.pagination', ['page' => $utilisations])
            @break
    @endswitch
</section>
@endsection
