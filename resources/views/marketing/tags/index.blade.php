@extends('marketing.layouts.app')

@section('titre', 'Tags & listes')
@section('sous-titre', 'Les tags qualifient vos contacts (intérêt, niveau, source…) ; les listes regroupent les destinataires de vos envois.')

@php
    // Réouverture de la modale après une erreur de validation.
    $modaleInitiale = old('_modale') ? [
        'type' => old('_modale'),
        'id' => old('_id') ? (int) old('_id') : null,
        'nom' => old('nom', ''),
        'couleur' => old('couleur', 'orange'),
        'description' => old('description', ''),
    ] : null;
    $urls = [
        'tag' => ['creer' => route('marketing.tags.store'), 'modifier' => route('marketing.tags.update', '__ID__')],
        'liste' => ['creer' => route('marketing.listes.store'), 'modifier' => route('marketing.listes.update', '__ID__')],
    ];
@endphp

@section('contenu')
<div x-data="{
        modale: @js($modaleInitiale),
        urls: @js($urls),
        ouvrir(type, element = null) {
            this.modale = { type, id: element?.id ?? null, nom: element?.nom ?? '', couleur: element?.couleur ?? 'orange', description: element?.description ?? '' };
            this.$nextTick(() => this.$refs.champNom?.focus());
        },
        get action() {
            if (!this.modale) return '';
            return this.modale.id ? this.urls[this.modale.type].modifier.replace('__ID__', this.modale.id) : this.urls[this.modale.type].creer;
        },
     }">
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">

        {{-- ===== TAGS ===== --}}
        <div class="mkt-carte">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-semibold text-slate-900">Tags</h2>
                    <p class="mt-0.5 text-sm text-slate-500">{{ $tags->count() }} tag{{ $tags->count() > 1 ? 's' : '' }}</p>
                </div>
                <button type="button" class="mkt-btn-primaire px-3 py-2" @click="ouvrir('tag')"><x-marketing::icone nom="plus" class="h-4 w-4" /> Nouveau tag</button>
            </div>

            @if ($tags->isEmpty())
                <x-marketing::vide icone="etiquette" titre="Aucun tag" texte="Créez des tags comme « Parent », « Lycée », « Entreprise » ou « Prospect chaud ».">
                    <button type="button" class="mkt-btn-primaire" @click="ouvrir('tag')"><x-marketing::icone nom="plus" class="h-4 w-4" /> Créer un tag</button>
                </x-marketing::vide>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($tags as $tag)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <x-marketing::badge :couleur="$tag->couleur" :point="false">{{ $tag->nom }}</x-marketing::badge>
                            <a href="{{ route('marketing.contacts.index', ['tag' => $tag->id]) }}" class="mkt-lien ml-auto whitespace-nowrap text-sm">
                                {{ number_format($tag->contacts_count, 0, ',', ' ') }} contact{{ $tag->contacts_count > 1 ? 's' : '' }}
                            </a>
                            <div class="flex shrink-0 gap-1">
                                <button type="button" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-bleu-600" title="Modifier"
                                        @click="ouvrir('tag', @js($tag->only(['id', 'nom', 'couleur'])))">
                                    <x-marketing::icone nom="crayon" class="h-4 w-4" />
                                </button>
                                <form method="POST" action="{{ route('marketing.tags.destroy', $tag) }}"
                                      data-confirmer="Le tag « {{ $tag->nom }} » sera retiré de {{ $tag->contacts_count }} contact(s). Les contacts sont conservés."
                                      data-confirmer-titre="Supprimer ce tag ?" data-confirmer-bouton="Supprimer">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-red-600" title="Supprimer">
                                        <x-marketing::icone nom="corbeille" class="h-4 w-4" />
                                    </button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- ===== LISTES ===== --}}
        <div class="mkt-carte">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-semibold text-slate-900">Listes</h2>
                    <p class="mt-0.5 text-sm text-slate-500">{{ $listes->count() }} liste{{ $listes->count() > 1 ? 's' : '' }}</p>
                </div>
                <button type="button" class="mkt-btn-bleu px-3 py-2" @click="ouvrir('liste')"><x-marketing::icone nom="plus" class="h-4 w-4" /> Nouvelle liste</button>
            </div>

            @if ($listes->isEmpty())
                <x-marketing::vide icone="liste" titre="Aucune liste" texte="Par exemple « Newsletter parents » ou « Entreprises – formations ».">
                    <button type="button" class="mkt-btn-bleu" @click="ouvrir('liste')"><x-marketing::icone nom="plus" class="h-4 w-4" /> Créer une liste</button>
                </x-marketing::vide>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($listes as $liste)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-bleu-50 text-bleu-600"><x-marketing::icone nom="liste" class="h-5 w-5" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-800">{{ $liste->nom }}</p>
                                @if ($liste->description)
                                    <p class="truncate text-xs text-slate-500">{{ $liste->description }}</p>
                                @endif
                            </div>
                            <a href="{{ route('marketing.contacts.index', ['liste' => $liste->id]) }}" class="mkt-lien whitespace-nowrap text-sm">
                                {{ number_format($liste->contacts_count, 0, ',', ' ') }} contact{{ $liste->contacts_count > 1 ? 's' : '' }}
                            </a>
                            <div class="flex shrink-0 gap-1">
                                <button type="button" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-bleu-600" title="Modifier"
                                        @click="ouvrir('liste', @js($liste->only(['id', 'nom', 'description'])))">
                                    <x-marketing::icone nom="crayon" class="h-4 w-4" />
                                </button>
                                <form method="POST" action="{{ route('marketing.listes.destroy', $liste) }}"
                                      data-confirmer="La liste « {{ $liste->nom }} » sera supprimée. Ses {{ $liste->contacts_count }} contact(s) sont conservés."
                                      data-confirmer-titre="Supprimer cette liste ?" data-confirmer-bouton="Supprimer">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-red-600" title="Supprimer">
                                        <x-marketing::icone nom="corbeille" class="h-4 w-4" />
                                    </button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    {{-- ===== Modale création / modification ===== --}}
    <div x-cloak x-show="modale" x-transition.opacity @keydown.escape.window="modale = null"
         class="fixed inset-0 z-[60] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="modale = null"></div>
        <template x-if="modale">
            <form method="POST" :action="action" novalidate class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-flottant">
                @csrf
                <input type="hidden" name="_method" :value="modale.id ? 'PUT' : 'POST'">
                <input type="hidden" name="_modale" :value="modale.type">
                <input type="hidden" name="_id" :value="modale.id ?? ''">

                <h2 class="text-base font-semibold text-slate-900"
                    x-text="{ 'tag-0': 'Nouveau tag', 'tag-1': 'Modifier le tag', 'liste-0': 'Nouvelle liste', 'liste-1': 'Modifier la liste' }[modale.type + '-' + (modale.id ? 1 : 0)]"></h2>

                <div class="mt-5 space-y-4">
                    <div>
                        <label for="nom" class="mkt-label">Nom</label>
                        <input id="nom" name="nom" type="text" x-model="modale.nom" x-ref="champNom" maxlength="150"
                               @class(['mkt-input', 'mkt-input-erreur' => $errors->has('nom')])>
                        @error('nom')<p class="mkt-erreur">{{ $message }}</p>@enderror
                    </div>

                    <div x-show="modale.type === 'tag'">
                        <span class="mkt-label">Couleur</span>
                        <div class="flex flex-wrap gap-2">
                            @foreach (\App\Models\Marketing\Tag::COULEURS as $cle => $libelle)
                                <label class="cursor-pointer">
                                    <input type="radio" name="couleur" value="{{ $cle }}" x-model="modale.couleur" class="peer sr-only">
                                    <span class="inline-flex rounded-full ring-2 ring-transparent ring-offset-2 peer-checked:ring-slate-400 peer-focus-visible:ring-orange-500">
                                        <x-marketing::badge :couleur="$cle" :point="false">{{ $libelle }}</x-marketing::badge>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('couleur')<p class="mkt-erreur">{{ $message }}</p>@enderror
                    </div>

                    <div x-show="modale.type === 'liste'">
                        <label for="description" class="mkt-label">Description <span class="font-normal text-slate-400">(facultatif)</span></label>
                        <textarea id="description" name="description" rows="3" x-model="modale.description" maxlength="1000"
                                  @class(['mkt-input', 'mkt-input-erreur' => $errors->has('description')])></textarea>
                        @error('description')<p class="mkt-erreur">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" class="mkt-btn-secondaire" @click="modale = null">Annuler</button>
                    <x-marketing::bouton icone="coche">Enregistrer</x-marketing::bouton>
                </div>
            </form>
        </template>
    </div>
</div>
@endsection
