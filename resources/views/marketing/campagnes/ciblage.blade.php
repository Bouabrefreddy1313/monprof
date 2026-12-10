@extends('marketing.layouts.app')

@section('titre', $campagne->nom)

@php
    $valeurs = [
        'tous' => (bool) old('tous', $campagne->cible('tous', false)),
        'tags' => array_map('intval', old('tags', $campagne->cible('tags'))),
        'listes' => array_map('intval', old('listes', $campagne->cible('listes'))),
        'exclure_tags' => array_map('intval', old('exclure_tags', $campagne->cible('exclure_tags'))),
        'exclure_listes' => array_map('intval', old('exclure_listes', $campagne->cible('exclure_listes'))),
    ];
    $blocs = [
        ['cle' => 'tags', 'titre' => 'Tags à inclure', 'elements' => $tags, 'exclusion' => false],
        ['cle' => 'listes', 'titre' => 'Listes à inclure', 'elements' => $listes, 'exclusion' => false],
        ['cle' => 'exclure_tags', 'titre' => 'Tags à exclure', 'elements' => $tags, 'exclusion' => true],
        ['cle' => 'exclure_listes', 'titre' => 'Listes à exclure', 'elements' => $listes, 'exclusion' => true],
    ];
@endphp

@section('contenu')
    @include('marketing.campagnes._etapes', ['etape' => 3])

    <form method="POST" action="{{ route('marketing.campagnes.ciblage.update', $campagne) }}" novalidate
          x-data="{
              ...@js($valeurs),
              nombre: {{ $nombre }}, jours: 1, parCampagne: 0, chargement: false, minuteur: null,
              actualiser() {
                  clearTimeout(this.minuteur);
                  this.minuteur = setTimeout(async () => {
                      this.chargement = true;
                      const p = new URLSearchParams();
                      if (this.tous) p.append('tous', 1);
                      ['tags', 'listes', 'exclure_tags', 'exclure_listes'].forEach(c => this[c].forEach(id => p.append(c + '[]', id)));
                      try {
                          const r = await fetch(@js(route('marketing.campagnes.compter')) + '?' + p, { headers: { Accept: 'application/json' } });
                          const d = await r.json();
                          this.nombre = d.nombre; this.jours = d.jours; this.parCampagne = d.par_campagne;
                      } finally { this.chargement = false; }
                  }, 250);
              },
          }"
          x-init="actualiser(); $watch('tous', () => actualiser()); ['tags', 'listes', 'exclure_tags', 'exclure_listes'].forEach(c => $watch(c, () => actualiser()))"
          class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        @csrf
        @method('PUT')

        <div class="space-y-6 xl:col-span-2">
            @error('tags')
                <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    <x-marketing::icone nom="alerte" class="mt-0.5 h-5 w-5 text-red-500" /> <p class="font-medium">{{ $message }}</p>
                </div>
            @enderror

            <label class="mkt-carte flex cursor-pointer items-center gap-4 p-5" :class="tous && 'ring-2 ring-orange-300'">
                <input type="hidden" name="tous" value="0">
                <input type="checkbox" name="tous" value="1" x-model="tous" class="h-5 w-5 rounded border-slate-300 text-orange-500 focus:ring-orange-500">
                <span>
                    <span class="block font-semibold text-slate-900">Tous les contacts abonnés</span>
                    <span class="block text-sm text-slate-500">{{ number_format($abonnes, 0, ',', ' ') }} contacts, moins les exclusions ci-dessous.</span>
                </span>
            </label>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                @foreach ($blocs as $bloc)
                    <div class="mkt-carte" @if (! $bloc['exclusion']) :class="tous && 'opacity-50'" @endif>
                        <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-3.5">
                            <x-marketing::icone :nom="$bloc['exclusion'] ? 'interdit' : 'coche-cercle'" class="h-5 w-5 {{ $bloc['exclusion'] ? 'text-red-500' : 'text-emerald-500' }}" />
                            <h3 class="text-sm font-semibold text-slate-900">{{ $bloc['titre'] }}</h3>
                        </div>
                        <div class="max-h-56 space-y-1 overflow-y-auto p-3">
                            @forelse ($bloc['elements'] as $element)
                                <label class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-1.5 text-sm hover:bg-slate-50">
                                    <input type="checkbox" name="{{ $bloc['cle'] }}[]" value="{{ $element->id }}" x-model.number="{{ $bloc['cle'] }}"
                                           @if (! $bloc['exclusion']) :disabled="tous" @endif
                                           class="h-4 w-4 rounded border-slate-300 {{ $bloc['exclusion'] ? 'text-red-500 focus:ring-red-500' : 'text-orange-500 focus:ring-orange-500' }}">
                                    <span class="min-w-0 flex-1 truncate text-slate-700">
                                        @if ($element instanceof \App\Models\Marketing\Tag)
                                            <x-marketing::badge :couleur="$element->couleur" :point="false">{{ $element->nom }}</x-marketing::badge>
                                        @else
                                            {{ $element->nom }}
                                        @endif
                                    </span>
                                    <span class="text-xs text-slate-400">{{ $element->contacts_count }}</span>
                                </label>
                            @empty
                                <p class="px-2 py-3 text-sm text-slate-400">Aucun élément. <a href="{{ route('marketing.tags.index') }}" class="mkt-lien">Créer</a></p>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Compteur en direct --}}
        <div>
            <div class="mkt-carte sticky top-20 p-6 text-center">
                <p class="text-sm font-medium text-slate-500">Contacts ciblés</p>
                <p class="mt-2 text-5xl font-bold tracking-tight text-slate-900" :class="chargement && 'opacity-40'" x-text="nombre.toLocaleString('fr-FR')">{{ $nombre }}</p>
                <p class="mt-1 text-xs text-slate-400">Abonnés uniquement (désabonnés, rebonds et invalides exclus)</p>

                <div x-show="nombre > parCampagne && parCampagne > 0" x-cloak class="mt-5 rounded-xl bg-amber-50 p-3 text-left text-sm text-amber-800">
                    <p class="font-semibold">Plus de <span x-text="parCampagne"></span> destinataires</p>
                    <p class="mt-1">L'envoi sera étalé sur environ <strong x-text="jours"></strong> jour(s). Vous pourrez aussi choisir de n'envoyer qu'aux <span x-text="parCampagne"></span> premiers à l'étape Envoi.</p>
                </div>
                <div x-show="nombre === 0" x-cloak class="mt-5 rounded-xl bg-slate-50 p-3 text-sm text-slate-500">Choisissez au moins un tag ou une liste.</div>
            </div>
        </div>

        <div class="mkt-carte overflow-hidden xl:col-span-3">
            @include('marketing.campagnes._navigation', ['etape' => 3])
        </div>
    </form>
@endsection
