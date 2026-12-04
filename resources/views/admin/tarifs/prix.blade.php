@extends('admin.layouts.app')

@section('titre', 'Prix : ' . $offre->titre)

@section('actions')
    <a href="{{ route('admin.tarifs.index', [$rubrique, 'page' => $offre->page]) }}" class="adm-btn-secondaire mr-auto"><x-admin::icone nom="fleche-gauche" class="h-4 w-4" /> Retour aux tarifs</a>
    <a href="{{ url($page[2]) }}" target="_blank" class="adm-btn-secondaire"><x-admin::icone nom="lien" class="h-4 w-4" /> Voir la page {{ $page[1] }}</a>
@endsection

@section('contenu')
@include('admin.partials.onglets-rubrique')

<p class="mb-6 rounded-2xl bg-marque-bleu-clair px-4 py-3 text-sm text-marque-bleu ring-1 ring-blue-100">
    Sur cette page, seuls les <strong>prix</strong> sont modifiables : ils s'affichent immédiatement sur la page « {{ $page[1] }} » et sont repris à l'inscription.
    Les textes de la page ne changent pas.
</p>

<form method="POST" action="{{ route('admin.tarifs.update', [$rubrique, $offre]) }}" class="adm-carte overflow-hidden">
    @csrf @method('PUT')
    <table class="adm-table">
        <thead><tr><th>Formule</th><th>Précision</th><th class="w-48">Prix (FCFA)</th></tr></thead>
        <tbody class="divide-y divide-slate-100 bg-white">
            @foreach ($offre->formules as $f)
                <tr>
                    <td class="font-bold text-slate-800">{{ $f->libelle }}</td>
                    <td class="text-xs text-slate-500">{{ $f->detail ?: '—' }}</td>
                    <td>
                        <label for="prix-{{ $f->id }}" class="sr-only">Prix de {{ $f->libelle }} {{ $f->detail }}</label>
                        <input id="prix-{{ $f->id }}" name="prix[{{ $f->id }}]" type="number" min="0" step="1" required class="adm-champ"
                               value="{{ old('prix.' . $f->id, $f->prix) }}">
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="flex justify-end gap-2 border-t border-slate-100 p-4">
        <a href="{{ route('admin.tarifs.index', [$rubrique, 'page' => $offre->page]) }}" class="adm-btn-secondaire">Annuler</a>
        <button class="adm-btn-primaire"><x-admin::icone nom="coche" class="h-4 w-4" /> Enregistrer les prix</button>
    </div>
</form>
@endsection
