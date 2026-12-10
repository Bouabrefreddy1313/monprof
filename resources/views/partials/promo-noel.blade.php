{{--
    Promotion « Stage d'anglais de Noël » – page d'accueil particuliers (welcome.blade.php).
    Deux usages :
        @include('partials.promo-noel', ['partie' => 'barre'])   barre d'annonce, au-dessus du header
        @include('partials.promo-noel')                           section promotionnelle, après le hero
    Tout disparaît automatiquement après la date de fin ci-dessous (heure d'Abidjan).
--}}
@php
    // ===== À modifier pour une prochaine édition =====
    $promoNoelFin = '2026-12-24 23:59:59';         // dernier jour d'affichage (inclus)
    $promoNoelLimiteInscription = '2026-12-19T23:59:00Z'; // fin des inscriptions (UTC = heure d'Abidjan)
    $promoNoelTelephone = '01 71 34 38 99';
    $promoNoelTelephoneLien = 'tel:+2250171343899';
    $promoNoelWhatsapp = 'https://wa.me/2250171343899?text=' . rawurlencode("Bonjour, je souhaite inscrire mon enfant au stage d'anglais des vacances de Noël (21 au 24 décembre). Pouvez-vous me donner les horaires ?");

    $promoNoelVisible = now('Africa/Abidjan')->lte(\Illuminate\Support\Carbon::parse($promoNoelFin, 'Africa/Abidjan'));
    $partie = $partie ?? 'section';
@endphp

@if ($promoNoelVisible)

@if ($partie === 'barre')
    {{-- ===== Barre d'annonce ===== --}}
    <div class="promo-noel-barre" id="promoNoelBarre" role="region" aria-label="Annonce : stage d'anglais de Noël">
        <p class="promo-noel-barre-texte">
            <span>🎄 Stage d'anglais de Noël du 21 au 24 décembre — Réservez avant le 19 décembre</span>
            <a href="#stage-noel" class="promo-noel-barre-lien" data-promo-noel-defiler>En savoir plus <i class="fas fa-arrow-down" aria-hidden="true"></i></a>
        </p>
        <button type="button" class="promo-noel-barre-fermer" aria-label="Fermer l'annonce" data-promo-noel-fermer>&times;</button>
    </div>
    <script>
        // Fermée pendant la session : on la masque avant l'affichage (pas de clignotement).
        (function () {
            try {
                if (sessionStorage.getItem('promoNoelBarreFermee') === '1') {
                    document.getElementById('promoNoelBarre').style.display = 'none';
                }
            } catch (e) { /* stockage indisponible : la barre reste visible */ }
        })();
    </script>
@else
    {{-- ===== Section promotionnelle ===== --}}
    <section id="stage-noel" class="promo-noel" aria-labelledby="promo-noel-titre">
        {{-- Flocons (décoration) --}}
        <div class="promo-noel-flocons" aria-hidden="true">
            @foreach ([[4, 0, 9, 12], [12, 3, 12, 8], [21, 6, 10, 14], [30, 1, 14, 10], [38, 8, 9, 7], [47, 2, 11, 13], [55, 5, 13, 9], [63, 9, 10, 11], [71, 4, 12, 8], [79, 7, 9, 12], [87, 1, 14, 10], [94, 6, 11, 9]] as [$gauche, $delai, $duree, $taille])
                <span style="left: {{ $gauche }}%; animation-delay: -{{ $delai }}s; animation-duration: {{ $duree }}s; font-size: {{ $taille }}px">❄</span>
            @endforeach
        </div>
        {{-- Guirlande lumineuse --}}
        <div class="promo-noel-guirlande" aria-hidden="true">
            @for ($i = 0; $i < 24; $i++)<span></span>@endfor
        </div>

        <div class="container">
            <div class="promo-noel-grille">
                {{-- Texte et actions --}}
                <div class="promo-noel-contenu">
                    <span class="promo-noel-badge">🎄 Spécial vacances de Noël</span>
                    <h2 id="promo-noel-titre" class="promo-noel-titre">🇬🇧 Nos stages d'anglais des vacances de Noël</h2>

                    <ul class="promo-noel-infos">
                        <li><span class="promo-noel-infos-icone" aria-hidden="true">📅</span> Du 21 au 24 décembre 2026</li>
                        <li><span class="promo-noel-infos-icone" aria-hidden="true">⏰</span> 4 demi-journées</li>
                        <li><span class="promo-noel-infos-icone" aria-hidden="true">📍</span> Centre MONPROFCHEZMOI — Riviera 4, Synacassi 1</li>
                    </ul>

                    <p class="promo-noel-ouvert">Les inscriptions sont ouvertes !</p>
                    <p class="promo-noel-texte">Offrez à votre enfant une expérience enrichissante pour apprendre l'anglais autrement, dans une ambiance conviviale et stimulante.</p>

                    {{-- Compte à rebours --}}
                    <div class="promo-noel-compte" data-promo-noel-limite="{{ $promoNoelLimiteInscription }}">
                        <p class="promo-noel-compte-libelle">Fin des inscriptions dans :</p>
                        <div class="promo-noel-compte-cases" role="timer" aria-live="off">
                            <div><span data-unite="jours">--</span><small>jours</small></div>
                            <div><span data-unite="heures">--</span><small>heures</small></div>
                            <div><span data-unite="minutes">--</span><small>min</small></div>
                            <div><span data-unite="secondes">--</span><small>s</small></div>
                        </div>
                        <p class="promo-noel-compte-fini" hidden>Inscriptions bientôt closes — appelez-nous pour vérifier les places disponibles</p>
                    </div>

                    <p class="promo-noel-appel">
                        Pour connaître les horaires et inscrire votre enfant :
                        <a href="{{ $promoNoelTelephoneLien }}" class="promo-noel-numero">{{ $promoNoelTelephone }}</a>
                    </p>

                    <div class="promo-noel-boutons">
                        <a href="{{ $promoNoelTelephoneLien }}" class="promo-noel-bouton promo-noel-bouton-appel">📞 Appeler le {{ $promoNoelTelephone }}</a>
                        <a href="{{ $promoNoelWhatsapp }}" target="_blank" rel="noopener" class="promo-noel-bouton promo-noel-bouton-whatsapp">
                            <i class="fab fa-whatsapp" aria-hidden="true"></i> Inscrire mon enfant sur WhatsApp
                        </a>
                    </div>

                    <p class="promo-noel-urgence"><i class="fas fa-bell" aria-hidden="true"></i> Réservez votre place avant le 19 décembre</p>
                </div>

                {{-- Illustration : sapin, drapeau britannique, bulle « Hello! » --}}
                <div class="promo-noel-visuel" aria-hidden="true">
                    <svg viewBox="0 0 360 380" xmlns="http://www.w3.org/2000/svg" role="presentation">
                        <defs>
                            <radialGradient id="promoNoelHalo" cx="50%" cy="45%" r="50%">
                                <stop offset="0%" stop-color="#FF6B35" stop-opacity=".35"/>
                                <stop offset="100%" stop-color="#FF6B35" stop-opacity="0"/>
                            </radialGradient>
                            <clipPath id="promoNoelDrapeau"><rect x="0" y="0" width="120" height="72" rx="8"/></clipPath>
                        </defs>
                        <circle cx="180" cy="190" r="170" fill="url(#promoNoelHalo)"/>
                        {{-- Sapin --}}
                        <g transform="translate(120 70)">
                            <polygon points="60,0 66,14 81,14 69,23 74,38 60,29 46,38 51,23 39,14 54,14" fill="#FFC857"/>
                            <polygon points="60,30 120,130 0,130" fill="#1F9D6B"/>
                            <polygon points="60,80 135,195 -15,195" fill="#178A5C"/>
                            <polygon points="60,140 150,260 -30,260" fill="#137A51"/>
                            <rect x="48" y="260" width="24" height="30" rx="4" fill="#7A4A2A"/>
                            <path d="M10 120 Q60 150 112 116" stroke="#FF6B35" stroke-width="4" fill="none" stroke-linecap="round"/>
                            <path d="M-2 188 Q60 222 124 184" stroke="#FFC857" stroke-width="4" fill="none" stroke-linecap="round"/>
                            <path d="M-14 250 Q60 284 136 246" stroke="#FF6B35" stroke-width="4" fill="none" stroke-linecap="round"/>
                            <circle cx="36" cy="106" r="7" fill="#FF6B35"/><circle cx="88" cy="118" r="7" fill="#FFFFFF"/>
                            <circle cx="20" cy="178" r="8" fill="#FFFFFF"/><circle cx="104" cy="170" r="8" fill="#FF6B35"/><circle cx="62" cy="196" r="7" fill="#FFC857"/>
                            <circle cx="6" cy="242" r="8" fill="#FFC857"/><circle cx="62" cy="262" r="8" fill="#FF6B35"/><circle cx="118" cy="238" r="8" fill="#FFFFFF"/>
                        </g>
                        {{-- Drapeau britannique --}}
                        <g transform="translate(22 262) rotate(-8)">
                            <g clip-path="url(#promoNoelDrapeau)">
                                <rect width="120" height="72" fill="#1E3A8A"/>
                                <path d="M0 0 L120 72 M120 0 L0 72" stroke="#FFFFFF" stroke-width="14"/>
                                <path d="M0 0 L120 72 M120 0 L0 72" stroke="#D62828" stroke-width="5"/>
                                <path d="M60 0 V72 M0 36 H120" stroke="#FFFFFF" stroke-width="22"/>
                                <path d="M60 0 V72 M0 36 H120" stroke="#D62828" stroke-width="12"/>
                            </g>
                            <rect width="120" height="72" rx="8" fill="none" stroke="rgba(255,255,255,.6)" stroke-width="2"/>
                        </g>
                        {{-- Bulle « Hello! » --}}
                        <g transform="translate(232 36)">
                            <rect width="112" height="56" rx="18" fill="#FFFFFF"/>
                            <polygon points="22,54 40,54 18,74" fill="#FFFFFF"/>
                            <text x="56" y="36" text-anchor="middle" font-family="Rubik, Nunito, sans-serif" font-size="22" font-weight="700" fill="#0A1628">Hello!</text>
                        </g>
                        {{-- Étoiles --}}
                        <g fill="#FFC857">
                            <path d="M40 60 l4 10 10 4 -10 4 -4 10 -4 -10 -10 -4 10 -4z" class="promo-noel-etoile"/>
                            <path d="M318 170 l3 8 8 3 -8 3 -3 8 -3 -8 -8 -3 8 -3z" class="promo-noel-etoile"/>
                            <path d="M300 300 l3 7 7 3 -7 3 -3 7 -3 -7 -7 -3 7 -3z" class="promo-noel-etoile"/>
                        </g>
                    </svg>
                </div>
            </div>
        </div>
    </section>

    <script>
        (function () {
            // Compte à rebours jusqu'à la fin des inscriptions (heure d'Abidjan, UTC+0)
            var bloc = document.querySelector('[data-promo-noel-limite]');
            if (!bloc) return;
            var limite = new Date(bloc.getAttribute('data-promo-noel-limite')).getTime();
            var cases = bloc.querySelector('.promo-noel-compte-cases');
            var libelle = bloc.querySelector('.promo-noel-compte-libelle');
            var fini = bloc.querySelector('.promo-noel-compte-fini');
            var champs = {};
            ['jours', 'heures', 'minutes', 'secondes'].forEach(function (u) { champs[u] = bloc.querySelector('[data-unite="' + u + '"]'); });
            var deuxChiffres = function (n) { return n < 10 ? '0' + n : String(n); };

            function actualiser() {
                var reste = limite - Date.now();
                if (reste <= 0) {
                    cases.hidden = true;
                    libelle.hidden = true;
                    fini.hidden = false;
                    clearInterval(minuteur);
                    return;
                }
                var s = Math.floor(reste / 1000);
                champs.jours.textContent = Math.floor(s / 86400);
                champs.heures.textContent = deuxChiffres(Math.floor((s % 86400) / 3600));
                champs.minutes.textContent = deuxChiffres(Math.floor((s % 3600) / 60));
                champs.secondes.textContent = deuxChiffres(s % 60);
            }
            var minuteur = setInterval(actualiser, 1000);
            actualiser();
        })();
    </script>
@endif

{{-- Styles et défilement communs (une seule fois, même si les deux parties sont incluses) --}}
@once
    <style>
        .promo-noel {
            --pn-orange: var(--orange, #FF6B35);
            --pn-orange-fonce: var(--orange-dark, #E85A2B);
            --pn-bleu: var(--blue, #0A1628);
            --pn-bleu-clair: var(--blue-light, #1E3A5F);
            position: relative;
            overflow: hidden;
            padding: 72px 0 64px;
            background: linear-gradient(135deg, var(--pn-bleu) 0%, var(--pn-bleu-clair) 55%, #2563EB 120%);
            color: #FFFFFF;
            scroll-margin-top: 90px; /* sous le menu collé en haut */
        }
        .promo-noel .container { position: relative; z-index: 2; }
        .promo-noel-grille { display: grid; grid-template-columns: 1.25fr .75fr; gap: 48px; align-items: center; }
        .promo-noel-badge {
            display: inline-block; padding: 7px 16px; border-radius: 999px;
            background: rgba(255, 107, 53, .18); border: 1px solid rgba(255, 107, 53, .5);
            color: #FFB089; font-weight: 700; font-size: .9rem; letter-spacing: .02em;
        }
        .promo-noel-titre { margin: 16px 0 24px; font-family: Rubik, Nunito, sans-serif; font-weight: 700; font-size: clamp(1.7rem, 3.2vw, 2.6rem); line-height: 1.2; color: #FFFFFF; }
        /* Dates et durée côte à côte, adresse sur toute la largeur en dessous */
        .promo-noel-infos { list-style: none; margin: 0 0 24px; padding: 0; display: grid; grid-template-columns: repeat(2, max-content); gap: 12px; justify-content: start; }
        .promo-noel-infos li:last-child { grid-column: 1 / -1; }
        .promo-noel-infos li {
            display: flex; align-items: center; gap: 10px; padding: 12px 16px; border-radius: 14px;
            background: rgba(255, 255, 255, .1); border: 1px solid rgba(255, 255, 255, .18);
            backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px);
            font-weight: 600; font-size: .95rem; line-height: 1.3;
        }
        .promo-noel-infos-icone { display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; width: 36px; height: 36px; border-radius: 10px; background: rgba(255, 255, 255, .14); font-size: 1.15rem; }
        .promo-noel-ouvert { margin: 0 0 8px; font-family: Rubik, Nunito, sans-serif; font-size: 1.35rem; font-weight: 700; color: var(--pn-orange); }
        .promo-noel-texte { margin: 0 0 22px; max-width: 560px; color: rgba(255, 255, 255, .85); font-size: 1.05rem; line-height: 1.6; }

        .promo-noel-compte { margin-bottom: 22px; }
        .promo-noel-compte-libelle { margin: 0 0 8px; font-weight: 700; font-size: .9rem; text-transform: uppercase; letter-spacing: .06em; color: rgba(255, 255, 255, .75); }
        .promo-noel-compte-cases { display: flex; gap: 10px; }
        .promo-noel-compte-cases[hidden], .promo-noel-compte-libelle[hidden] { display: none; }
        .promo-noel-compte-cases div { min-width: 66px; padding: 10px 8px; border-radius: 12px; text-align: center; background: rgba(255, 255, 255, .1); border: 1px solid rgba(255, 255, 255, .18); }
        .promo-noel-compte-cases span { display: block; font-family: Rubik, Nunito, sans-serif; font-size: 1.6rem; font-weight: 700; line-height: 1.1; font-variant-numeric: tabular-nums; }
        .promo-noel-compte-cases small { display: block; margin-top: 2px; font-size: .75rem; color: rgba(255, 255, 255, .7); }
        .promo-noel-compte-fini { margin: 0; padding: 12px 16px; border-radius: 12px; background: rgba(255, 107, 53, .18); border: 1px solid rgba(255, 107, 53, .5); font-weight: 700; }

        .promo-noel-appel { margin: 0 0 14px; color: rgba(255, 255, 255, .85); }
        .promo-noel-numero { color: #FFFFFF; font-weight: 800; white-space: nowrap; text-decoration: underline; text-decoration-color: var(--pn-orange); text-underline-offset: 3px; }
        .promo-noel-numero:hover { color: var(--pn-orange); }
        .promo-noel-boutons { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 18px; }
        .promo-noel-bouton {
            display: inline-flex; align-items: center; justify-content: center; gap: 10px;
            padding: 15px 26px; border-radius: 14px; font-weight: 700; font-size: 1rem; text-decoration: none;
            transition: transform .2s ease, box-shadow .2s ease, background-color .2s ease;
        }
        .promo-noel-bouton:hover { transform: translateY(-2px); text-decoration: none; }
        .promo-noel-bouton:focus-visible, .promo-noel-barre a:focus-visible, .promo-noel-barre button:focus-visible { outline: 3px solid #FFFFFF; outline-offset: 2px; }
        .promo-noel-bouton-appel { background: var(--pn-orange); color: #FFFFFF; box-shadow: 0 10px 28px rgba(255, 107, 53, .35); }
        .promo-noel-bouton-appel:hover { background: var(--pn-orange-fonce); color: #FFFFFF; }
        .promo-noel-bouton-whatsapp { background: #25D366; color: #FFFFFF; box-shadow: 0 10px 28px rgba(37, 211, 102, .25); }
        .promo-noel-bouton-whatsapp:hover { background: #1EBE5A; color: #FFFFFF; }
        .promo-noel-bouton-whatsapp i { font-size: 1.25rem; }

        .promo-noel-urgence {
            display: inline-flex; align-items: center; gap: 8px; margin: 0; padding: 9px 18px; border-radius: 999px;
            background: var(--pn-orange); color: #FFFFFF; font-weight: 800; font-size: .95rem;
            animation: promo-noel-pulsation 2s ease-in-out infinite;
        }
        @keyframes promo-noel-pulsation {
            0%, 100% { box-shadow: 0 0 0 0 rgba(255, 107, 53, .55); transform: scale(1); }
            50% { box-shadow: 0 0 0 10px rgba(255, 107, 53, 0); transform: scale(1.03); }
        }
        /* Mobile : halo seulement (le badge occupe toute la largeur) */
        @keyframes promo-noel-pulsation-douce {
            0%, 100% { box-shadow: 0 0 0 0 rgba(255, 107, 53, .55); }
            50% { box-shadow: 0 0 0 8px rgba(255, 107, 53, 0); }
        }

        .promo-noel-visuel svg { display: block; width: 100%; max-width: 380px; margin-left: auto; filter: drop-shadow(0 20px 40px rgba(0, 0, 0, .25)); }
        .promo-noel-etoile { animation: promo-noel-scintille 3s ease-in-out infinite; transform-box: fill-box; transform-origin: center; }
        .promo-noel-etoile:nth-child(2) { animation-delay: 1s; }
        .promo-noel-etoile:nth-child(3) { animation-delay: 2s; }
        @keyframes promo-noel-scintille { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: .4; transform: scale(.7); } }

        /* Flocons qui tombent doucement */
        .promo-noel-flocons { position: absolute; inset: 0; z-index: 1; pointer-events: none; }
        .promo-noel-flocons span { position: absolute; top: -20px; color: rgba(255, 255, 255, .55); animation: promo-noel-chute linear infinite; }
        @keyframes promo-noel-chute {
            0% { transform: translate3d(0, -20px, 0); opacity: 0; }
            10% { opacity: 1; }
            100% { transform: translate3d(24px, 620px, 0); opacity: 0; }
        }
        /* Guirlande */
        .promo-noel-guirlande { position: absolute; top: 0; left: 0; right: 0; z-index: 1; display: flex; justify-content: space-between; padding: 0 2%; height: 18px; border-top: 2px solid rgba(255, 255, 255, .25); }
        .promo-noel-guirlande span { width: 9px; height: 13px; margin-top: 4px; border-radius: 50% 50% 50% 50% / 60% 60% 40% 40%; background: #FFC857; box-shadow: 0 0 8px #FFC857; animation: promo-noel-scintille 2.4s ease-in-out infinite; }
        .promo-noel-guirlande span:nth-child(3n) { background: var(--pn-orange); box-shadow: 0 0 8px var(--pn-orange); animation-delay: .8s; }
        .promo-noel-guirlande span:nth-child(3n+1) { background: #FFFFFF; box-shadow: 0 0 8px #FFFFFF; animation-delay: 1.6s; }

        /* Barre d'annonce */
        .promo-noel-barre {
            position: relative; display: flex; align-items: center; justify-content: center; gap: 12px;
            padding: 9px 48px; background: linear-gradient(90deg, var(--orange-dark, #E85A2B), var(--orange, #FF6B35));
            color: #FFFFFF; font-size: .92rem; font-weight: 600; text-align: center;
        }
        .promo-noel-barre-texte { margin: 0; display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 4px 14px; }
        .promo-noel-barre-lien { color: #FFFFFF; font-weight: 800; text-decoration: underline; text-underline-offset: 3px; white-space: nowrap; }
        .promo-noel-barre-lien:hover { color: var(--blue, #0A1628); }
        .promo-noel-barre-fermer {
            position: absolute; right: 8px; top: 50%; transform: translateY(-50%);
            width: 32px; height: 32px; border: 0; border-radius: 50%; background: transparent;
            color: #FFFFFF; font-size: 1.5rem; line-height: 1; cursor: pointer;
        }
        .promo-noel-barre-fermer:hover { background: rgba(255, 255, 255, .2); }

        /* Tablette */
        @media (max-width: 991.98px) {
            .promo-noel { padding: 60px 0 52px; }
            .promo-noel-grille { grid-template-columns: 1fr; gap: 32px; }
            .promo-noel-visuel { display: none; }
            .promo-noel-infos { grid-template-columns: 1fr 1fr; }
        }
        /* Mobile */
        @media (max-width: 575.98px) {
            .promo-noel { padding: 48px 0 44px; }
            .promo-noel-infos { grid-template-columns: 1fr; }
            .promo-noel-compte-cases div { flex: 1; min-width: 0; }
            .promo-noel-boutons { flex-direction: column; }
            .promo-noel-bouton { width: 100%; }
            .promo-noel-urgence { display: flex; justify-content: center; font-size: .88rem; padding: 9px 14px; animation-name: promo-noel-pulsation-douce; }
            .promo-noel-barre { padding: 8px 44px 8px 14px; font-size: .85rem; }
        }
        /* Animations désactivées si l'utilisateur le demande */
        @media (prefers-reduced-motion: reduce) {
            .promo-noel-flocons { display: none; }
            .promo-noel-urgence, .promo-noel-etoile, .promo-noel-guirlande span { animation: none; }
            .promo-noel-bouton:hover { transform: none; }
        }
    </style>
    <script>
        document.addEventListener('click', function (evenement) {
            // « En savoir plus » : défilement doux vers la section
            var lien = evenement.target.closest('[data-promo-noel-defiler]');
            if (lien) {
                var cible = document.getElementById('stage-noel');
                if (cible) {
                    evenement.preventDefault();
                    var doux = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    cible.scrollIntoView({ behavior: doux ? 'smooth' : 'auto', block: 'start' });
                }
                return;
            }
            // Fermeture de la barre, mémorisée pour la session
            var fermer = evenement.target.closest('[data-promo-noel-fermer]');
            if (fermer) {
                var barre = document.getElementById('promoNoelBarre');
                if (barre) barre.style.display = 'none';
                try { sessionStorage.setItem('promoNoelBarreFermee', '1'); } catch (e) { /* stockage indisponible */ }
            }
        });
    </script>
@endonce

@endif
