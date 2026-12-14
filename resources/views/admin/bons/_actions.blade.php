{{-- Actions d'un bon. Paramètres : $type (entreprises|cadeaux), $id, $nom --}}
@can('bons.gerer')
<a href="{{ route('admin.bons.edit', [$type, $id]) }}" class="inline-block rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-marque-bleu" title="Modifier">
    <x-admin::icone nom="crayon" class="h-4 w-4" /><span class="sr-only">Modifier</span>
</a>
@if ($equipe->estAdmin())
    <form method="POST" action="{{ route('admin.bons.destroy', [$type, $id]) }}" class="inline"
          onsubmit="return confirm(@js('Supprimer le bon « ' . $nom . ' » ? Cette action est irréversible.'))">
        @csrf @method('DELETE')
        <button class="rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-red-600" title="Supprimer"><x-admin::icone nom="corbeille" class="h-4 w-4" /><span class="sr-only">Supprimer</span></button>
    </form>
@endif
@endcan
