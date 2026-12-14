@extends('admin.layouts.app')

@section('titre', 'Commande ' . $commande['numero'])

@section('actions')
    <a href="{{ route('admin.commandes.index', ['section' => $commande['section']]) }}" class="adm-btn-secondaire mr-auto">
        <x-admin::icone nom="fleche-gauche" class="h-4 w-4" /> Retour aux commandes
    </a>
    <button type="button" onclick="window.print()" class="adm-btn-secondaire"><x-admin::icone nom="imprimante" class="h-4 w-4" /> Imprimer la facture</button>
    @can('commandes.modifier')
        <a href="{{ route('admin.commandes.edit', [$commande['source'], $commande['id']]) }}" class="adm-btn-bleu"><x-admin::icone nom="crayon" class="h-4 w-4" /> Modifier</a>
    @endcan
@endsection

@section('contenu')
@php
    $S = \App\Services\Admin\Commandes\Statut::class;
    $fcfa = fn ($m) => number_format((float) $m, 0, ',', ' ');
    $c = $commande;
@endphp

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    {{-- Facture --}}
    <article class="adm-carte p-6 sm:p-8 xl:col-span-2">
        <header class="flex flex-col justify-between gap-6 border-b border-slate-200 pb-6 sm:flex-row">
            <div class="flex items-center gap-3">
                <img src="{{ asset('asset/img/logo.png') }}" alt="" class="h-12 w-12">
                <div>
                    <p class="text-lg font-black text-marque-bleu">MON PROF CHEZ MOI</p>
                    <p class="text-xs text-slate-500">Riviera 4 Synacassi 1, Abidjan · +225 01 53 75 15 44 · info@monprofchezmoi-ci.com</p>
                </div>
            </div>
            <div class="sm:text-right">
                <p class="text-xs font-extrabold uppercase tracking-wide text-slate-500">Facture</p>
                <p class="font-mono text-xl font-black text-marque-orange">FAC-{{ $c['numero'] }}</p>
                <p class="text-xs text-slate-500">{{ $c['date']?->format('d/m/Y à H:i') }}</p>
            </div>
        </header>

        <div class="grid grid-cols-1 gap-6 border-b border-slate-200 py-6 sm:grid-cols-2">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-wide text-slate-500">Client</p>
                <p class="mt-1 font-extrabold text-marque-bleu">{{ $c['client'] }}</p>
                @if ($c['entreprise'])<p class="font-semibold text-marque-bleu-vif">{{ $c['entreprise'] }}</p>@endif
                @if ($c['email'])<p class="text-sm"><a href="mailto:{{ $c['email'] }}" class="hover:text-marque-orange">{{ $c['email'] }}</a></p>@endif
                @if ($c['telephone'])<p class="text-sm text-slate-600">{{ $c['telephone'] }}</p>@endif
            </div>
            <div class="sm:text-right">
                <p class="text-xs font-extrabold uppercase tracking-wide text-slate-500">Statut du paiement</p>
                <div class="mt-1"><x-admin::statut :statut="$c['statut']" :brut="$c['statut_brut']" /></div>
                <p class="mt-2 text-xs text-slate-500">{{ $c['source_nom'] }} · espace {{ $c['section'] }}</p>
                @if ($c['categorie_libelle'])<p class="text-xs text-slate-500">{{ $c['categorie_libelle'] }}</p>@endif
            </div>
        </div>

        <table class="mt-6 w-full text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-left text-xs font-extrabold uppercase tracking-wide text-slate-500">
                    <th class="pb-2">Prestation</th>
                    @if ($c['participants'])<th class="pb-2 text-center">Participants</th>@endif
                    <th class="pb-2 text-right">Montant</th>
                </tr>
            </thead>
            <tbody>
                <tr class="border-b border-slate-100">
                    <td class="py-3">
                        <p class="font-bold text-slate-800">{{ $c['service'] }}</p>
                        @if ($c['precisions'])<p class="text-xs text-slate-500">{{ $c['precisions'] }}</p>@endif
                    </td>
                    @if ($c['participants'])<td class="py-3 text-center font-bold">{{ $c['participants'] }}</td>@endif
                    <td class="py-3 text-right font-extrabold">{{ $fcfa($c['montant']) }} FCFA</td>
                </tr>
            </tbody>
            <tfoot>
                <tr>
                    <td class="pt-4 text-right font-extrabold text-slate-600" colspan="{{ $c['participants'] ? 2 : 1 }}">Total</td>
                    <td class="pt-4 text-right text-xl font-black text-marque-orange">{{ $fcfa($c['montant']) }} FCFA</td>
                </tr>
            </tfoot>
        </table>
    </article>

    {{-- Actions + données --}}
    <aside class="space-y-6 adm-pas-imprimer">
        {{-- Suivi du traitement + traçabilité --}}
        <div class="adm-carte p-5">
            <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Traitement</h2>
            @if ($traitePar)
                <p class="mt-2 text-sm font-semibold text-marque-bleu">{{ $traitePar }}</p>
            @endif
            @can('commandes.traiter')
                <form method="POST" action="{{ route('admin.commandes.traitement', [$c['source'], $c['id']]) }}" class="mt-3 flex gap-2">
                    @csrf @method('PATCH')
                    <label for="etat-traitement" class="sr-only">Statut de traitement</label>
                    <select id="etat-traitement" name="etat" class="adm-champ">
                        @foreach (\App\Services\Admin\Commandes\Traitement::ETATS as $cleEtat => $libelleEtat)
                            <option value="{{ $cleEtat }}" @selected($traitement === $cleEtat)>{{ $libelleEtat }}</option>
                        @endforeach
                    </select>
                    <button class="adm-btn-bleu">Enregistrer</button>
                </form>
            @else
                <p class="mt-2 text-sm">{{ \App\Services\Admin\Commandes\Traitement::ETATS[$traitement] }}</p>
            @endcan
            @if ($historique->isNotEmpty())
                <ul class="mt-4 space-y-2 border-t border-slate-100 pt-3 text-xs text-slate-600">
                    @foreach ($historique as $h)
                        <li><strong class="text-slate-800">{{ $h->libelle }}</strong><br>par {{ $h->auteur }} le {{ \Illuminate\Support\Carbon::parse($h->created_at)->format('d/m/Y à H:i') }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="adm-carte p-5">
            <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Paiement</h2>
            @cannot('commandes.valider-paiement')
                <p class="mt-3 text-sm text-slate-500">Statut : {{ $S::libelle($c['statut']) }}</p>
            @endcannot
            @can('commandes.valider-paiement')
            <div class="mt-4 space-y-2">
                @foreach ([$S::VALIDE => ['coche', 'Valider le paiement', 'bg-emerald-600 hover:bg-emerald-700 text-white'], $S::ATTENTE => ['horloge', 'Mettre en attente', 'bg-orange-500 hover:bg-orange-600 text-white'], $S::ANNULE => ['interdit', 'Annuler', 'bg-white text-red-700 ring-1 ring-red-200 hover:bg-red-50']] as $valeur => [$icone, $libelle, $classes])
                    @if ($c['statut'] !== $valeur)
                        <form method="POST" action="{{ route('admin.commandes.statut', [$c['source'], $c['id']]) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="statut" value="{{ $valeur }}">
                            <button class="adm-btn w-full {{ $classes }}"><x-admin::icone :nom="$icone" class="h-4 w-4" /> {{ $libelle }}</button>
                        </form>
                    @endif
                @endforeach
            </div>
            @endcan
            @can('commandes.supprimer')
                <form method="POST" action="{{ route('admin.commandes.destroy', [$c['source'], $c['id']]) }}" class="mt-4 border-t border-slate-100 pt-4"
                      onsubmit="return confirm('Supprimer définitivement la commande {{ $c['numero'] }} ? Cette action est irréversible.')">
                    @csrf @method('DELETE')
                    <button class="adm-btn w-full text-red-600 hover:bg-red-50"><x-admin::icone nom="corbeille" class="h-4 w-4" /> Supprimer la commande</button>
                </form>
            @endcan
        </div>

        <div class="adm-carte p-5">
            <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Toutes les informations</h2>
            <dl class="mt-3 divide-y divide-slate-100 text-sm">
                @foreach ((array) $brut as $champ => $valeur)
                    @continue(in_array($champ, ['password', 'remember_token', 'token'], true))
                    <div class="grid grid-cols-5 gap-2 py-2">
                        <dt class="col-span-2 break-words font-semibold text-slate-500">{{ str_replace('_', ' ', $champ) }}</dt>
                        <dd class="col-span-3 break-words text-slate-800">{{ $valeur === null || $valeur === '' ? '—' : $valeur }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </aside>
</div>
@endsection
