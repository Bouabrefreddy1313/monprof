@extends('admin.layouts.app')

@section('titre', 'Bons')

@section('actions')
    @if ($onglet === 'disponibles' && $equipe->peut('bons.gerer'))
        <a href="{{ route('admin.bons.create', 'entreprises') }}" class="adm-btn-primaire"><x-admin::icone nom="plus" class="h-4 w-4" /> Ajouter un bon de formation entreprise</a>
        <a href="{{ route('admin.bons.create', 'cadeaux') }}" class="adm-btn-primaire"><x-admin::icone nom="plus" class="h-4 w-4" /> Ajouter un bon cadeau particulier</a>
    @elseif ($onglet === 'utilises')
        <a href="{{ route('admin.bons.verifier') }}" class="adm-btn-secondaire">Vérifier un code et le lier à une formation</a>
        <a href="{{ route('admin.bons.utilisations.create') }}" class="adm-btn-primaire"><x-admin::icone nom="plus" class="h-4 w-4" /> Enregistrer l'utilisation d'un bon entreprise</a>
    @endif
@endsection

@section('contenu')
@php($types = \App\Http\Controllers\Admin\BonController::TYPES_LIBELLES)
<section class="adm-carte overflow-hidden">
    @include('admin.bons._onglets', ['actif' => $onglet])

    <form method="GET" class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:px-6" role="search">
        <input type="hidden" name="onglet" value="{{ $onglet }}">
        <div class="relative flex-1">
            <x-admin::icone nom="loupe" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $q }}" class="adm-champ pl-10" aria-label="Rechercher un bon" placeholder="Titre, code, client, formation…">
        </div>
        <select name="type" class="adm-champ sm:w-64" aria-label="Type de bon" onchange="this.form.submit()">
            <option value="">Tous les bons</option>
            @foreach ($types as $v => $l)<option value="{{ $v }}" @selected($type === $v)>{{ $l }}</option>@endforeach
        </select>
        <button class="adm-btn-primaire">Rechercher</button>
    </form>

    @if ($onglet === 'achetes')
        <p class="border-b border-slate-100 bg-slate-50 px-6 py-3 text-xs text-slate-500">Le paiement de chaque achat se suit et se valide dans <a href="{{ route('admin.commandes.index', ['section' => 'autres', 'categorie' => 'bons']) }}" class="font-bold text-marque-bleu-vif hover:underline">Commandes – À traiter</a>.</p>
    @endif

    <div class="overflow-x-auto">
        <table class="adm-table">
            <thead>
                <tr>
                    @switch($onglet)
                        @case('disponibles')<th>Image</th><th>Bon</th><th>Type</th><th>Code</th><th class="text-right">Montant affiché (FCFA)</th><th>Visible sur le site</th><th class="text-right">Actions</th>@break
                        @case('achetes')<th>Bon acheté</th><th>Type</th><th>Code</th><th>Acheteur</th><th>Acheté le</th><th>Utilisé</th><th class="text-right">Actions</th>@break
                        @case('utilises')<th>Bon</th><th>Type</th><th>Code</th><th>Client</th><th>Formation suivie</th><th>Utilisé le</th><th class="text-right">Actions</th>@break
                    @endswitch
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($lignes as $l)
                    <tr>
                        @switch($onglet)
                            @case('disponibles')
                                <td>
                                    @if ($l['image'])
                                        <img src="{{ asset('storage/' . $l['image']) }}" alt="" class="h-10 w-14 rounded-lg object-cover ring-1 ring-slate-200">
                                    @else
                                        <span class="flex h-10 w-14 items-center justify-center rounded-lg bg-slate-100 text-slate-300"><x-admin::icone nom="ticket" class="h-4 w-4" /></span>
                                    @endif
                                </td>
                                <td><div class="font-bold text-slate-800">{{ $l['titre'] }}</div><div class="max-w-md text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($l['description'], 90) }}</div></td>
                                <td class="text-xs">{{ $types[$l['type']] }}</td>
                                <td class="font-mono text-xs font-bold text-marque-bleu-vif">{{ $l['code'] }}</td>
                                <td class="text-right font-extrabold">{{ number_format((float) $l['montant'], 0, ',', ' ') }}</td>
                                <td><span class="adm-badge {{ $l['visible'] ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-100 text-slate-500 ring-slate-500/20' }}">{{ $l['visible'] ? 'Visible' : 'Masqué' }}</span></td>
                                <td class="whitespace-nowrap text-right">@include('admin.bons._actions', ['type' => $l['type'], 'id' => $l['id'], 'nom' => $l['titre']])</td>
                                @break
                            @case('achetes')
                                <td class="font-bold text-slate-800">{{ $l['titre'] }}</td>
                                <td class="text-xs">{{ $types[$l['type']] }}</td>
                                <td class="font-mono text-xs font-bold text-marque-bleu-vif">{{ $l['code'] ?: '—' }}</td>
                                <td class="text-xs">{{ $l['acheteur'] }}<div class="text-slate-500">{{ $l['telephone'] }}</div></td>
                                <td class="whitespace-nowrap text-xs text-slate-500">{{ $l['date']?->format('d/m/Y') }}</td>
                                <td><span class="adm-badge {{ $l['utilise'] ? 'bg-slate-100 text-slate-600 ring-slate-500/20' : 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' }}">{{ $l['utilise'] ? 'Déjà utilisé' : 'Pas encore utilisé' }}</span></td>
                                <td class="whitespace-nowrap text-right">
                                    <a href="{{ route('admin.commandes.show', [$l['commande'], $l['id']]) }}" class="adm-btn-secondaire adm-btn-sm">Voir le paiement dans Commandes</a>
                                    @if (! $l['utilise'] && $l['type'] === 'cadeaux' && $l['code'])
                                        <a href="{{ route('admin.bons.verifier', ['code' => $l['code']]) }}" class="adm-btn-secondaire adm-btn-sm">Marquer comme utilisé</a>
                                    @endif
                                </td>
                                @break
                            @case('utilises')
                                <td class="font-bold text-slate-800">{{ $l['titre'] }}</td>
                                <td class="text-xs">{{ $types[$l['type']] }}</td>
                                <td class="font-mono text-xs font-bold text-marque-bleu-vif">{{ $l['code'] ?: '—' }}</td>
                                <td class="text-xs">{{ $l['client'] }}</td>
                                <td class="text-xs">{{ $l['formation'] ?: '—' }}@if ($l['notes'])<div class="text-slate-400">{{ \Illuminate\Support\Str::limit($l['notes'], 60) }}</div>@endif</td>
                                <td class="whitespace-nowrap text-xs text-slate-500">{{ $l['date']?->format('d/m/Y') ?? '—' }}</td>
                                <td class="whitespace-nowrap text-right">
                                    @if ($l['utilisation'] && $equipe->estAdmin())
                                        <form method="POST" action="{{ route('admin.bons.utilisations.destroy', $l['utilisation']) }}" class="inline"
                                              onsubmit="return confirm('Annuler cette utilisation ? Le bon pourra de nouveau être utilisé.')">
                                            @csrf @method('DELETE')
                                            <button class="adm-btn-secondaire adm-btn-sm text-red-700">Annuler cette utilisation</button>
                                        </form>
                                    @endif
                                </td>
                                @break
                        @endswitch
                    </tr>
                @empty
                    <tr><td colspan="7"><x-admin::vide titre="Aucun bon dans cette vue" icone="ticket" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['page' => $lignes])
</section>
@endsection
