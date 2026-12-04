@extends('admin.layouts.app')

@section('titre', 'Bons de formation')

@section('contenu')
@php($fcfa = fn ($m) => number_format((float) $m, 0, ',', ' '))

<section class="adm-carte overflow-hidden" x-data="{ code: @js(old('code', $searchedOrder && ! $searchedOrder->is_used ? $searchedOrder->code : ($searchedCode ?? ''))) }">
    @include('admin.bons._onglets', ['actif' => 'verifier'])

    <div class="grid grid-cols-1 gap-6 p-4 sm:p-6 xl:grid-cols-2">
        {{-- 1. Rechercher un bon --}}
        <div>
            <h2 class="text-base font-black text-marque-bleu">1. Vérifier un code</h2>
            <p class="mt-1 text-sm text-slate-500">Saisissez le code du bon cadeau présenté par le client.</p>
            <form method="POST" action="{{ route('admin.bons.rechercher') }}" class="mt-4 flex gap-2">
                @csrf
                <label for="code-recherche" class="sr-only">Code du bon</label>
                <input id="code-recherche" name="code" value="{{ $searchedCode ?? '' }}" required minlength="3" maxlength="50" class="adm-champ font-mono uppercase" placeholder="Ex. AB12CD34EF">
                <button class="adm-btn-primaire shrink-0"><x-admin::icone nom="loupe" class="h-4 w-4" /> Vérifier</button>
            </form>

            @if (! empty($hasSearched) && ! $searchedOrder)
                <div class="mt-4 rounded-2xl bg-red-50 p-4 text-sm text-red-800 ring-1 ring-red-200">
                    <p class="font-extrabold">Code introuvable</p>
                    <p>Aucun bon ne correspond au code « {{ $searchedCode }} ».</p>
                </div>
            @elseif ($searchedOrder)
                @php($utilise = $searchedOrder->is_used)
                <div class="mt-4 rounded-2xl p-4 text-sm ring-1 {{ $utilise ? 'bg-orange-50 text-orange-900 ring-orange-200' : 'bg-emerald-50 text-emerald-900 ring-emerald-200' }}">
                    <p class="font-extrabold">{{ $utilise ? 'Bon déjà utilisé' : 'Bon valide et disponible' }}</p>
                    <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1">
                        <dt class="font-semibold opacity-70">Code</dt><dd class="font-mono font-bold">{{ $searchedOrder->code }}</dd>
                        <dt class="font-semibold opacity-70">Montant</dt><dd class="font-bold">{{ $fcfa($searchedOrder->amount_paid) }} FCFA</dd>
                        <dt class="font-semibold opacity-70">E-mail</dt><dd>{{ $searchedOrder->email }}</dd>
                        <dt class="font-semibold opacity-70">Téléphone</dt><dd>{{ $searchedOrder->phone }}</dd>
                        @if ($utilise)
                            <dt class="font-semibold opacity-70">Formation</dt><dd>{{ $searchedOrder->formation->titre ?? 'Formation' }}</dd>
                            <dt class="font-semibold opacity-70">Utilisé le</dt><dd>{{ $searchedOrder->used_at?->format('d/m/Y à H:i') ?? '—' }}</dd>
                        @endif
                    </dl>
                </div>
            @endif
        </div>

        {{-- 2. Lier à une formation --}}
        <div id="lier">
            <h2 class="text-base font-black text-marque-bleu">2. Lier le bon à une formation</h2>
            <p class="mt-1 text-sm text-slate-500">Le bon est alors marqué comme utilisé.</p>
            <form method="POST" action="{{ route('admin.bons.lier_direct') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="code-lier" class="adm-label">Code du bon <span class="text-marque-orange">*</span></label>
                    <input id="code-lier" name="code" x-model="code" required list="bons-disponibles" class="adm-champ font-mono uppercase">
                    <datalist id="bons-disponibles">
                        @foreach ($availableVouchers as $av)
                            <option value="{{ $av->code }}">{{ $fcfa($av->amount_paid) }} F – {{ $av->email }}</option>
                        @endforeach
                    </datalist>
                </div>
                <div>
                    <label for="formation_id" class="adm-label">Formation choisie par le client <span class="text-marque-orange">*</span></label>
                    <select id="formation_id" name="formation_id" required class="adm-champ">
                        <option value="">Choisir une formation…</option>
                        @foreach ($formations as $f)
                            <option value="{{ $f->id }}" @selected(old('formation_id') == $f->id)>{{ $f->titre }}@if ($f->categorie) ({{ $f->categorie }})@endif</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="notes" class="adm-label">Notes</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="1000" class="adm-champ" placeholder="Ex. Cliente Mme Koffi – appel du 08/09 – début prévu le mois prochain">{{ old('notes') }}</textarea>
                </div>
                <button class="adm-btn-bleu w-full"><x-admin::icone nom="coche" class="h-4 w-4" /> Valider et lier le bon</button>
            </form>
        </div>
    </div>

    {{-- 3. Bons en attente d'utilisation --}}
    <div class="border-t border-slate-200">
        <h2 class="px-4 pt-5 text-base font-black text-marque-bleu sm:px-6">Bons achetés en attente d'utilisation ({{ $availableVouchers->count() }})</h2>
        <div class="overflow-x-auto">
            <table class="adm-table mt-3">
                <thead><tr><th>Code</th><th class="text-right">Montant</th><th>E-mail</th><th>Téléphone</th><th>Acheté le</th><th class="text-right">Action</th></tr></thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($availableVouchers as $av)
                        <tr>
                            <td class="font-mono text-xs font-bold text-marque-bleu-vif">{{ $av->code ?? 'N/A' }}</td>
                            <td class="text-right font-extrabold">{{ $fcfa($av->amount_paid) }} F</td>
                            <td>{{ $av->email }}</td>
                            <td>{{ $av->phone }}</td>
                            <td class="text-xs text-slate-500">{{ $av->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="text-right">
                                <button type="button" class="adm-btn-secondaire adm-btn-sm" @click="code = @js($av->code); document.getElementById('lier').scrollIntoView({ behavior: 'smooth' })">Lier</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-admin::vide titre="Aucun bon en attente" icone="ticket" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 4. Historique --}}
    <div class="border-t border-slate-200">
        <h2 class="px-4 pt-5 text-base font-black text-marque-bleu sm:px-6">Derniers bons vérifiés et attribués ({{ $recentVerified->count() }})</h2>
        <div class="overflow-x-auto">
            <table class="adm-table mt-3">
                <thead><tr><th>Code</th><th class="text-right">Montant</th><th>Client</th><th>Formation</th><th>Notes</th><th>Utilisé le</th></tr></thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($recentVerified as $item)
                        <tr>
                            <td class="font-mono text-xs font-bold text-marque-bleu-vif">{{ $item->code }}</td>
                            <td class="text-right font-extrabold">{{ $fcfa($item->amount_paid) }} F</td>
                            <td><div class="font-bold">{{ $item->email }}</div><div class="text-xs text-slate-500">{{ $item->phone }}</div></td>
                            <td>{{ $item->formation->titre ?? 'Formation liée' }}</td>
                            <td class="max-w-xs text-xs text-slate-500">{{ $item->notes ?: '—' }}</td>
                            <td class="whitespace-nowrap text-xs text-slate-500">{{ $item->used_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-admin::vide titre="Aucun bon attribué pour l'instant" icone="ticket" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
