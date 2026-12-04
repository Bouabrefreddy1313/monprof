@extends('admin.layouts.app')

@section('titre', 'Clients et utilisateurs')

@section('actions')
    <a href="{{ route('admin.clients.create') }}" class="adm-btn-primaire"><x-admin::icone nom="plus" class="h-4 w-4" /> Ajouter un client</a>
@endsection

@section('contenu')
<nav class="mb-6 flex flex-wrap gap-2" aria-label="Type de client">
    @foreach ([null => ['Tous les clients', $compteurs->sum()], 'particuliers' => ['Particuliers', $compteurs['particuliers']], 'entreprises' => ['Entreprises', $compteurs['entreprises']]] as $cle => [$libelle, $nb])
        <a href="{{ route('admin.clients.index', array_filter(['espace' => $cle, 'q' => $q])) }}"
           @class(['inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-bold', 'bg-marque-bleu text-white' => $espace === ($cle ?: null), 'bg-white text-slate-600 ring-1 ring-slate-200 hover:text-marque-bleu' => $espace !== ($cle ?: null)])>
            {{ $libelle }} <span class="text-xs opacity-75">{{ $nb }}</span>
        </a>
    @endforeach
</nav>

<section class="adm-carte overflow-hidden">
    <form method="GET" class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:px-6" role="search">
        @if ($espace)<input type="hidden" name="espace" value="{{ $espace }}">@endif
        <div class="relative flex-1">
            <x-admin::icone nom="loupe" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $q }}" class="adm-champ pl-10" placeholder="Nom ou e-mail du client…" aria-label="Rechercher un client">
        </div>
        <button class="adm-btn-primaire">Rechercher</button>
    </form>
    <div class="overflow-x-auto">
        <table class="adm-table">
            <thead><tr><th>Client</th><th>E-mail</th><th>Type</th><th>Inscrit le</th><th class="text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($clients as $c)
                    <tr>
                        <td class="font-bold text-slate-800"><a href="{{ route('admin.clients.show', [$c['espace'], $c['id']]) }}" class="hover:text-marque-orange">{{ $c['name'] }}</a></td>
                        <td><a href="mailto:{{ $c['email'] }}" class="hover:text-marque-orange">{{ $c['email'] }}</a></td>
                        <td><span class="adm-badge {{ $c['espace'] === 'entreprises' ? 'bg-marque-bleu-clair text-marque-bleu-vif ring-blue-600/20' : 'bg-marque-orange-clair text-marque-orange-fonce ring-orange-600/20' }}">{{ $c['espace'] === 'entreprises' ? 'Entreprise' : 'Particulier' }}</span></td>
                        <td class="whitespace-nowrap text-xs text-slate-500">{{ $c['created_at'] ? \Illuminate\Support\Carbon::parse($c['created_at'])->format('d/m/Y') : '—' }}</td>
                        <td class="whitespace-nowrap text-right">
                            <a href="{{ route('admin.clients.show', [$c['espace'], $c['id']]) }}" class="adm-btn-secondaire adm-btn-sm">Voir la fiche et l'historique</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-admin::vide titre="Aucun client trouvé" icone="personnes" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['page' => $clients])
</section>
@endsection
