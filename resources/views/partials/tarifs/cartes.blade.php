{{--
    Cartes de tarifs gérées dans le dashboard (rubrique Soutien scolaire).
    Usage : @include('partials.tarifs.cartes', ['page' => 'primaire'])
    Reprend le balisage et les classes CSS d'origine des pages (tarif-card-interactif, formule-select...).
    Le bouton « Je m'inscris » envoie la formule choisie dans la liste à openInscriptionModal() de la page.
--}}
@php($offres = \App\Support\Tarifs::offres($page))
<div class="row g-4 justify-content-center">
    @foreach ($offres as $offre)
        @php($idSelect = 'formule-tarif-' . $offre->id)
        <div class="col-lg-4 col-md-6 animate-scroll animate-delay-{{ ($loop->index % 3) + 1 }}">
            <div class="tarif-card-interactif {{ $offre->populaire ? 'recommande' : '' }}">
                @if ($offre->populaire)
                    <div class="badge-recommande-tarif"><i class="fas fa-star"></i> {{ $offre->badge ?: 'POPULAIRE' }}</div>
                @endif

                <div class="tarif-card-header" style="background: {{ $offre->couleur ?: 'linear-gradient(135deg, #FF8200 0%, #FF9933 100%)' }};">
                    <div class="tarif-flag"><i class="fas {{ $offre->icone ?: 'fa-flag' }}"></i></div>
                    <h3>{{ $offre->titre }}</h3>
                    @if ($offre->prixAffiche())
                        <div class="tarif-prix">{{ \App\Support\Tarifs::fcfa($offre->prixAffiche()) }} <span>{{ $offre->unite ?: 'FCFA / séance' }}</span></div>
                    @endif
                    @if ($offre->duree)
                        <p class="tarif-duree"><i class="fas fa-clock"></i> {{ $offre->duree }}</p>
                    @endif
                </div>

                <div class="tarif-card-body">
                    @if ($offre->caracteristiques)
                        <ul class="tarif-features">
                            @foreach ($offre->caracteristiques as $caracteristique)
                                <li><i class="fas fa-check"></i> {{ $caracteristique }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="tarif-formule-selector">
                        <label for="{{ $idSelect }}"><i class="fas fa-layer-group"></i> {{ $offre->libelle_choix ?: 'Choisir votre formule :' }}</label>
                        <select class="formule-select" id="{{ $idSelect }}">
                            @foreach ($offre->formules as $formule)
                                <option value="{{ $formule->prix }}|{{ $formule->quantite ?: 1 }}"
                                        data-detail="{{ $formule->detailInscription() }}"
                                        data-libelle="{{ $formule->libelleInscription() }}"
                                        @selected($offre->formuleParDefaut()?->is($formule))>
                                    {{ $formule->libelle }} — {{ \App\Support\Tarifs::fcfa($formule->prix) }} FCFA
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <button type="button" class="btn-tarif pulse-btn" onclick="mpcmInscrireFormule('{{ $idSelect }}')">
                        Je m'inscris <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </div>
        </div>
    @endforeach
</div>

@once
    <script>
        // Ouvre la fenêtre d'inscription de la page avec la formule choisie dans la liste.
        function mpcmInscrireFormule(idSelect) {
            var select = document.getElementById(idSelect);
            var option = select.options[select.selectedIndex];
            openInscriptionModal(option.dataset.libelle, select.value.split('|')[0], option.dataset.detail);
        }
    </script>
@endonce
