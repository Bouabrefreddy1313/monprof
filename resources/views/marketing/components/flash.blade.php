{{-- Messages flash : session('succes'), session('erreur'), session('info'). --}}
@php
    $messages = array_filter([
        'succes' => session('succes'),
        'erreur' => session('erreur'),
        'info' => session('info'),
    ]);
    $styles = [
        'succes' => ['icone' => 'coche-cercle', 'classes' => 'border-emerald-200 bg-emerald-50 text-emerald-800', 'icone_couleur' => 'text-emerald-500'],
        'erreur' => ['icone' => 'alerte', 'classes' => 'border-red-200 bg-red-50 text-red-800', 'icone_couleur' => 'text-red-500'],
        'info' => ['icone' => 'info', 'classes' => 'border-bleu-200 bg-bleu-50 text-bleu-800', 'icone_couleur' => 'text-bleu-600'],
    ];
@endphp

@foreach ($messages as $type => $message)
    <div x-data="{ visible: true }" x-show="visible" x-transition.opacity.duration.300ms
         @if ($type === 'succes') x-init="setTimeout(() => visible = false, 6000)" @endif
         role="{{ $type === 'erreur' ? 'alert' : 'status' }}"
         {{ $attributes->merge(['class' => 'mb-4 flex items-start gap-3 rounded-xl border px-4 py-3 text-sm ' . $styles[$type]['classes']]) }}>
        <x-marketing::icone :nom="$styles[$type]['icone']" class="mt-0.5 h-5 w-5 {{ $styles[$type]['icone_couleur'] }}" />
        <p class="flex-1 font-medium">{{ $message }}</p>
        <button type="button" @click="visible = false" class="-m-1 rounded-lg p-1 opacity-60 transition hover:opacity-100">
            <x-marketing::icone nom="croix" class="h-4 w-4" />
            <span class="sr-only">Fermer</span>
        </button>
    </div>
@endforeach
