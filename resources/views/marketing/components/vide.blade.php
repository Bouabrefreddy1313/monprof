{{--
    État vide. Usage :
    <x-marketing::vide icone="personnes" titre="Aucun contact" texte="Importez vos premiers contacts.">
        <x-marketing::bouton href="..." icone="plus">Ajouter</x-marketing::bouton>   (facultatif)
    </x-marketing::vide>
--}}
@props(['icone' => 'info', 'titre', 'texte' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-6 py-12 text-center']) }}>
    <div class="relative mb-4">
        <div class="absolute inset-0 -m-2 rounded-full bg-orange-100/60"></div>
        <div class="relative flex h-14 w-14 items-center justify-center rounded-full bg-orange-50 text-orange-500 ring-4 ring-white">
            <x-marketing::icone :nom="$icone" class="h-7 w-7" />
        </div>
    </div>
    <h3 class="text-base font-semibold text-slate-900">{{ $titre }}</h3>
    @if ($texte)
        <p class="mt-1 max-w-sm text-sm text-slate-500">{{ $texte }}</p>
    @endif
    @if (trim($slot) !== '')
        <div class="mt-5 flex flex-wrap justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
