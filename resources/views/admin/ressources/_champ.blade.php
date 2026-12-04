{{-- Champ de formulaire. Paramètres : $r, $col, $c, $ligne (null en ajout), $relations --}}
@php
    $type = $c['type'] ?? 'texte';
    $requis = in_array('required', is_array($c['regles'] ?? '') ? $c['regles'] : explode('|', $c['regles'] ?? ''), true)
        && ! ($ligne && in_array($type, ['image', 'fichier', 'motdepasse'], true));
    $valeur = old($col, $ligne ? ($ligne->$col ?? null) : (is_scalar(request()->query($col)) ? request()->query($col) : ($c['defaut'] ?? null)));
    $id = 'champ-' . $col;
@endphp
<div class="{{ ! empty($c['pleine_largeur']) || in_array($type, ['zone', 'lignes'], true) ? 'sm:col-span-2' : '' }}">
    @if ($type !== 'bool')
        <label for="{{ $id }}" class="adm-label">{{ $c['label'] }} @if ($requis)<span class="text-marque-orange">*</span>@endif</label>
    @endif

    @switch($type)
        @case('zone')
            <textarea id="{{ $id }}" name="{{ $col }}" rows="{{ $c['lignes_affichees'] ?? 4 }}" class="adm-champ" @required($requis)>{{ $valeur }}</textarea>
            @break
        @case('lignes')
            @php($liste = is_string($valeur) && str_starts_with(trim($valeur), '[') ? (json_decode($valeur, true) ?: []) : (is_array($valeur) ? $valeur : preg_split('/\R/', (string) $valeur)))
            <textarea id="{{ $id }}" name="{{ $col }}" rows="5" class="adm-champ" placeholder="Une ligne par élément">{{ implode("\n", array_filter($liste)) }}</textarea>
            @break
        @case('select')
            <select id="{{ $id }}" name="{{ $col }}" class="adm-champ" @required($requis)>
                <option value="">— Choisir —</option>
                @foreach (\App\Services\Admin\Ressources\Ressource::options($c) as $v => $libelle)
                    <option value="{{ $v }}" @selected((string) $valeur === (string) $v)>{{ $libelle }}</option>
                @endforeach
            </select>
            @break
        @case('multi')
            @php($choisis = is_array($valeur) ? $valeur : array_filter(explode(',', (string) $valeur)))
            <div class="flex flex-wrap gap-4 pt-1">
                @foreach (\App\Services\Admin\Ressources\Ressource::options($c) as $v => $libelle)
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700">
                        <input type="checkbox" name="{{ $col }}[]" value="{{ $v }}" @checked(in_array($v, $choisis, true)) class="rounded border-slate-300 text-marque-orange focus:ring-marque-orange">
                        {{ $libelle }}
                    </label>
                @endforeach
            </div>
            @break
        @case('bool')
            <label class="mt-7 inline-flex items-center gap-3 text-sm font-bold text-slate-700">
                <input type="hidden" name="{{ $col }}" value="0">
                <input type="checkbox" id="{{ $id }}" name="{{ $col }}" value="1" @checked((bool) $valeur) class="h-5 w-5 rounded border-slate-300 text-marque-orange focus:ring-marque-orange">
                {{ $c['label'] }}
            </label>
            @break
        @case('recherche')
            @php([$tableRecherche, $colRecherche] = $c['recherche'])
            @php($titreActuel = $valeur ? ($relations[$col][$valeur] ?? \Illuminate\Support\Facades\DB::table($tableRecherche)->where('id', $valeur)->value($colRecherche)) : '')
            <div class="relative" x-data="rechercheCours(@js(route('admin.ressources.options', [$r->cle(), $col])), @js($valeur ?: null), @js((string) $titreActuel))" @click.outside="ouvert = false">
                <input type="hidden" name="{{ $col }}" :value="id ?? ''">
                <input id="{{ $id }}" type="text" x-model="q" @input="chercher()" @focus="resultats.length && (ouvert = true)" class="adm-champ pr-10" placeholder="Tapez au moins 2 lettres…" autocomplete="off">
                <button type="button" x-show="q" @click="vider()" class="absolute inset-y-0 right-0 px-3 text-slate-400 hover:text-slate-600" aria-label="Effacer"><x-admin::icone nom="croix" class="h-4 w-4" /></button>
                <ul x-cloak x-show="ouvert" class="absolute z-20 mt-1 max-h-72 w-full overflow-auto rounded-xl bg-white p-1 shadow-lg ring-1 ring-slate-200">
                    <template x-for="item in resultats" :key="item.id">
                        <li><button type="button" @click="choisir(item)" class="w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-orange-50" x-text="item.titre"></button></li>
                    </template>
                    <li x-show="!chargement && resultats.length === 0" class="px-3 py-2 text-sm text-slate-500">Aucun résultat.</li>
                </ul>
            </div>
            @break
        @case('image')
        @case('fichier')
            @if ($ligne && ($url = \App\Services\Admin\Ressources\Ressource::urlFichier($c, $ligne->$col ?? null)))
                <div class="mb-2 flex items-center gap-3 rounded-xl bg-slate-50 p-2">
                    @if ($type === 'image')
                        <img src="{{ $url }}" alt="" class="h-14 w-20 rounded-lg object-cover">
                    @endif
                    <a href="{{ $url }}" target="_blank" class="text-xs font-bold text-marque-bleu-vif hover:underline">Fichier actuel</a>
                    @if (! $requis && ! in_array('required', explode('|', is_string($c['regles'] ?? '') ? $c['regles'] : ''), true))
                        <label class="ml-auto inline-flex items-center gap-1.5 text-xs font-semibold text-red-600">
                            <input type="checkbox" name="{{ $col }}_supprimer" value="1" class="rounded border-slate-300 text-red-600 focus:ring-red-500"> Retirer
                        </label>
                    @endif
                </div>
            @endif
            <input id="{{ $id }}" type="file" name="{{ $col }}" @if ($type === 'image') accept="image/*" @elseif (! empty($c['accept'])) accept="{{ $c['accept'] }}" @endif
                   class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-xl file:border-0 file:bg-marque-orange-clair file:px-4 file:py-2 file:text-sm file:font-bold file:text-marque-orange hover:file:bg-orange-100" @required($requis)>
            @break
        @case('motdepasse')
            <input id="{{ $id }}" type="password" name="{{ $col }}" autocomplete="new-password" class="adm-champ" @required($requis)>
            @break
        @default
            <input id="{{ $id }}" name="{{ $col }}" value="{{ $valeur }}" class="adm-champ" @required($requis)
                   type="{{ ['nombre' => 'number', 'email' => 'email', 'date' => 'date'][$type] ?? 'text' }}" @if ($type === 'nombre') step="any" @endif
                   @if (! empty($c['masque'])) autocomplete="off" @endif>
    @endswitch

    @if (! empty($c['aide']) && ($type !== 'motdepasse' || $ligne))
        <p class="mt-1 text-xs text-slate-500">{{ $c['aide'] }}</p>
    @endif
    @error($col)<p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p>@enderror
</div>
