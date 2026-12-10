@extends('marketing.layouts.app')

@section('titre', $campagne->exists ? $campagne->nom : 'Nouvelle campagne')

@section('contenu')
    @include('marketing.campagnes._etapes', ['etape' => 1])

    <form method="POST" novalidate class="mkt-carte"
          action="{{ $campagne->exists ? route('marketing.campagnes.parametres.update', $campagne) : route('marketing.campagnes.store') }}">
        @csrf
        @if ($campagne->exists) @method('PUT') @endif

        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Paramètres de la campagne</h2>
            <p class="mt-0.5 text-sm text-slate-500">Ce que vos contacts verront dans leur boîte de réception.</p>
        </div>

        <div class="grid grid-cols-1 gap-6 p-5 lg:grid-cols-5">
            <div class="space-y-5 lg:col-span-3">
                <div>
                    <label for="nom" class="mkt-label">Nom interne <span class="text-orange-500">*</span></label>
                    <input id="nom" name="nom" type="text" value="{{ old('nom', $campagne->nom) }}" maxlength="255" placeholder="ex. Rentrée 2026 – parents de lycéens"
                           @class(['mkt-input', 'mkt-input-erreur' => $errors->has('nom')])>
                    @error('nom')<p class="mkt-erreur">{{ $message }}</p>@else<p class="mt-1.5 text-xs text-slate-500">Visible uniquement dans le dashboard.</p>@enderror
                </div>

                <div x-data="{ inserer(variable) { const c = $refs.objet; const p = c.selectionStart ?? c.value.length; c.setRangeText(variable, p, c.selectionEnd ?? p, 'end'); c.focus(); c.dispatchEvent(new Event('input')); } }">
                    <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                        <label for="objet" class="mkt-label mb-0">Objet de l'e-mail <span class="text-orange-500">*</span></label>
                        <span class="flex gap-1">
                            @foreach (\App\Services\Marketing\ContenuEmail::VARIABLES as $cle => $libelle)
                                <button type="button" class="rounded-md bg-bleu-50 px-2 py-0.5 text-xs font-semibold text-bleu-700 hover:bg-bleu-100" @click="inserer(@js(\App\Services\Marketing\ContenuEmail::jeton($cle)))">+ {{ $libelle }}</button>
                            @endforeach
                        </span>
                    </div>
                    <input id="objet" x-ref="objet" name="objet" type="text" value="{{ old('objet', $campagne->objet) }}" maxlength="255" placeholder="ex. @{{prenom}}, la rentrée approche : préparez-la avec nous"
                           @class(['mkt-input', 'mkt-input-erreur' => $errors->has('objet')])>
                    @error('objet')<p class="mkt-erreur">{{ $message }}</p>@else<p class="mt-1.5 text-xs text-slate-500">Court et précis : 40 à 60 caractères. Évitez les MAJUSCULES et les « !!! ».</p>@enderror
                </div>

                <div>
                    <label for="preheader" class="mkt-label">Texte d'aperçu (preheader) <span class="font-normal text-slate-400">(facultatif)</span></label>
                    <input id="preheader" name="preheader" type="text" value="{{ old('preheader', $campagne->preheader) }}" maxlength="255" placeholder="ex. Cours à domicile, stages de révision et coaching scolaire"
                           @class(['mkt-input', 'mkt-input-erreur' => $errors->has('preheader')])>
                    @error('preheader')<p class="mkt-erreur">{{ $message }}</p>@else<p class="mt-1.5 text-xs text-slate-500">Affiché après l'objet dans la plupart des messageries.</p>@enderror
                </div>
            </div>

            {{-- Aperçu boîte de réception --}}
            <div class="lg:col-span-2" x-data="{ objet: @js(old('objet', $campagne->objet) ?? ''), preheader: @js(old('preheader', $campagne->preheader) ?? '') }"
                 x-init="$nextTick(() => { document.getElementById('objet').addEventListener('input', e => objet = e.target.value); document.getElementById('preheader').addEventListener('input', e => preheader = e.target.value); })">
                <p class="mkt-label">Aperçu dans la boîte de réception</p>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                    <div class="flex gap-3 rounded-lg bg-white p-3 shadow-sm">
                        <img src="{{ asset('asset/img/logo.png') }}" alt="" class="h-9 w-9 shrink-0 rounded-full border border-slate-100 p-0.5">
                        <div class="min-w-0 text-sm">
                            <p class="font-semibold text-slate-900">{{ config('mail.from.name') }}</p>
                            <p class="truncate font-medium text-slate-800" x-text="objet || 'Objet de votre e-mail'"></p>
                            <p class="truncate text-slate-500" x-text="preheader || 'Texte d\'aperçu…'"></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @include('marketing.campagnes._navigation', ['etape' => 1])
    </form>
@endsection
