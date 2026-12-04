@extends('admin.layouts.app')

@php
    $numero = $cfg['prefixe'] . '-' . str_pad($demande->id, 4, '0', STR_PAD_LEFT);
@endphp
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
    $badgeStatut = ['nouvelle' => 'bg-marque-bleu-clair text-marque-bleu-vif ring-blue-600/20', 'en_cours' => 'bg-amber-50 text-amber-700 ring-amber-600/20', 'envoyee' => 'bg-violet-50 text-violet-700 ring-violet-600/20', 'acceptee' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'refusee' => 'bg-slate-100 text-slate-600 ring-slate-500/20'];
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
        {{-- Suivi de la demande (le montant et le paiement se gèrent dans Commandes) --}}
        <div class="adm-carte space-y-2 p-5">
            <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Suivi de la demande</h2>
            <p class="pb-2 text-sm text-slate-600">Statut actuel : <strong>{{ $statuts[$demande->statut] ?? $demande->statut }}</strong></p>
            @if ($demande->statut === 'acceptee')
                <a href="{{ route('admin.commandes.show', [$commande, $demande->id]) }}" class="adm-btn-primaire w-full"><x-admin::icone nom="panier" class="h-4 w-4" /> Voir dans Commandes</a>
            @else
                <form method="POST" action="{{ route('admin.devis.accepter', [$type, $demande->id]) }}"
                      onsubmit="return confirm('Le client a accepté le devis ? La commande sera créée dans « Commandes – À traiter ».')">
                    @csrf
                    <button class="adm-btn-primaire w-full"><x-admin::icone nom="coche" class="h-4 w-4" /> Devis accepté : créer la commande</button>
                </form>
            @endif
            @foreach (['en_cours' => ['Marquer « En cours »', 'horloge'], 'envoyee' => ['Marquer « Devis envoyé »', 'document'], 'refusee' => ['Refuser la demande', 'interdit'], 'nouvelle' => ['Remettre en « Nouvelle »', 'horloge']] as $st => [$libelleSt, $iconeSt])
                @continue($demande->statut === $st)
                <form method="POST" action="{{ route('admin.devis.statut', [$type, $demande->id]) }}"
                      @if ($demande->statut === 'acceptee') onsubmit="return confirm('Ce devis est accepté : changer son statut retire la commande de « Commandes – À traiter ». Continuer ?')" @endif>
                    @csrf @method('PATCH')
                    <input type="hidden" name="statut" value="{{ $st }}">
                    <button class="adm-btn-secondaire w-full"><x-admin::icone :nom="$iconeSt" class="h-4 w-4" /> {{ $libelleSt }}</button>
                </form>
            @endforeach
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
