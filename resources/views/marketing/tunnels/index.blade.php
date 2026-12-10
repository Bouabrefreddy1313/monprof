@extends('marketing.layouts.app')

@section('titre', 'Tunnels de vente')
@section('sous-titre', 'Pages de capture, de vente et de remerciement, publiées sur monprofchezmoi-ci.com/p/…')

@section('actions')
    <x-marketing::bouton icone="plus" :href="route('marketing.tunnels.create')">Nouveau tunnel</x-marketing::bouton>
@endsection

@section('contenu')
    <div class="mkt-carte">
        @if ($tunnels->isEmpty())
            <x-marketing::vide icone="entonnoir" titre="Aucun tunnel pour le moment"
                               texte="Exemple : une page de capture qui offre un guide gratuit, puis une page de remerciement avec un lien WhatsApp.">
                <x-marketing::bouton icone="plus" :href="route('marketing.tunnels.create')">Créer un tunnel</x-marketing::bouton>
            </x-marketing::vide>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-5 py-3">Tunnel</th>
                            <th class="px-3 py-3">Statut</th>
                            <th class="hidden px-3 py-3 text-right sm:table-cell">Pages</th>
                            <th class="px-3 py-3 text-right">Visites</th>
                            <th class="px-3 py-3 text-right">Contacts</th>
                            <th class="px-5 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($tunnels as $tunnel)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3">
                                    <a href="{{ route('marketing.tunnels.show', $tunnel) }}" class="block min-w-0">
                                        <span class="block truncate font-semibold text-slate-800 hover:text-bleu-600">{{ $tunnel->nom }}</span>
                                        <span class="block truncate text-xs text-slate-500">/p/{{ $tunnel->slug }}</span>
                                    </a>
                                </td>
                                <td class="px-3 py-3"><x-marketing::badge :couleur="$tunnel->estPublie() ? 'vert' : 'gris'">{{ \App\Models\Marketing\Tunnel::STATUTS[$tunnel->statut] }}</x-marketing::badge></td>
                                <td class="hidden px-3 py-3 text-right text-slate-700 sm:table-cell">{{ $tunnel->etapes_count }}</td>
                                <td class="px-3 py-3 text-right text-slate-700">{{ number_format($tunnel->visites_count, 0, ',', ' ') }}</td>
                                <td class="px-3 py-3 text-right font-semibold text-slate-800">{{ number_format($tunnel->contacts_count, 0, ',', ' ') }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ route('marketing.tunnels.show', $tunnel) }}" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-bleu-600" title="Ouvrir">
                                            <x-marketing::icone nom="crayon" class="h-4 w-4" />
                                        </a>
                                        <form method="POST" action="{{ route('marketing.tunnels.dupliquer', $tunnel) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-bleu-600" title="Dupliquer">
                                                <x-marketing::icone nom="copier" class="h-4 w-4" />
                                            </button>
                                        </form>
                                        @if ($tunnel->estPublie())
                                            <a href="{{ $tunnel->urlPublique() }}" target="_blank" rel="noopener" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-bleu-600" title="Voir en ligne">
                                                <x-marketing::icone nom="lien-externe" class="h-4 w-4" />
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $tunnels->links('marketing.partials.pagination') }}</div>
        @endif
    </div>
@endsection
