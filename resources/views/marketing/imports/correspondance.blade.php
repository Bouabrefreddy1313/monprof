@extends('marketing.layouts.app')

@section('titre', 'Importer des contacts')

@php
    $choix = old('colonnes', $proposition);
@endphp

@section('contenu')
    @include('marketing.imports._etapes', ['etape' => 2])

    <form method="POST" action="{{ route('marketing.imports.correspondance.store', $import) }}" class="mkt-carte" novalidate>
        @csrf
        <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-slate-900">Correspondance des colonnes</h2>
                <p class="mt-0.5 text-sm text-slate-500">
                    <span class="font-medium text-slate-700">{{ $import->fichier_original }}</span> ·
                    {{ number_format($import->total_lignes, 0, ',', ' ') }} ligne{{ $import->total_lignes > 1 ? 's' : '' }} à importer.
                    Indiquez le champ correspondant à chaque colonne.
                </p>
            </div>
        </div>

        @error('colonnes')
            <div class="mx-5 mt-4 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <x-marketing::icone nom="alerte" class="mt-0.5 h-5 w-5 text-red-500" />
                <div>@foreach ($errors->get('colonnes') as $message)<p class="font-medium">{{ $message }}</p>@endforeach</div>
            </div>
        @enderror

        <div class="overflow-x-auto p-5">
            <table class="min-w-full border-separate border-spacing-0 text-sm">
                <thead>
                    <tr>
                        @foreach ($import->entetes as $i => $entete)
                            <th class="min-w-[12rem] border-b border-slate-200 bg-slate-50 px-3 py-3 text-left align-top first:rounded-tl-xl last:rounded-tr-xl">
                                <p class="mb-2 truncate text-xs font-semibold uppercase tracking-wide text-slate-500" title="{{ $entete }}">
                                    {{ $entete !== '' ? $entete : 'Colonne ' . ($i + 1) }}
                                </p>
                                <select name="colonnes[{{ $i }}]" aria-label="Champ pour la colonne {{ $entete }}"
                                        @class([
                                            'mkt-input py-2 font-medium',
                                            'border-orange-300 bg-orange-50 text-orange-800' => ($choix[$i] ?? 'ignorer') === 'email',
                                            'text-slate-400' => ($choix[$i] ?? 'ignorer') === 'ignorer',
                                        ])>
                                    @foreach (\App\Services\Marketing\ImportContacts::CHAMPS as $cle => $libelle)
                                        <option value="{{ $cle }}" @selected(($choix[$i] ?? 'ignorer') === $cle)>{{ $libelle }}</option>
                                    @endforeach
                                </select>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($apercu as $ligne)
                        <tr>
                            @foreach ($import->entetes as $i => $entete)
                                <td class="max-w-[16rem] truncate border-b border-slate-100 px-3 py-2.5 text-slate-600" title="{{ $ligne[$i] ?? '' }}">
                                    {{ ($ligne[$i] ?? '') !== '' ? $ligne[$i] : '—' }}
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($import->entetes) }}" class="px-3 py-6 text-center text-slate-400">Aucune ligne de données.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <p class="mt-3 text-xs text-slate-500">Aperçu des {{ count($apercu) }} premières lignes. « Champ personnalisé » enregistre la valeur sous le nom de la colonne.</p>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-4 sm:flex-row sm:justify-between">
            <button type="submit" form="abandonner" class="mkt-btn-fantome">Abandonner cet import</button>
            <x-marketing::bouton icone="fleche-droite">Continuer</x-marketing::bouton>
        </div>
    </form>

    <form id="abandonner" method="POST" action="{{ route('marketing.imports.destroy', $import) }}"
          data-confirmer="Le fichier envoyé sera supprimé et aucun contact ne sera importé." data-confirmer-titre="Abandonner l'import ?" data-confirmer-bouton="Abandonner">
        @csrf
        @method('DELETE')
    </form>
@endsection
