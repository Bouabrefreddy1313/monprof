{{--
    Tableau des commandes (format commun de CommandeService).
    Paramètres : $commandes (paginateur), $filtres, $section ('entreprises' | 'particuliers' | null = colonnes communes)
--}}
@php
    $S = \App\Services\Admin\Commandes\Statut::class;
    $section = $section ?? null;
    // Colonnes spécifiques du sous-onglet ouvert (Categorie::COLONNES) : remplacent la colonne générique
    $colonnes = $colonnes ?? [];
    $nbColonnes = 9 + ($colonnes ? count($colonnes) : ($section ? 1 : 0));
    $idsPage = collect($commandes->items())->map(fn ($c) => $c['source'] . ':' . $c['id'])->values();
@endphp
<div x-data="{ choisis: [], tous: false, page: @js($idsPage), tout() { this.tous = false; this.choisis = this.choisis.length === this.page.length ? [] : [...this.page]; } }" x-effect="if (choisis.length < page.length) tous = false">
{{-- Validation en masse : les cases cochées sont envoyées par ce formulaire (attribut form="form-masse") --}}
<form id="form-masse" method="POST" action="{{ route('admin.commandes.masse') }}"
      onsubmit="return !event.submitter || event.submitter.value !== 'supprimer' || confirm('Supprimer définitivement les commandes cochées ? Action irréversible.')">
    @csrf
    <div x-cloak x-show="choisis.length" x-transition
         class="flex flex-wrap items-center gap-3 border-b border-orange-200 bg-marque-orange-clair px-4 py-3 sm:px-6">
        <span class="text-sm font-extrabold text-marque-bleu" x-show="!tous"><span x-text="choisis.length"></span> commande(s) cochée(s)</span>
        @if ($section && $commandes->total() > $commandes->count())
            <span class="text-sm font-extrabold text-marque-bleu" x-cloak x-show="tous">Les {{ $commandes->total() }} commandes du filtre</span>
            <button type="button" x-show="!tous && choisis.length === page.length" @click="tous = true" class="text-xs font-bold text-marque-bleu-vif underline">
                Appliquer aux {{ $commandes->total() }} résultats du filtre
            </button>
            <input type="hidden" name="tous" :value="tous ? 1 : 0">
            <input type="hidden" name="requete" value="{{ http_build_query(request()->except(['page', '_token'])) }}">
        @endif
        <button type="submit" name="action" value="{{ $S::VALIDE }}" class="adm-btn adm-btn-sm bg-emerald-600 text-white hover:bg-emerald-700"><x-admin::icone nom="coche" class="h-4 w-4" /> Valider le paiement</button>
        <button type="submit" name="action" value="{{ $S::ATTENTE }}" class="adm-btn adm-btn-sm bg-orange-500 text-white hover:bg-orange-600"><x-admin::icone nom="horloge" class="h-4 w-4" /> Mettre en attente</button>
        <button type="submit" name="action" value="{{ $S::ANNULE }}" class="adm-btn-secondaire adm-btn-sm text-red-700"><x-admin::icone nom="interdit" class="h-4 w-4" /> Annuler</button>
        @can('commandes.supprimer')
            <button type="submit" name="action" value="supprimer" class="adm-btn adm-btn-sm text-red-600 hover:bg-red-100"><x-admin::icone nom="corbeille" class="h-4 w-4" /> Supprimer</button>
        @endcan
        <button type="button" @click="choisis = []; tous = false" class="ml-auto text-xs font-bold text-slate-500 hover:text-slate-700">Tout décocher</button>
    </div>
</form>
<div class="overflow-x-auto">
    <table class="adm-table">
        <thead>
            <tr>
                <th class="w-10">
                    <input type="checkbox" class="rounded border-slate-300 text-marque-orange focus:ring-marque-orange" aria-label="Tout cocher sur cette page"
                           @click="tout()" :checked="page.length && choisis.length === page.length" :indeterminate="choisis.length > 0 && choisis.length < page.length">
                </th>
                <th><x-admin::tri colonne="numero" :filtres="$filtres">N° commande</x-admin::tri></th>
                <th><x-admin::tri colonne="client" :filtres="$filtres">Client / Entreprise</x-admin::tri></th>
                <th>Contact</th>
                <th><x-admin::tri colonne="service" :filtres="$filtres">Service / Formation</x-admin::tri></th>
                @if ($colonnes)
                    @foreach ($colonnes as $libelleColonne)
                        <th>{{ $libelleColonne }}</th>
                    @endforeach
                @elseif ($section === 'entreprises')
                    <th>Type</th>
                @elseif ($section === 'particuliers')
                    <th>Catégorie</th>
                @endif
                <th class="text-right"><x-admin::tri colonne="montant" :filtres="$filtres">Montant (FCFA)</x-admin::tri></th>
                <th><x-admin::tri colonne="statut" :filtres="$filtres">Statut paiement</x-admin::tri></th>
                <th><x-admin::tri colonne="date" :filtres="$filtres">Date</x-admin::tri></th>
                <th class="text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 bg-white">
            @forelse ($commandes as $c)
                <tr :class="choisis.includes(@js($c['source'] . ':' . $c['id'])) && 'bg-orange-50/60'">
                    <td>
                        <input type="checkbox" name="lignes[]" form="form-masse" value="{{ $c['source'] }}:{{ $c['id'] }}" x-model="choisis"
                               class="rounded border-slate-300 text-marque-orange focus:ring-marque-orange" aria-label="Cocher {{ $c['numero'] }}">
                    </td>
                    <td class="whitespace-nowrap">
                        <a href="{{ route('admin.commandes.show', [$c['source'], $c['id']]) }}" class="font-mono text-xs font-bold text-marque-bleu-vif hover:underline">{{ $c['numero'] }}</a>
                        <div class="mt-0.5 text-xs text-slate-400">{{ $c['source_nom'] }}</div>
                    </td>
                    <td class="min-w-[10rem]">
                        <div class="font-bold text-slate-800">{{ $c['client'] }}</div>
                        @if ($c['entreprise'])
                            <div class="text-xs font-semibold text-marque-bleu-vif">{{ $c['entreprise'] }}</div>
                        @endif
                    </td>
                    <td class="min-w-[11rem] text-xs">
                        @if ($c['email'])
                            <a href="mailto:{{ $c['email'] }}" class="block truncate hover:text-marque-orange">{{ $c['email'] }}</a>
                        @endif
                        @if ($c['telephone'])
                            <a href="tel:{{ preg_replace('/[^\d+]/', '', $c['telephone']) }}" class="block text-slate-500 hover:text-marque-orange">{{ $c['telephone'] }}</a>
                        @endif
                        @if (! $c['email'] && ! $c['telephone'])
                            <span class="text-slate-400">—</span>
                        @endif
                    </td>
                    <td class="min-w-[14rem]">
                        <div class="font-semibold text-slate-800">{{ $c['service'] }}</div>
                        @if ($c['precisions'] && ! $colonnes)
                            <div class="mt-0.5 text-xs text-slate-500">{{ $c['precisions'] }}</div>
                        @endif
                    </td>
                    @if ($colonnes)
                        @foreach (array_keys($colonnes) as $cleColonne)
                            @php($valeurDetail = $c['details'][$cleColonne] ?? null)
                            <td class="text-xs {{ in_array($cleColonne, ['places', 'participants'], true) ? 'text-center font-bold' : 'text-slate-700' }} {{ in_array($cleColonne, ['note', 'programme', 'jours'], true) ? 'min-w-[10rem]' : 'whitespace-nowrap' }}">
                                @if ($valeurDetail === null || $valeurDetail === '')
                                    <span class="text-slate-300">—</span>
                                @elseif (in_array($cleColonne, ['code', 'transaction'], true))
                                    <span class="font-mono font-bold text-marque-bleu-vif">{{ $valeurDetail }}</span>
                                @else
                                    {{ $valeurDetail }}
                                @endif
                            </td>
                        @endforeach
                    @elseif ($section === 'entreprises')
                        <td class="whitespace-nowrap text-xs font-semibold text-slate-600">{{ $c['categorie_libelle'] ?? '—' }}</td>
                    @elseif ($section === 'particuliers')
                        <td class="whitespace-nowrap text-xs font-semibold text-slate-600">{{ $c['categorie_libelle'] ?? '—' }}</td>
                    @endif
                    <td class="whitespace-nowrap text-right font-extrabold text-marque-bleu">{{ number_format((float) $c['montant'], 0, ',', ' ') }}</td>
                    <td>
                        <x-admin::statut :statut="$c['statut']" :brut="$c['statut_brut']" />
                        @php($etatTraitement = \App\Services\Admin\Commandes\Traitement::de($c['source'], (int) $c['id']))
                        @if ($etatTraitement !== 'a_traiter')
                            <span class="adm-badge mt-1 {{ \App\Services\Admin\Commandes\Traitement::BADGES[$etatTraitement] }}">{{ \App\Services\Admin\Commandes\Traitement::ETATS[$etatTraitement] }}</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap text-xs text-slate-500">{{ $c['date']?->format('d/m/Y') ?? '—' }}<div>{{ $c['date']?->format('H:i') }}</div></td>
                    <td class="whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-0.5">
                            <a href="{{ route('admin.commandes.show', [$c['source'], $c['id']]) }}" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-marque-bleu" title="Voir le détail">
                                <x-admin::icone nom="oeil" class="h-4 w-4" /><span class="sr-only">Voir le détail</span>
                            </a>
                            @foreach ([$S::VALIDE => ['coche', 'Valider le paiement', 'text-emerald-600 hover:bg-emerald-50'], $S::ATTENTE => ['horloge', 'Mettre en attente', 'text-orange-600 hover:bg-orange-50'], $S::ANNULE => ['interdit', 'Annuler', 'text-red-600 hover:bg-red-50']] as $valeur => [$icone, $libelle, $couleur])
                                @if ($c['statut'] !== $valeur)
                                    <form method="POST" action="{{ route('admin.commandes.statut', [$c['source'], $c['id']]) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="statut" value="{{ $valeur }}">
                                        <button class="rounded-lg p-2 {{ $couleur }}" title="{{ $libelle }}">
                                            <x-admin::icone :nom="$icone" class="h-4 w-4" /><span class="sr-only">{{ $libelle }}</span>
                                        </button>
                                    </form>
                                @endif
                            @endforeach
                            @can('commandes.modifier')
                            <a href="{{ route('admin.commandes.edit', [$c['source'], $c['id']]) }}" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-marque-bleu" title="Modifier">
                                <x-admin::icone nom="crayon" class="h-4 w-4" /><span class="sr-only">Modifier</span>
                            </a>
                            @endcan
                            @can('commandes.supprimer')
                                <form method="POST" action="{{ route('admin.commandes.destroy', [$c['source'], $c['id']]) }}"
                                      onsubmit="return confirm('Supprimer définitivement la commande {{ $c['numero'] }} ? Cette action est irréversible.')">
                                    @csrf @method('DELETE')
                                    <button class="rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-red-600" title="Supprimer">
                                        <x-admin::icone nom="corbeille" class="h-4 w-4" /><span class="sr-only">Supprimer</span>
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $nbColonnes }}">
                        <x-admin::vide titre="Aucune commande ne correspond">
                            @if (array_filter(\Illuminate\Support\Arr::only($filtres, ['q', 'statut', 'du', 'au'])))
                                Essayez d'élargir la recherche ou de retirer un filtre.
                            @elseif (! empty($filtres['categorie']))
                                Aucune commande de ce type pour l'instant.
                            @else
                                Les nouvelles commandes apparaîtront ici automatiquement.
                            @endif
                        </x-admin::vide>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@include('admin.partials.pagination', ['page' => $commandes])
</div>
