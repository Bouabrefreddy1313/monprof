@extends('admin.layouts.app')

@section('titre', 'Lead : ' . ($lead->prenom ?: 'n° ' . $lead->id))

@section('actions')
    <a href="{{ route('admin.leads.index') }}" class="adm-btn-secondaire mr-auto"><x-admin::icone nom="fleche-gauche" class="h-4 w-4" /> Retour aux leads</a>
@endsection

@section('contenu')
@include('admin.partials.onglets-rubrique')
@php($statuts = \App\Http\Controllers\Admin\LeadController::STATUTS)

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <div class="space-y-6 xl:col-span-2">
        <section class="adm-carte p-6">
            <h2 class="text-base font-black text-marque-bleu">Coordonnées</h2>
            <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-xs font-extrabold uppercase text-slate-500">Prénom</dt><dd class="font-bold">{{ $lead->prenom ?: '—' }}</dd></div>
                <div><dt class="text-xs font-extrabold uppercase text-slate-500">Téléphone</dt><dd>@if ($lead->telephone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $lead->telephone) }}" class="font-bold text-marque-bleu-vif">{{ $lead->telephone }}</a>@else — @endif</dd></div>
                <div><dt class="text-xs font-extrabold uppercase text-slate-500">E-mail</dt><dd>@if ($lead->email)<a href="mailto:{{ $lead->email }}" class="text-marque-bleu-vif">{{ $lead->email }}</a>@else — @endif</dd></div>
                <div><dt class="text-xs font-extrabold uppercase text-slate-500">Contact préféré</dt><dd>{{ $lead->moyen_contact_prefere ?: '—' }} {{ $lead->creneau_rappel ? '· ' . $lead->creneau_rappel : '' }}</dd></div>
                <div><dt class="text-xs font-extrabold uppercase text-slate-500">Consentement</dt><dd>{{ $lead->consentement ? 'Oui' : 'Non' }} {{ $lead->consentement_date ? '(' . $lead->consentement_date->format('d/m/Y') . ')' : '' }}</dd></div>
                <div><dt class="text-xs font-extrabold uppercase text-slate-500">Parcours</dt><dd>{{ $lead->session?->parcours_choisi ?? '—' }}</dd></div>
            </dl>
        </section>

        <section class="adm-carte p-6">
            <h2 class="text-base font-black text-marque-bleu">Recommandation</h2>
            <p class="mt-3 font-bold text-slate-800">{{ $lead->titre_recommandation ?? $lead->titre_cours_recommande ?? 'Aucune' }}</p>
            @if ($lead->type_page_recommandee)<p class="text-xs text-slate-500">{{ $lead->type_page_recommandee }}</p>@endif
            @if ($lead->url_page_recommandee)<a href="{{ $lead->url_page_recommandee }}" target="_blank" class="mt-1 inline-block text-sm font-bold text-marque-bleu-vif hover:underline">Voir la page recommandée</a>@endif
            @if ($lead->texte_recommandation)<p class="mt-3 whitespace-pre-line rounded-xl bg-slate-50 p-3 text-sm text-slate-700">{{ $lead->texte_recommandation }}</p>@endif
            @if ($lead->aucune_correspondance)<p class="mt-2 text-sm font-semibold text-orange-700">Aucune formation ne correspondait exactement.</p>@endif
        </section>

        @if ($lead->session?->answers?->count())
            <section class="adm-carte p-6">
                <h2 class="text-base font-black text-marque-bleu">Réponses au diagnostic</h2>
                <dl class="mt-4 divide-y divide-slate-100 text-sm">
                    @foreach ($lead->session->answers as $a)
                        @php($rep = $a->parsed_reponse)
                        <div class="grid grid-cols-1 gap-1 py-2 sm:grid-cols-2">
                            <dt class="font-semibold text-slate-500">{{ $a->question_label ?? $a->question?->titre ?? $a->question_identifier }}</dt>
                            <dd class="text-slate-800">{{ is_array($rep) ? implode(', ', array_map(fn ($x) => is_scalar($x) ? $x : json_encode($x), $rep)) : $rep }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif

        <section class="adm-carte p-6">
            <h2 class="text-base font-black text-marque-bleu">Historique</h2>
            <form method="POST" action="{{ route('admin.leads.note', $lead->id) }}" class="mt-4 flex flex-col gap-2 sm:flex-row">
                @csrf
                <label for="note" class="sr-only">Ajouter une note</label>
                <textarea id="note" name="note" rows="2" maxlength="1000" required class="adm-champ" placeholder="Ajouter une note (appel, rendez-vous…)"></textarea>
                <button class="adm-btn-primaire shrink-0">Ajouter la note</button>
            </form>
            <ol class="mt-5 space-y-4 border-l-2 border-slate-200 pl-5">
                @forelse ($lead->activities->sortByDesc('created_at') as $act)
                    <li class="relative">
                        <span class="absolute -left-[27px] top-1 h-3 w-3 rounded-full bg-marque-orange ring-4 ring-white"></span>
                        <p class="text-xs text-slate-500">{{ $act->created_at?->format('d/m/Y H:i') }} · {{ $act->auteur_nom ?? $act->admin?->name ?? 'Admin' }} · {{ str_replace('_', ' ', $act->type_action) }}</p>
                        <p class="text-sm text-slate-800">{{ $act->details }}</p>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Aucune action pour l'instant.</li>
                @endforelse
            </ol>
        </section>
    </div>

    <aside class="space-y-6">
        <form method="POST" action="{{ route('admin.leads.status', $lead->id) }}" class="adm-carte space-y-3 p-5">
            @csrf
            <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Statut</h2>
            <select name="statut" class="adm-champ">
                @foreach ($statuts as $cle => $libelle)<option value="{{ $cle }}" @selected($lead->statut === $cle)>{{ $libelle }}</option>@endforeach
            </select>
            <button class="adm-btn-bleu w-full">Mettre à jour</button>
        </form>

        <form method="POST" action="{{ route('admin.leads.assign', $lead->id) }}" class="adm-carte space-y-3 p-5">
            @csrf
            <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Responsable</h2>
            <select name="assigned_to" class="adm-champ">
                <option value="">Personne</option>
                @foreach ($admins as $a)<option value="{{ $a->id }}" @selected($lead->assigned_to === $a->id)>{{ $a->name }}</option>@endforeach
            </select>
            <button class="adm-btn-secondaire w-full">Assigner</button>
        </form>

        <form method="POST" action="{{ route('admin.leads.change-course', $lead->id) }}" class="adm-carte space-y-3 p-5"
              x-data="rechercheCours(@js(route('admin.leads.cours')), null, '')" @click.outside="ouvert = false">
            @csrf
            <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Changer le cours recommandé</h2>
            <input type="hidden" name="cours_id" :value="id ?? ''">
            <div class="relative">
                <input type="text" x-model="q" @input="chercher()" class="adm-champ" placeholder="Rechercher un cours…" autocomplete="off" aria-label="Cours">
                <ul x-cloak x-show="ouvert" class="absolute z-20 mt-1 max-h-60 w-full overflow-auto rounded-xl bg-white p-1 shadow-lg ring-1 ring-slate-200">
                    <template x-for="item in resultats" :key="item.id">
                        <li><button type="button" @click="choisir(item)" class="w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-orange-50" x-text="item.titre"></button></li>
                    </template>
                </ul>
            </div>
            <button class="adm-btn-secondaire w-full" :disabled="!id">Remplacer</button>
        </form>

        @if ($equipe->estSuperAdmin() && \Illuminate\Support\Facades\Route::has('particuliers.superadmin.diagnostic.leads.erase'))
            <form method="POST" action="{{ route('particuliers.superadmin.diagnostic.leads.erase', $lead->id) }}" class="adm-carte p-5"
                  onsubmit="return confirm('Effacer toutes les données personnelles de ce prospect (droit à l\'effacement) ? Action irréversible.')">
                @csrf @method('DELETE')
                <button class="adm-btn w-full text-red-600 hover:bg-red-50"><x-admin::icone nom="corbeille" class="h-4 w-4" /> Effacer les données (RGPD)</button>
            </form>
        @endif
    </aside>
</div>
@endsection
