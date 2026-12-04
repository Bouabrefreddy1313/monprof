@extends('admin.layouts.app')

@section('titre', $offre->exists ? 'Modifier : ' . $offre->titre : ($rubrique === 'bilingues' ? 'Ajouter un atelier' : 'Ajouter un programme'))

@section('actions')
    <a href="{{ route('admin.tarifs.index', $rubrique) }}" class="adm-btn-secondaire mr-auto"><x-admin::icone nom="fleche-gauche" class="h-4 w-4" /> Retour aux tarifs</a>
@endsection

@section('contenu')
@include('admin.partials.onglets-rubrique')
@php
    $formulesInitiales = old('formules', $offre->formules->map(fn ($f) => $f->only(['id', 'libelle', 'prix', 'quantite', 'detail', 'sous_titre', 'prix_affiche',
        'unite_affichee', 'badge', 'badge_icone', 'note', 'libelle_inscription']) + ['mise_en_avant' => $f->mise_en_avant, 'actif' => $f->actif])->values()->all());
    $defaut = old('formule_par_defaut', max(0, $offre->formules->search(fn ($f) => $f->par_defaut)));
    $meta = old('meta', $offre->meta ?: [['icone' => 'fa-calendar-alt', 'label' => 'Jours & Rythme', 'texte' => ''], ['icone' => 'fa-bullseye', 'label' => 'Objectif', 'texte' => ''], ['icone' => 'fa-list-ul', 'label' => 'Au programme', 'texte' => '']]);
@endphp

<form method="POST" enctype="multipart/form-data"
      action="{{ $offre->exists ? route('admin.tarifs.update', [$rubrique, $offre]) : route('admin.tarifs.store', $rubrique) }}"
      class="space-y-6"
      x-data="{
          type: @js(old('type', $offre->type)),
          defaut: {{ (int) $defaut }},
          formules: @js($formulesInitiales),
          ajouter() { this.formules.push({ libelle: '', prix: '', quantite: '', detail: '', actif: true }); },
          retirer(i) { this.formules.splice(i, 1); if (this.defaut >= this.formules.length) this.defaut = 0; },
          monter(i) { if (i > 0) { const f = this.formules.splice(i, 1)[0]; this.formules.splice(i - 1, 0, f); } },
      }"
      x-init="if (!formules.length) ajouter()">
    @csrf
    @if ($offre->exists) @method('PUT') @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Offre --}}
        <section class="adm-carte grid grid-cols-1 gap-5 p-6 sm:grid-cols-2 xl:col-span-2">
            <h2 class="text-base font-black text-marque-bleu sm:col-span-2">{{ $rubrique === 'bilingues' ? "L'atelier" : 'Le programme' }}</h2>

            <div>
                <label class="adm-label" for="page">Page du site <span class="text-marque-orange">*</span></label>
                <select id="page" name="page" class="adm-champ" required>
                    @foreach ($pages as $cle => [, $libelle])
                        <option value="{{ $cle }}" @selected(old('page', $offre->page) === $cle)>{{ $libelle }}</option>
                    @endforeach
                </select>
            </div>

            @if ($rubrique === 'bilingues')
                <div>
                    <label class="adm-label" for="groupe_id">Groupe d'âge <span class="text-marque-orange">*</span></label>
                    <select id="groupe_id" name="groupe_id" class="adm-champ" required>
                        @foreach ($groupes as $g)
                            <option value="{{ $g->id }}" @selected((int) old('groupe_id', $offre->groupe_id) === $g->id)>{{ $g->emoji }} {{ $g->nom }} — {{ $g->tranche_age }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="adm-label" for="type">Type</label>
                    <select id="type" name="type" class="adm-champ" x-model="type">
                        <option value="atelier">Atelier avec formules au mois</option>
                        <option value="stage">Stage avec prix unique</option>
                    </select>
                </div>
            @else
                <input type="hidden" name="type" value="carte">
            @endif

            <div class="sm:col-span-2">
                <label class="adm-label" for="titre">Titre <span class="text-marque-orange">*</span></label>
                <input id="titre" name="titre" value="{{ old('titre', $offre->titre) }}" required class="adm-champ" placeholder="{{ $rubrique === 'bilingues' ? 'Atelier Hebdomadaire — 1h' : 'Programme Ivoirien' }}">
            </div>

            <div class="sm:col-span-2">
                <label class="adm-label" for="libelle_inscription">Nom envoyé à l'inscription</label>
                <input id="libelle_inscription" name="libelle_inscription" value="{{ old('libelle_inscription', $offre->libelle_inscription) }}" class="adm-champ" placeholder="Ex. Programme Ivoirien - Primaire">
                <p class="mt-1 text-xs text-slate-500">C'est ce nom qui apparaît dans les inscriptions du dashboard. Laisser vide pour utiliser le titre.</p>
            </div>

            @if ($rubrique === 'soutien')
                <div>
                    <label class="adm-label" for="couleur">Couleur de l'en-tête</label>
                    <select id="couleur" name="couleur" class="adm-champ">
                        @foreach ($couleurs as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected(old('couleur', $offre->couleur) === $valeur)>{{ $libelle }}</option>
                        @endforeach
                        @if ($offre->couleur && ! isset($couleurs[$offre->couleur]))
                            <option value="{{ $offre->couleur }}" selected>Couleur actuelle</option>
                        @endif
                    </select>
                </div>
                <div>
                    <label class="adm-label" for="icone">Icône (Font Awesome)</label>
                    <input id="icone" name="icone" value="{{ old('icone', $offre->icone) }}" class="adm-champ" placeholder="fa-flag, fa-globe, fa-flag-usa…">
                </div>
                <div>
                    <label class="adm-label" for="prix_reference">Prix affiché sur la carte (FCFA)</label>
                    <input id="prix_reference" name="prix_reference" type="number" min="0" value="{{ old('prix_reference', $offre->prix_reference) }}" class="adm-champ">
                    <p class="mt-1 text-xs text-slate-500">Vide : prix d'une séance de la formule la moins chère.</p>
                </div>
                <div>
                    <label class="adm-label" for="unite">Unité du prix affiché</label>
                    <input id="unite" name="unite" value="{{ old('unite', $offre->unite) }}" class="adm-champ" placeholder="FCFA / séance">
                </div>
                <div>
                    <label class="adm-label" for="duree">Durée</label>
                    <input id="duree" name="duree" value="{{ old('duree', $offre->duree) }}" class="adm-champ" placeholder="1h30 par séance">
                </div>
                <div>
                    <label class="adm-label" for="libelle_choix">Texte au-dessus de la liste des formules</label>
                    <input id="libelle_choix" name="libelle_choix" value="{{ old('libelle_choix', $offre->libelle_choix) }}" class="adm-champ">
                </div>
                <div class="sm:col-span-2">
                    <label class="adm-label" for="caracteristiques">Points forts (un par ligne)</label>
                    <textarea id="caracteristiques" name="caracteristiques" rows="5" class="adm-champ">{{ old('caracteristiques', implode("\n", $offre->caracteristiques ?? [])) }}</textarea>
                </div>
                <div class="flex flex-wrap items-center gap-6 sm:col-span-2">
                    <label class="inline-flex items-center gap-2 text-sm font-bold text-slate-700">
                        <input type="checkbox" name="populaire" value="1" @checked(old('populaire', $offre->populaire)) class="h-5 w-5 rounded border-slate-300 text-marque-orange focus:ring-marque-orange"> Mise en avant (badge)
                    </label>
                    <div class="flex items-center gap-2">
                        <label class="text-sm font-bold text-slate-700" for="badge">Texte du badge</label>
                        <input id="badge" name="badge" value="{{ old('badge', $offre->badge) }}" class="adm-champ w-40" placeholder="POPULAIRE">
                    </div>
                </div>
            @else
                <div>
                    <label class="adm-label" for="badge">Badge sur l'image</label>
                    <input id="badge" name="badge" value="{{ old('badge', $offre->badge) }}" class="adm-champ" placeholder="Hebdo, Immersif, Stage">
                </div>
                <div>
                    <label class="adm-label" for="image_fichier">Image</label>
                    @if ($offre->image)
                        <img src="{{ \Illuminate\Support\Str::startsWith($offre->image, ['http', '/']) ? $offre->image : asset('storage/' . $offre->image) }}" alt="" class="mb-2 h-16 w-28 rounded-lg object-cover">
                    @endif
                    <input id="image_fichier" type="file" name="image_fichier" accept="image/*" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-xl file:border-0 file:bg-marque-orange-clair file:px-4 file:py-2 file:text-sm file:font-bold file:text-marque-orange">
                </div>
                <div class="sm:col-span-2">
                    <label class="adm-label" for="image_alt">Description de l'image (accessibilité)</label>
                    <input id="image_alt" name="image_alt" value="{{ old('image_alt', $offre->image_alt) }}" class="adm-champ">
                </div>
                <div class="sm:col-span-2">
                    <p class="adm-label">Informations de l'atelier</p>
                    <div class="space-y-3">
                        @foreach ($meta as $i => $m)
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-12">
                                <input name="meta[{{ $i }}][icone]" value="{{ $m['icone'] ?? '' }}" class="adm-champ sm:col-span-2" placeholder="fa-…" aria-label="Icône">
                                <input name="meta[{{ $i }}][label]" value="{{ $m['label'] ?? '' }}" class="adm-champ sm:col-span-3" placeholder="Jours & Rythme" aria-label="Intitulé">
                                <input name="meta[{{ $i }}][texte]" value="{{ $m['texte'] ?? '' }}" class="adm-champ sm:col-span-7" placeholder="Mercredi ou samedi • 1h par semaine" aria-label="Texte">
                            </div>
                        @endforeach
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-12">
                            <input name="meta[{{ count($meta) }}][icone]" class="adm-champ sm:col-span-2" placeholder="fa-…" aria-label="Icône">
                            <input name="meta[{{ count($meta) }}][label]" class="adm-champ sm:col-span-3" placeholder="Nouvelle information" aria-label="Intitulé">
                            <input name="meta[{{ count($meta) }}][texte]" class="adm-champ sm:col-span-7" placeholder="(facultatif)" aria-label="Texte">
                        </div>
                    </div>
                </div>
                <div>
                    <label class="adm-label" for="libelle_choix">Titre du bloc de prix</label>
                    <input id="libelle_choix" name="libelle_choix" value="{{ old('libelle_choix', $offre->libelle_choix) }}" class="adm-champ" placeholder="Formules Hebdo">
                </div>
                <div>
                    <label class="adm-label" for="duree">Précision à droite du titre</label>
                    <input id="duree" name="duree" value="{{ old('duree', $offre->duree) }}" class="adm-champ" placeholder="1h / semaine">
                </div>
                <div>
                    <label class="adm-label" for="icone">Icône du bloc de prix</label>
                    <input id="icone" name="icone" value="{{ old('icone', $offre->icone) }}" class="adm-champ" placeholder="fa-tags">
                </div>
            @endif
        </section>

        {{-- Publication --}}
        <aside class="space-y-6">
            <div class="adm-carte space-y-4 p-6">
                <h2 class="text-base font-black text-marque-bleu">Publication</h2>
                <label class="flex items-center gap-3 text-sm font-bold text-slate-700">
                    <input type="checkbox" name="actif" value="1" @checked(old('actif', $offre->actif)) class="h-5 w-5 rounded border-slate-300 text-marque-orange focus:ring-marque-orange">
                    Afficher sur le site
                </label>
                <div>
                    <label class="adm-label" for="ordre">Ordre d'affichage</label>
                    <input id="ordre" name="ordre" type="number" min="0" value="{{ old('ordre', $offre->ordre) }}" class="adm-champ">
                </div>
                <button class="adm-btn-primaire w-full">Enregistrer</button>
            </div>
        </aside>
    </div>

    {{-- Formules --}}
    <section class="adm-carte p-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-black text-marque-bleu">Formules et prix</h2>
                <p class="text-xs text-slate-500" x-show="type === 'carte'">Prix TOTAL de chaque formule. La formule cochée « par défaut » est présélectionnée dans la liste.</p>
                <p class="text-xs text-slate-500" x-show="type === 'atelier'">« Prix total » est envoyé à l'inscription ; « prix affiché » est le grand chiffre de la carte (ex. prix par mois).</p>
                <p class="text-xs text-slate-500" x-show="type === 'stage'">Un stage a normalement une seule formule.</p>
            </div>
            <button type="button" @click="ajouter()" class="adm-btn-secondaire adm-btn-sm"><x-admin::icone nom="plus" class="h-4 w-4" /> Ajouter une formule</button>
        </div>

        <div class="space-y-3">
            <template x-for="(f, i) in formules" :key="i">
                <div class="rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200">
                    <input type="hidden" :name="`formules[${i}][id]`" :value="f.id ?? ''">
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                        <div class="md:col-span-4">
                            <label class="adm-label text-xs" :for="`f-lib-${i}`" x-text="type === 'stage' ? 'Titre du stage' : 'Nom de la formule'"></label>
                            <input :id="`f-lib-${i}`" :name="`formules[${i}][libelle]`" x-model="f.libelle" required class="adm-champ" placeholder="Formule Essentielle (4 séances)">
                        </div>
                        <div class="md:col-span-2" x-show="type === 'carte'">
                            <label class="adm-label text-xs" :for="`f-qte-${i}`">Nb de séances</label>
                            <input :id="`f-qte-${i}`" type="number" min="1" :name="`formules[${i}][quantite]`" x-model="f.quantite" class="adm-champ">
                        </div>
                        <div class="md:col-span-2">
                            <label class="adm-label text-xs" :for="`f-prix-${i}`">Prix total (FCFA)</label>
                            <input :id="`f-prix-${i}`" type="number" min="0" :name="`formules[${i}][prix]`" x-model="f.prix" required class="adm-champ font-bold">
                        </div>
                        <div class="md:col-span-2" x-show="type !== 'carte'">
                            <label class="adm-label text-xs" :for="`f-aff-${i}`">Prix affiché</label>
                            <input :id="`f-aff-${i}`" type="number" min="0" :name="`formules[${i}][prix_affiche]`" x-model="f.prix_affiche" class="adm-champ" placeholder="= prix total">
                        </div>
                        <div class="md:col-span-2" x-show="type !== 'carte'">
                            <label class="adm-label text-xs" :for="`f-unite-${i}`">Unité affichée</label>
                            <input :id="`f-unite-${i}`" :name="`formules[${i}][unite_affichee]`" x-model="f.unite_affichee" class="adm-champ" placeholder="FCFA/mois">
                        </div>
                        <div class="md:col-span-2">
                            <label class="adm-label text-xs" :for="`f-det-${i}`">Détail (inscription)</label>
                            <input :id="`f-det-${i}`" :name="`formules[${i}][detail]`" x-model="f.detail" class="adm-champ" placeholder="4 séances">
                        </div>
                        <div class="md:col-span-4" x-show="type !== 'carte'">
                            <label class="adm-label text-xs" :for="`f-sous-${i}`" x-text="type === 'stage' ? 'Description' : 'Sous-titre'"></label>
                            <input :id="`f-sous-${i}`" :name="`formules[${i}][sous_titre]`" x-model="f.sous_titre" class="adm-champ" placeholder="Vide = « Soit X FCFA »">
                        </div>
                        <div class="md:col-span-3" x-show="type !== 'carte'">
                            <label class="adm-label text-xs" :for="`f-badge-${i}`">Badge</label>
                            <input :id="`f-badge-${i}`" :name="`formules[${i}][badge]`" x-model="f.badge" class="adm-champ" placeholder="1 mois offert !">
                        </div>
                        <div class="md:col-span-2" x-show="type !== 'carte'">
                            <label class="adm-label text-xs" :for="`f-bico-${i}`">Icône du badge</label>
                            <input :id="`f-bico-${i}`" :name="`formules[${i}][badge_icone]`" x-model="f.badge_icone" class="adm-champ" placeholder="fa-gift">
                        </div>
                        <div class="md:col-span-3" x-show="type === 'stage'">
                            <label class="adm-label text-xs" :for="`f-note-${i}`">Note sous le prix</label>
                            <input :id="`f-note-${i}`" :name="`formules[${i}][note]`" x-model="f.note" class="adm-champ" placeholder="Tarif tout compris par stage">
                        </div>
                        <div class="md:col-span-6">
                            <label class="adm-label text-xs" :for="`f-insc-${i}`">Nom envoyé à l'inscription (facultatif)</label>
                            <input :id="`f-insc-${i}`" :name="`formules[${i}][libelle_inscription]`" x-model="f.libelle_inscription" class="adm-champ" placeholder="Vide = nom de l'offre">
                        </div>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-5 text-sm font-semibold text-slate-700">
                        <label class="inline-flex items-center gap-2" x-show="type === 'carte'">
                            <input type="radio" name="formule_par_defaut" :value="i" x-model.number="defaut" class="border-slate-300 text-marque-orange focus:ring-marque-orange"> Par défaut
                        </label>
                        <label class="inline-flex items-center gap-2" x-show="type === 'atelier'">
                            <input type="checkbox" :name="`formules[${i}][mise_en_avant]`" value="1" :checked="f.mise_en_avant" class="rounded border-slate-300 text-marque-orange focus:ring-marque-orange"> Mise en avant
                        </label>
                        <label class="inline-flex items-center gap-2">
                            <input type="checkbox" :name="`formules[${i}][actif]`" value="1" :checked="f.actif ?? true" class="rounded border-slate-300 text-marque-orange focus:ring-marque-orange"> Affichée
                        </label>
                        <span class="ml-auto flex gap-1">
                            <button type="button" @click="monter(i)" x-show="i > 0" class="rounded-lg p-1.5 text-slate-400 hover:bg-white hover:text-marque-bleu" title="Monter"><x-admin::icone nom="fleche-haut" class="h-4 w-4" /></button>
                            <button type="button" @click="retirer(i)" class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" title="Retirer cette formule"><x-admin::icone nom="corbeille" class="h-4 w-4" /></button>
                        </span>
                    </div>
                </div>
            </template>
        </div>

        <div class="mt-6 flex justify-end gap-2">
            <a href="{{ route('admin.tarifs.index', $rubrique) }}" class="adm-btn-secondaire">Annuler</a>
            <button class="adm-btn-primaire">Enregistrer</button>
        </div>
    </section>
</form>
@endsection
