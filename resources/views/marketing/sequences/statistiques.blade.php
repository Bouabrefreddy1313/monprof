@extends('marketing.layouts.app')

@section('titre', 'Statistiques · ' . $sequence->nom)

@php
    $taux = fn ($n, $total) => \App\Services\Marketing\Format::pourcent($n, $total);
    $cartes = [
        ['libelle' => 'Inscrits en cours', 'valeur' => $compteurs['active'] ?? 0, 'icone' => 'eclair', 'classes' => 'bg-bleu-50 text-bleu-600'],
        ['libelle' => 'Séquences terminées', 'valeur' => $compteurs['terminee'] ?? 0, 'icone' => 'coche-cercle', 'classes' => 'bg-emerald-50 text-emerald-600'],
        ['libelle' => 'Arrêtées', 'valeur' => $compteurs['arretee'] ?? 0, 'icone' => 'interdit', 'classes' => 'bg-slate-100 text-slate-500'],
        ['libelle' => 'Taux d\'ouverture', 'valeur' => $taux($totalOuverts, $totalEnvoyes), 'icone' => 'oeil', 'classes' => 'bg-orange-50 text-orange-500'],
        ['libelle' => 'Taux de clic', 'valeur' => $taux($totalCliques, $totalEnvoyes), 'icone' => 'cible', 'classes' => 'bg-violet-50 text-violet-600'],
    ];
@endphp

@section('contenu')
    <a href="{{ route('marketing.sequences.show', $sequence) }}" class="mkt-lien mb-4 inline-flex items-center gap-1.5 text-sm">
        <x-marketing::icone nom="fleche-gauche" class="h-4 w-4" /> Retour à la séquence
    </a>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-5">
        @foreach ($cartes as $carte)
            <div class="mkt-carte p-5">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-medium text-slate-500">{{ $carte['libelle'] }}</p>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $carte['classes'] }}"><x-marketing::icone :nom="$carte['icone']" class="h-5 w-5" /></span>
                </div>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ is_int($carte['valeur']) ? number_format($carte['valeur'], 0, ',', ' ') : $carte['valeur'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Par étape --}}
    <div class="mkt-carte mb-6">
        <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-slate-900">Résultats par e-mail</h3></div>
        @if ($etapes->isEmpty())
            <x-marketing::vide icone="enveloppe" titre="Aucun e-mail dans cette séquence" />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-5 py-3">E-mail</th>
                            <th class="px-3 py-3 text-right">Envoyés</th>
                            <th class="hidden px-3 py-3 text-right sm:table-cell">En attente</th>
                            <th class="px-3 py-3 text-right">Ouverture</th>
                            <th class="px-3 py-3 text-right">Clic</th>
                            <th class="hidden px-5 py-3 text-right md:table-cell">Échecs</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($etapes as $etape)
                            <tr>
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-12 shrink-0 items-center justify-center rounded-lg bg-orange-50 text-xs font-bold text-orange-600">{{ $etape->libelleDelai() }}</span>
                                        <a href="{{ route('marketing.sequences.etapes.edit', [$sequence, $etape]) }}" class="min-w-0 truncate font-medium text-slate-800 hover:text-bleu-600">{{ $etape->objet }}</a>
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-right text-slate-700">{{ $etape->nb_envoyes }}</td>
                                <td class="hidden px-3 py-3 text-right text-slate-500 sm:table-cell">{{ $etape->nb_en_attente }}</td>
                                <td class="px-3 py-3 text-right font-medium text-slate-800">{{ $taux($etape->nb_ouverts, $etape->nb_envoyes) }}</td>
                                <td class="px-3 py-3 text-right font-medium text-slate-800">{{ $taux($etape->nb_cliques, $etape->nb_envoyes) }}</td>
                                <td class="hidden px-5 py-3 text-right md:table-cell">
                                    @if ($etape->nb_echecs)<x-marketing::badge couleur="rouge">{{ $etape->nb_echecs }}</x-marketing::badge>@else<span class="text-slate-400">0</span>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Inscrits --}}
    <div class="mkt-carte">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <h3 class="font-semibold text-slate-900">Inscrits</h3>
            <div class="flex flex-wrap gap-1.5">
                @foreach (['' => 'Tous'] + \App\Models\Marketing\SequenceSubscription::STATUTS as $cle => $libelle)
                    <a href="{{ route('marketing.sequences.statistiques', [$sequence, 'statut' => $cle ?: null]) }}"
                       @class(['rounded-full px-3 py-1 text-xs font-semibold transition',
                               'bg-orange-500 text-white' => ($statut ?? '') === $cle,
                               'bg-slate-100 text-slate-600 hover:bg-slate-200' => ($statut ?? '') !== $cle])>{{ $libelle }}</a>
                @endforeach
            </div>
        </div>
        @if ($inscriptions->isEmpty())
            <x-marketing::vide icone="personnes" titre="Aucun inscrit" texte="Les contacts inscrits à cette séquence apparaîtront ici." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-5 py-3">Contact</th>
                            <th class="px-3 py-3">Statut</th>
                            <th class="px-3 py-3">Progression</th>
                            <th class="hidden px-3 py-3 md:table-cell">Prochain envoi</th>
                            <th class="hidden px-3 py-3 lg:table-cell">Inscrit le</th>
                            <th class="px-5 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($inscriptions as $inscription)
                            <tr>
                                <td class="max-w-[16rem] px-5 py-3">
                                    @if ($inscription->contact)
                                        <a href="{{ route('marketing.contacts.show', $inscription->contact) }}" class="block truncate font-medium text-slate-800 hover:text-bleu-600">{{ $inscription->contact->nomComplet() ?: $inscription->contact->email }}</a>
                                        <span class="block truncate text-xs text-slate-500">{{ $inscription->contact->email }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3"><x-marketing::badge :couleur="$inscription->couleurStatut()">{{ $inscription->libelleStatut() }}</x-marketing::badge></td>
                                <td class="px-3 py-3 text-slate-600">{{ $inscription->etape_actuelle }} / {{ $etapes->count() }}</td>
                                <td class="hidden whitespace-nowrap px-3 py-3 text-slate-500 md:table-cell">
                                    {{ $inscription->statut === 'active' ? ($inscription->prochain_envoi_le?->format('d/m/Y H:i') ?? 'En cours d\'envoi') : '—' }}
                                </td>
                                <td class="hidden whitespace-nowrap px-3 py-3 text-slate-500 lg:table-cell">
                                    {{ $inscription->demarree_le->format('d/m/Y') }}
                                    <span class="block text-xs text-slate-400">{{ \App\Models\Marketing\SequenceSubscription::ORIGINES[$inscription->origine] ?? '' }}</span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    @if ($inscription->statut === 'active')
                                        <form method="POST" action="{{ route('marketing.sequences.inscriptions.arreter', [$sequence, $inscription]) }}"
                                              data-confirmer="Ce contact ne recevra plus les e-mails de cette séquence." data-confirmer-titre="Arrêter la séquence pour ce contact ?" data-confirmer-bouton="Arrêter">
                                            @csrf
                                            <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-500 hover:bg-red-50 hover:text-red-600">Arrêter</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $inscriptions->links('marketing.partials.pagination') }}</div>
        @endif
    </div>
@endsection
