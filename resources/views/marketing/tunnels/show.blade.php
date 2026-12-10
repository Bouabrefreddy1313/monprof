@extends('marketing.layouts.app')

@section('titre', $tunnel->nom)

@php
    $icones = ['capture' => 'enveloppe', 'vente' => 'monnaie', 'remerciement' => 'coche-cercle', 'paiement' => 'monnaie'];
    $libelleConversion = ['capture' => 'Inscriptions', 'vente' => 'Clics sur le bouton'];
    $ouvrirAjout = $errors->hasAny(['type', 'nom', 'modele']) && old('_formulaire') === 'ajout';
    $ouvrirParametres = $errors->hasAny(['nom', 'slug']) && old('_formulaire') === 'parametres';
@endphp

@section('contenu')
    <a href="{{ route('marketing.tunnels.index') }}" class="mkt-lien mb-4 inline-flex items-center gap-1.5 text-sm">
        <x-marketing::icone nom="fleche-gauche" class="h-4 w-4" /> Tous les tunnels
    </a>

    <div x-data="{ ajout: @js($ouvrirAjout), parametres: @js($ouvrirParametres), copie: false,
                   copier(texte) { navigator.clipboard.writeText(texte).then(() => { this.copie = true; setTimeout(() => this.copie = false, 2000); }); } }">

        {{-- En-tête --}}
        <div class="mkt-carte mb-6 p-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="truncate text-xl font-bold text-slate-900">{{ $tunnel->nom }}</h2>
                        <x-marketing::badge :couleur="$tunnel->estPublie() ? 'vert' : 'gris'">{{ \App\Models\Marketing\Tunnel::STATUTS[$tunnel->statut] }}</x-marketing::badge>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <code class="max-w-full truncate rounded-lg bg-slate-100 px-2.5 py-1 text-xs text-slate-700">{{ $tunnel->urlPublique() }}</code>
                        <button type="button" class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold text-bleu-600 hover:bg-bleu-50" @click="copier(@js($tunnel->urlPublique()))">
                            <x-marketing::icone nom="copier" class="h-4 w-4" /> <span x-text="copie ? 'Copiée !' : 'Copier l\'URL'"></span>
                        </button>
                        @if ($tunnel->estPublie())
                            <a href="{{ $tunnel->urlPublique() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold text-bleu-600 hover:bg-bleu-50">
                                <x-marketing::icone nom="lien-externe" class="h-4 w-4" /> Ouvrir
                            </a>
                        @endif
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="mkt-btn-secondaire" @click="parametres = true"><x-marketing::icone nom="reglages" class="h-4 w-4" /> Paramètres</button>
                    <form method="POST" action="{{ route('marketing.tunnels.dupliquer', $tunnel) }}">
                        @csrf
                        <x-marketing::bouton variante="secondaire" icone="copier">Dupliquer</x-marketing::bouton>
                    </form>
                    @if ($tunnel->estPublie())
                        <form method="POST" action="{{ route('marketing.tunnels.depublier', $tunnel) }}"
                              data-confirmer="Les pages ne seront plus accessibles au public. Les liens déjà partagés afficheront une erreur." data-confirmer-titre="Repasser en brouillon ?" data-confirmer-bouton="Dépublier" data-confirmer-variante="primaire">
                            @csrf
                            <x-marketing::bouton variante="secondaire" icone="pause">Dépublier</x-marketing::bouton>
                        </form>
                    @else
                        <form method="POST" action="{{ route('marketing.tunnels.publier', $tunnel) }}">
                            @csrf
                            <x-marketing::bouton icone="lecture">Publier</x-marketing::bouton>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        {{-- Schéma du tunnel --}}
        <div class="mkt-carte p-5">
            <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="font-semibold text-slate-900">Parcours du visiteur</h3>
                    <p class="text-sm text-slate-500">Les visites sont comptées une fois par visiteur et par page.</p>
                </div>
                <button type="button" class="mkt-btn-primaire" @click="ajout = true"><x-marketing::icone nom="plus" class="h-4 w-4" /> Ajouter une page</button>
            </div>

            @if ($etapes->isEmpty())
                <x-marketing::vide icone="entonnoir" titre="Aucune page dans ce tunnel" texte="Commencez par une page de capture ou une page de vente.">
                    <button type="button" class="mkt-btn-primaire" @click="ajout = true"><x-marketing::icone nom="plus" class="h-4 w-4" /> Ajouter une page</button>
                </x-marketing::vide>
            @else
                {{-- Horizontal sur écran large, vertical sur mobile --}}
                <ol class="flex flex-col pb-4 sm:flex-row sm:overflow-x-auto">
                    @foreach ($etapes as $etape)
                        @php
                            $mesurable = isset($libelleConversion[$etape->type]);
                            $taux = $mesurable && $etape->visites_count ? \App\Services\Marketing\Format::pourcent($etape->conversions, $etape->visites_count) : null;
                        @endphp
                        <li class="flex shrink-0 flex-col items-stretch sm:flex-row">
                            <div class="flex w-full flex-col rounded-2xl border border-slate-200 bg-white shadow-carte sm:w-64">
                                <div class="flex items-center gap-2 rounded-t-2xl border-b border-slate-100 bg-slate-50/70 px-4 py-3">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-sm font-bold text-slate-500 ring-1 ring-slate-200">{{ $loop->iteration }}</span>
                                    <x-marketing::badge :couleur="$etape->couleurType()" :point="false"><x-marketing::icone :nom="$icones[$etape->type]" class="h-3.5 w-3.5" /> {{ $etape->libelleType() }}</x-marketing::badge>
                                </div>
                                <div class="flex-1 px-4 py-3">
                                    <a href="{{ route('marketing.tunnels.etapes.edit', [$tunnel, $etape]) }}" class="block truncate font-semibold text-slate-900 hover:text-bleu-600">{{ $etape->nom }}</a>
                                    <p class="truncate text-xs text-slate-500">/p/{{ $tunnel->slug }}/{{ $etape->slug }} · modèle {{ $etape->modele }}</p>
                                </div>
                                <dl class="grid grid-cols-3 border-t border-slate-100 text-center">
                                    <div class="px-2 py-3">
                                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Visites</dt>
                                        <dd class="text-lg font-bold text-slate-900">{{ number_format($etape->visites_count, 0, ',', ' ') }}</dd>
                                    </div>
                                    <div class="border-x border-slate-100 px-2 py-3" title="{{ $libelleConversion[$etape->type] ?? '' }}">
                                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Conv.</dt>
                                        <dd class="text-lg font-bold text-slate-900">{{ $mesurable ? number_format($etape->conversions, 0, ',', ' ') : '—' }}</dd>
                                    </div>
                                    <div class="px-2 py-3">
                                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Taux</dt>
                                        <dd class="text-lg font-bold {{ $taux !== null ? 'text-orange-600' : 'text-slate-300' }}">{{ $taux ?? '—' }}</dd>
                                    </div>
                                </dl>
                                <div class="flex items-center justify-between gap-1 border-t border-slate-100 px-2 py-2">
                                    <div class="flex">
                                        @foreach ([-1 => 'fleche-gauche', 1 => 'fleche-droite'] as $sens => $icone)
                                            {{-- Sur mobile (schéma vertical), les flèches pivotent : haut / bas --}}
                                            <form method="POST" action="{{ route('marketing.tunnels.etapes.deplacer', [$tunnel, $etape]) }}">
                                                @csrf
                                                <input type="hidden" name="sens" value="{{ $sens }}">
                                                <button type="submit" @disabled(($sens === -1 && $loop->parent->first) || ($sens === 1 && $loop->parent->last))
                                                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 disabled:opacity-30" title="{{ $sens === -1 ? 'Déplacer vers la gauche' : 'Déplacer vers la droite' }}">
                                                    <x-marketing::icone :nom="$icone" class="h-4 w-4 rotate-90 sm:rotate-0" />
                                                </button>
                                            </form>
                                        @endforeach
                                    </div>
                                    <div class="flex">
                                        <a href="{{ route('marketing.tunnels.etapes.apercu', [$tunnel, $etape]) }}" target="_blank" rel="noopener" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-bleu-600" title="Prévisualiser">
                                            <x-marketing::icone nom="oeil" class="h-4 w-4" />
                                        </a>
                                        <a href="{{ route('marketing.tunnels.etapes.edit', [$tunnel, $etape]) }}" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-bleu-600" title="Modifier">
                                            <x-marketing::icone nom="crayon" class="h-4 w-4" />
                                        </a>
                                        <form method="POST" action="{{ route('marketing.tunnels.etapes.destroy', [$tunnel, $etape]) }}"
                                              data-confirmer="La page « {{ $etape->nom }} » et ses statistiques seront supprimées." data-confirmer-titre="Supprimer cette page ?" data-confirmer-bouton="Supprimer">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" title="Supprimer">
                                                <x-marketing::icone nom="corbeille" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            @unless ($loop->last)
                                <div class="flex h-12 shrink-0 items-center justify-center text-orange-400 sm:h-auto sm:w-12" aria-hidden="true">
                                    <svg viewBox="0 0 48 24" class="h-6 w-12 rotate-90 sm:rotate-0" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h38m-8-8 8 8-8 8"/></svg>
                                </div>
                            @endunless
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>

        <div class="mt-6 flex justify-end">
            <form method="POST" action="{{ route('marketing.tunnels.destroy', $tunnel) }}"
                  data-confirmer="Le tunnel « {{ $tunnel->nom }} », ses pages et ses statistiques seront supprimés. Les contacts inscrits sont conservés." data-confirmer-titre="Supprimer le tunnel ?" data-confirmer-bouton="Supprimer">
                @csrf
                @method('DELETE')
                <x-marketing::bouton variante="fantome" icone="corbeille" class="text-red-600 hover:bg-red-50 hover:text-red-700">Supprimer le tunnel</x-marketing::bouton>
            </form>
        </div>

        {{-- Modale : ajouter une page --}}
        <div x-cloak x-show="ajout" x-transition.opacity @keydown.escape.window="ajout = false" class="fixed inset-0 z-[60] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="ajout = false"></div>
            <form method="POST" action="{{ route('marketing.tunnels.etapes.store', $tunnel) }}" novalidate x-data="{ type: @js(old('type', 'capture')), modele: @js(old('modele', 'A')) }"
                  class="relative max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-flottant">
                @csrf
                <input type="hidden" name="_formulaire" value="ajout">
                <div class="border-b border-slate-100 px-6 py-4"><h2 class="text-base font-semibold text-slate-900">Ajouter une page</h2></div>
                <div class="space-y-5 p-6">
                    <div>
                        <span class="mkt-label">Type de page</span>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (\App\Models\Marketing\EtapeTunnel::TYPES as $cle => $libelle)
                                @php($actif = in_array($cle, \App\Models\Marketing\EtapeTunnel::TYPES_ACTIFS, true))
                                <label @class(['flex items-center gap-3 rounded-xl border px-3 py-3 text-sm transition', 'cursor-pointer' => $actif, 'cursor-not-allowed border-slate-200 opacity-50' => ! $actif])
                                       @if ($actif) :class="type === @js($cle) ? 'border-orange-300 bg-orange-50/60' : 'border-slate-200 hover:bg-slate-50'" @endif>
                                    <input type="radio" name="type" value="{{ $cle }}" x-model="type" @disabled(! $actif) class="h-4 w-4 border-slate-300 text-orange-500 focus:ring-orange-500">
                                    <x-marketing::icone :nom="$icones[$cle]" class="h-5 w-5 text-slate-400" />
                                    <span class="font-medium text-slate-700">{{ $libelle }}</span>
                                    @unless ($actif)<span class="ml-auto rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-slate-500">Bientôt</span>@endunless
                                </label>
                            @endforeach
                        </div>
                        @error('type')<p class="mkt-erreur">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="nom-page" class="mkt-label">Nom de la page</label>
                        <input id="nom-page" name="nom" type="text" value="{{ old('_formulaire') === 'ajout' ? old('nom') : '' }}" maxlength="255" placeholder="ex. Offre rentrée"
                               @class(['mkt-input', 'mkt-input-erreur' => $ouvrirAjout && $errors->has('nom')])>
                        @if ($ouvrirAjout) @error('nom')<p class="mkt-erreur">{{ $message }}</p>@enderror @endif
                    </div>
                    <div>
                        <span class="mkt-label">Modèle</span>
                        @foreach (\App\Services\Marketing\ModelesTunnel::MODELES as $typeModele => $modeles)
                            <div class="grid gap-2 sm:grid-cols-2" x-show="type === @js($typeModele)">
                                @foreach ($modeles as $cle => $infos)
                                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border px-3 py-3 text-sm transition"
                                           :class="modele === @js($cle) ? 'border-orange-300 bg-orange-50/60' : 'border-slate-200 hover:bg-slate-50'">
                                        <input type="radio" name="modele" value="{{ $cle }}" x-model="modele" class="mt-0.5 h-4 w-4 border-slate-300 text-orange-500 focus:ring-orange-500">
                                        <span>
                                            <span class="block font-semibold text-slate-800">{{ $infos['nom'] }}</span>
                                            <span class="block text-slate-500">{{ $infos['description'] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 sm:flex-row sm:justify-end">
                    <button type="button" class="mkt-btn-secondaire" @click="ajout = false">Annuler</button>
                    <x-marketing::bouton icone="plus">Ajouter et personnaliser</x-marketing::bouton>
                </div>
            </form>
        </div>

        {{-- Modale : paramètres du tunnel --}}
        <div x-cloak x-show="parametres" x-transition.opacity @keydown.escape.window="parametres = false" class="fixed inset-0 z-[60] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="parametres = false"></div>
            <form method="POST" action="{{ route('marketing.tunnels.update', $tunnel) }}" novalidate class="relative w-full max-w-lg rounded-2xl bg-white shadow-flottant">
                @csrf
                @method('PUT')
                <input type="hidden" name="_formulaire" value="parametres">
                <div class="border-b border-slate-100 px-6 py-4"><h2 class="text-base font-semibold text-slate-900">Paramètres du tunnel</h2></div>
                <div class="space-y-5 p-6">
                    <div>
                        <label for="nom-tunnel" class="mkt-label">Nom</label>
                        <input id="nom-tunnel" name="nom" type="text" value="{{ old('_formulaire') === 'parametres' ? old('nom') : $tunnel->nom }}" maxlength="255"
                               @class(['mkt-input', 'mkt-input-erreur' => $ouvrirParametres && $errors->has('nom')])>
                        @if ($ouvrirParametres) @error('nom')<p class="mkt-erreur">{{ $message }}</p>@enderror @endif
                    </div>
                    <div>
                        <label for="slug-tunnel" class="mkt-label">Adresse publique</label>
                        <div class="flex">
                            <span class="inline-flex items-center rounded-l-xl border border-r-0 border-slate-300 bg-slate-50 px-3 text-sm text-slate-500">/p/</span>
                            <input id="slug-tunnel" name="slug" type="text" value="{{ old('_formulaire') === 'parametres' ? old('slug') : $tunnel->slug }}" maxlength="120"
                                   @class(['mkt-input rounded-l-none', 'mkt-input-erreur' => $ouvrirParametres && $errors->has('slug')])>
                        </div>
                        @if ($ouvrirParametres) @error('slug')<p class="mkt-erreur">{{ $message }}</p>@enderror @endif
                        @if ($tunnel->estPublie())<p class="mt-1.5 text-xs text-amber-600">Attention : changer l'adresse casse les liens déjà partagés.</p>@endif
                    </div>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-6 py-4 sm:flex-row sm:justify-end">
                    <button type="button" class="mkt-btn-secondaire" @click="parametres = false">Annuler</button>
                    <x-marketing::bouton icone="coche">Enregistrer</x-marketing::bouton>
                </div>
            </form>
        </div>
    </div>
@endsection
