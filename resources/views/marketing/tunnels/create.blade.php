@extends('marketing.layouts.app')

@section('titre', 'Nouveau tunnel')

@section('contenu')
    <a href="{{ route('marketing.tunnels.index') }}" class="mkt-lien mb-4 inline-flex items-center gap-1.5 text-sm">
        <x-marketing::icone nom="fleche-gauche" class="h-4 w-4" /> Tous les tunnels
    </a>

    <form method="POST" action="{{ route('marketing.tunnels.store') }}" novalidate class="mkt-carte max-w-2xl"
          x-data="{ nom: @js(old('nom', '')), slug: @js(old('slug', '')), slugModifie: @js((bool) old('slug')),
                    slugifier(t) { return t.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 120); } }"
          x-effect="if (!slugModifie) slug = slugifier(nom)">
        @csrf
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Nouveau tunnel de vente</h2>
            <p class="mt-0.5 text-sm text-slate-500">Il reste en brouillon (invisible) jusqu'à sa publication.</p>
        </div>
        <div class="space-y-5 p-5">
            <div>
                <label for="nom" class="mkt-label">Nom <span class="text-orange-500">*</span></label>
                <input id="nom" name="nom" type="text" x-model="nom" maxlength="255" placeholder="ex. Guide gratuit – réussir son année"
                       @class(['mkt-input', 'mkt-input-erreur' => $errors->has('nom')])>
                @error('nom')<p class="mkt-erreur">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="slug" class="mkt-label">Adresse publique</label>
                <div class="flex rounded-xl shadow-sm">
                    <span class="inline-flex items-center rounded-l-xl border border-r-0 border-slate-300 bg-slate-50 px-3 text-sm text-slate-500">monprofchezmoi-ci.com/p/</span>
                    <input id="slug" name="slug" type="text" x-model="slug" @input="slugModifie = true" maxlength="120"
                           @class(['mkt-input rounded-l-none shadow-none', 'mkt-input-erreur' => $errors->has('slug')])>
                </div>
                @error('slug')<p class="mkt-erreur">{{ $message }}</p>@else<p class="mt-1.5 text-xs text-slate-500">Lettres minuscules, chiffres et tirets.</p>@enderror
            </div>
            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-orange-200 bg-orange-50/60 px-4 py-3 text-sm">
                <input type="hidden" name="etapes_de_base" value="0">
                <input type="checkbox" name="etapes_de_base" value="1" @checked(old('etapes_de_base', true)) class="mt-0.5 h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                <span>
                    <span class="block font-semibold text-slate-800">Créer les pages de base</span>
                    <span class="block text-slate-600">Une page de capture et une page de remerciement, avec un contenu d'exemple à personnaliser.</span>
                </span>
            </label>
        </div>
        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-4 sm:flex-row sm:justify-between">
            <a href="{{ route('marketing.tunnels.index') }}" class="mkt-btn-fantome">Annuler</a>
            <x-marketing::bouton icone="fleche-droite">Créer le tunnel</x-marketing::bouton>
        </div>
    </form>
@endsection
