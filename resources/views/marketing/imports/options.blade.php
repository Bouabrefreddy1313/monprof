@extends('marketing.layouts.app')

@section('titre', 'Importer des contacts')

@php
    $tagsChoisis = old('tags', $import->option('tags', []));
    $listesChoisies = old('listes', $import->option('listes', []));
    $doublons = old('doublons', $import->option('doublons', 'ignorer'));
    $champs = collect($import->correspondance)->reject(fn ($c) => $c === 'ignorer')
        ->map(fn ($c, $i) => $c === 'custom' ? ($import->entetes[$i] ?: 'Colonne ' . ($i + 1)) : \App\Services\Marketing\ImportContacts::CHAMPS[$c])
        ->map(fn ($libelle) => str_replace(' (obligatoire)', '', $libelle));
@endphp

@section('contenu')
    @include('marketing.imports._etapes', ['etape' => 3])

    <form method="POST" action="{{ route('marketing.imports.lancer', $import) }}" novalidate class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        @csrf
        <div class="space-y-6 xl:col-span-2">

            {{-- Tags --}}
            <div class="mkt-carte">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">Tags à ajouter</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Ajoutés à tous les contacts importés.</p>
                </div>
                <div class="space-y-4 p-5">
                    @if ($tags->isNotEmpty())
                        <div class="flex flex-wrap gap-2">
                            @foreach ($tags as $tag)
                                <label class="cursor-pointer">
                                    <input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id, $tagsChoisis)) class="peer sr-only">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 px-3 py-1.5 text-sm font-medium text-slate-600 transition
                                                 peer-checked:border-orange-400 peer-checked:bg-orange-50 peer-checked:text-orange-700 peer-focus-visible:ring-2 peer-focus-visible:ring-orange-500">
                                        <x-marketing::icone nom="etiquette" class="h-3.5 w-3.5" /> {{ $tag->nom }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    <div>
                        <label for="nouveaux_tags" class="mkt-label">Créer de nouveaux tags <span class="font-normal text-slate-400">(séparés par des virgules)</span></label>
                        <input id="nouveaux_tags" name="nouveaux_tags" type="text" value="{{ old('nouveaux_tags') }}" placeholder="ex. Salon de l'éducation 2026, Parents Cocody"
                               @class(['mkt-input', 'mkt-input-erreur' => $errors->has('nouveaux_tags') || $errors->has('nouveaux_tags_liste.*')])>
                        @error('nouveaux_tags')<p class="mkt-erreur">{{ $message }}</p>@enderror
                        @error('nouveaux_tags_liste.*')<p class="mkt-erreur">{{ $message }}</p>@enderror
                        @error('tags.*')<p class="mkt-erreur">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- Listes et séquence --}}
            <div class="mkt-carte">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">Listes et séquence</h2>
                </div>
                <div class="grid grid-cols-1 gap-6 p-5 md:grid-cols-2">
                    <div>
                        <span class="mkt-label">Inscrire dans les listes</span>
                        <div class="max-h-48 space-y-2 overflow-y-auto">
                            @forelse ($listes as $liste)
                                <label class="flex items-center gap-2.5 text-sm text-slate-700">
                                    <input type="checkbox" name="listes[]" value="{{ $liste->id }}" @checked(in_array($liste->id, $listesChoisies))
                                           class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                                    {{ $liste->nom }}
                                </label>
                            @empty
                                <p class="text-sm text-slate-400">Aucune liste. <a href="{{ route('marketing.tags.index') }}" target="_blank" class="mkt-lien">Créer une liste</a></p>
                            @endforelse
                        </div>
                        @error('listes.*')<p class="mkt-erreur">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="sequence_id" class="mkt-label">Démarrer une séquence automatique</label>
                        <select id="sequence_id" name="sequence_id" @class(['mkt-input', 'mkt-input-erreur' => $errors->has('sequence_id')])>
                            <option value="">Aucune séquence</option>
                            @foreach ($sequences as $sequence)
                                <option value="{{ $sequence->id }}" @selected((int) old('sequence_id', $import->option('sequence_id')) === $sequence->id)>{{ $sequence->nom }}</option>
                            @endforeach
                        </select>
                        @error('sequence_id')<p class="mkt-erreur">{{ $message }}</p>@else
                            <p class="mt-1.5 text-xs text-slate-500">
                                @if ($sequences->isEmpty())
                                    Aucune séquence active. <a href="{{ route('marketing.sequences.index') }}" target="_blank" class="mkt-lien">Créer une séquence</a>
                                @else
                                    Les contacts importés ou mis à jour (abonnés) y seront inscrits.
                                @endif
                            </p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Doublons --}}
            <div class="mkt-carte">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">Contacts déjà présents</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Si une adresse e-mail existe déjà dans vos contacts :</p>
                </div>
                <div class="space-y-2 p-5" x-data="{ choix: @js($doublons) }">
                    @foreach (\App\Models\Marketing\Import::DOUBLONS as $cle => $libelle)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-4 py-3 text-sm transition"
                               :class="choix === @js($cle) ? 'border-orange-300 bg-orange-50/60' : 'border-slate-200 hover:bg-slate-50'">
                            <input type="radio" name="doublons" value="{{ $cle }}" x-model="choix" class="h-4 w-4 border-slate-300 text-orange-500 focus:ring-orange-500">
                            <span class="font-medium text-slate-700">{{ $libelle }}</span>
                        </label>
                    @endforeach
                    @error('doublons')<p class="mkt-erreur">{{ $message }}</p>@enderror
                    <p class="pt-2 text-xs text-slate-500">Dans tous les cas, un contact désabonné n'est jamais réimporté.</p>
                </div>
            </div>
        </div>

        {{-- Récapitulatif + consentement --}}
        <div class="space-y-6">
            <div class="mkt-carte p-5">
                <h2 class="font-semibold text-slate-900">Récapitulatif</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Fichier</dt><dd class="truncate font-medium text-slate-800">{{ $import->fichier_original }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Lignes</dt><dd class="font-medium text-slate-800">{{ number_format($import->total_lignes, 0, ',', ' ') }}</dd></div>
                    <div>
                        <dt class="text-slate-500">Champs importés</dt>
                        <dd class="mt-1.5 flex flex-wrap gap-1">
                            @foreach ($champs as $champ)
                                <x-marketing::badge couleur="bleu" :point="false">{{ $champ }}</x-marketing::badge>
                            @endforeach
                        </dd>
                    </div>
                </dl>
                <a href="{{ route('marketing.imports.correspondance', $import) }}" class="mkt-lien mt-4 inline-flex items-center gap-1.5 text-sm">
                    <x-marketing::icone nom="fleche-gauche" class="h-4 w-4" /> Modifier la correspondance
                </a>
            </div>

            <div @class(['mkt-carte p-5', 'ring-2 ring-red-300' => $errors->has('consentement')])>
                <label class="flex items-start gap-3 text-sm">
                    <input type="checkbox" name="consentement" value="1" @checked(old('consentement'))
                           class="mt-0.5 h-5 w-5 shrink-0 rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                    <span class="text-slate-700">
                        Je confirme que ces contacts ont accepté de recevoir mes emails ou sont des contacts professionnels en lien avec mon activité.
                        <span class="text-orange-500">*</span>
                    </span>
                </label>
                @error('consentement')<p class="mkt-erreur">{{ $message }}</p>@enderror
            </div>

            <x-marketing::bouton icone="import" class="w-full">Lancer l'import</x-marketing::bouton>
        </div>
    </form>
@endsection
