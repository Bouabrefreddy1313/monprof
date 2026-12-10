@extends('marketing.layouts.app')

@section('titre', $sequence->nom)

@php
    $donneesEtapes = $etapes->map(fn ($e) => [
        'id' => $e->id,
        'delai' => $e->delai_jours,
        'heure' => $e->heure(),
        'objet' => $e->objet,
        'extrait' => \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', (string) $e->contenu_texte), 140),
        'envoyes' => $e->nb_envoyes,
        'ouverture' => $e->nb_envoyes ? round($e->nb_ouverts / $e->nb_envoyes * 100) : null,
        'url_modifier' => route('marketing.sequences.etapes.edit', [$sequence, $e]),
        'url_supprimer' => route('marketing.sequences.etapes.destroy', [$sequence, $e]),
    ])->values();
    $parametresEnErreur = $errors->hasAny(['nom', 'description', 'declencheur', 'declencheur_id']);
@endphp

@section('contenu')
    <a href="{{ route('marketing.sequences.index') }}" class="mkt-lien mb-4 inline-flex items-center gap-1.5 text-sm">
        <x-marketing::icone nom="fleche-gauche" class="h-4 w-4" /> Toutes les séquences
    </a>

    <div x-data="{ parametres: @js($parametresEnErreur) }">
        {{-- En-tête --}}
        <div class="mkt-carte mb-6 p-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="truncate text-xl font-bold text-slate-900">{{ $sequence->nom }}</h2>
                        <x-marketing::badge :couleur="$sequence->actif ? 'vert' : 'gris'">{{ $sequence->actif ? 'Active' : 'Inactive' }}</x-marketing::badge>
                    </div>
                    <p class="mt-1 flex items-center gap-1.5 text-sm text-slate-500">
                        <x-marketing::icone nom="eclair" class="h-4 w-4 text-orange-500" /> {{ $sequence->libelleDeclencheur() }}
                        · {{ $inscritsActifs }} inscrit(s) en cours
                    </p>
                    @if ($sequence->description)
                        <p class="mt-1 text-sm text-slate-500">{{ $sequence->description }}</p>
                    @endif
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="mkt-btn-secondaire" @click="parametres = true"><x-marketing::icone nom="reglages" class="h-4 w-4" /> Paramètres</button>
                    <x-marketing::bouton variante="secondaire" icone="graphique" :href="route('marketing.sequences.statistiques', $sequence)">Statistiques</x-marketing::bouton>
                    @if ($sequence->actif)
                        <form method="POST" action="{{ route('marketing.sequences.desactiver', $sequence) }}"
                              data-confirmer="Plus aucune inscription ni aucun envoi jusqu'à la réactivation. Les inscrits reprendront là où ils en étaient."
                              data-confirmer-titre="Désactiver la séquence ?" data-confirmer-bouton="Désactiver" data-confirmer-variante="primaire">
                            @csrf
                            <x-marketing::bouton variante="secondaire" icone="pause">Désactiver</x-marketing::bouton>
                        </form>
                    @else
                        <form method="POST" action="{{ route('marketing.sequences.activer', $sequence) }}">
                            @csrf
                            <x-marketing::bouton icone="lecture">Activer</x-marketing::bouton>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        @unless ($sequence->actif)
            <div class="mb-6 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                <x-marketing::icone nom="info" class="mt-0.5 h-5 w-5 text-amber-500" />
                <p>Séquence inactive : aucun contact n'y est inscrit et aucun e-mail ne part. Ajoutez vos e-mails, testez-les, puis cliquez sur « Activer ».</p>
            </div>
        @endunless

        {{-- Timeline des étapes --}}
        <div class="mkt-carte p-5 sm:p-6" x-data="ordreEtapes(@js($donneesEtapes), @js(route('marketing.sequences.ordre', $sequence)))">
            <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="font-semibold text-slate-900">E-mails de la séquence</h3>
                    <p class="text-sm text-slate-500">J+N = nombre de jours après l'inscription. Glissez les cartes pour changer l'ordre.</p>
                </div>
                <p x-show="message" x-transition.opacity x-text="message" class="text-sm font-medium" :class="erreur ? 'text-red-600' : 'text-emerald-600'"></p>
            </div>

            <template x-if="etapes.length === 0">
                <x-marketing::vide icone="enveloppe" titre="Aucun e-mail dans cette séquence" texte="Commencez par un e-mail de bienvenue envoyé le jour de l'inscription (J+0)." />
            </template>

            <ol class="relative space-y-4" x-show="etapes.length > 0">
                <span class="absolute bottom-4 left-[1.6rem] top-4 w-0.5 bg-gradient-to-b from-orange-300 via-orange-200 to-bleu-200 sm:left-[2.1rem]" aria-hidden="true"></span>

                <template x-for="(etape, index) in etapes" :key="etape.id">
                    <li class="relative flex gap-3 sm:gap-4" draggable="true"
                        @dragstart="debutGlisser(index, $event)" @dragover.prevent="survol(index)" @dragend="finGlisser()"
                        :class="glisse === index && 'opacity-50'">
                        {{-- Pastille J+N --}}
                        <div class="relative z-10 flex h-[3.25rem] w-[3.25rem] shrink-0 flex-col items-center justify-center rounded-2xl border-2 border-white bg-orange-500 text-white shadow-carte sm:h-[4.25rem] sm:w-[4.25rem]">
                            <span class="text-[10px] font-semibold uppercase leading-none opacity-80">Jour</span>
                            <span class="text-lg font-bold leading-tight sm:text-xl" x-text="'+' + etape.delai"></span>
                        </div>

                        {{-- Carte --}}
                        <div class="min-w-0 flex-1 rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-orange-200 hover:shadow-carte">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:gap-3">
                                <button type="button" class="hidden cursor-grab rounded p-1 text-slate-300 hover:text-slate-500 active:cursor-grabbing sm:block" title="Glisser pour déplacer" aria-hidden="true" tabindex="-1">
                                    <x-marketing::icone nom="poignee" class="h-5 w-5" />
                                </button>
                                <div class="min-w-0 flex-1">
                                    <p class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-500">
                                        <span>E-mail <span x-text="index + 1"></span></span>
                                        <span>·</span>
                                        <span x-text="etape.delai === 0 ? 'Dès l\'inscription' : 'J+' + etape.delai + ' à ' + etape.heure"></span>
                                        <span x-show="desordre(index)" class="rounded-full bg-amber-100 px-2 py-0.5 text-amber-700">Délai inférieur à l'e-mail précédent : envoyé juste après lui</span>
                                    </p>
                                    <a :href="etape.url_modifier" class="mt-1 block truncate font-semibold text-slate-900 hover:text-bleu-600" x-text="etape.objet"></a>
                                    <p class="mt-1 line-clamp-2 text-sm text-slate-500" x-text="etape.extrait"></p>
                                    <p class="mt-2 text-xs text-slate-400">
                                        <span x-text="etape.envoyes + ' envoyé(s)'"></span>
                                        <template x-if="etape.ouverture !== null"><span x-text="' · ' + etape.ouverture + ' % d\'ouverture'"></span></template>
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center justify-between gap-1 border-t border-slate-100 pt-2 sm:justify-start sm:border-0 sm:pt-0">
                                    <div class="flex">
                                        <button type="button" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 disabled:opacity-30" :disabled="index === 0" @click="deplacer(index, -1)" title="Monter">
                                            <x-marketing::icone nom="fleche-haut" class="h-4 w-4" />
                                        </button>
                                        <button type="button" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 disabled:opacity-30" :disabled="index === etapes.length - 1" @click="deplacer(index, 1)" title="Descendre">
                                            <x-marketing::icone nom="fleche-bas" class="h-4 w-4" />
                                        </button>
                                    </div>
                                    <div class="flex">
                                        <a :href="etape.url_modifier" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-bleu-600" title="Modifier">
                                            <x-marketing::icone nom="crayon" class="h-4 w-4" />
                                        </a>
                                        <form method="POST" :action="etape.url_supprimer"
                                              data-confirmer="Cet e-mail sera retiré de la séquence. Les inscrits en cours passeront directement à l'e-mail suivant."
                                              data-confirmer-titre="Supprimer cet e-mail ?" data-confirmer-bouton="Supprimer">
                                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                            <input type="hidden" name="_method" value="DELETE">
                                            <button type="submit" class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" title="Supprimer">
                                                <x-marketing::icone nom="corbeille" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </li>
                </template>
            </ol>

            <div class="mt-6 flex justify-center border-t border-dashed border-slate-200 pt-6">
                <x-marketing::bouton icone="plus" :href="route('marketing.sequences.etapes.create', $sequence)">Ajouter une étape</x-marketing::bouton>
            </div>
        </div>

        <div class="mt-6 flex justify-end">
            <form method="POST" action="{{ route('marketing.sequences.destroy', $sequence) }}"
                  data-confirmer="La séquence « {{ $sequence->nom }} », ses e-mails et ses inscriptions seront supprimés. Les statistiques seront perdues."
                  data-confirmer-titre="Supprimer la séquence ?" data-confirmer-bouton="Supprimer">
                @csrf
                @method('DELETE')
                <x-marketing::bouton variante="fantome" icone="corbeille" class="text-red-600 hover:bg-red-50 hover:text-red-700">Supprimer la séquence</x-marketing::bouton>
            </form>
        </div>

        {{-- Modale des paramètres --}}
        <div x-cloak x-show="parametres" x-transition.opacity @keydown.escape.window="parametres = false"
             class="fixed inset-0 z-[60] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="parametres = false"></div>
            <form method="POST" action="{{ route('marketing.sequences.update', $sequence) }}" novalidate
                  class="relative max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-flottant">
                @csrf
                @method('PUT')
                <div class="border-b border-slate-100 px-6 py-4"><h2 class="text-base font-semibold text-slate-900">Paramètres de la séquence</h2></div>
                <div class="p-6">@include('marketing.sequences._parametres')</div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 sm:flex-row sm:justify-end">
                    <button type="button" class="mkt-btn-secondaire" @click="parametres = false">Annuler</button>
                    <x-marketing::bouton icone="coche">Enregistrer</x-marketing::bouton>
                </div>
            </form>
        </div>
    </div>
@endsection
