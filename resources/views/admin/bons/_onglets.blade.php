{{-- Onglets de la rubrique Bons de formation. Paramètre : $actif --}}
<nav class="-mb-px flex flex-wrap gap-x-6 gap-y-2 border-b border-slate-200 px-4 pt-4 sm:px-6" aria-label="Bons de formation">
    @foreach (\App\Http\Controllers\Admin\BonController::ONGLETS as $cle => $libelle)
        <a href="{{ $cle === 'verifier' ? route('admin.bons.verifier') : route('admin.bons.index', ['onglet' => $cle]) }}"
           class="adm-onglet {{ $actif === $cle ? 'adm-onglet-actif' : 'adm-onglet-inactif' }}"
           @if ($actif === $cle) aria-current="page" @endif>{{ $libelle }}</a>
    @endforeach
</nav>
