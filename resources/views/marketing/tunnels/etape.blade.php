@extends('marketing.layouts.app')

@section('titre', $etape->nom)

@push('styles')
    @vite('resources/js/marketing-editeur.js')
@endpush

@php
    $modeles = \App\Services\Marketing\ModelesTunnel::MODELES[$etape->type] ?? [];
    $champsFormulaire = ['prenom' => 'Prénom', 'nom' => 'Nom', 'telephone' => 'Téléphone', 'entreprise' => 'Entreprise'];
    $tagsChoisis = array_map('intval', old('tags', $etape->c('reglages.tags', [])));
    $action = old('contenu.reglages.action', $etape->c('reglages.action', 'suivante'));
@endphp

@section('contenu')
    <a href="{{ route('marketing.tunnels.show', $tunnel) }}" class="mkt-lien mb-4 inline-flex items-center gap-1.5 text-sm">
        <x-marketing::icone nom="fleche-gauche" class="h-4 w-4" /> {{ $tunnel->nom }}
    </a>

    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <p class="flex items-center gap-2 font-semibold"><x-marketing::icone nom="alerte" class="h-5 w-5 text-red-500" /> La page n'a pas été enregistrée :</p>
            <ul class="mt-2 list-disc space-y-0.5 pl-9">
                @foreach (array_slice($errors->all(), 0, 8) as $message)<li>{{ $message }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('marketing.tunnels.etapes.update', [$tunnel, $etape]) }}" enctype="multipart/form-data" novalidate
          class="grid grid-cols-1 gap-6 pb-20 xl:grid-cols-3 xl:pb-0" x-data="{ modifie: false }" @input="modifie = true" @change="modifie = true">
        @csrf
        @method('PUT')
        <input type="hidden" name="modele" value="{{ $etape->modele }}">

        {{-- Mobile : enregistrement toujours accessible en bas de l'écran --}}
        <div class="fixed inset-x-0 bottom-0 z-30 flex gap-2 border-t border-slate-200 bg-white/95 p-3 backdrop-blur xl:hidden">
            <a href="{{ route('marketing.tunnels.etapes.apercu', [$tunnel, $etape]) }}" target="_blank" rel="noopener" class="mkt-btn-secondaire px-3" title="Prévisualiser">
                <x-marketing::icone nom="lien-externe" class="h-4 w-4" />
            </a>
            <x-marketing::bouton icone="coche" class="flex-1">Enregistrer</x-marketing::bouton>
        </div>

        {{-- ===== Contenu ===== --}}
        <div class="space-y-6 xl:col-span-2">
            @foreach ($blocs as $titreBloc => $champs)
                <div class="mkt-carte">
                    <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">{{ $titreBloc }}</h2></div>
                    <div class="space-y-5 p-5">
                        @foreach ($champs as $cle => $champ)
                            @include('marketing.tunnels._champ')
                        @endforeach
                    </div>
                </div>
            @endforeach

            {{-- Formulaire de capture --}}
            @if ($etape->type === 'capture')
                <div class="mkt-carte">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h2 class="font-semibold text-slate-900">Champs du formulaire</h2>
                        <p class="mt-0.5 text-sm text-slate-500">L'e-mail est toujours demandé. Anti-spam : champ piège invisible et 5 envois par minute maximum par visiteur.</p>
                    </div>
                    <div class="space-y-4 p-5">
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach ($champsFormulaire as $cle => $libelle)
                                <div>
                                    <label for="champ-form-{{ $cle }}" class="mkt-label">{{ $libelle }}</label>
                                    <select id="champ-form-{{ $cle }}" name="contenu[reglages][champs][{{ $cle }}]" class="mkt-input">
                                        @foreach (['masque' => 'Ne pas demander', 'facultatif' => 'Facultatif', 'obligatoire' => 'Obligatoire'] as $valeur => $texte)
                                            <option value="{{ $valeur }}" @selected(old("contenu.reglages.champs.$cle", $etape->c("reglages.champs.$cle", 'masque')) === $valeur)>{{ $texte }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>
                        <div>
                            <label for="consentement" class="mkt-label">Texte de la case de consentement (obligatoire à cocher)</label>
                            <input id="consentement" name="contenu[reglages][consentement_texte]" type="text" maxlength="500"
                                   value="{{ old('contenu.reglages.consentement_texte', $etape->c('reglages.consentement_texte')) }}"
                                   @class(['mkt-input', 'mkt-input-erreur' => $errors->has('contenu.reglages.consentement_texte')])>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- ===== Colonne de réglages ===== --}}
        <div class="space-y-6">
            <div class="mkt-carte space-y-2 p-5 xl:sticky xl:top-20">
                <x-marketing::bouton icone="coche" class="w-full">Enregistrer</x-marketing::bouton>
                <a href="{{ route('marketing.tunnels.etapes.apercu', [$tunnel, $etape]) }}" target="_blank" rel="noopener" class="mkt-btn-secondaire w-full">
                    <x-marketing::icone nom="lien-externe" class="h-4 w-4" /> Prévisualiser
                </a>
                <p x-show="modifie" x-cloak class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-700">Modifications non enregistrées : enregistrez pour les voir dans l'aperçu.</p>
                <p class="pt-1 text-xs text-slate-500">Adresse : <span class="break-all font-medium text-slate-700">/p/{{ $tunnel->slug }}/{{ $etape->slug }}</span></p>
            </div>

            <div class="mkt-carte">
                <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">Page</h2></div>
                <div class="space-y-4 p-5">
                    <div>
                        <label for="nom" class="mkt-label">Nom (dans le dashboard)</label>
                        <input id="nom" name="nom" type="text" value="{{ old('nom', $etape->nom) }}" maxlength="255" @class(['mkt-input', 'mkt-input-erreur' => $errors->has('nom')])>
                    </div>
                    <div>
                        <label for="slug" class="mkt-label">Adresse de la page</label>
                        <input id="slug" name="slug" type="text" value="{{ old('slug', $etape->slug) }}" maxlength="120" @class(['mkt-input', 'mkt-input-erreur' => $errors->has('slug')])>
                    </div>
                    <div>
                        <span class="mkt-label">Modèle</span>
                        <div class="flex gap-2">
                            <select name="modele" form="form-modele" class="mkt-input" aria-label="Modèle">
                                @foreach ($modeles as $cle => $infos)
                                    <option value="{{ $cle }}" @selected($etape->modele === $cle)>{{ $infos['nom'] }}</option>
                                @endforeach
                            </select>
                            <button type="submit" form="form-modele" class="mkt-btn-secondaire shrink-0 px-3">Changer</button>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-500">{{ $modeles[$etape->modele]['description'] ?? '' }} Enregistrez vos modifications avant de changer de modèle.</p>
                    </div>
                </div>
            </div>

            @if ($etape->type === 'capture')
                <div class="mkt-carte">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h2 class="font-semibold text-slate-900">Après l'inscription</h2>
                        <p class="mt-0.5 text-sm text-slate-500">Le contact est créé ou mis à jour (source : tunnel), puis redirigé vers la page suivante.</p>
                    </div>
                    <div class="space-y-4 p-5">
                        <div>
                            <span class="mkt-label">Tags à ajouter</span>
                            <div class="max-h-40 space-y-1.5 overflow-y-auto">
                                @forelse ($tags as $tag)
                                    <label class="flex items-center gap-2.5 text-sm">
                                        <input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id, $tagsChoisis, true)) class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                                        <x-marketing::badge :couleur="$tag->couleur" :point="false">{{ $tag->nom }}</x-marketing::badge>
                                    </label>
                                @empty
                                    <p class="text-sm text-slate-400">Aucun tag. <a href="{{ route('marketing.tags.index') }}" target="_blank" class="mkt-lien">Créer un tag</a></p>
                                @endforelse
                            </div>
                        </div>
                        <div>
                            <label for="sequence_id" class="mkt-label">Séquence à démarrer</label>
                            <select id="sequence_id" name="sequence_id" class="mkt-input">
                                <option value="">Aucune</option>
                                @foreach ($sequences as $sequence)
                                    <option value="{{ $sequence->id }}" @selected((int) old('sequence_id', $etape->c('reglages.sequence_id')) === $sequence->id)>{{ $sequence->nom }}{{ $sequence->actif ? '' : ' (inactive)' }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1.5 text-xs text-slate-500">Une séquence inactive n'inscrit personne tant qu'elle n'est pas activée.</p>
                        </div>
                    </div>
                </div>
            @endif

            @if ($etape->type === 'vente')
                <div class="mkt-carte" x-data="{ action: @js($action) }">
                    <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">Bouton d'action</h2></div>
                    <div class="space-y-3 p-5">
                        @foreach (['suivante' => 'Page suivante du tunnel', 'whatsapp' => 'Discussion WhatsApp', 'url' => 'Lien (paiement externe, page du site…)'] as $valeur => $texte)
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-3 py-2.5 text-sm" :class="action === @js($valeur) ? 'border-orange-300 bg-orange-50/60' : 'border-slate-200'">
                                <input type="radio" name="contenu[reglages][action]" value="{{ $valeur }}" x-model="action" class="h-4 w-4 border-slate-300 text-orange-500 focus:ring-orange-500">
                                <span class="font-medium text-slate-700">{{ $texte }}</span>
                            </label>
                        @endforeach
                        <label class="flex cursor-not-allowed items-center gap-3 rounded-xl border border-slate-200 px-3 py-2.5 text-sm opacity-50">
                            <input type="radio" disabled class="h-4 w-4 border-slate-300">
                            <span class="font-medium text-slate-700">Paiement en ligne intégré</span>
                            <span class="ml-auto rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-slate-500">Bientôt</span>
                        </label>
                        <div x-show="action === 'url'" x-cloak>
                            <label for="action_url" class="mkt-label">Lien</label>
                            <input id="action_url" name="contenu[reglages][action_url]" type="url" placeholder="https://monprofchezmoi-ci.com/particuliers/…"
                                   value="{{ old('contenu.reglages.action_url', $etape->c('reglages.action_url')) }}" @class(['mkt-input', 'mkt-input-erreur' => $errors->has('contenu.reglages.action_url')])>
                        </div>
                        <div x-show="action === 'whatsapp'" x-cloak class="space-y-3">
                            <div>
                                <label for="wa_numero" class="mkt-label">Numéro WhatsApp</label>
                                <input id="wa_numero" name="contenu[reglages][whatsapp_numero]" type="tel" placeholder="2250707070707"
                                       value="{{ old('contenu.reglages.whatsapp_numero', $etape->c('reglages.whatsapp_numero')) }}" @class(['mkt-input', 'mkt-input-erreur' => $errors->has('contenu.reglages.whatsapp_numero')])>
                            </div>
                            <div>
                                <label for="wa_message" class="mkt-label">Message pré-rempli</label>
                                <input id="wa_message" name="contenu[reglages][whatsapp_message]" type="text" maxlength="500"
                                       value="{{ old('contenu.reglages.whatsapp_message', $etape->c('reglages.whatsapp_message')) }}" class="mkt-input">
                            </div>
                        </div>
                        <p class="text-xs text-slate-500">Chaque clic est compté comme une conversion (une fois par visiteur).</p>
                    </div>
                </div>
            @endif

            <div class="mkt-carte">
                <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">Apparence</h2></div>
                <div class="p-5" x-data="{ couleur: @js(old('contenu.couleur_bouton', $etape->c('couleur_bouton', '#FF6B35'))) }">
                    <label for="couleur" class="mkt-label">Couleur des boutons</label>
                    <div class="flex items-center gap-3">
                        <input type="color" x-model="couleur" class="h-11 w-14 cursor-pointer rounded-lg border border-slate-300 bg-white p-1" aria-label="Choisir la couleur">
                        <input id="couleur" name="contenu[couleur_bouton]" type="text" x-model="couleur" maxlength="7" class="mkt-input font-mono uppercase">
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach (['#FF6B35' => 'Orange', '#2563EB' => 'Bleu', '#0A1628' => 'Bleu nuit', '#059669' => 'Vert', '#25D366' => 'WhatsApp'] as $hex => $libelle)
                            <button type="button" @click="couleur = @js($hex); $dispatch('change')" class="h-7 w-7 rounded-full ring-2 ring-white ring-offset-1 ring-offset-slate-200" style="background: {{ $hex }}" title="{{ $libelle }}"></button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="mkt-carte">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">Google et partage</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Titre et image affichés sur Facebook et WhatsApp.</p>
                </div>
                <div class="space-y-4 p-5">
                    <div>
                        <label for="meta_titre" class="mkt-label">Titre</label>
                        <input id="meta_titre" name="meta_titre" type="text" maxlength="255" value="{{ old('meta_titre', $etape->meta_titre) }}" placeholder="Par défaut : le titre de la page" class="mkt-input">
                    </div>
                    <div>
                        <label for="meta_description" class="mkt-label">Description</label>
                        <textarea id="meta_description" name="meta_description" rows="3" maxlength="500" placeholder="Par défaut : le sous-titre" class="mkt-input">{{ old('meta_description', $etape->meta_description) }}</textarea>
                    </div>
                    @include('marketing.tunnels._champ', ['cle' => 'image_partage', 'champ' => ['type' => 'image', 'libelle' => 'Image de partage', 'aide' => 'Idéalement 1200 × 630 px. Par défaut : l\'image principale.']])
                </div>
            </div>
        </div>
    </form>

    <form id="form-modele" method="POST" action="{{ route('marketing.tunnels.etapes.modele', [$tunnel, $etape]) }}" class="hidden"
          data-confirmer="Les textes communs sont gardés, les nouveaux champs reçoivent un contenu d'exemple. Les modifications non enregistrées seront perdues."
          data-confirmer-titre="Changer de modèle ?" data-confirmer-bouton="Changer" data-confirmer-variante="primaire">
        @csrf
    </form>
@endsection
