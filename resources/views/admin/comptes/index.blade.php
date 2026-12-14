@extends('admin.layouts.app')

@section('titre', 'Comptes du dashboard')

@section('actions')
    <a href="{{ route('admin.comptes.create') }}" class="adm-btn-primaire"><x-admin::icone nom="plus" class="h-4 w-4" /> Ajouter un compte</a>
@endsection

@section('contenu')
@include('admin.partials.onglets-rubrique')

<p class="mb-6 rounded-2xl bg-marque-bleu-clair px-4 py-3 text-sm text-marque-bleu ring-1 ring-blue-100">
    <strong>Administrateur</strong> : voit et fait tout. <strong>Commercial</strong> : uniquement la Gestion commerciale (commandes, leads, bons).
    Les mots de passe ne sont jamais affichés : « Réinitialiser le mot de passe » envoie un mot de passe provisoire par e-mail à la personne.
</p>

<section class="adm-carte overflow-hidden">
    <div class="overflow-x-auto">
        <table class="adm-table">
            <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>État</th><th>Dernière connexion</th><th class="text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($comptes as $c)
                    <tr @class(['opacity-60' => ! $c['actif']])>
                        <td class="font-bold text-slate-800">
                            {{ $c['name'] }} @if ($c['moi'])<span class="text-xs font-semibold text-marque-orange">(vous)</span>@endif
                            @if ($c['table'] !== 'admins')<div class="text-xs font-normal text-slate-500">{{ $c['type'] }}</div>@endif
                        </td>
                        <td class="text-sm">{{ $c['email'] }}</td>
                        <td>
                            <span @class(['adm-badge', 'bg-marque-bleu-clair text-marque-bleu-vif ring-blue-600/20' => $c['role'] === 'admin', 'bg-marque-orange-clair text-marque-orange-fonce ring-orange-600/20' => $c['role'] !== 'admin'])>
                                {{ $roles[$c['role']]['libelle'] ?? $c['role'] }}
                            </span>
                        </td>
                        <td>
                            <span @class(['adm-badge', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $c['actif'], 'bg-slate-100 text-slate-600 ring-slate-500/20' => ! $c['actif']])>{{ $c['actif'] ? 'Actif' : 'Désactivé' }}</span>
                        </td>
                        <td class="whitespace-nowrap text-xs text-slate-500">{{ $c['derniere_connexion']?->format('d/m/Y à H:i') ?? 'Jamais (depuis la mise en place)' }}</td>
                        <td class="whitespace-nowrap text-right">
                            <div class="inline-flex flex-wrap justify-end gap-1">
                                <a href="{{ route('admin.comptes.edit', [$c['table'], $c['id']]) }}" class="adm-btn-secondaire adm-btn-sm">{{ $c['table'] === 'admins' ? 'Modifier le rôle' : 'Modifier' }}</a>
                                @unless ($c['moi'] && $c['actif'])
                                    <form method="POST" action="{{ route('admin.comptes.activation', [$c['table'], $c['id']]) }}"
                                          @if ($c['actif']) onsubmit="return confirm(@js('Désactiver le compte de ' . $c['name'] . ' ? Il ne pourra plus se connecter.'))" @endif>
                                        @csrf @method('PATCH')
                                        <button class="adm-btn-secondaire adm-btn-sm {{ $c['actif'] ? 'text-red-700' : 'text-emerald-700' }}">{{ $c['actif'] ? 'Désactiver le compte' : 'Réactiver le compte' }}</button>
                                    </form>
                                @endunless
                                <form method="POST" action="{{ route('admin.comptes.reinitialiser', [$c['table'], $c['id']]) }}"
                                      onsubmit="return confirm(@js('Envoyer un nouveau mot de passe provisoire à ' . $c['email'] . ' ? L’ancien ne fonctionnera plus.'))">
                                    @csrf
                                    <button class="adm-btn-secondaire adm-btn-sm">Réinitialiser le mot de passe</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-admin::vide titre="Aucun compte" icone="personnes">Ajoutez le premier compte avec le bouton en haut à droite.</x-admin::vide></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
