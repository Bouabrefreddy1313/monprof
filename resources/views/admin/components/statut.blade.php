{{-- Badge de statut de paiement harmonisé. Usage : <x-admin::statut :statut="$l['statut']" :brut="$l['statut_brut']" /> --}}
@props(['statut', 'brut' => null])
@php($S = \App\Services\Admin\Commandes\Statut::class)
<span class="adm-badge {{ $S::badge($statut) }}" @if($brut) title="Valeur en base : {{ $brut }}" @endif>
    <span class="h-1.5 w-1.5 rounded-full {{ $statut === $S::VALIDE ? 'bg-emerald-500' : ($statut === $S::ANNULE ? 'bg-red-500' : 'bg-orange-500') }}"></span>
    {{ $S::libelle($statut) }}
</span>
