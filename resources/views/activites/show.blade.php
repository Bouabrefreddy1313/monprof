<!DOCTYPE html>
<html lang="fr">
@include('activites._tete', ['titrePage' => $activite->titre, 'descriptionPage' => $activite->accroche ?: \Illuminate\Support\Str::limit(strip_tags((string) $activite->description), 155)])
<body>
@include('partials.header')

<section class="page-hero">
    <div class="container">
        <div class="page-hero-content animate-scroll">
            <div class="page-hero-label"><i class="fas fa-star"></i> {{ $activite->categorie ?: 'Activité extrascolaire' }}</div>
            <h1 class="page-hero-title">{{ $activite->titre }}</h1>
            @if ($activite->accroche)
                <p class="page-hero-subtitle">{{ $activite->accroche }}</p>
            @endif
        </div>
    </div>
</section>

<section class="section-padding" style="background: var(--cream);">
    <div class="container">
        <div class="programme-hero animate-scroll">
            @if ($activite->image)
                <div class="programme-image-wrap">
                    <img src="{{ asset('storage/' . $activite->image) }}" alt="{{ $activite->titre }}">
                    @if ($activite->public)
                        <div class="programme-image-badge"><i class="fas fa-users"></i> {{ $activite->public }}</div>
                    @endif
                </div>
            @endif
            <div class="programme-text">
                <div class="section-label-orange">{{ $activite->public ?: 'Pour tous' }}</div>
                <h2>{{ $activite->titre }}</h2>
                @if ($activite->description)
                    <p class="activite-description">{{ $activite->description }}</p>
                @endif
            </div>
        </div>

        @if ($activite->points_forts)
            <div class="info-card-moderne animate-scroll" style="margin-top: 32px;">
                <h3><i class="fas fa-bullseye"></i> Ce que l'enfant va découvrir</h3>
                <ul>
                    @foreach ($activite->points_forts as $point)
                        <li><i class="fas fa-check"></i> {{ $point }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</section>

<section id="tarifs" class="section-padding">
    <div class="container">
        <div class="section-header-center animate-scroll">
            <div class="section-label-orange">Tarifs</div>
            <h2 class="section-title-big">Choisissez votre formule</h2>
        </div>
        @if (\App\Support\Tarifs::disponible($page))
            @include('partials.tarifs.cartes', ['page' => $page])
        @else
            <p class="text-center">Contactez-nous pour connaître les tarifs de cette activité :
                <a href="{{ url('/particuliers/contact?part=' . urlencode($activite->titre)) }}">demander les informations</a>.</p>
        @endif
    </div>
</section>

@if ($autres->isNotEmpty())
    <section class="section-padding" style="background: var(--cream);">
        <div class="container">
            <div class="section-header-center animate-scroll">
                <div class="section-label-orange">À découvrir aussi</div>
                <h2 class="section-title-big">Nos autres activités</h2>
            </div>
            @include('activites._cartes', ['activites' => $autres])
        </div>
    </section>
@endif

@include('partials.modal-inscription')
@include('partials.footer-activite')
<a href="#" class="back-to-top-moderne" id="backToTop"><i class="fas fa-arrow-up"></i></a>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
<script>window.MPCM_PREFIXE_ACTIVITE = @js('Activité - ' . $activite->titre . ' - ');</script>
<script src="{{ asset('asset/js/activite-page.js') }}?v={{ @filemtime(public_path('asset/js/activite-page.js')) }}"></script>
@include('components.newsletter-popup')
@include('components.chatbot')
</body>
</html>
