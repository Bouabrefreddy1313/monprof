@extends('marketing.layouts.app')

@section('titre', 'Campagnes')
@section('sous-titre', 'E-mails envoyés à un groupe de contacts, un par un, en respectant vos limites d\'envoi.')

@section('actions')
    <x-marketing::bouton variante="secondaire" icone="calendrier" :href="route('marketing.calendrier')">Calendrier</x-marketing::bouton>
    <x-marketing::bouton icone="plus" :href="route('marketing.campagnes.create')">Nouvelle campagne</x-marketing::bouton>
@endsection

@section('contenu')
    <div class="mkt-carte">
        <form method="GET" class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <x-marketing::icone nom="loupe" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher par nom ou objet…" class="mkt-input pl-11" aria-label="Rechercher">
            </div>
            <select name="statut" class="mkt-input sm:w-48" aria-label="Filtrer par statut" onchange="this.form.submit()">
                <option value="">Tous les statuts</option>
                @foreach (\App\Models\Marketing\Campagne::STATUTS as $cle => $libelle)
                    <option value="{{ $cle }}" @selected($statut === $cle)>{{ $libelle }}</option>
                @endforeach
            </select>
            <button type="submit" class="mkt-btn-secondaire">Filtrer</button>
        </form>

        @if ($campagnes->isEmpty())
            @if (request()->hasAny(['q', 'statut']))
                <x-marketing::vide icone="loupe" titre="Aucune campagne ne correspond" texte="Essayez une autre recherche.">
                    <x-marketing::bouton variante="secondaire" :href="route('marketing.campagnes.index')">Effacer les filtres</x-marketing::bouton>
                </x-marketing::vide>
            @else
                <x-marketing::vide icone="avion" titre="Aucune campagne pour le moment" texte="Créez votre première campagne : objet, contenu, ciblage, aperçu puis envoi.">
                    <x-marketing::bouton icone="plus" :href="route('marketing.campagnes.create')">Créer une campagne</x-marketing::bouton>
                </x-marketing::vide>
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-5 py-3">Campagne</th>
                            <th class="px-3 py-3">Statut</th>
                            <th class="hidden px-3 py-3 md:table-cell">Date</th>
                            <th class="hidden px-3 py-3 text-right sm:table-cell">Destinataires</th>
                            <th class="hidden px-3 py-3 text-right lg:table-cell">Ouverture</th>
                            <th class="hidden px-3 py-3 text-right lg:table-cell">Clic</th>
                            <th class="px-5 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($campagnes as $campagne)
                            @php
                                $lien = $campagne->statut === 'brouillon' ? route('marketing.campagnes.parametres', $campagne) : route('marketing.campagnes.show', $campagne);
                                $tauxOuverture = \App\Services\Marketing\Format::pourcent($campagne->nb_ouverts, $campagne->nb_envoyes);
                                $tauxClic = \App\Services\Marketing\Format::pourcent($campagne->nb_cliques, $campagne->nb_envoyes);
                                $F = \App\Services\Marketing\Fuseau::class;
                                $date = match (true) {
                                    $campagne->statut === 'programmee' => 'Prévue le ' . $F::local($campagne->programmee_le)?->format('d/m/Y H:i') . ' (' . $F::compteARebours($campagne->programmee_le) . ')'
                                        . ($campagne->estRecurrente() ? ' · répétée' : ''),
                                    $campagne->estEnRetard() => 'En retard : prévue le ' . $F::local($campagne->programmee_le)?->format('d/m/Y H:i'),
                                    $campagne->statut === 'brouillon' => 'Modifiée le ' . $campagne->updated_at->format('d/m/Y'),
                                    default => 'Envoyée le ' . $F::local($campagne->envoyee_le)?->format('d/m/Y H:i'),
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3">
                                    <a href="{{ $lien }}" class="block min-w-0">
                                        <span class="block truncate font-semibold text-slate-800 hover:text-bleu-600">{{ $campagne->nom }}</span>
                                        <span class="block max-w-xs truncate text-slate-500">{{ $campagne->objet ?: '—' }}</span>
                                    </a>
                                </td>
                                <td class="px-3 py-3"><x-marketing::badge :couleur="$campagne->couleurStatut()">{{ $campagne->libelleStatut() }}</x-marketing::badge></td>
                                <td class="hidden whitespace-nowrap px-3 py-3 text-slate-500 md:table-cell">{{ $date }}</td>
                                <td class="hidden px-3 py-3 text-right text-slate-700 sm:table-cell">
                                    @if ($campagne->estLancee())
                                        {{ number_format($campagne->nb_envoyes, 0, ',', ' ') }} <span class="text-slate-400">/ {{ number_format($campagne->total_destinataires, 0, ',', ' ') }}</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="hidden px-3 py-3 text-right font-medium text-slate-700 lg:table-cell">{{ $tauxOuverture }}</td>
                                <td class="hidden px-3 py-3 text-right font-medium text-slate-700 lg:table-cell">{{ $tauxClic }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ $lien }}" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-bleu-600" title="{{ $campagne->statut === 'brouillon' ? 'Modifier' : 'Voir les résultats' }}">
                                            <x-marketing::icone :nom="$campagne->statut === 'brouillon' ? 'crayon' : 'graphique'" class="h-4 w-4" />
                                        </a>
                                        <form method="POST" action="{{ route('marketing.campagnes.dupliquer', $campagne) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-bleu-600" title="Dupliquer">
                                                <x-marketing::icone nom="copier" class="h-4 w-4" />
                                            </button>
                                        </form>
                                        @if ($campagne->statut === 'brouillon')
                                            <form method="POST" action="{{ route('marketing.campagnes.destroy', $campagne) }}"
                                                  data-confirmer="Le brouillon « {{ $campagne->nom }} » sera définitivement supprimé." data-confirmer-titre="Supprimer la campagne ?" data-confirmer-bouton="Supprimer">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-red-600" title="Supprimer">
                                                    <x-marketing::icone nom="corbeille" class="h-4 w-4" />
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $campagnes->links('marketing.partials.pagination') }}</div>
        @endif
    </div>
@endsection
