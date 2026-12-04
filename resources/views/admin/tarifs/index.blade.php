@extends('admin.layouts.app')

@section('titre', $titre)

@section('actions')
    @if ($rubrique === 'activites')
        <a href="{{ route('admin.ressources.create', 'activites') }}" class="adm-btn-primaire"><x-admin::icone nom="plus" class="h-4 w-4" /> Ajouter une activité</a>
    @else
        <a href="{{ route('admin.tarifs.create', $rubrique) }}" class="adm-btn-primaire">
            <x-admin::icone nom="plus" class="h-4 w-4" /> {{ $rubrique === 'bilingues' ? 'Ajouter un atelier' : 'Ajouter un programme' }}
        </a>
    @endif
@endsection

@section('contenu')
@include('admin.partials.onglets-rubrique')
@php($fcfa = fn ($m) => \App\Support\Tarifs::fcfa($m))

<p class="mb-6 rounded-2xl bg-marque-bleu-clair px-4 py-3 text-sm text-marque-bleu ring-1 ring-blue-100">
    Les prix et textes modifiés ici s'affichent <strong>immédiatement</strong> sur les pages publiques. Une offre masquée n'apparaît plus sur le site.
</p>

<div class="space-y-6">
    @foreach ($pages as $page => [, $libellePage, $urlPage])
        @php($liste = $offres->get($page, collect()))
        @php($fixe = in_array($page, $prixSeulement, true))
        <section class="adm-carte overflow-hidden">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="text-base font-black text-marque-bleu">{{ $libellePage }}</h2>
                    <p class="text-xs text-slate-500">{{ $liste->count() }} offre{{ $liste->count() > 1 ? 's' : '' }} · {{ $liste->sum(fn ($o) => $o->formules->count()) }} formules</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ url($urlPage) }}#tarifs" target="_blank" class="adm-btn-secondaire adm-btn-sm"><x-admin::icone nom="lien" class="h-4 w-4" /> Voir la page</a>
                    @unless ($fixe)
                        <a href="{{ route('admin.tarifs.create', [$rubrique, 'page' => $page]) }}" class="adm-btn-secondaire adm-btn-sm"><x-admin::icone nom="plus" class="h-4 w-4" /> Ajouter une offre</a>
                    @endunless
                </div>
            </header>

            @if ($liste->isEmpty())
                <x-admin::vide titre="Aucune offre" icone="ticket">{{ $rubrique === 'activites' ? 'Ajoutez une offre pour afficher des tarifs sur la page de cette activité.' : 'Sans offre active, la page affiche ses anciens tarifs écrits en dur.' }}</x-admin::vide>
            @else
                <div class="overflow-x-auto">
                    <table class="adm-table">
                        <thead><tr>
                            @if ($rubrique === 'bilingues')<th>Groupe</th>@endif
                            <th>Offre</th><th>Formules et prix (FCFA)</th><th>Visible</th><th class="text-right">Actions</th>
                        </tr></thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($liste as $o)
                                <tr @class(['opacity-60' => ! $o->actif])>
                                    @if ($rubrique === 'bilingues')
                                        <td class="whitespace-nowrap text-xs font-bold text-slate-600">{{ $o->groupe?->emoji }} {{ $o->groupe?->nom ?? '—' }}<div class="font-normal text-slate-400">{{ $o->groupe?->tranche_age }}</div></td>
                                    @endif
                                    <td class="min-w-[13rem]">
                                        <a href="{{ route('admin.tarifs.edit', [$rubrique, $o]) }}" class="font-bold text-slate-800 hover:text-marque-orange">{{ $o->titre }}</a>
                                        <div class="mt-0.5 flex flex-wrap gap-1">
                                            @if ($o->type !== 'carte')<span class="adm-badge bg-slate-100 text-slate-600 ring-slate-500/20">{{ \App\Models\Tarifs\Offre::TYPES[$o->type] ?? $o->type }}</span>@endif
                                            @if ($o->populaire)<span class="adm-badge bg-marque-orange-clair text-marque-orange-fonce ring-orange-600/20">★ {{ $o->badge ?: 'Populaire' }}</span>@endif
                                        </div>
                                    </td>
                                    <td class="text-xs">
                                        <ul class="space-y-0.5">
                                            @foreach ($o->formules as $f)
                                                <li @class(['line-through opacity-50' => ! $f->actif])>
                                                    <span class="text-slate-600">{{ $f->libelle }}</span>
                                                    <span class="font-extrabold text-marque-bleu">{{ $fcfa($f->prix) }}</span>
                                                    @if ($f->par_defaut && $o->type === 'carte')<span class="text-marque-orange" title="Sélectionnée par défaut">●</span>@endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td>
                                        @if ($fixe)
                                            <span class="text-xs text-slate-400">Toujours affichée</span>
                                        @else
                                        <form method="POST" action="{{ route('admin.tarifs.visibilite', [$rubrique, $o]) }}">
                                            @csrf @method('PATCH')
                                            <button class="adm-badge {{ $o->actif ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-100 text-slate-500 ring-slate-500/20' }}" title="Cliquer pour {{ $o->actif ? 'masquer' : 'afficher' }}">
                                                {{ $o->actif ? 'Affichée' : 'Masquée' }}
                                            </button>
                                        </form>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap text-right">
                                        <a href="{{ route('admin.tarifs.edit', [$rubrique, $o]) }}" class="adm-btn-secondaire adm-btn-sm"><x-admin::icone nom="crayon" class="h-4 w-4" /> {{ $fixe ? 'Modifier les prix' : 'Modifier' }}</a>
                                        @if ($equipe->estAdmin() && ! $fixe)
                                            <form method="POST" action="{{ route('admin.tarifs.destroy', [$rubrique, $o]) }}" class="inline"
                                                  onsubmit="return confirm(@js('Supprimer « ' . $o->titre . ' » et toutes ses formules ? Pour simplement le retirer du site, masquez-le plutôt.'))">
                                                @csrf @method('DELETE')
                                                <button class="rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-red-600" title="Supprimer"><x-admin::icone nom="corbeille" class="h-4 w-4" /><span class="sr-only">Supprimer</span></button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endforeach
</div>
@endsection
