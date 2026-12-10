@extends('marketing.layouts.app')

@section('titre', 'Importer des contacts')

@section('contenu')
    <a href="{{ route('marketing.contacts.index') }}" class="mkt-lien mb-4 inline-flex items-center gap-1.5 text-sm">
        <x-marketing::icone nom="fleche-gauche" class="h-4 w-4" /> Retour aux contacts
    </a>

    @include('marketing.imports._etapes', ['etape' => 1])

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Envoi du fichier --}}
        <form method="POST" action="{{ route('marketing.imports.store') }}" enctype="multipart/form-data" novalidate
              class="mkt-carte xl:col-span-2" x-data="{ nom: '', survol: false }">
            @csrf
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Choisissez votre fichier</h2>
                <p class="mt-0.5 text-sm text-slate-500">CSV ou Excel (.xlsx), 5 Mo maximum. La première ligne doit contenir le nom des colonnes.</p>
            </div>
            <div class="p-5">
                <label for="fichier"
                       class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed px-6 py-12 text-center transition"
                       :class="survol ? 'border-orange-400 bg-orange-50' : '{{ $errors->has('fichier') ? 'border-red-300 bg-red-50/40' : 'border-slate-300 hover:border-orange-300 hover:bg-orange-50/40' }}'"
                       @dragover.prevent="survol = true" @dragleave.prevent="survol = false"
                       @drop.prevent="survol = false; $refs.fichier.files = $event.dataTransfer.files; nom = $event.dataTransfer.files[0]?.name || ''">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-orange-100 text-orange-500">
                        <x-marketing::icone nom="import" class="h-7 w-7" />
                    </span>
                    <span class="mt-4 text-sm font-semibold text-slate-800" x-text="nom || 'Glissez votre fichier ici ou cliquez pour le choisir'"></span>
                    <span class="mt-1 text-xs text-slate-500">.csv ou .xlsx – 5 Mo max.</span>
                    <input id="fichier" x-ref="fichier" name="fichier" type="file" accept=".csv,.xlsx" class="sr-only"
                           @change="nom = $event.target.files[0]?.name || ''">
                </label>
                @error('fichier')<p class="mkt-erreur">{{ $message }}</p>@enderror

                <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <a href="{{ route('marketing.imports.modele') }}" class="mkt-lien inline-flex items-center gap-1.5 text-sm">
                        <x-marketing::icone nom="telechargement" class="h-4 w-4" /> Télécharger le fichier modèle (CSV)
                    </a>
                    <x-marketing::bouton icone="fleche-droite">Continuer</x-marketing::bouton>
                </div>
            </div>
        </form>

        {{-- Conseils --}}
        <div class="mkt-carte p-5">
            <h2 class="flex items-center gap-2 font-semibold text-slate-900"><x-marketing::icone nom="info" class="h-5 w-5 text-bleu-600" /> Avant d'importer</h2>
            <ul class="mt-4 space-y-3 text-sm text-slate-600">
                <li class="flex gap-2"><x-marketing::icone nom="coche" class="mt-0.5 h-4 w-4 text-emerald-500" /> Une colonne e-mail est obligatoire, les autres sont facultatives.</li>
                <li class="flex gap-2"><x-marketing::icone nom="coche" class="mt-0.5 h-4 w-4 text-emerald-500" /> Les fichiers enregistrés par Excel (séparateur « ; ») sont reconnus automatiquement.</li>
                <li class="flex gap-2"><x-marketing::icone nom="coche" class="mt-0.5 h-4 w-4 text-emerald-500" /> Les e-mails sont nettoyés (espaces, majuscules) et vérifiés.</li>
                <li class="flex gap-2"><x-marketing::icone nom="interdit" class="mt-0.5 h-4 w-4 text-red-500" /> Un contact désabonné n'est jamais réimporté.</li>
                <li class="flex gap-2"><x-marketing::icone nom="alerte" class="mt-0.5 h-4 w-4 text-amber-500" /> N'importez que des personnes qui ont accepté de recevoir vos e-mails.</li>
            </ul>
        </div>
    </div>

    {{-- Historique --}}
    <div class="mkt-carte mt-6">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">Imports précédents</h2></div>
        @if ($imports->isEmpty())
            <x-marketing::vide icone="document" titre="Aucun import pour le moment" texte="Vos imports et leurs rapports apparaîtront ici." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-5 py-3">Fichier</th>
                            <th class="px-3 py-3">Statut</th>
                            <th class="hidden px-3 py-3 md:table-cell">Résultat</th>
                            <th class="hidden px-3 py-3 lg:table-cell">Par</th>
                            <th class="px-5 py-3 text-right">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($imports as $import)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3">
                                    <a href="{{ route($import->statut === 'brouillon' ? 'marketing.imports.correspondance' : 'marketing.imports.show', $import) }}"
                                       class="flex items-center gap-2 font-medium text-slate-800 hover:text-bleu-600">
                                        <x-marketing::icone nom="document" class="h-4 w-4 text-slate-400" />
                                        <span class="max-w-[16rem] truncate">{{ $import->fichier_original }}</span>
                                    </a>
                                </td>
                                <td class="px-3 py-3"><x-marketing::badge :couleur="$import->couleurStatut()">{{ $import->libelleStatut() }}</x-marketing::badge></td>
                                <td class="hidden px-3 py-3 text-slate-600 md:table-cell">
                                    @if ($import->statut === 'termine')
                                        {{ $import->nb_importes }} importés · {{ $import->nb_mis_a_jour }} mis à jour · {{ $import->nb_ignores + $import->nb_rejetes }} non importés
                                    @else
                                        {{ number_format($import->total_lignes, 0, ',', ' ') }} lignes
                                    @endif
                                </td>
                                <td class="hidden px-3 py-3 text-slate-500 lg:table-cell">{{ $import->utilisateur?->nom ?? '—' }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right text-slate-500">{{ $import->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $imports->links('marketing.partials.pagination') }}</div>
        @endif
    </div>
@endsection
