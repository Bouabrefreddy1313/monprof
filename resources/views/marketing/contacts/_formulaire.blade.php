{{-- Formulaire contact (création et modification). Variables : $contact, $tags, $listes, $action, $methode --}}
@php
    $tagsChoisis = old('tags', $contact->exists ? $contact->tags->pluck('id')->all() : []);
    $listesChoisies = old('listes', $contact->exists ? $contact->listes->pluck('id')->all() : []);
    $personnalises = old('custom', collect($contact->custom_fields ?? [])->map(fn ($valeur, $cle) => ['cle' => $cle, 'valeur' => $valeur])->values()->all());
    $champs = [
        ['email', 'Adresse e-mail', 'email', true, 'sm:col-span-2'],
        ['prenom', 'Prénom', 'text', false, ''],
        ['nom', 'Nom', 'text', false, ''],
        ['telephone', 'Téléphone', 'tel', false, ''],
        ['ville', 'Ville', 'text', false, ''],
        ['entreprise', 'Entreprise', 'text', false, ''],
        ['poste', 'Poste', 'text', false, ''],
    ];
@endphp

<form method="POST" action="{{ $action }}" novalidate class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    @csrf
    @method($methode)

    <div class="space-y-6 xl:col-span-2">
        <div class="mkt-carte">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Informations</h2>
            </div>
            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">
                @foreach ($champs as [$nom, $libelle, $type, $obligatoire, $classe])
                    <div class="{{ $classe }}">
                        <label for="{{ $nom }}" class="mkt-label">{{ $libelle }} @if ($obligatoire)<span class="text-orange-500">*</span>@endif</label>
                        <input id="{{ $nom }}" name="{{ $nom }}" type="{{ $type }}" value="{{ old($nom, $contact->$nom) }}"
                               @if ($nom === 'email') autocomplete="off" @endif
                               @class(['mkt-input', 'mkt-input-erreur' => $errors->has($nom)])>
                        @error($nom)<p class="mkt-erreur">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Champs personnalisés --}}
        <div class="mkt-carte" x-data="{ lignes: @js($personnalises) }">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-semibold text-slate-900">Champs personnalisés</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Informations libres : niveau scolaire, classe, centre d'intérêt…</p>
                </div>
                <button type="button" class="mkt-btn-secondaire px-3 py-2" @click="lignes.push({ cle: '', valeur: '' })">
                    <x-marketing::icone nom="plus" class="h-4 w-4" /> Ajouter
                </button>
            </div>
            <div class="space-y-3 p-5">
                <template x-for="(ligne, i) in lignes" :key="i">
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <input type="text" :name="`custom[${i}][cle]`" x-model="ligne.cle" placeholder="Nom du champ" class="mkt-input sm:w-56" aria-label="Nom du champ">
                        <input type="text" :name="`custom[${i}][valeur]`" x-model="ligne.valeur" placeholder="Valeur" class="mkt-input flex-1" aria-label="Valeur">
                        <button type="button" class="mkt-btn-fantome px-3" @click="lignes.splice(i, 1)" title="Retirer">
                            <x-marketing::icone nom="corbeille" class="h-4 w-4" />
                        </button>
                    </div>
                </template>
                <p x-show="lignes.length === 0" class="text-sm text-slate-400">Aucun champ personnalisé.</p>
                @error('custom_fields')<p class="mkt-erreur">{{ $message }}</p>@enderror
                @error('custom_fields.*')<p class="mkt-erreur">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    <div class="space-y-6">
        <div class="mkt-carte p-5">
            <label for="statut" class="mkt-label">Statut</label>
            <select id="statut" name="statut" @class(['mkt-input', 'mkt-input-erreur' => $errors->has('statut')])>
                @foreach (\App\Models\Marketing\Contact::STATUTS as $cle => $libelle)
                    <option value="{{ $cle }}" @selected(old('statut', $contact->statut) === $cle)>{{ $libelle }}</option>
                @endforeach
            </select>
            @error('statut')<p class="mkt-erreur">{{ $message }}</p>@enderror
            <p class="mt-2 text-xs text-slate-500">Seuls les contacts « Abonné » reçoivent les e-mails marketing.</p>
        </div>

        <div class="mkt-carte">
            <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">Tags</h2></div>
            <div class="max-h-60 space-y-2 overflow-y-auto p-5">
                @forelse ($tags as $tag)
                    <label class="flex items-center gap-2.5 text-sm">
                        <input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id, $tagsChoisis))
                               class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                        <x-marketing::badge :couleur="$tag->couleur" :point="false">{{ $tag->nom }}</x-marketing::badge>
                    </label>
                @empty
                    <p class="text-sm text-slate-400">Aucun tag. <a href="{{ route('marketing.tags.index') }}" class="mkt-lien">Créer des tags</a></p>
                @endforelse
                @error('tags.*')<p class="mkt-erreur">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="mkt-carte">
            <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">Listes</h2></div>
            <div class="max-h-60 space-y-2 overflow-y-auto p-5">
                @forelse ($listes as $liste)
                    <label class="flex items-center gap-2.5 text-sm text-slate-700">
                        <input type="checkbox" name="listes[]" value="{{ $liste->id }}" @checked(in_array($liste->id, $listesChoisies))
                               class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                        {{ $liste->nom }}
                    </label>
                @empty
                    <p class="text-sm text-slate-400">Aucune liste. <a href="{{ route('marketing.tags.index') }}" class="mkt-lien">Créer des listes</a></p>
                @endforelse
                @error('listes.*')<p class="mkt-erreur">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="flex flex-col gap-2">
            <x-marketing::bouton icone="coche" class="w-full">{{ $contact->exists ? 'Enregistrer les modifications' : 'Ajouter le contact' }}</x-marketing::bouton>
            <x-marketing::bouton variante="secondaire" class="w-full"
                                 :href="$contact->exists ? route('marketing.contacts.show', $contact) : route('marketing.contacts.index')">Annuler</x-marketing::bouton>
        </div>
    </div>
</form>
