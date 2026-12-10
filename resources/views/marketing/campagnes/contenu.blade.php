@extends('marketing.layouts.app')

@section('titre', $campagne->nom)

@push('styles')
    @vite('resources/js/marketing-editeur.js')
@endpush

@section('contenu')
    @include('marketing.campagnes._etapes', ['etape' => 2])

    <form method="POST" action="{{ route('marketing.campagnes.contenu.update', $campagne) }}" novalidate class="grid grid-cols-1 gap-6 xl:grid-cols-4">
        @csrf
        @method('PUT')
        <input type="hidden" id="contenu_html" name="contenu_html" value="">

        <div class="xl:col-span-3">
            <div @class(['mkt-carte overflow-hidden', 'ring-2 ring-red-300' => $errors->has('contenu_html')])>
                <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="font-semibold text-slate-900">Contenu de l'e-mail</h2>
                        <p class="mt-0.5 text-sm text-slate-500">Inséré automatiquement dans le modèle Monprofchezmoi (logo, pied de page, désinscription).</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-xs font-medium text-slate-500">Insérer :</span>
                        @foreach (\App\Services\Marketing\ContenuEmail::VARIABLES as $cle => $libelle)
                            <button type="button" data-variable="{{ \App\Services\Marketing\ContenuEmail::jeton($cle) }}" data-pour="editeur"
                                    class="rounded-lg bg-bleu-50 px-2.5 py-1 text-xs font-semibold text-bleu-700 transition hover:bg-bleu-100">
                                + {{ $libelle }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Contenu nettoyé côté serveur (HTMLPurifier) : affichage sans échappement --}}
                <div id="editeur" data-editeur="contenu_html">{!! \App\Services\Marketing\ContenuEmail::nettoyer(old('contenu_html', $campagne->contenu_html)) ?: '<p>Bonjour ' . e(\App\Services\Marketing\ContenuEmail::jeton('prenom')) . ',</p><p><br></p>' !!}</div>
            </div>
            @error('contenu_html')<p class="mkt-erreur">{{ $message }}</p>@enderror
        </div>

        <div class="space-y-6">
            <div class="mkt-carte p-5">
                <h3 class="flex items-center gap-2 font-semibold text-slate-900"><x-marketing::icone nom="info" class="h-5 w-5 text-bleu-600" /> Personnalisation</h3>
                <ul class="mt-3 space-y-2.5 text-sm text-slate-600">
                    <li><code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-bleu-700">{{ \App\Services\Marketing\ContenuEmail::jeton('prenom') }}</code> est remplacé par le prénom du contact.</li>
                    <li>S'il est vide, la variable disparaît : « Bonjour {{ \App\Services\Marketing\ContenuEmail::jeton('prenom') }}, » devient « Bonjour, ».</li>
                    <li>Valeur de secours : <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-bleu-700">{{ \App\Services\Marketing\ContenuEmail::jeton('prenom|cher parent') }}</code></li>
                </ul>
            </div>
            <div class="mkt-carte p-5">
                <h3 class="flex items-center gap-2 font-semibold text-slate-900"><x-marketing::icone nom="coche-cercle" class="h-5 w-5 text-emerald-500" /> Bonnes pratiques</h3>
                <ul class="mt-3 space-y-2 text-sm text-slate-600">
                    <li>Un seul message principal et un lien d'action clair.</li>
                    <li>Peu de liens et pas de raccourcisseurs (bit.ly…).</li>
                    <li>Les liens sont suivis automatiquement pour les statistiques.</li>
                    <li>Les images ne sont pas prises en charge, pour garantir une bonne délivrabilité.</li>
                </ul>
            </div>
        </div>

        <div class="mkt-carte overflow-hidden xl:col-span-4">
            @include('marketing.campagnes._navigation', ['etape' => 2])
        </div>
    </form>
@endsection
