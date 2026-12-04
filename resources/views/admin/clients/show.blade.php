@extends('admin.layouts.app')

@section('titre', 'Client : ' . $client->name)

@section('actions')
    <a href="{{ route('admin.clients.index') }}" class="adm-btn-secondaire mr-auto"><x-admin::icone nom="fleche-gauche" class="h-4 w-4" /> Retour aux clients</a>
    <a href="{{ route('admin.clients.edit', [$espace, $client->id]) }}" class="adm-btn-bleu"><x-admin::icone nom="crayon" class="h-4 w-4" /> Modifier la fiche</a>
@endsection

@section('contenu')
@php
    $h = $historique;
    $date = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '—';
@endphp
<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <div class="space-y-6 xl:col-span-2">
        {{-- Commandes : références et statut uniquement, l'argent se gère dans Commandes --}}
        <section class="adm-carte p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-base font-black text-marque-bleu">Commandes ({{ $h['commandes']->count() }})</h2>
                <span class="text-xs text-slate-500">Montants et paiements : rubrique Commandes</span>
            </div>
            <ul class="mt-4 divide-y divide-slate-100 text-sm">
                @forelse ($h['commandes'] as $c)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                        <span><span class="font-mono text-xs font-bold text-marque-bleu-vif">{{ $c['numero'] }}</span> · {{ $c['service'] }}</span>
                        <span class="flex items-center gap-2">
                            <x-admin::statut :statut="$c['statut']" />
                            <a href="{{ route('admin.commandes.show', [$c['source'], $c['id']]) }}" class="text-xs font-bold text-marque-bleu-vif hover:underline">Voir dans Commandes</a>
                        </span>
                    </li>
                @empty
                    <li class="py-2 text-slate-500">Aucune commande avec cet e-mail.</li>
                @endforelse
            </ul>
        </section>

        <section class="adm-carte p-6">
            <h2 class="text-base font-black text-marque-bleu">Inscriptions (soutien, Petits Bilingues, activités)</h2>
            <ul class="mt-4 divide-y divide-slate-100 text-sm">
                @forelse ($h['inscriptions'] as $i)
                    <li class="py-2.5"><strong>{{ $i->activite }}</strong> · {{ $i->nom_enfant }}{{ $i->age_enfant ? ' (' . $i->age_enfant . ' ans)' : '' }} · inscrit le {{ $date($i->created_at) }}</li>
                @empty
                    <li class="py-2 text-slate-500">Aucune inscription.</li>
                @endforelse
            </ul>
        </section>

        <section class="adm-carte p-6">
            <h2 class="text-base font-black text-marque-bleu">Formations suivies ou demandées</h2>
            <ul class="mt-4 divide-y divide-slate-100 text-sm">
                @foreach ($h['reservations'] as $r)
                    <li class="py-2.5"><strong>{{ $r->cours_titre ?? 'Formation' }}</strong> · réservation {{ $r->formule }} · session {{ $r->session ?: 'à choisir' }} · {{ $date($r->created_at) }}</li>
                @endforeach
                @foreach ($h['videos'] as $v)
                    <li class="py-2.5"><strong>{{ $v->video_titre ?? 'Vidéo DCG / DSCG' }}</strong> · vidéo en ligne · {{ $date($v->created_at) }}</li>
                @endforeach
                @foreach ($h['devis'] as $d)
                    <li class="py-2.5"><strong>{{ $d->cours_titre ?? 'Formation entreprise' }}</strong> · demande de devis ({{ \App\Http\Controllers\Admin\DevisController::STATUTS[$d->statut] ?? $d->statut }}) · {{ $date($d->created_at) }}</li>
                @endforeach
                @if ($h['reservations']->isEmpty() && $h['videos']->isEmpty() && $h['devis']->isEmpty())
                    <li class="py-2 text-slate-500">Aucune formation.</li>
                @endif
            </ul>
        </section>

        <section class="adm-carte p-6">
            <h2 class="text-base font-black text-marque-bleu">Bons</h2>
            <ul class="mt-4 divide-y divide-slate-100 text-sm">
                @forelse ($h['bons'] as $b)
                    <li class="py-2.5"><strong>{{ $b->bon_titre ?? 'Bon' }}</strong> · code <span class="font-mono">{{ $b->code ?? '—' }}</span>{{ ! empty($b->is_used) ? ' · utilisé' : '' }} · {{ $date($b->created_at) }}</li>
                @empty
                    <li class="py-2 text-slate-500">Aucun bon acheté.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <aside class="space-y-6">
        <div class="adm-carte p-6">
            <h2 class="text-lg font-black text-marque-bleu">{{ $client->name }}</h2>
            <p class="mt-1"><span class="adm-badge {{ $espace === 'entreprises' ? 'bg-marque-bleu-clair text-marque-bleu-vif ring-blue-600/20' : 'bg-marque-orange-clair text-marque-orange-fonce ring-orange-600/20' }}">{{ $espace === 'entreprises' ? 'Entreprise' : 'Particulier' }}</span></p>
            <dl class="mt-4 space-y-2 text-sm">
                <div><dt class="text-xs font-extrabold uppercase text-slate-500">E-mail</dt><dd><a href="mailto:{{ $client->email }}" class="text-marque-bleu-vif">{{ $client->email }}</a></dd></div>
                @if ($espace === 'entreprises')<div><dt class="text-xs font-extrabold uppercase text-slate-500">Rôle</dt><dd>{{ \App\Http\Controllers\Admin\ClientController::ROLES[$client->role] ?? $client->role }}</dd></div>@endif
                <div><dt class="text-xs font-extrabold uppercase text-slate-500">Inscrit le</dt><dd>{{ $date($client->created_at) }}</dd></div>
                <div><dt class="text-xs font-extrabold uppercase text-slate-500">E-mail vérifié</dt><dd>{{ $client->email_verified_at ? 'Oui' : 'Non' }}</dd></div>
            </dl>
        </div>
        <form method="POST" action="{{ route('admin.clients.reinitialiser', [$espace, $client->id]) }}" class="adm-carte p-5"
              onsubmit="return confirm(@js('Envoyer à ' . $client->email . ' un lien pour choisir un nouveau mot de passe ?'))">
            @csrf
            <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Mot de passe</h2>
            <p class="mt-2 text-sm text-slate-600">Le client reçoit un e-mail avec un lien pour choisir lui-même un nouveau mot de passe.</p>
            <button class="adm-btn-secondaire mt-3 w-full">Réinitialiser le mot de passe</button>
        </form>
        @if ($equipe->estAdmin())
            <form method="POST" action="{{ route('admin.clients.destroy', [$espace, $client->id]) }}" class="adm-carte p-5"
                  onsubmit="return confirm(@js('Supprimer le compte de ' . $client->name . ' ? Ses commandes et inscriptions sont conservées.'))">
                @csrf @method('DELETE')
                <button class="adm-btn w-full text-red-600 hover:bg-red-50"><x-admin::icone nom="corbeille" class="h-4 w-4" /> Supprimer ce compte</button>
            </form>
        @endif
    </aside>
</div>
@endsection
