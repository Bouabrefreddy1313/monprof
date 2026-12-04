@extends('admin.layouts.app')

@section('titre', 'Informations du site')

@section('contenu')
@include('admin.partials.onglets-rubrique')

<p class="mb-6 rounded-2xl bg-marque-bleu-clair px-4 py-3 text-sm text-marque-bleu ring-1 ring-blue-100">
    Ces informations remplacent celles affichées dans l’en-tête et le pied de page de toutes les pages publiques (particuliers et entreprises).
    Laissez un champ vide pour garder la valeur d’origine indiquée en gris.
</p>

<form method="POST" action="{{ route('admin.parametres.site.store') }}" enctype="multipart/form-data" class="adm-carte p-6 sm:p-8">
    @csrf
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        @foreach ($champs as $cle => [$libelle, $origine, $aide])
            <div>
                <label for="p-{{ $cle }}" class="adm-label">{{ $libelle }}</label>
                @if ($cle === 'logo')
                    <div class="flex items-center gap-4">
                        <img src="{{ $valeurs['logo'] ?? $origine }}" alt="Logo actuel" class="h-14 w-14 rounded-xl bg-slate-50 object-contain ring-1 ring-slate-200">
                        <input id="p-logo" type="file" name="logo" accept="image/*" class="adm-champ">
                    </div>
                    @isset($valeurs['logo'])
                        <label class="mt-2 inline-flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="logo_reinitialiser" value="1"> Revenir au logo d’origine</label>
                    @endisset
                @else
                    <input id="p-{{ $cle }}" name="{{ $cle }}" value="{{ old($cle, $valeurs[$cle] ?? '') }}" placeholder="{{ $origine }}" class="adm-champ"
                           type="{{ str_starts_with($cle, 'email') ? 'email' : (in_array($cle, ['facebook', 'linkedin', 'instagram', 'youtube'], true) ? 'url' : 'text') }}">
                @endif
                @if ($aide)<p class="mt-1 text-xs text-slate-500">{{ $aide }}</p>@endif
                @error($cle)<p class="mt-1 text-xs font-bold text-red-600">{{ $message }}</p>@enderror
            </div>
        @endforeach
    </div>
    <div class="mt-6 flex justify-end">
        <button class="adm-btn-primaire"><x-admin::icone nom="coche" class="h-4 w-4" /> Enregistrer les informations du site</button>
    </div>
</form>
@endsection
