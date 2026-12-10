@extends('marketing.layouts.app')

@section('titre', $etape->exists ? 'Modifier l\'e-mail' : 'Nouvel e-mail')

@push('styles')
    @vite('resources/js/marketing-editeur.js')
@endpush

@section('contenu')
    <a href="{{ route('marketing.sequences.show', $sequence) }}" class="mkt-lien mb-4 inline-flex items-center gap-1.5 text-sm">
        <x-marketing::icone nom="fleche-gauche" class="h-4 w-4" /> {{ $sequence->nom }}
    </a>

    <div x-data="{ apercu: false, vue: 'ordinateur' }">
        <form method="POST" novalidate class="grid grid-cols-1 gap-6 pb-20 xl:grid-cols-4 xl:pb-0"
              action="{{ $etape->exists ? route('marketing.sequences.etapes.update', [$sequence, $etape]) : route('marketing.sequences.etapes.store', $sequence) }}">
            @csrf
            @if ($etape->exists) @method('PUT') @endif
            <input type="hidden" id="contenu_html" name="contenu_html" value="">

            {{-- Mobile : enregistrement toujours accessible en bas de l'écran --}}
            <div class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 p-3 backdrop-blur xl:hidden">
                <button type="submit" name="apres" value="retour" class="mkt-btn-primaire w-full">
                    <span class="mkt-spinner" aria-hidden="true"></span><x-marketing::icone nom="coche" class="mkt-btn-icone h-4 w-4" /> Enregistrer
                </button>
            </div>

            <div class="space-y-6 xl:col-span-3">
                {{-- Envoi et objet --}}
                <div class="mkt-carte">
                    <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">Quand et quoi ?</h2></div>
                    <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-6"
                         x-data="{ delai: {{ (int) old('delai_jours', $etape->delai_jours) }}, inserer(variable) { const c = $refs.objet; const p = c.selectionStart ?? c.value.length; c.setRangeText(variable, p, c.selectionEnd ?? p, 'end'); c.focus(); } }">
                        <div class="md:col-span-2">
                            <label for="delai_jours" class="mkt-label">Envoi à J+</label>
                            <div class="relative">
                                <input id="delai_jours" name="delai_jours" type="number" min="0" max="365" x-model.number="delai"
                                       @class(['mkt-input pr-36', 'mkt-input-erreur' => $errors->has('delai_jours')])>
                                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-xs text-slate-400">jours après l'inscription</span>
                            </div>
                            @error('delai_jours')<p class="mkt-erreur">{{ $message }}</p>@enderror
                        </div>
                        <div class="md:col-span-2">
                            <label for="heure_envoi" class="mkt-label">Heure d'envoi</label>
                            <input id="heure_envoi" name="heure_envoi" type="time" value="{{ old('heure_envoi', $etape->heure()) }}"
                                   @class(['mkt-input', 'mkt-input-erreur' => $errors->has('heure_envoi')])>
                            @error('heure_envoi')<p class="mkt-erreur">{{ $message }}</p>@else
                                <p class="mt-1.5 text-xs text-slate-500" x-text="delai === 0 ? 'J+0 : envoyé dès l\'inscription, l\'heure est ignorée.' : 'Heure d\'Abidjan (GMT).'"></p>
                            @enderror
                        </div>
                        <div class="md:col-span-2 flex items-end">
                            <p class="w-full rounded-xl bg-orange-50 px-4 py-3 text-sm text-orange-800">
                                <x-marketing::icone nom="horloge" class="mr-1 inline h-4 w-4" />
                                <span x-text="delai === 0 ? 'Le jour de l\'inscription' : delai + ' jour' + (delai > 1 ? 's' : '') + ' après l\'inscription'"></span>
                            </p>
                        </div>

                        <div class="md:col-span-6">
                            <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                                <label for="objet" class="mkt-label mb-0">Objet <span class="text-orange-500">*</span></label>
                                <span class="flex gap-1">
                                    @foreach ($variables as $cle => $libelle)
                                        <button type="button" class="rounded-md bg-bleu-50 px-2 py-0.5 text-xs font-semibold text-bleu-700 hover:bg-bleu-100" @click="inserer(@js(\App\Services\Marketing\ContenuEmail::jeton($cle)))">+ {{ $libelle }}</button>
                                    @endforeach
                                </span>
                            </div>
                            <input id="objet" x-ref="objet" name="objet" type="text" value="{{ old('objet', $etape->objet) }}" maxlength="255"
                                   @class(['mkt-input', 'mkt-input-erreur' => $errors->has('objet')])>
                            @error('objet')<p class="mkt-erreur">{{ $message }}</p>@enderror
                        </div>
                        <div class="md:col-span-6">
                            <label for="preheader" class="mkt-label">Texte d'aperçu <span class="font-normal text-slate-400">(facultatif)</span></label>
                            <input id="preheader" name="preheader" type="text" value="{{ old('preheader', $etape->preheader) }}" maxlength="255"
                                   @class(['mkt-input', 'mkt-input-erreur' => $errors->has('preheader')])>
                            @error('preheader')<p class="mkt-erreur">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                {{-- Contenu --}}
                <div>
                    <div @class(['mkt-carte overflow-hidden', 'ring-2 ring-red-300' => $errors->has('contenu_html')])>
                        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <h2 class="font-semibold text-slate-900">Contenu de l'e-mail</h2>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-xs font-medium text-slate-500">Insérer :</span>
                                @foreach ($variables as $cle => $libelle)
                                    <button type="button" data-variable="{{ \App\Services\Marketing\ContenuEmail::jeton($cle) }}" data-pour="editeur"
                                            class="rounded-lg bg-bleu-50 px-2.5 py-1 text-xs font-semibold text-bleu-700 transition hover:bg-bleu-100">+ {{ $libelle }}</button>
                                @endforeach
                            </div>
                        </div>
                        {{-- Contenu nettoyé côté serveur (HTMLPurifier) : affichage sans échappement --}}
                        <div id="editeur" data-editeur="contenu_html">{!! \App\Services\Marketing\ContenuEmail::nettoyer(old('contenu_html', $etape->contenu_html)) ?: '<p>Bonjour ' . e(\App\Services\Marketing\ContenuEmail::jeton('prenom')) . ',</p><p><br></p>' !!}</div>
                    </div>
                    @error('contenu_html')<p class="mkt-erreur">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="space-y-6">
                <div class="mkt-carte space-y-2 p-5">
                    <button type="submit" name="apres" value="retour" class="mkt-btn-primaire w-full">
                        <span class="mkt-spinner" aria-hidden="true"></span><x-marketing::icone nom="coche" class="mkt-btn-icone h-4 w-4" /> Enregistrer
                    </button>
                    <button type="submit" name="apres" value="rester" class="mkt-btn-secondaire w-full">
                        <span class="mkt-spinner" aria-hidden="true"></span> Enregistrer et rester
                    </button>
                    <a href="{{ route('marketing.sequences.show', $sequence) }}" class="mkt-btn-fantome w-full">Annuler</a>
                </div>

                <div class="mkt-carte p-5">
                    <h3 class="font-semibold text-slate-900">Aperçu et test</h3>
                    @if ($etape->exists)
                        <p class="mt-1 text-sm text-slate-500">Version enregistrée de l'e-mail.</p>
                        <button type="button" class="mkt-btn-secondaire mt-4 w-full" @click="apercu = true"><x-marketing::icone nom="oeil" class="h-4 w-4" /> Voir l'aperçu</button>
                        <button type="submit" form="form-test" class="mkt-btn-bleu mt-2 w-full">
                            <span class="mkt-spinner" aria-hidden="true"></span><x-marketing::icone nom="avion" class="mkt-btn-icone h-4 w-4" /> Envoyer un test à mon adresse
                        </button>
                        <p class="mt-2 text-xs text-slate-400">À {{ auth('marketing')->user()->email }}, objet préfixé « [TEST] ».</p>
                    @else
                        <p class="mt-1 text-sm text-slate-500">Enregistrez l'e-mail pour voir l'aperçu et envoyer un test.</p>
                    @endif
                </div>

                <div class="mkt-carte p-5 text-sm text-slate-600">
                    <p class="flex gap-2"><x-marketing::icone nom="info" class="h-5 w-5 shrink-0 text-bleu-600" />
                        <span>« Bonjour {{ \App\Services\Marketing\ContenuEmail::jeton('prenom') }}, » devient « Bonjour, » si le prénom est vide. Valeur de secours : {{ \App\Services\Marketing\ContenuEmail::jeton('prenom|cher parent') }}.</span></p>
                </div>
            </div>
        </form>

        @if ($etape->exists)
            <form id="form-test" method="POST" action="{{ route('marketing.sequences.etapes.test', [$sequence, $etape]) }}" class="hidden">@csrf</form>

            {{-- Modale d'aperçu --}}
            <div x-cloak x-show="apercu" x-transition.opacity @keydown.escape.window="apercu = false"
                 class="fixed inset-0 z-[60] flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="apercu = false"></div>
                <div class="relative flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-flottant">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3">
                        <div class="inline-flex rounded-xl bg-slate-100 p-1">
                            @foreach (['ordinateur' => 'Ordinateur', 'mobile' => 'Mobile'] as $cle => $libelle)
                                <button type="button" @click="vue = '{{ $cle }}'" class="rounded-lg px-3 py-1.5 text-sm font-semibold transition"
                                        :class="vue === '{{ $cle }}' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500'">{{ $libelle }}</button>
                            @endforeach
                        </div>
                        <button type="button" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100" @click="apercu = false"><x-marketing::icone nom="croix" /><span class="sr-only">Fermer</span></button>
                    </div>
                    <div class="overflow-y-auto bg-slate-100 p-4">
                        <div class="mx-auto overflow-hidden rounded-xl bg-white shadow-sm transition-all" :class="vue === 'mobile' ? 'max-w-[375px] ring-8 ring-slate-800' : 'max-w-[700px]'">
                            <template x-if="apercu">
                                <iframe src="{{ route('marketing.sequences.etapes.rendu', [$sequence, $etape]) }}" title="Aperçu de l'e-mail" class="block h-[70vh] w-full border-0"></iframe>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
