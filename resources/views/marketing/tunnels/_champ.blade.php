{{-- Un champ de contenu de page de tunnel. Variables : $cle, $champ (définition ModelesTunnel), $etape --}}
@php
    $nom = "contenu[$cle]";
    $erreur = $errors->first("contenu.$cle") ?: $errors->first("fichiers.$cle");
    $valeur = old("contenu.$cle", $etape->c($cle));
    $urlImage = fn ($chemin) => \App\Services\Marketing\ImagesTunnel::url($chemin);
@endphp

<div>
    @if (! in_array($champ['type'], ['liste', 'repeteur'], true))
        <label for="champ-{{ $cle }}" class="mkt-label">{{ $champ['libelle'] }}</label>
    @endif

    @switch($champ['type'])
        @case('riche')
            <div class="overflow-hidden rounded-xl border {{ $erreur ? 'border-red-400' : 'border-slate-300' }}">
                <div id="editeur-{{ $cle }}" data-editeur="champ-{{ $cle }}" data-placeholder="{{ $champ['libelle'] }}…" class="[&_.ql-editor]:min-h-[140px]">{!! \App\Services\Marketing\ContenuEmail::nettoyer($valeur) !!}</div>
            </div>
            <input type="hidden" id="champ-{{ $cle }}" name="{{ $nom }}" value="">
            @break

        @case('textarea')
            <textarea id="champ-{{ $cle }}" name="{{ $nom }}" rows="4" @class(['mkt-input', 'mkt-input-erreur' => $erreur])>{{ $valeur }}</textarea>
            @break

        @case('image')
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center" x-data="{ supprime: false }">
                @if ($etape->c($cle))
                    <div class="relative shrink-0" x-show="!supprime">
                        <img src="{{ $urlImage($etape->c($cle)) }}" alt="" class="h-20 w-28 rounded-lg object-cover ring-1 ring-slate-200">
                    </div>
                    <input type="hidden" name="{{ $nom }}" value="{{ $etape->c($cle) }}">
                @endif
                <div class="flex-1">
                    <input id="champ-{{ $cle }}" type="file" name="fichiers[{{ $cle }}]" accept="image/jpeg,image/png,image/webp"
                           class="block w-full text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-bleu-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-bleu-700 hover:file:bg-bleu-100">
                    @if ($etape->c($cle))
                        <label class="mt-2 inline-flex items-center gap-2 text-xs text-slate-500">
                            <input type="checkbox" name="supprimer[{{ $cle }}]" value="1" x-model="supprime" class="h-3.5 w-3.5 rounded border-slate-300 text-red-500 focus:ring-red-500"> Retirer l'image
                        </label>
                    @endif
                </div>
            </div>
            @break

        @case('liste')
            <div x-data="{ lignes: @js(array_values((array) $valeur)) }">
                <span class="mkt-label">{{ $champ['libelle'] }}</span>
                <div class="space-y-2">
                    <template x-for="(ligne, i) in lignes" :key="i">
                        <div class="flex gap-2">
                            <input type="text" :name="`contenu[{{ $cle }}][${i}]`" x-model="lignes[i]" maxlength="255" class="mkt-input py-2">
                            <button type="button" class="rounded-lg px-2 text-slate-400 hover:bg-red-50 hover:text-red-600" @click="lignes.splice(i, 1)" title="Retirer"><x-marketing::icone nom="croix" class="h-4 w-4" /></button>
                        </div>
                    </template>
                </div>
                <button type="button" class="mkt-lien mt-2 inline-flex items-center gap-1 text-sm" @click="lignes.push('')"><x-marketing::icone nom="plus" class="h-4 w-4" /> {{ $champ['ajout'] ?? 'Ajouter' }}</button>
            </div>
            @break

        @case('repeteur')
            @php
                $lignes = collect((array) $valeur)->values()->map(function ($ligne, $i) use ($champ, $urlImage) {
                    $ligne = (array) $ligne;
                    foreach ($champ['champs'] as $sous => $def) {
                        if ($def['type'] === 'image') {
                            $ligne["_url_$sous"] = ! empty($ligne[$sous]) ? $urlImage($ligne[$sous]) : null;
                        }
                    }

                    return $ligne + ['_id' => $i + 1];
                });
            @endphp
            <div x-data="{ lignes: @js($lignes), suivant: {{ $lignes->count() + 1 }},
                           ajouter() { this.lignes.push({ _id: this.suivant++ }); },
                           deplacer(i, sens) { const j = i + sens; if (j < 0 || j >= this.lignes.length) return; const [l] = this.lignes.splice(i, 1); this.lignes.splice(j, 0, l); } }">
                <span class="mkt-label">{{ $champ['libelle'] }}</span>
                <div class="space-y-3">
                    <template x-for="(ligne, i) in lignes" :key="ligne._id">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                            <div class="mb-3 flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wide text-slate-400" x-text="'N° ' + (i + 1)"></span>
                                <div class="flex">
                                    <button type="button" class="rounded p-1 text-slate-400 hover:text-slate-600 disabled:opacity-30" :disabled="i === 0" @click="deplacer(i, -1)" title="Monter"><x-marketing::icone nom="fleche-haut" class="h-4 w-4" /></button>
                                    <button type="button" class="rounded p-1 text-slate-400 hover:text-slate-600 disabled:opacity-30" :disabled="i === lignes.length - 1" @click="deplacer(i, 1)" title="Descendre"><x-marketing::icone nom="fleche-bas" class="h-4 w-4" /></button>
                                    <button type="button" class="rounded p-1 text-slate-400 hover:text-red-600" @click="lignes.splice(i, 1)" title="Supprimer"><x-marketing::icone nom="corbeille" class="h-4 w-4" /></button>
                                </div>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                @foreach ($champ['champs'] as $sous => $def)
                                    <div @class(['sm:col-span-2' => $def['type'] !== 'texte'])>
                                        <label class="mb-1 block text-xs font-medium text-slate-600">{{ $def['libelle'] }}</label>
                                        @if ($def['type'] === 'textarea')
                                            <textarea rows="3" :name="`contenu[{{ $cle }}][${i}][{{ $sous }}]`" x-model="ligne.{{ $sous }}" class="mkt-input py-2"></textarea>
                                        @elseif ($def['type'] === 'image')
                                            <div class="flex items-center gap-3">
                                                <template x-if="ligne._url_{{ $sous }} && !ligne.supprimer_{{ $sous }}">
                                                    <img :src="ligne._url_{{ $sous }}" alt="" class="h-12 w-12 shrink-0 rounded-lg object-cover ring-1 ring-slate-200">
                                                </template>
                                                <input type="hidden" :name="`contenu[{{ $cle }}][${i}][{{ $sous }}]`" :value="ligne.{{ $sous }} || ''">
                                                <input type="file" :name="`fichiers_rep[{{ $cle }}][${i}][{{ $sous }}]`" accept="image/jpeg,image/png,image/webp"
                                                       class="block w-full text-xs text-slate-500 file:mr-2 file:rounded-lg file:border-0 file:bg-bleu-50 file:px-2.5 file:py-1.5 file:text-xs file:font-semibold file:text-bleu-700">
                                                <label x-show="ligne._url_{{ $sous }}" class="inline-flex shrink-0 items-center gap-1 text-xs text-slate-500">
                                                    <input type="checkbox" :name="`contenu[{{ $cle }}][${i}][supprimer_{{ $sous }}]`" value="1" x-model="ligne.supprimer_{{ $sous }}" class="h-3.5 w-3.5 rounded border-slate-300"> Retirer
                                                </label>
                                            </div>
                                        @else
                                            <input type="text" :name="`contenu[{{ $cle }}][${i}][{{ $sous }}]`" x-model="ligne.{{ $sous }}" maxlength="255" class="mkt-input py-2">
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </template>
                </div>
                <button type="button" class="mkt-btn-secondaire mt-3 px-3 py-2" @click="ajouter()"><x-marketing::icone nom="plus" class="h-4 w-4" /> {{ $champ['ajout'] ?? 'Ajouter' }}</button>
            </div>
            @break

        @default
            <input id="champ-{{ $cle }}" name="{{ $nom }}" type="{{ in_array($champ['type'], ['url', 'video'], true) ? 'url' : 'text' }}" value="{{ $valeur }}"
                   maxlength="{{ in_array($champ['type'], ['url', 'video'], true) ? 2000 : 255 }}" @class(['mkt-input', 'mkt-input-erreur' => $erreur])>
    @endswitch

    @if ($erreur)
        <p class="mkt-erreur">{{ $erreur }}</p>
    @elseif (! empty($champ['aide']))
        <p class="mt-1.5 text-xs text-slate-500">{{ $champ['aide'] }}</p>
    @endif
</div>
