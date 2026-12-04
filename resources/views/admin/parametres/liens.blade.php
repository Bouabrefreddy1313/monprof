@extends('admin.layouts.app')

@section('titre', 'Liens utiles')

@section('contenu')
@include('admin.partials.onglets-rubrique')

<div class="grid grid-cols-1 gap-4 md:grid-cols-3">
    @foreach ($liens as [$titre, $url])
        <a href="{{ $url }}" target="_blank" rel="noopener" class="adm-carte group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-md">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-marque-bleu-clair text-marque-bleu-vif"><x-admin::icone nom="lien" /></span>
            <span class="font-extrabold text-marque-bleu group-hover:text-marque-orange">{{ $titre }}</span>
        </a>
    @endforeach
    <a href="{{ url('/') }}" target="_blank" class="adm-carte group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-marque-orange-clair text-marque-orange"><x-admin::icone nom="lien" /></span>
        <span class="font-extrabold text-marque-bleu group-hover:text-marque-orange">Le site public</span>
    </a>
</div>
@endsection
