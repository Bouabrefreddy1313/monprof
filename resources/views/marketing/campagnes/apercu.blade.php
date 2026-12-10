@extends('marketing.layouts.app')

@section('titre', $campagne->nom)

@section('contenu')
    @include('marketing.campagnes._etapes', ['etape' => 4])

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-4" x-data="{ vue: 'ordinateur' }">
        <div class="mkt-carte overflow-hidden xl:col-span-3">
            <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="truncate font-semibold text-slate-900">{{ $objet ?: '(objet vide)' }}</p>
                    <p class="truncate text-sm text-slate-500">{{ $preheader ?: 'Pas de texte d\'aperçu' }}</p>
                </div>
                <div class="inline-flex shrink-0 rounded-xl bg-slate-100 p-1" role="tablist">
                    @foreach (['ordinateur' => 'Ordinateur', 'mobile' => 'Mobile', 'texte' => 'Version texte'] as $cle => $libelle)
                        <button type="button" role="tab" @click="vue = '{{ $cle }}'" :aria-selected="vue === '{{ $cle }}'"
                                class="rounded-lg px-3 py-1.5 text-sm font-semibold transition"
                                :class="vue === '{{ $cle }}' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-700'">{{ $libelle }}</button>
                    @endforeach
                </div>
            </div>

            <div class="bg-slate-100 p-4 sm:p-6">
                <div x-show="vue !== 'texte'" class="mx-auto overflow-hidden rounded-xl bg-white shadow-sm transition-all duration-300"
                     :class="vue === 'mobile' ? 'max-w-[375px] ring-8 ring-slate-800' : 'max-w-[700px]'">
                    <iframe src="{{ route('marketing.campagnes.rendu', $campagne) }}" title="Aperçu de l'e-mail" class="block h-[640px] w-full border-0" loading="lazy"></iframe>
                </div>
                <pre x-show="vue === 'texte'" x-cloak class="mx-auto max-w-[700px] whitespace-pre-wrap rounded-xl bg-white p-6 font-mono text-sm text-slate-700 shadow-sm">{{ $texte }}</pre>
            </div>
        </div>

        <div class="space-y-6">
            <div class="mkt-carte p-5">
                <h3 class="font-semibold text-slate-900">Aperçu personnalisé pour</h3>
                <p class="mt-2 text-sm text-slate-600">
                    {{ $exemple->nomComplet() ?: $exemple->email }}
                    @unless ($exemple->exists)
                        <span class="block text-xs text-slate-400">(contact fictif : aucun destinataire ciblé pour l'instant)</span>
                    @endunless
                </p>
            </div>

            <div class="mkt-carte p-5">
                <h3 class="font-semibold text-slate-900">Envoyer un test</h3>
                <p class="mt-1 text-sm text-slate-500">À <strong class="text-slate-700">{{ auth('marketing')->user()->email }}</strong>, avec l'objet préfixé « [TEST] ».</p>
                <form method="POST" action="{{ route('marketing.campagnes.test', $campagne) }}" class="mt-4">
                    @csrf
                    <x-marketing::bouton variante="bleu" icone="avion" class="w-full">Envoyer un test à mon adresse</x-marketing::bouton>
                </form>
                <p class="mt-2 text-xs text-slate-400">Compte dans le plafond journalier.</p>
            </div>

            <div class="flex flex-col gap-2">
                <x-marketing::bouton icone="fleche-droite" :href="route('marketing.campagnes.envoi', $campagne)" class="w-full">Continuer vers l'envoi</x-marketing::bouton>
                <x-marketing::bouton variante="secondaire" icone="crayon" :href="route('marketing.campagnes.contenu', $campagne)" class="w-full">Modifier le contenu</x-marketing::bouton>
            </div>
        </div>
    </div>
@endsection
