<!DOCTYPE html>
<html lang="fr">
@include('activites._tete', ['titrePage' => 'Nos activités', 'descriptionPage' => 'Activités extrascolaires pour enfants et adultes à Abidjan.'])
<body>
@include('partials.header')

<section class="page-hero">
    <div class="container">
        <div class="page-hero-content animate-scroll">
            <div class="page-hero-label"><i class="fas fa-star"></i> Activités extrascolaires</div>
            <h1 class="page-hero-title">Nos <span class="highlight-orange">activités</span></h1>
            <p class="page-hero-subtitle">Découvrez nos nouvelles activités et inscrivez votre enfant en quelques clics.</p>
        </div>
    </div>
</section>

<section class="section-padding" style="background: var(--cream);">
    <div class="container">
        @if ($activites->isEmpty())
            <p class="text-center">Aucune activité pour le moment.</p>
        @else
            @include('activites._cartes')
        @endif
    </div>
</section>

@include('partials.footer-activite')
<a href="#" class="back-to-top-moderne" id="backToTop"><i class="fas fa-arrow-up"></i></a>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('asset/js/activite-page.js') }}?v={{ @filemtime(public_path('asset/js/activite-page.js')) }}"></script>
@include('components.chatbot')
</body>
</html>
