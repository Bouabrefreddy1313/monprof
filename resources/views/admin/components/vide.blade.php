{{-- Message de tableau vide. Usage : <x-admin::vide titre="Aucune commande">Texte d'aide</x-admin::vide> --}}
@props(['titre' => 'Rien à afficher', 'icone' => 'loupe'])
<div class="flex flex-col items-center justify-center px-6 py-16 text-center">
    <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-marque-orange-clair text-marque-orange">
        <x-admin::icone :nom="$icone" class="h-7 w-7" />
    </div>
    <p class="text-base font-extrabold text-marque-bleu">{{ $titre }}</p>
    @if (trim($slot))
        <p class="mt-1 max-w-md text-sm text-slate-500">{{ $slot }}</p>
    @endif
</div>
