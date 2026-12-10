@extends('marketing.layouts.app')

@section('titre', $contact->nomComplet() ?: $contact->email)

@php
    $infos = [
        'E-mail' => $contact->email,
        'Téléphone' => $contact->telephone,
        'Entreprise' => $contact->entreprise,
        'Poste' => $contact->poste,
        'Ville' => $contact->ville,
        'Source' => \App\Models\Marketing\Contact::SOURCES[$contact->source] ?? $contact->source,
        'Ajouté le' => $contact->created_at->format('d/m/Y à H:i'),
        'Dernier e-mail' => $contact->last_email_at?->format('d/m/Y à H:i'),
    ];
@endphp

@section('contenu')
    <a href="{{ route('marketing.contacts.index') }}" class="mkt-lien mb-4 inline-flex items-center gap-1.5 text-sm">
        <x-marketing::icone nom="fleche-gauche" class="h-4 w-4" /> Retour aux contacts
    </a>

    {{-- En-tête de la fiche --}}
    <div class="mkt-carte mb-6 flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-bleu-500 to-bleu-700 text-lg font-bold text-white">{{ $contact->initiales() }}</span>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="truncate text-xl font-bold text-slate-900">{{ $contact->nomComplet() ?: $contact->email }}</h2>
                <x-marketing::badge :couleur="$contact->couleurStatut()">{{ $contact->libelleStatut() }}</x-marketing::badge>
            </div>
            <p class="truncate text-sm text-slate-500">{{ $contact->email }}</p>
            @if ($contact->statut === 'desabonne' && $contact->desabonne_at)
                <p class="mt-1 text-xs text-slate-400">Désabonné le {{ $contact->desabonne_at->format('d/m/Y à H:i') }}</p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            <x-marketing::bouton variante="secondaire" icone="crayon" :href="route('marketing.contacts.edit', $contact)">Modifier</x-marketing::bouton>
            @if ($contact->statut !== 'desabonne')
                <form method="POST" action="{{ route('marketing.contacts.desabonner', $contact) }}"
                      data-confirmer="{{ $contact->email }} ne recevra plus aucun e-mail marketing. Seul le contact pourra se réabonner, depuis le lien de ses e-mails."
                      data-confirmer-titre="Désabonner ce contact ?" data-confirmer-bouton="Désabonner">
                    @csrf
                    <x-marketing::bouton variante="secondaire" icone="interdit">Désabonner</x-marketing::bouton>
                </form>
            @endif
            <form method="POST" action="{{ route('marketing.contacts.destroy', $contact) }}"
                  data-confirmer="Le contact {{ $contact->email }} sera supprimé de vos contacts, tags et listes."
                  data-confirmer-titre="Supprimer ce contact ?" data-confirmer-bouton="Supprimer">
                @csrf
                @method('DELETE')
                <x-marketing::bouton variante="danger" icone="corbeille">Supprimer</x-marketing::bouton>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">

            {{-- Informations --}}
            <div class="mkt-carte">
                <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-slate-900">Informations</h3></div>
                <dl class="grid grid-cols-1 gap-x-6 sm:grid-cols-2">
                    @foreach ($infos as $libelle => $valeur)
                        <div class="border-b border-slate-100 px-5 py-3">
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">{{ $libelle }}</dt>
                            <dd class="mt-0.5 break-words text-sm text-slate-800">{{ $valeur ?: '—' }}</dd>
                        </div>
                    @endforeach
                    @foreach ($contact->custom_fields ?? [] as $cle => $valeur)
                        <div class="border-b border-slate-100 px-5 py-3">
                            <dt class="text-xs font-medium uppercase tracking-wide text-orange-500">{{ $cle }}</dt>
                            <dd class="mt-0.5 break-words text-sm text-slate-800">{{ $valeur ?: '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            {{-- Historique des e-mails --}}
            <div class="mkt-carte">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="font-semibold text-slate-900">Historique des e-mails</h3>
                    <p class="mt-0.5 text-sm text-slate-500">Campagnes et séquences reçues, ouvertures et clics.</p>
                </div>
                @if ($envois->isEmpty())
                    <x-marketing::vide icone="enveloppe" titre="Aucun e-mail envoyé" texte="Les campagnes et les séquences reçues par ce contact apparaîtront ici." />
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <th class="px-5 py-3">E-mail</th>
                                    <th class="hidden px-3 py-3 sm:table-cell">Envoyé le</th>
                                    <th class="px-3 py-3">Ouvert</th>
                                    <th class="px-5 py-3">Cliqué</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($envois as $envoi)
                                    <tr>
                                        <td class="px-5 py-3">
                                            @if ($envoi->campagne)
                                                <a href="{{ route('marketing.campagnes.show', $envoi->campagne) }}" class="font-medium text-slate-800 hover:text-bleu-600">{{ $envoi->campagne->objet ?: $envoi->campagne->nom }}</a>
                                            @elseif ($envoi->etape?->sequence)
                                                <a href="{{ route('marketing.sequences.etapes.edit', [$envoi->etape->sequence, $envoi->etape]) }}" class="font-medium text-slate-800 hover:text-bleu-600">{{ $envoi->etape->objet }}</a>
                                            @else
                                                <p class="font-medium text-slate-800">—</p>
                                            @endif
                                            <p class="mt-0.5 flex items-center gap-2 text-xs text-slate-500">
                                                {{ $envoi->campaign_id ? 'Campagne' : 'Séquence' . ($envoi->etape?->sequence ? ' « ' . $envoi->etape->sequence->nom . ' » · ' . $envoi->etape->libelleDelai() : '') }}
                                                @if ($envoi->statut !== 'envoye')
                                                    <x-marketing::badge :couleur="$envoi->couleurStatut()" :title="$envoi->erreur">{{ $envoi->libelleStatut() }}</x-marketing::badge>
                                                @endif
                                            </p>
                                            <p class="mt-0.5 text-xs text-slate-400 sm:hidden">{{ $envoi->envoye_le?->format('d/m/Y H:i') }}</p>
                                        </td>
                                        <td class="hidden whitespace-nowrap px-3 py-3 text-slate-600 sm:table-cell">{{ $envoi->envoye_le?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td class="px-3 py-3">
                                            @if ($envoi->ouvert_le)
                                                <x-marketing::badge couleur="bleu" title="{{ $envoi->ouvert_le->format('d/m/Y H:i') }}">Ouvert ({{ $envoi->nb_ouvertures }})</x-marketing::badge>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3">
                                            @if ($envoi->clique_le)
                                                <x-marketing::badge couleur="vert" title="{{ $envoi->clique_le->format('d/m/Y H:i') }}">Cliqué ({{ $envoi->nb_clics }})</x-marketing::badge>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="border-t border-slate-100 px-5 py-3">{{ $envois->links('marketing.partials.pagination') }}</div>
                @endif
            </div>
        </div>

        <div class="space-y-6">
            {{-- Séquences --}}
            <div class="mkt-carte">
                <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-slate-900">Séquences</h3></div>
                <div class="p-5">
                    <ul class="space-y-2">
                        @forelse ($contact->inscriptions as $inscription)
                            <li class="rounded-lg bg-slate-50 px-3 py-2.5 text-sm">
                                <div class="flex items-center justify-between gap-2">
                                    <a href="{{ route('marketing.sequences.show', $inscription->sequence) }}" class="flex min-w-0 items-center gap-2 font-medium text-slate-700 hover:text-bleu-600">
                                        <x-marketing::icone nom="eclair" class="h-4 w-4 shrink-0 text-orange-500" /> <span class="truncate">{{ $inscription->sequence->nom }}</span>
                                    </a>
                                    <x-marketing::badge :couleur="$inscription->couleurStatut()">{{ $inscription->libelleStatut() }}</x-marketing::badge>
                                </div>
                                <div class="mt-1 flex items-center justify-between gap-2 text-xs text-slate-500">
                                    <span>
                                        {{ $inscription->etape_actuelle }} e-mail(s) traité(s)
                                        @if ($inscription->statut === 'active' && $inscription->prochain_envoi_le) · prochain le {{ $inscription->prochain_envoi_le->format('d/m à H:i') }} @endif
                                    </span>
                                    @if ($inscription->statut === 'active')
                                        <form method="POST" action="{{ route('marketing.sequences.inscriptions.arreter', [$inscription->sequence, $inscription]) }}"
                                              data-confirmer="{{ $contact->email }} ne recevra plus les e-mails de « {{ $inscription->sequence->nom }} »." data-confirmer-titre="Arrêter la séquence ?" data-confirmer-bouton="Arrêter">
                                            @csrf
                                            <button type="submit" class="font-semibold text-slate-500 hover:text-red-600">Arrêter</button>
                                        </form>
                                    @endif
                                </div>
                            </li>
                        @empty
                            <li class="text-sm text-slate-400">Inscrit à aucune séquence.</li>
                        @endforelse
                    </ul>
                    @if ($contact->peutRecevoir() && $sequencesDisponibles->isNotEmpty())
                        <form method="POST" action="{{ route('marketing.contacts.sequences.inscrire', $contact) }}" class="mt-4 flex gap-2">
                            @csrf
                            <select name="sequence_id" class="mkt-input py-2" aria-label="Séquence" required>
                                <option value="">Inscrire à une séquence…</option>
                                @foreach ($sequencesDisponibles as $sequence)
                                    <option value="{{ $sequence->id }}">{{ $sequence->nom }}</option>
                                @endforeach
                            </select>
                            <x-marketing::bouton variante="secondaire" class="px-3 py-2" icone="plus"><span class="sr-only">Inscrire</span></x-marketing::bouton>
                        </form>
                    @endif
                    @error('sequence_id')<p class="mkt-erreur">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Tags --}}
            <div class="mkt-carte">
                <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-slate-900">Tags</h3></div>
                <div class="p-5">
                    <div class="flex flex-wrap gap-2">
                        @forelse ($contact->tags as $tag)
                            <form method="POST" action="{{ route('marketing.contacts.tags.retirer', [$contact, $tag]) }}" class="inline-flex">
                                @csrf
                                @method('DELETE')
                                <x-marketing::badge :couleur="$tag->couleur" :point="false" class="pr-1">
                                    {{ $tag->nom }}
                                    <button type="submit" class="rounded-full p-0.5 opacity-60 hover:bg-black/5 hover:opacity-100" title="Retirer le tag">
                                        <x-marketing::icone nom="croix" class="h-3 w-3" />
                                    </button>
                                </x-marketing::badge>
                            </form>
                        @empty
                            <p class="text-sm text-slate-400">Aucun tag.</p>
                        @endforelse
                    </div>
                    @if ($tagsDisponibles->isNotEmpty())
                        <form method="POST" action="{{ route('marketing.contacts.associer', $contact) }}" class="mt-4 flex gap-2">
                            @csrf
                            <select name="tag_id" class="mkt-input py-2" aria-label="Tag à ajouter" required>
                                <option value="">Ajouter un tag…</option>
                                @foreach ($tagsDisponibles as $tag)
                                    <option value="{{ $tag->id }}">{{ $tag->nom }}</option>
                                @endforeach
                            </select>
                            <x-marketing::bouton variante="secondaire" class="px-3 py-2" icone="plus"><span class="sr-only">Ajouter</span></x-marketing::bouton>
                        </form>
                    @endif
                    @error('tag_id')<p class="mkt-erreur">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Listes --}}
            <div class="mkt-carte">
                <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-slate-900">Listes</h3></div>
                <div class="p-5">
                    <ul class="space-y-2">
                        @forelse ($contact->listes as $liste)
                            <li class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2 text-sm">
                                <span class="flex items-center gap-2 font-medium text-slate-700"><x-marketing::icone nom="liste" class="h-4 w-4 text-bleu-600" /> {{ $liste->nom }}</span>
                                <form method="POST" action="{{ route('marketing.contacts.listes.retirer', [$contact, $liste]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded p-1 text-slate-400 hover:bg-slate-200 hover:text-slate-600" title="Retirer de la liste">
                                        <x-marketing::icone nom="croix" class="h-4 w-4" />
                                    </button>
                                </form>
                            </li>
                        @empty
                            <li class="text-sm text-slate-400">Dans aucune liste.</li>
                        @endforelse
                    </ul>
                    @if ($listesDisponibles->isNotEmpty())
                        <form method="POST" action="{{ route('marketing.contacts.associer', $contact) }}" class="mt-4 flex gap-2">
                            @csrf
                            <select name="liste_id" class="mkt-input py-2" aria-label="Liste" required>
                                <option value="">Ajouter à une liste…</option>
                                @foreach ($listesDisponibles as $liste)
                                    <option value="{{ $liste->id }}">{{ $liste->nom }}</option>
                                @endforeach
                            </select>
                            <x-marketing::bouton variante="secondaire" class="px-3 py-2" icone="plus"><span class="sr-only">Ajouter</span></x-marketing::bouton>
                        </form>
                    @endif
                    @error('liste_id')<p class="mkt-erreur">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>
    </div>
@endsection
