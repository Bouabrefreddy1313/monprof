@extends('admin.layouts.app')

@section('titre', $demande ? 'Modifier la demande' : 'Ajouter : ' . $cfg['singulier'])

@section('actions')
    <a href="{{ $demande ? route('admin.devis.show', [$type, $demande->id]) : route('admin.devis.index', ['type' => $type]) }}" class="adm-btn-secondaire mr-auto">
        <x-admin::icone nom="fleche-gauche" class="h-4 w-4" /> Retour
    </a>
@endsection

@section('contenu')
<form method="POST" action="{{ $demande ? route('admin.devis.update', [$type, $demande->id]) : route('admin.devis.store', $type) }}"
      class="adm-carte mx-auto grid max-w-3xl grid-cols-1 gap-5 p-6 sm:grid-cols-2 sm:p-8">
    @csrf
    @if ($demande) @method('PUT') @endif

    @foreach ($cfg['champs'] as $colonne => [$libelle, $regles])
        @php($requis = in_array('required', $regles, true))
        @php($valeur = old($colonne, $demande->$colonne ?? ''))
        <div class="{{ in_array($colonne, ['besoins', 'cours_id', 'titre'], true) ? 'sm:col-span-2' : '' }}">
            <label for="{{ $colonne }}" class="adm-label">{{ $libelle }} @if ($requis)<span class="text-marque-orange">*</span>@endif</label>

            @if ($colonne === 'cours_id')
                {{-- Recherche parmi les 7 000+ formations entreprises --}}
                <div class="relative" x-data="rechercheCours(@js(route('admin.devis.cours')), @js($valeur ?: null), @js($coursTitre ?? ''))" @click.outside="ouvert = false">
                    <input type="hidden" name="cours_id" :value="id ?? ''">
                    <input id="cours_id" type="text" x-model="q" @input="chercher()" @focus="resultats.length && (ouvert = true)" class="adm-champ pr-10"
                           placeholder="Tapez au moins 2 lettres du titre de la formation…" autocomplete="off">
                    <button type="button" x-show="q" @click="vider()" class="absolute inset-y-0 right-0 px-3 text-slate-400 hover:text-slate-600" aria-label="Effacer">
                        <x-admin::icone nom="croix" class="h-4 w-4" />
                    </button>
                    <ul x-cloak x-show="ouvert" class="absolute z-20 mt-1 max-h-72 w-full overflow-auto rounded-xl bg-white p-1 shadow-lg ring-1 ring-slate-200">
                        <template x-for="cours in resultats" :key="cours.id">
                            <li><button type="button" @click="choisir(cours)" class="w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-orange-50" x-text="cours.titre"></button></li>
                        </template>
                        <li x-show="!chargement && resultats.length === 0" class="px-3 py-2 text-sm text-slate-500">Aucune formation trouvée.</li>
                    </ul>
                    <p class="mt-1 text-xs text-slate-500" x-show="id">Formation sélectionnée (n° <span x-text="id"></span>).</p>
                </div>
            @elseif ($colonne === 'civilite')
                <select id="civilite" name="civilite" class="adm-champ" @required($requis)>
                    @foreach (['Monsieur', 'Madame', 'Autre'] as $c)
                        <option value="{{ $c }}" @selected($valeur === $c)>{{ $c }}</option>
                    @endforeach
                </select>
            @elseif ($colonne === 'besoins')
                <textarea id="besoins" name="besoins" rows="5" class="adm-champ" @required($requis)>{{ $valeur }}</textarea>
            @else
                <input id="{{ $colonne }}" name="{{ $colonne }}" value="{{ $valeur }}" class="adm-champ" @required($requis)
                       type="{{ $colonne === 'email' ? 'email' : ($colonne === 'nombre_personnes' ? 'number' : 'text') }}" @if ($colonne === 'nombre_personnes') min="1" @endif>
            @endif
            @error($colonne)<p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p>@enderror
        </div>
    @endforeach

    @if ($demande)
        <div class="sm:col-span-2">
            <label for="notes_admin" class="adm-label">Notes internes</label>
            <textarea id="notes_admin" name="notes_admin" rows="3" class="adm-champ" placeholder="Visibles uniquement dans le dashboard">{{ old('notes_admin', $demande->notes_admin) }}</textarea>
        </div>
    @endif

    <div class="flex justify-end gap-2 sm:col-span-2">
        <button class="adm-btn-primaire">{{ $demande ? 'Enregistrer' : 'Ajouter la demande' }}</button>
    </div>
</form>
@endsection
