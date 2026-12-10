@extends('marketing.layouts.app')

@section('titre', 'Séquences')
@section('sous-titre', 'Des e-mails envoyés automatiquement J+0, J+2, J+5… après l\'inscription d\'un contact.')

@section('actions')
    <x-marketing::bouton icone="plus" :href="route('marketing.sequences.create')">Nouvelle séquence</x-marketing::bouton>
@endsection

@section('contenu')
    <div class="mkt-carte">
        @if ($sequences->isEmpty())
            <x-marketing::vide icone="eclair" titre="Aucune séquence pour le moment"
                               texte="Exemple : un e-mail de bienvenue à l'inscription, des conseils à J+2, une offre à J+5.">
                <x-marketing::bouton icone="plus" :href="route('marketing.sequences.create')">Créer une séquence</x-marketing::bouton>
            </x-marketing::vide>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-5 py-3">Séquence</th>
                            <th class="px-3 py-3">Statut</th>
                            <th class="hidden px-3 py-3 lg:table-cell">Déclencheur</th>
                            <th class="hidden px-3 py-3 text-right sm:table-cell">E-mails</th>
                            <th class="hidden px-3 py-3 text-right md:table-cell">Inscrits en cours</th>
                            <th class="px-5 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($sequences as $sequence)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3">
                                    <a href="{{ route('marketing.sequences.show', $sequence) }}" class="block min-w-0">
                                        <span class="block truncate font-semibold text-slate-800 hover:text-bleu-600">{{ $sequence->nom }}</span>
                                        @if ($sequence->description)
                                            <span class="block max-w-xs truncate text-slate-500">{{ $sequence->description }}</span>
                                        @endif
                                    </a>
                                </td>
                                <td class="px-3 py-3">
                                    <x-marketing::badge :couleur="$sequence->actif ? 'vert' : 'gris'">{{ $sequence->actif ? 'Active' : 'Inactive' }}</x-marketing::badge>
                                </td>
                                <td class="hidden max-w-xs truncate px-3 py-3 text-slate-600 lg:table-cell">{{ $sequence->libelleDeclencheur() }}</td>
                                <td class="hidden px-3 py-3 text-right text-slate-700 sm:table-cell">{{ $sequence->etapes_count }}</td>
                                <td class="hidden px-3 py-3 text-right text-slate-700 md:table-cell">
                                    {{ number_format($sequence->inscrits_actifs, 0, ',', ' ') }}
                                    <span class="text-slate-400">/ {{ number_format($sequence->inscrits_total, 0, ',', ' ') }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ route('marketing.sequences.show', $sequence) }}" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-bleu-600" title="Modifier">
                                            <x-marketing::icone nom="crayon" class="h-4 w-4" />
                                        </a>
                                        <a href="{{ route('marketing.sequences.statistiques', $sequence) }}" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-bleu-600" title="Statistiques">
                                            <x-marketing::icone nom="graphique" class="h-4 w-4" />
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $sequences->links('marketing.partials.pagination') }}</div>
        @endif
    </div>
@endsection
