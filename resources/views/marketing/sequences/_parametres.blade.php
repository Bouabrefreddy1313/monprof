{{-- Champs des paramètres d'une séquence (création et modale de modification). Variables : $sequence, $tags, $listes --}}
@php
    $declencheur = old('declencheur', $sequence->declencheur ?? 'tag_ajoute');
@endphp
<div class="space-y-5" x-data="{ declencheur: @js($declencheur) }">
    <div>
        <label for="nom" class="mkt-label">Nom <span class="text-orange-500">*</span></label>
        <input id="nom" name="nom" type="text" value="{{ old('nom', $sequence->nom) }}" maxlength="255" placeholder="ex. Bienvenue – nouveaux parents"
               @class(['mkt-input', 'mkt-input-erreur' => $errors->has('nom')])>
        @error('nom')<p class="mkt-erreur">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="description" class="mkt-label">Description <span class="font-normal text-slate-400">(facultatif)</span></label>
        <textarea id="description" name="description" rows="2" maxlength="1000" placeholder="Objectif de la séquence, public visé…"
                  @class(['mkt-input', 'mkt-input-erreur' => $errors->has('description')])>{{ old('description', $sequence->description) }}</textarea>
        @error('description')<p class="mkt-erreur">{{ $message }}</p>@enderror
    </div>

    <div>
        <span class="mkt-label">Déclencheur : qui est inscrit automatiquement ?</span>
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
            @foreach (\App\Models\Marketing\Sequence::DECLENCHEURS as $cle => $libelle)
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border px-4 py-3 text-sm transition"
                       :class="declencheur === @js($cle) ? 'border-orange-300 bg-orange-50/60' : 'border-slate-200 hover:bg-slate-50'">
                    <input type="radio" name="declencheur" value="{{ $cle }}" x-model="declencheur" class="mt-0.5 h-4 w-4 border-slate-300 text-orange-500 focus:ring-orange-500">
                    <span class="font-medium text-slate-700">{{ $libelle }}</span>
                </label>
            @endforeach
        </div>
        @error('declencheur')<p class="mkt-erreur">{{ $message }}</p>@enderror
    </div>

    <div x-show="declencheur === 'tag_ajoute'" x-cloak>
        <label for="tag_id" class="mkt-label">Tag déclencheur</label>
        <select id="tag_id" name="tag_id" @class(['mkt-input', 'mkt-input-erreur' => $errors->has('declencheur_id')])>
            <option value="">Choisir un tag…</option>
            @foreach ($tags as $tag)
                <option value="{{ $tag->id }}" @selected((int) old('tag_id', $sequence->declencheur === 'tag_ajoute' ? $sequence->declencheur_id : null) === $tag->id)>{{ $tag->nom }}</option>
            @endforeach
        </select>
        <p class="mt-1.5 text-xs text-slate-500">Dès que ce tag est ajouté à un contact abonné (à la main, par import, depuis une campagne ou un tunnel), il est inscrit.</p>
    </div>

    <div x-show="declencheur === 'inscription_liste'" x-cloak>
        <label for="liste_id" class="mkt-label">Liste déclencheuse</label>
        <select id="liste_id" name="liste_id" @class(['mkt-input', 'mkt-input-erreur' => $errors->has('declencheur_id')])>
            <option value="">Choisir une liste…</option>
            @foreach ($listes as $liste)
                <option value="{{ $liste->id }}" @selected((int) old('liste_id', $sequence->declencheur === 'inscription_liste' ? $sequence->declencheur_id : null) === $liste->id)>{{ $liste->nom }}</option>
            @endforeach
        </select>
    </div>

    <div x-show="declencheur === 'formulaire_tunnel'" x-cloak>
        <label for="etape_tunnel_id" class="mkt-label">Page de capture</label>
        <select id="etape_tunnel_id" name="etape_tunnel_id" @class(['mkt-input', 'mkt-input-erreur' => $errors->has('declencheur_id')])>
            <option value="">Choisir une page…</option>
            @foreach (\App\Models\Marketing\EtapeTunnel::with('tunnel')->where('type', 'capture')->orderBy('funnel_id')->orderBy('ordre')->get() as $page)
                <option value="{{ $page->id }}" @selected((int) old('etape_tunnel_id', $sequence->declencheur === 'formulaire_tunnel' ? $sequence->declencheur_id : null) === $page->id)>{{ $page->tunnel->nom }} › {{ $page->nom }}</option>
            @endforeach
        </select>
        <p class="mt-1.5 text-xs text-slate-500">Chaque personne qui remplit le formulaire de cette page est inscrite. Vous pouvez aussi choisir la séquence directement dans les réglages de la page.</p>
    </div>
    <p x-show="declencheur === 'manuel'" x-cloak class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600">
        Inscrivez des contacts depuis la liste des contacts (sélection puis « Inscrire à une séquence »), depuis leur fiche ou lors d'un import.
    </p>
    @error('declencheur_id')<p class="mkt-erreur">{{ $message }}</p>@enderror
</div>
