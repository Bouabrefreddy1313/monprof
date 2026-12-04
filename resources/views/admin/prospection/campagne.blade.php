@extends('admin.layouts.app')

@section('titre', 'Envoyer une campagne')

@section('contenu')
@include('admin.partials.onglets-rubrique')

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <form method="POST" action="{{ route('admin.newsletter.envoyer') }}" class="adm-carte space-y-5 p-6 sm:p-8 xl:col-span-2"
          x-data="{ envoi: false }" @submit="if (!confirm(@js('Envoyer cette campagne à ' . $total . ' abonné(s) actif(s) ? L\'envoi est immédiat.'))) { $event.preventDefault(); return; } envoi = true">
        @csrf
        <div>
            <label for="subject" class="adm-label">Objet de l'e-mail <span class="text-marque-orange">*</span></label>
            <input id="subject" name="subject" value="{{ old('subject') }}" required maxlength="255" class="adm-champ">
        </div>
        <div>
            <label for="message" class="adm-label">Message <span class="text-marque-orange">*</span></label>
            <textarea id="message" name="message" rows="12" required class="adm-champ">{{ old('message') }}</textarea>
            <p class="mt-1 text-xs text-slate-500">Le lien de désabonnement est ajouté automatiquement en bas de l'e-mail.</p>
        </div>
        <div class="flex justify-end">
            <button class="adm-btn-primaire" :disabled="envoi">
                <span x-show="!envoi">Envoyer à {{ $total }} abonné(s)</span>
                <span x-cloak x-show="envoi">Envoi en cours… (ne fermez pas la page)</span>
            </button>
        </div>
    </form>

    <aside class="adm-carte p-6">
        <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-500">Destinataires</h2>
        <p class="mt-3 text-3xl font-black text-marque-bleu">{{ $total }}</p>
        <p class="text-sm text-slate-500">abonnés actifs</p>
        @if ($parInteret->isNotEmpty())
            <ul class="mt-4 divide-y divide-slate-100 text-sm">
                @foreach ($parInteret as $i)
                    <li class="flex justify-between py-2"><span>{{ $i->interest_category ?: 'Non précisé' }}</span><span class="font-bold">{{ $i->n }}</span></li>
                @endforeach
            </ul>
        @endif
        <a href="{{ route('admin.ressources.index', 'newsletter') }}" class="adm-btn-secondaire mt-5 w-full">Gérer les abonnés</a>
    </aside>
</div>
@endsection
