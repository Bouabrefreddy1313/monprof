@extends('admin.layouts.app')

@php($numero = $cfg['prefixe'] . '-' . str_pad($demande->id, 4, '0', STR_PAD_LEFT))
@section('titre', ucfirst($cfg['singulier']) . ' ' . $numero)

@section('actions')
    <a href="{{ route('admin.devis.index', ['type' => $type]) }}" class="adm-btn-secondaire mr-auto">
        <x-admin::icone nom="fleche-gauche" class="h-4 w-4" /> Retour aux demandes
    </a>
    <a href="{{ route('admin.devis.edit', [$type, $demande->id]) }}" class="adm-btn-bleu"><x-admin::icone nom="crayon" class="h-4 w-4" /> Modifier</a>
@endsection

@section('contenu')
@php
    $S = \App\Services\Admin\Commandes\Statut::class;
    $badgeStatut = ['nouvelle' => 'bg-marque-bleu-clair text-marque-bleu-vif ring-blue-600/20', 'convertie' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'refusee' => 'bg-slate-100 text-slate-600 ring-slate-500/20'];
    $commande = $type === 'devis' ? 'devis' : 'sur-mesure';
@endphp

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <article class="adm-carte p-6 sm:p-8 xl:col-span-2">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <span class="adm-badge {{ $badgeStatut[$demande->statut] ?? '' }}">{{ $statuts[$demande->statut] ?? $demande->statut }}</span>
            <span class="text-sm text-slate-500">Reçue le {{ \Illuminate\Support\Carbon::parse($demande->created_at)->format('d/m/Y à H:i') }}</span>
        </div>

        <dl class="mt-6 grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2">
            @foreach ($cfg['champs'] as $colonne => [$libelle])
                <div class="{{ $colonne === 'besoins' ? 'sm:col-span-2' : '' }}">
                    <dt class="text-xs font-extrabold uppercase tracking-wide text-slate-500">{{ $libelle }}</dt>
                    <dd class="mt-1 whitespace-pre-line font-semibold text-slate-800">
                        @if ($colonne === 'cours_id')
                            @if ($demande->cours_id)
                                <a href="{{ route('entreprises.cours.show', $demande->cours_id) }}" target="_blank" class="text-marque-bleu-vif hover:underline">{{ $demande->cours_titre ?? 'Formation #' . $demande->cours_id }}</a>
                            @else
                                —
                            @endif
                        @elseif ($colonne === 'email')
                            <a href="mailto:{{ $demande->email }}" class="text-marque-bleu-vif hover:underline">{{ $demande->email }}</a>
                        @else
                            {{ $demande->$colonne ?: '—' }}
                        @endif
                    </dd>
                </div>
            @endforeach
            @if ($demande->notes_admin)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-extrabold uppercase tracking-wide text-slate-500">Notes internes</dt>
                    <dd class="mt-1 whitespace-pre-line rounded-xl bg-amber-50 p-3 text-sm text-amber-900">{{ $demande->notes_admin }}</dd>
                </div>
            @endif
        </dl>
    </article>

    <aside class="space-y-6">
        {{-- Conversion en commande --}}
        <div class="adm-carte p-5" x-data="{ ouvert: {{ $errors->has('montant') ? 'true' : 'false' }} }">
            @if ($demande->statut === 'convertie')
                <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Commande</h2>
                <p class="mt-3 text-2xl font-black text-marque-bleu">{{ number_format((float) $demande->montant, 0, ',', ' ') }} <span class="text-sm">FCFA</span></p>
                <div class="mt-2"><x-admin::statut :statut="$S::depuis($demande->statut_paiement)" /></div>
                <p class="mt-2 text-xs text-slate-500">Convertie le {{ \Illuminate\Support\Carbon::parse($demande->converti_le)->format('d/m/Y') }}</p>
                <a href="{{ route('admin.commandes.show', [$commande, $demande->id]) }}" class="adm-btn-primaire mt-4 w-full">Voir la commande</a>
                <button type="button" @click="ouvert = !ouvert" class="adm-btn-secondaire mt-2 w-full">Modifier le montant</button>
            @else
                <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Convertir en commande</h2>
                <p class="mt-2 text-sm text-slate-600">La demande apparaîtra dans <strong>Commandes › Entreprises</strong> avec le montant saisi.</p>
                <button type="button" @click="ouvert = !ouvert" class="adm-btn-primaire mt-4 w-full"><x-admin::icone nom="panier" class="h-4 w-4" /> Convertir en commande</button>
            @endif

            <form x-cloak x-show="ouvert" x-transition method="POST" action="{{ route('admin.devis.convertir', [$type, $demande->id]) }}" class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                @csrf
                <div>
                    <label for="montant" class="adm-label">Montant (FCFA)</label>
                    <input id="montant" name="montant" type="number" min="0" step="1" required value="{{ old('montant', $demande->montant !== null ? (int) $demande->montant : '') }}" class="adm-champ">
                </div>
                <div>
                    <label for="statut_paiement" class="adm-label">Statut du paiement</label>
                    <select id="statut_paiement" name="statut_paiement" class="adm-champ">
                        @foreach ($S::TOUS as $s)
                            <option value="{{ $s }}" @selected(old('statut_paiement', $demande->statut_paiement ?? $S::ATTENTE) === $s)>{{ $S::libelle($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="adm-btn-bleu w-full">Enregistrer</button>
            </form>
        </div>

        <div class="adm-carte space-y-2 p-5">
            <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Autres actions</h2>
            @if ($demande->statut !== 'refusee')
                <form method="POST" action="{{ route('admin.devis.statut', [$type, $demande->id]) }}"
                      @if ($demande->statut === 'convertie') onsubmit="return confirm('Cette demande est convertie : la refuser la retire des commandes. Continuer ?')" @endif>
                    @csrf @method('PATCH')
                    <input type="hidden" name="statut" value="refusee">
                    <button class="adm-btn-secondaire w-full"><x-admin::icone nom="interdit" class="h-4 w-4" /> Refuser la demande</button>
                </form>
            @endif
            @if ($demande->statut !== 'nouvelle')
                <form method="POST" action="{{ route('admin.devis.statut', [$type, $demande->id]) }}"
                      @if ($demande->statut === 'convertie') onsubmit="return confirm('La commande correspondante sera retirée des commandes. Continuer ?')" @endif>
                    @csrf @method('PATCH')
                    <input type="hidden" name="statut" value="nouvelle">
                    <button class="adm-btn-secondaire w-full"><x-admin::icone nom="horloge" class="h-4 w-4" /> Remettre en « Nouvelle »</button>
                </form>
            @endif
            @if ($equipe->estAdmin())
                <form method="POST" action="{{ route('admin.devis.destroy', [$type, $demande->id]) }}"
                      onsubmit="return confirm('Supprimer définitivement cette demande ? Cette action est irréversible.')">
                    @csrf @method('DELETE')
                    <button class="adm-btn w-full text-red-600 hover:bg-red-50"><x-admin::icone nom="corbeille" class="h-4 w-4" /> Supprimer</button>
                </form>
            @endif
        </div>
    </aside>
</div>
@endsection
