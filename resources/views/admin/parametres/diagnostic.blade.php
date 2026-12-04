@extends('admin.layouts.app')

@section('titre', 'Diagnostic personnalisé')

@section('contenu')
@include('admin.partials.onglets-rubrique')

@if (! $equipe->estSuperAdmin())
    <div class="adm-carte">
        <x-admin::vide titre="Réservé aux super-administrateurs" icone="reglages">La configuration du questionnaire de diagnostic est réservée aux comptes super-administrateur.</x-admin::vide>
    </div>
@else
    <p class="mb-6 rounded-2xl bg-marque-bleu-clair px-4 py-3 text-sm text-marque-bleu ring-1 ring-blue-100">
        Le module de diagnostic (questionnaire adaptatif des visiteurs) garde ses écrans de configuration dédiés. Les leads qu'il génère sont dans <strong>Prospection › Leads</strong>.
    </p>
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        @foreach ($liens as [$titre, $route, $texte])
            @continue(! \Illuminate\Support\Facades\Route::has($route))
            <a href="{{ route($route) }}" class="adm-carte group flex items-start gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-md">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-marque-orange-clair text-marque-orange"><x-admin::icone nom="reglages" /></span>
                <span>
                    <span class="block font-extrabold text-marque-bleu group-hover:text-marque-orange">{{ $titre }}</span>
                    <span class="block text-sm text-slate-500">{{ $texte }}</span>
                </span>
            </a>
        @endforeach
    </div>
@endif
@endsection
