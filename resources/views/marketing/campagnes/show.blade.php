@extends('marketing.layouts.app')

@section('titre', $campagne->nom)

@if ($campagne->statut === 'en_cours')
    @push('styles')
        <meta http-equiv="refresh" content="60">
    @endpush
@endif

@php
    $progression = $stats['destinataires'] ? round(($stats['destinataires'] - $stats['en_attente']) / $stats['destinataires'] * 100) : 0;
    $cartes = [
        ['libelle' => 'Envoyés', 'valeur' => $stats['envoyes'], 'detail' => 'sur ' . $stats['destinataires'] . ' destinataires', 'icone' => 'avion', 'classes' => 'bg-orange-50 text-orange-500'],
        ['libelle' => 'Taux d\'ouverture', 'valeur' => $stats['taux_ouverture'], 'detail' => $stats['ouverts'] . ' ouverture(s)', 'icone' => 'oeil', 'classes' => 'bg-bleu-50 text-bleu-600'],
        ['libelle' => 'Taux de clic', 'valeur' => $stats['taux_clic'], 'detail' => $stats['cliques'] . ' clic(s)', 'icone' => 'cible', 'classes' => 'bg-emerald-50 text-emerald-600'],
        ['libelle' => 'Échecs', 'valeur' => $stats['echecs'], 'detail' => $stats['annules'] . ' annulé(s) (désabonnés)', 'icone' => 'alerte', 'classes' => 'bg-red-50 text-red-600'],
        ['libelle' => 'Désinscriptions', 'valeur' => $stats['desinscriptions'], 'detail' => 'après cette campagne', 'icone' => 'interdit', 'classes' => 'bg-slate-100 text-slate-500'],
    ];
    $filtres = ['' => 'Tous', 'envoye' => 'Envoyés', 'ouverts' => 'Ouverts', 'cliques' => 'Cliqués', 'en_attente' => 'En attente', 'echec' => 'Échecs', 'annule' => 'Annulés'];
@endphp

@section('contenu')
    <a href="{{ route('marketing.campagnes.index') }}" class="mkt-lien mb-4 inline-flex items-center gap-1.5 text-sm">
        <x-marketing::icone nom="fleche-gauche" class="h-4 w-4" /> Toutes les campagnes
    </a>

    @php($F = \App\Services\Marketing\Fuseau::class)

    {{-- Campagne programmée qui n'est pas partie (cron arrêté plus de 24 h) --}}
    @if ($campagne->estEnRetard())
        <div class="mb-6 flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between" role="alert">
            <p class="flex items-start gap-2 font-medium"><x-marketing::icone nom="alerte" class="mt-0.5 h-5 w-5 shrink-0 text-amber-500" />
                Cette campagne aurait dû partir le {{ $F::long($campagne->programmee_le) }}. Elle n'a pas été envoyée automatiquement (plus de 24 h de retard) — l'envoyer maintenant ?</p>
            <div class="flex shrink-0 gap-2">
                <form method="POST" action="{{ route('marketing.campagnes.envoyer-maintenant', $campagne) }}"
                      data-confirmer="La campagne part maintenant, avec le ciblage recalculé à l'instant." data-confirmer-titre="Envoyer maintenant ?" data-confirmer-bouton="Envoyer maintenant" data-confirmer-variante="primaire">
                    @csrf
                    <x-marketing::bouton icone="avion" class="px-3 py-1.5">Envoyer maintenant</x-marketing::bouton>
                </form>
                <x-marketing::bouton variante="secondaire" icone="horloge" class="px-3 py-1.5" :href="route('marketing.calendrier')">Reprogrammer</x-marketing::bouton>
            </div>
        </div>
    @endif

    {{-- En-tête --}}
    <div class="mkt-carte mb-6 p-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="truncate text-xl font-bold text-slate-900">{{ $campagne->objet }}</h2>
                    <x-marketing::badge :couleur="$campagne->couleurStatut()">{{ $campagne->libelleStatut() }}</x-marketing::badge>
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    @if ($campagne->statut === 'programmee')
                        Programmée le {{ $F::long($campagne->programmee_le) }} ({{ $F::compteARebours($campagne->programmee_le) }}) · heure d'Abidjan
                        @if ($campagne->libelleRecurrence()) <br><span class="font-medium text-violet-700">{{ $campagne->libelleRecurrence() }}</span> @endif
                    @elseif ($campagne->estEnRetard())
                        Prévue le {{ $F::long($campagne->programmee_le) }} — non partie
                    @else
                        Envoi démarré le {{ $F::court($campagne->envoyee_le) }}
                        @if ($campagne->terminee_le) · terminé le {{ $F::court($campagne->terminee_le) }} @endif
                        @if ($campagne->annulee_le) · annulée le {{ $F::court($campagne->annulee_le) }} @endif
                    @endif
                    @if ($campagne->parent)
                        <br>Occurrence de la campagne récurrente <a href="{{ route('marketing.campagnes.show', $campagne->parent) }}" class="mkt-lien">{{ $campagne->parent->nom }}</a>
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($campagne->statut === 'en_cours')
                    <form method="POST" action="{{ route('marketing.campagnes.pause', $campagne) }}">
                        @csrf
                        <x-marketing::bouton variante="secondaire" icone="pause">Mettre en pause</x-marketing::bouton>
                    </form>
                @elseif ($campagne->statut === 'en_pause' && ! $campagne->estEnRetard())
                    <form method="POST" action="{{ route('marketing.campagnes.reprendre', $campagne) }}">
                        @csrf
                        <x-marketing::bouton icone="lecture">Reprendre</x-marketing::bouton>
                    </form>
                @elseif ($campagne->statut === 'programmee')
                    <x-marketing::bouton variante="secondaire" icone="crayon" :href="route('marketing.campagnes.parametres', $campagne)">Modifier</x-marketing::bouton>
                    <x-marketing::bouton variante="secondaire" icone="horloge" :href="route('marketing.campagnes.envoi', $campagne)">Reprogrammer</x-marketing::bouton>
                    <form method="POST" action="{{ route('marketing.campagnes.envoyer-maintenant', $campagne) }}"
                          data-confirmer="La campagne part maintenant, avec le ciblage recalculé à l'instant." data-confirmer-titre="Envoyer maintenant ?" data-confirmer-bouton="Envoyer maintenant" data-confirmer-variante="primaire">
                        @csrf
                        <x-marketing::bouton icone="avion">Envoyer maintenant</x-marketing::bouton>
                    </form>
                    @if ($campagne->estRecurrente())
                        <form method="POST" action="{{ route('marketing.campagnes.arreter-recurrence', $campagne) }}"
                              data-confirmer="Plus aucune occurrence ne sera envoyée. Les occurrences déjà envoyées restent dans la liste." data-confirmer-titre="Arrêter la récurrence ?" data-confirmer-bouton="Arrêter" data-confirmer-variante="danger">
                            @csrf
                            <x-marketing::bouton variante="secondaire" icone="interdit">Arrêter la récurrence</x-marketing::bouton>
                        </form>
                    @else
                        <form method="POST" action="{{ route('marketing.campagnes.annuler', $campagne) }}"
                              data-confirmer="La campagne redevient un brouillon." data-confirmer-titre="Annuler la programmation ?" data-confirmer-bouton="Annuler la programmation" data-confirmer-variante="danger">
                            @csrf
                            <x-marketing::bouton variante="secondaire" icone="croix">Annuler la programmation</x-marketing::bouton>
                        </form>
                    @endif
                @endif
                @if (in_array($campagne->statut, ['en_cours', 'en_pause'], true) && ! $campagne->estEnRetard())
                    <form method="POST" action="{{ route('marketing.campagnes.annuler-envoi', $campagne) }}"
                          data-confirmer="Les e-mails pas encore partis ne partiront pas. Cette action est définitive." data-confirmer-titre="Annuler la campagne ?" data-confirmer-bouton="Annuler la campagne" data-confirmer-variante="danger">
                        @csrf
                        <x-marketing::bouton variante="danger" icone="croix">Annuler la campagne</x-marketing::bouton>
                    </form>
                @endif
                <form method="POST" action="{{ route('marketing.campagnes.dupliquer', $campagne) }}">
                    @csrf
                    <x-marketing::bouton variante="secondaire" icone="copier">Dupliquer</x-marketing::bouton>
                </form>
            </div>
        </div>

        @if ($campagne->estLancee())
            <div class="mt-5">
                <div class="mb-1.5 flex justify-between text-sm">
                    <span class="text-slate-600">{{ $stats['destinataires'] - $stats['en_attente'] }} / {{ $stats['destinataires'] }} traités</span>
                    <span class="font-semibold text-slate-800">{{ $progression }} %</span>
                </div>
                <div class="h-2.5 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full {{ $campagne->statut === 'en_pause' ? 'bg-amber-400' : ($campagne->statut === 'terminee' ? 'bg-emerald-500' : 'bg-orange-500') }}" style="width: {{ $progression }}%"></div>
                </div>
                @if ($campagne->statut === 'en_cours' && $stats['en_attente'] > 0)
                    <p class="mt-2 text-xs text-slate-500">
                        {{ $stats['en_attente'] }} e-mail(s) restant(s), {{ $parCampagne }} par jour au maximum.
                        @if ($prochainLot) Prochain envoi prévu vers {{ \Illuminate\Support\Carbon::parse($prochainLot)->format('d/m H:i') }}. @else Le prochain lot partira dès que les limites le permettent (au plus tard demain). @endif
                        Page actualisée chaque minute.
                    </p>
                @endif
            </div>
        @endif
    </div>

    {{-- Chiffres --}}
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-5">
        @foreach ($cartes as $carte)
            <div class="mkt-carte p-5">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-medium text-slate-500">{{ $carte['libelle'] }}</p>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $carte['classes'] }}"><x-marketing::icone :nom="$carte['icone']" class="h-5 w-5" /></span>
                </div>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $carte['valeur'] }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ $carte['detail'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Destinataires --}}
        <div class="mkt-carte xl:col-span-2">
            <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4">
                <h3 class="font-semibold text-slate-900">Destinataires</h3>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($filtres as $cle => $libelle)
                        <a href="{{ route('marketing.campagnes.show', [$campagne, 'filtre' => $cle ?: null]) }}"
                           @class(['rounded-full px-3 py-1 text-xs font-semibold transition',
                                   'bg-orange-500 text-white' => ($filtre ?? '') === $cle,
                                   'bg-slate-100 text-slate-600 hover:bg-slate-200' => ($filtre ?? '') !== $cle])>{{ $libelle }}</a>
                    @endforeach
                </div>
            </div>
            @if ($destinataires->isEmpty())
                <x-marketing::vide icone="personnes" titre="Aucun destinataire" :texte="$campagne->statut === 'programmee' ? 'La liste sera créée au moment de l\'envoi programmé.' : 'Aucun destinataire pour ce filtre.'" />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <th class="px-5 py-3">Contact</th>
                                <th class="px-3 py-3">Statut</th>
                                <th class="hidden px-3 py-3 md:table-cell">Envoyé</th>
                                <th class="px-3 py-3 text-center">Ouvert</th>
                                <th class="px-5 py-3 text-center">Cliqué</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($destinataires as $envoi)
                                <tr>
                                    <td class="max-w-[16rem] px-5 py-3">
                                        @if ($envoi->contact)
                                            <a href="{{ route('marketing.contacts.show', $envoi->contact) }}" class="block truncate font-medium text-slate-800 hover:text-bleu-600">{{ $envoi->contact->nomComplet() ?: $envoi->contact->email }}</a>
                                            <span class="block truncate text-xs text-slate-500">{{ $envoi->contact->email }}</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3">
                                        <x-marketing::badge :couleur="$envoi->couleurStatut()" :title="$envoi->erreur">{{ $envoi->libelleStatut() }}</x-marketing::badge>
                                    </td>
                                    <td class="hidden whitespace-nowrap px-3 py-3 text-slate-500 md:table-cell">{{ $envoi->envoye_le?->format('d/m H:i') ?? '—' }}</td>
                                    <td class="px-3 py-3 text-center">
                                        @if ($envoi->ouvert_le)
                                            <span class="inline-flex items-center gap-1 text-bleu-600" title="{{ $envoi->ouvert_le->format('d/m/Y H:i') }}"><x-marketing::icone nom="oeil" class="h-4 w-4" /> {{ $envoi->nb_ouvertures }}</span>
                                        @else
                                            <span class="text-slate-300">—</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-center">
                                        @if ($envoi->clique_le)
                                            <span class="inline-flex items-center gap-1 text-emerald-600" title="{{ $envoi->clique_le->format('d/m/Y H:i') }}"><x-marketing::icone nom="cible" class="h-4 w-4" /> {{ $envoi->nb_clics }}</span>
                                        @else
                                            <span class="text-slate-300">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-3">{{ $destinataires->links('marketing.partials.pagination') }}</div>
            @endif
        </div>

        <div class="space-y-6">
            {{-- Liens les plus cliqués --}}
            <div class="mkt-carte">
                <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-slate-900">Liens les plus cliqués</h3></div>
                @if ($liens->isEmpty())
                    <p class="px-5 py-6 text-center text-sm text-slate-400">Aucun clic pour le moment.</p>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($liens as $lien)
                            <li class="px-5 py-3">
                                <a href="{{ $lien->url }}" target="_blank" rel="noopener" class="mkt-lien block truncate text-sm" title="{{ $lien->url }}">{{ preg_replace('#^https?://(www\.)?#', '', $lien->url) }}</a>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $lien->clics }} clic(s) · {{ $lien->personnes }} personne(s)</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- Tag aux ouvreurs / cliqueurs --}}
            <div class="mkt-carte p-5">
                <h3 class="font-semibold text-slate-900">Qualifier les contacts intéressés</h3>
                <p class="mt-1 text-sm text-slate-500">Ajoutez un tag pour les relancer ou les cibler plus tard.</p>
                @if ($tags->isEmpty())
                    <p class="mt-4 text-sm text-slate-400">Aucun tag. <a href="{{ route('marketing.tags.index') }}" class="mkt-lien">Créer un tag</a></p>
                @else
                    <form method="POST" action="{{ route('marketing.campagnes.taguer', $campagne) }}" class="mt-4 space-y-3" novalidate>
                        @csrf
                        <select name="segment" class="mkt-input" aria-label="Contacts concernés">
                            <option value="ouverts">Ceux qui ont ouvert ({{ $stats['ouverts'] }})</option>
                            <option value="cliques">Ceux qui ont cliqué ({{ $stats['cliques'] }})</option>
                        </select>
                        <select name="tag_id" @class(['mkt-input', 'mkt-input-erreur' => $errors->has('tag_id')]) aria-label="Tag à ajouter">
                            <option value="">Choisir un tag…</option>
                            @foreach ($tags as $tag)
                                <option value="{{ $tag->id }}">{{ $tag->nom }}</option>
                            @endforeach
                        </select>
                        @error('tag_id')<p class="mkt-erreur">{{ $message }}</p>@enderror
                        <x-marketing::bouton variante="bleu" icone="etiquette" class="w-full">Ajouter le tag</x-marketing::bouton>
                    </form>
                @endif
            </div>

            <div class="mkt-carte p-5 text-xs text-slate-500">
                <p class="flex gap-2"><x-marketing::icone nom="info" class="h-4 w-4 shrink-0 text-bleu-600" />
                    Les ouvertures sont estimées : certaines messageries bloquent les images (ouvertures non comptées) ou les chargent automatiquement (Apple Mail). Les clics sont plus fiables.</p>
            </div>
        </div>
    </div>
@endsection
