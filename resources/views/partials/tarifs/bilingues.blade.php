{{--
    Groupes, ateliers et tarifs des Petits Bilingues, gérés dans le dashboard.
    Usage : @include('partials.tarifs.bilingues', ['page' => 'petit'])
    Reprend le balisage et les classes CSS d'origine de la page (age-tabs, workshop-card-moderne,
    workshop-formula-card, stage-single-card) et ses fonctions JS showAge() / openInscriptionModal().
--}}
@php
    $groupes = \App\Support\Tarifs::groupes($page);
    $fcfa = fn ($m) => \App\Support\Tarifs::fcfa($m);
    $js = fn ($v) => e(addslashes((string) $v));
@endphp

<!-- Tabs -->
<div class="age-tabs-container animate-scroll">
    <ul class="age-tabs">
        @foreach ($groupes as $groupe)
            <li class="age-tab {{ $loop->first ? 'active' : '' }}" id="tab-g{{ $loop->iteration }}" onclick="showAge('{{ $groupe->ancre }}', this)"><i class="fas {{ $groupe->icone ?: 'fa-child' }}"></i> {{ $groupe->nom }}@if ($groupe->tranche_age) — {{ $groupe->tranche_age }}@endif</li>
        @endforeach
    </ul>
</div>

@foreach ($groupes as $groupe)
    @php($descriptionGroupe = $groupe->description())
    <!-- {{ $groupe->nom }} -->
    <section id="{{ $groupe->ancre }}" class="age-section {{ $loop->first ? 'active' : '' }}">
        <div style="text-align:center;margin-bottom:32px;">
            <div class="age-group-badge">
                @if ($groupe->emoji)<span style="font-size:1.8rem;">{{ $groupe->emoji }}</span>@endif
                <div style="text-align:left;">
                    <div style="font-weight:800;font-size:1.1rem;">{{ $groupe->nom }}@if ($groupe->tranche_age) — {{ $groupe->tranche_age }}@endif</div>
                    @if ($groupe->sous_titre)<div style="font-size:0.88rem;opacity:0.85;">{{ $groupe->sous_titre }}</div>@endif
                </div>
            </div>
        </div>
        <div class="workshops-grid">
            @foreach ($groupe->offres as $offre)
                <div class="workshop-card-moderne animate-scroll">
                    @if ($offre->image)
                        <div class="workshop-image-wrap">
                            <img loading="lazy" decoding="async" src="{{ \Illuminate\Support\Str::startsWith($offre->image, ['http', '/']) ? $offre->image : asset('storage/' . $offre->image) }}" alt="{{ $offre->image_alt ?: $offre->titre }}" class="workshop-image">
                            @if ($offre->badge)<div class="workshop-badge">{{ $offre->badge }}</div>@endif
                        </div>
                    @endif
                    <div class="workshop-body">
                        <h4>{{ $offre->titre }}</h4>
                        @if ($offre->meta)
                            <div class="workshop-meta">
                                @foreach ($offre->meta as $item)
                                    <div class="workshop-meta-item">
                                        <i class="fas {{ $item['icone'] ?? 'fa-check' }}"></i>
                                        <div><strong>{{ $item['label'] ?? '' }}</strong><span>{{ $item['texte'] ?? '' }}</span></div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="workshop-pricing-zone">
                            <div class="workshop-pricing-title">
                                <span><i class="fas {{ $offre->icone ?: 'fa-tags' }}"></i> {{ $offre->libelle_choix ?: 'Formules' }}</span>
                                @if ($offre->duree)<span class="workshop-pricing-hint">{{ $offre->duree }}</span>@endif
                            </div>

                            @if ($offre->type === 'stage')
                                @foreach ($offre->formules as $f)
                                    @php($appel = "openInscriptionModal('" . $js($f->libelleInscription()) . "', '" . $f->prix . "', '" . $js($f->detailInscription()) . "', '" . $js($descriptionGroupe) . "');")
                                    <div class="stage-single-card" onclick="{!! $appel !!}">
                                        <div class="stage-single-header">
                                            @if ($f->badge)<div class="stage-single-badge"><i class="fas {{ $f->badge_icone ?: 'fa-calendar-check' }}"></i> {{ $f->badge }}</div>@endif
                                            <div class="stage-single-title">{{ $f->libelle }}</div>
                                            @if ($f->sous_titre)<div class="stage-single-desc">{{ $f->sous_titre }}</div>@endif
                                        </div>
                                        <div class="stage-single-price-box">
                                            <div class="stage-price-amount">{{ $fcfa($f->prix_affiche ?: $f->prix) }} <small>{{ $f->unite_affichee ?: 'FCFA' }}</small></div>
                                            @if ($f->note)<div class="stage-price-note">{{ $f->note }}</div>@endif
                                        </div>
                                        <button type="button" class="btn-stage-choose" onclick="event.stopPropagation(); {!! $appel !!}">
                                            <i class="fas fa-calendar-plus"></i> Réserver cette formule
                                        </button>
                                    </div>
                                @endforeach
                            @else
                                <div class="workshop-formula-list">
                                    @foreach ($offre->formules as $f)
                                        @php($appel = "openInscriptionModal('" . $js($f->libelleInscription()) . "', '" . $f->prix . "', '" . $js($f->detailInscription()) . "', '" . $js($descriptionGroupe) . "');")
                                        <div class="workshop-formula-card {{ $f->mise_en_avant ? 'featured' : '' }}" onclick="{!! $appel !!}">
                                            @if ($f->badge)
                                                <span class="formula-badge-star"><i class="fas {{ $f->badge_icone ?: 'fa-star' }}"></i> {{ $f->badge }}</span>
                                            @endif
                                            <div class="formula-info">
                                                <span class="formula-name">{{ $f->libelle }}</span>
                                                <span class="formula-sub">{{ $f->sous_titre ?: 'Soit ' . $fcfa($f->prix) . ' FCFA' }}</span>
                                            </div>
                                            <div class="formula-price-col">
                                                <span class="formula-price">{{ $fcfa($f->prix_affiche ?: $f->prix) }} <small>{{ $f->unite_affichee ?: 'FCFA' }}</small></span>
                                            </div>
                                            <button type="button" class="btn-formula-choose {{ $f->mise_en_avant ? 'btn-featured' : '' }}" onclick="event.stopPropagation(); {!! $appel !!}">
                                                Choisir <i class="fas fa-arrow-right"></i>
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endforeach
