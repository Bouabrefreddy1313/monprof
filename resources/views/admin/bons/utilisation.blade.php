@extends('admin.layouts.app')

@section('titre', "Enregistrer l'utilisation d'un bon")

@section('actions')
    <a href="{{ route('admin.bons.index', ['onglet' => 'utilisations']) }}" class="adm-btn-secondaire mr-auto">
        <x-admin::icone nom="fleche-gauche" class="h-4 w-4" /> Retour aux utilisations
    </a>
@endsection

@section('contenu')
<form method="POST" action="{{ route('admin.bons.utilisations.store') }}" class="adm-carte mx-auto max-w-2xl space-y-5 p-6 sm:p-8">
    @csrf
    <p class="text-sm text-slate-500">Un bon entreprise ne peut être utilisé qu'une seule fois.</p>

    <div>
        <label for="code_unique" class="adm-label">Code du bon <span class="text-marque-orange">*</span></label>
        <input id="code_unique" name="code_unique" value="{{ old('code_unique') }}" required list="bons-actifs" class="adm-champ font-mono" placeholder="BON_…">
        <datalist id="bons-actifs">
            @foreach ($bonsActifs as $b)
                <option value="{{ $b->code_unique }}">{{ $b->titre }} – {{ number_format((float) $b->montant, 0, ',', ' ') }} FCFA</option>
            @endforeach
        </datalist>
        @error('code_unique')<p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="nom_client" class="adm-label">Nom du client <span class="text-marque-orange">*</span></label>
        <input id="nom_client" name="nom_client" value="{{ old('nom_client') }}" required class="adm-champ">
    </div>
    <div>
        <label for="formation" class="adm-label">Formation suivie <span class="text-marque-orange">*</span></label>
        <input id="formation" name="formation" value="{{ old('formation') }}" required class="adm-champ">
    </div>

    <div class="flex justify-end gap-2">
        <button class="adm-btn-primaire">Enregistrer l'utilisation</button>
    </div>
</form>
@endsection
