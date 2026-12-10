@extends('marketing.layouts.app')

@section('titre', 'Contacts')
@section('sous-titre')
    {{ number_format($total, 0, ',', ' ') }} contacts, dont {{ number_format($abonnes, 0, ',', ' ') }} abonnés.
@endsection

@section('actions')
    <x-marketing::bouton variante="secondaire" icone="telechargement" :href="route('marketing.contacts.export', $filtres)">Exporter</x-marketing::bouton>
    <x-marketing::bouton variante="bleu" icone="import" :href="route('marketing.imports.index')">Importer</x-marketing::bouton>
    <x-marketing::bouton icone="plus" :href="route('marketing.contacts.create')">Ajouter un contact</x-marketing::bouton>
@endsection

@php
    $filtresActifs = collect($filtres)->filter(fn ($v) => filled($v))->isNotEmpty();
@endphp

@section('contenu')
    @if ($errors->any())
        <div class="mb-4 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <x-marketing::icone nom="alerte" class="mt-0.5 h-5 w-5 text-red-500" />
            <p class="font-medium">{{ $errors->first() }}</p>
        </div>
    @endif

    <div class="mkt-carte" x-data="selection(@js($contacts->pluck('id')))">

        {{-- Recherche et filtres --}}
        <form method="GET" action="{{ route('marketing.contacts.index') }}" class="flex flex-col gap-3 border-b border-slate-100 p-4 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <x-marketing::icone nom="loupe" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                <input type="search" name="q" value="{{ $filtres['q'] ?? '' }}" placeholder="Rechercher par e-mail, nom ou entreprise…"
                       class="mkt-input pl-11" aria-label="Rechercher">
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:flex">
                <select name="tag" class="mkt-input lg:w-44" aria-label="Filtrer par tag" @change="$el.form.submit()">
                    <option value="">Tous les tags</option>
                    @foreach ($tags as $tag)
                        <option value="{{ $tag->id }}" @selected(($filtres['tag'] ?? '') == $tag->id)>{{ $tag->nom }}</option>
                    @endforeach
                </select>
                <select name="liste" class="mkt-input lg:w-44" aria-label="Filtrer par liste" @change="$el.form.submit()">
                    <option value="">Toutes les listes</option>
                    @foreach ($listes as $liste)
                        <option value="{{ $liste->id }}" @selected(($filtres['liste'] ?? '') == $liste->id)>{{ $liste->nom }}</option>
                    @endforeach
                </select>
                <select name="statut" class="mkt-input lg:w-40" aria-label="Filtrer par statut" @change="$el.form.submit()">
                    <option value="">Tous les statuts</option>
                    @foreach (\App\Models\Marketing\Contact::STATUTS as $cle => $libelle)
                        <option value="{{ $cle }}" @selected(($filtres['statut'] ?? '') === $cle)>{{ $libelle }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="mkt-btn-secondaire flex-1 lg:flex-none">Filtrer</button>
                @if ($filtresActifs)
                    <a href="{{ route('marketing.contacts.index') }}" class="mkt-btn-fantome">Effacer</a>
                @endif
            </div>
        </form>

        {{-- Barre des actions groupées --}}
        <div x-cloak x-show="choisis.length > 0" x-transition
             class="flex flex-col gap-3 border-b border-orange-100 bg-orange-50/70 px-4 py-3 sm:flex-row sm:items-center">
            <p class="text-sm font-semibold text-orange-800">
                <span x-text="choisis.length"></span> <span x-text="choisis.length > 1 ? 'contacts sélectionnés' : 'contact sélectionné'"></span>
                <button type="button" class="ml-2 font-medium text-orange-600 underline hover:text-orange-700" @click="vider()">Désélectionner</button>
            </p>
            <div class="flex flex-wrap gap-2 sm:ml-auto">
                <button type="button" class="mkt-btn-secondaire px-3 py-2" @click="modale = 'ajouter_tag'"><x-marketing::icone nom="etiquette" class="h-4 w-4" /> Ajouter un tag</button>
                <button type="button" class="mkt-btn-secondaire px-3 py-2" @click="modale = 'retirer_tag'">Retirer un tag</button>
                <button type="button" class="mkt-btn-secondaire px-3 py-2" @click="modale = 'ajouter_liste'"><x-marketing::icone nom="liste" class="h-4 w-4" /> Ajouter à une liste</button>
                <button type="button" class="mkt-btn-secondaire px-3 py-2" @click="modale = 'inscrire_sequence'"><x-marketing::icone nom="eclair" class="h-4 w-4" /> Inscrire à une séquence</button>
                <button type="button" class="mkt-btn-secondaire px-3 py-2" @click="lancer('exporter')"><x-marketing::icone nom="telechargement" class="h-4 w-4" /> Exporter</button>
                <button type="button" class="mkt-btn-secondaire px-3 py-2 text-red-600 hover:bg-red-50" @click="$refs.formulaireSuppression.requestSubmit()">
                    <x-marketing::icone nom="corbeille" class="h-4 w-4" /> Supprimer
                </button>
            </div>
        </div>

        {{-- Formulaires des actions groupées (remplis par Alpine) --}}
        <form x-ref="formulaireActions" method="POST" action="{{ route('marketing.contacts.actions') }}" class="hidden">
            @csrf
            <input type="hidden" name="action" value="">
            <template x-for="id in choisis" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
            <input type="hidden" name="tag_id" x-ref="tagId">
            <input type="hidden" name="liste_id" x-ref="listeId">
            <input type="hidden" name="sequence_id" x-ref="sequenceId">
        </form>
        <form x-ref="formulaireSuppression" method="POST" action="{{ route('marketing.contacts.actions') }}" class="hidden"
              data-confirmer="Les contacts sélectionnés seront supprimés. Ils ne recevront plus d'e-mails et n'apparaîtront plus dans vos listes."
              data-confirmer-titre="Supprimer les contacts sélectionnés ?" data-confirmer-bouton="Supprimer">
            @csrf
            <input type="hidden" name="action" value="supprimer">
            <template x-for="id in choisis" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
        </form>

        @if ($contacts->isEmpty())
            @if ($filtresActifs)
                <x-marketing::vide icone="loupe" titre="Aucun contact ne correspond" texte="Essayez une autre recherche ou retirez des filtres.">
                    <x-marketing::bouton variante="secondaire" :href="route('marketing.contacts.index')">Effacer les filtres</x-marketing::bouton>
                </x-marketing::vide>
            @else
                <x-marketing::vide icone="personnes" titre="Aucun contact pour le moment" texte="Importez un fichier CSV ou Excel, ou ajoutez vos contacts un par un.">
                    <x-marketing::bouton variante="bleu" icone="import" :href="route('marketing.imports.index')">Importer des contacts</x-marketing::bouton>
                    <x-marketing::bouton icone="plus" :href="route('marketing.contacts.create')">Ajouter un contact</x-marketing::bouton>
                </x-marketing::vide>
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="w-10 py-3 pl-4">
                                <input type="checkbox" :checked="toutCoche" @change="basculerTout()" aria-label="Tout sélectionner"
                                       class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                            </th>
                            <th class="px-3 py-3">Contact</th>
                            <th class="hidden px-3 py-3 md:table-cell">Entreprise</th>
                            <th class="hidden px-3 py-3 lg:table-cell">Tags</th>
                            <th class="hidden px-3 py-3 sm:table-cell">Statut</th>
                            <th class="hidden px-3 py-3 xl:table-cell">Ajouté le</th>
                            <th class="hidden py-3 pr-4 sm:table-cell"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($contacts as $contact)
                            <tr class="transition hover:bg-slate-50/70" :class="choisis.includes({{ $contact->id }}) && 'bg-orange-50/40'">
                                <td class="py-3 pl-4">
                                    <input type="checkbox" value="{{ $contact->id }}" x-model.number="choisis" aria-label="Sélectionner {{ $contact->email }}"
                                           class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                                </td>
                                <td class="max-w-0 px-3 py-3 sm:max-w-xs">
                                    <a href="{{ route('marketing.contacts.show', $contact) }}" class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-bleu-50 text-xs font-bold text-bleu-700">{{ $contact->initiales() }}</span>
                                        <span class="min-w-0">
                                            <span class="block truncate font-semibold text-slate-800 hover:text-bleu-600">{{ $contact->nomComplet() ?: '—' }}</span>
                                            <span class="block truncate text-slate-500">{{ $contact->email }}</span>
                                            <x-marketing::badge :couleur="$contact->couleurStatut()" class="mt-1 sm:hidden">{{ $contact->libelleStatut() }}</x-marketing::badge>
                                        </span>
                                    </a>
                                </td>
                                <td class="hidden px-3 py-3 text-slate-600 md:table-cell">{{ $contact->entreprise ?: '—' }}</td>
                                <td class="hidden px-3 py-3 lg:table-cell">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($contact->tags->take(3) as $tag)
                                            <x-marketing::badge :couleur="$tag->couleur" :point="false">{{ $tag->nom }}</x-marketing::badge>
                                        @endforeach
                                        @if ($contact->tags->count() > 3)
                                            <span class="text-xs font-medium text-slate-400">+{{ $contact->tags->count() - 3 }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="hidden px-3 py-3 sm:table-cell"><x-marketing::badge :couleur="$contact->couleurStatut()">{{ $contact->libelleStatut() }}</x-marketing::badge></td>
                                <td class="hidden whitespace-nowrap px-3 py-3 text-slate-500 xl:table-cell">{{ $contact->created_at->format('d/m/Y') }}</td>
                                <td class="hidden py-3 pr-4 text-right sm:table-cell">
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ route('marketing.contacts.show', $contact) }}" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-bleu-600" title="Voir la fiche">
                                            <x-marketing::icone nom="oeil" class="h-4 w-4" />
                                        </a>
                                        <a href="{{ route('marketing.contacts.edit', $contact) }}" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-bleu-600" title="Modifier">
                                            <x-marketing::icone nom="crayon" class="h-4 w-4" />
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-4 py-3">
                {{ $contacts->links('marketing.partials.pagination') }}
            </div>
        @endif

        {{-- Modale : choix du tag ou de la liste pour l'action groupée --}}
        <div x-cloak x-show="modale" x-transition.opacity @keydown.escape.window="modale = null"
             class="fixed inset-0 z-[60] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="modale = null"></div>
            <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-flottant">
                <h2 class="text-base font-semibold text-slate-900"
                    x-text="{ ajouter_tag: 'Ajouter un tag', retirer_tag: 'Retirer un tag', ajouter_liste: 'Ajouter à une liste', inscrire_sequence: 'Inscrire à une séquence' }[modale]"></h2>
                <p class="mt-1 text-sm text-slate-500">Pour <span x-text="choisis.length"></span> contact(s) sélectionné(s).</p>

                <div class="mt-5" x-show="modale === 'ajouter_tag' || modale === 'retirer_tag'">
                    @if ($tags->isEmpty())
                        <p class="text-sm text-slate-500">Aucun tag. <a href="{{ route('marketing.tags.index') }}" class="mkt-lien">Créez-en un</a> d'abord.</p>
                    @else
                        <label for="choix-tag" class="mkt-label">Tag</label>
                        <select id="choix-tag" class="mkt-input" @change="$refs.tagId.value = $event.target.value">
                            <option value="">Choisir un tag…</option>
                            @foreach ($tags as $tag)
                                <option value="{{ $tag->id }}">{{ $tag->nom }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="mt-5" x-show="modale === 'ajouter_liste'">
                    @if ($listes->isEmpty())
                        <p class="text-sm text-slate-500">Aucune liste. <a href="{{ route('marketing.tags.index') }}" class="mkt-lien">Créez-en une</a> d'abord.</p>
                    @else
                        <label for="choix-liste" class="mkt-label">Liste</label>
                        <select id="choix-liste" class="mkt-input" @change="$refs.listeId.value = $event.target.value">
                            <option value="">Choisir une liste…</option>
                            @foreach ($listes as $liste)
                                <option value="{{ $liste->id }}">{{ $liste->nom }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div class="mt-5" x-show="modale === 'inscrire_sequence'">
                    @if ($sequences->isEmpty())
                        <p class="text-sm text-slate-500">Aucune séquence active. <a href="{{ route('marketing.sequences.index') }}" class="mkt-lien">Gérer les séquences</a></p>
                    @else
                        <label for="choix-sequence" class="mkt-label">Séquence</label>
                        <select id="choix-sequence" class="mkt-input" @change="$refs.sequenceId.value = $event.target.value">
                            <option value="">Choisir une séquence…</option>
                            @foreach ($sequences as $sequence)
                                <option value="{{ $sequence->id }}">{{ $sequence->nom }}</option>
                            @endforeach
                        </select>
                        <p class="mt-2 text-xs text-slate-500">Seuls les contacts abonnés et pas encore inscrits à cette séquence seront ajoutés.</p>
                    @endif
                </div>

                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" class="mkt-btn-secondaire" @click="modale = null">Annuler</button>
                    <button type="button" class="mkt-btn-primaire" @click="lancer(modale)">Appliquer</button>
                </div>
            </div>
        </div>
    </div>
@endsection
