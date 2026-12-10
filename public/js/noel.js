/*
 * Thème de Noël du site public — chargé seulement si le thème est actif (config/noel.php).
 * Ajoute le décor (neige, chapeaux, guirlande, liseré, message du footer) sans toucher
 * aux textes, aux liens ni à la structure : uniquement des éléments décoratifs
 * en pointer-events: none, retirés dès que le thème est coupé.
 */
(function () {
    'use strict';

    var body = document.body;
    if (!body || !body.classList.contains('theme-noel')) return;

    var reduit = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var CLE_NEIGE = 'noelNeige';

    function stockageLire(cle) {
        try { return window.localStorage.getItem(cle); } catch (e) { return null; }
    }
    function stockageEcrire(cle, valeur) {
        try { window.localStorage.setItem(cle, valeur); } catch (e) { /* stockage indisponible */ }
    }
    function premier(selecteurs) {
        for (var i = 0; i < selecteurs.length; i++) {
            var el = document.querySelector(selecteurs[i]);
            if (el) return el;
        }
        return null;
    }
    function positionner(el) {
        if (window.getComputedStyle(el).position === 'static') el.style.position = 'relative';
    }
    function nouveauChapeau(classe) {
        var modele = document.getElementById('noel-chapeau');
        var span = document.createElement('span');
        span.className = 'noel-chapeau ' + classe;
        span.setAttribute('aria-hidden', 'true');
        if (modele && modele.content) span.appendChild(modele.content.cloneNode(true));
        return span;
    }

    /* ---------------------------------------------------------------- Neige */
    var neige = (function () {
        var canvas, ctx, flocons = [], animation = null, largeur = 0, hauteur = 0, ratio = 1;

        function nombre() { return window.innerWidth < 768 ? 25 : 60; }

        function flocon(auHasard) {
            return {
                x: Math.random() * largeur,
                y: auHasard ? Math.random() * hauteur : -10,
                r: 1.5 + Math.random() * 2.5,
                v: 0.4 + Math.random() * 0.9,
                phase: Math.random() * Math.PI * 2,
                amplitude: 0.3 + Math.random() * 0.7,
                opacite: 0.55 + Math.random() * 0.4
            };
        }

        function dimensionner() {
            ratio = Math.min(window.devicePixelRatio || 1, 2);
            largeur = window.innerWidth;
            hauteur = window.innerHeight;
            canvas.width = largeur * ratio;
            canvas.height = hauteur * ratio;
            ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
            var cible = nombre();
            while (flocons.length < cible) flocons.push(flocon(true));
            flocons.length = cible;
        }

        function dessiner() {
            ctx.clearRect(0, 0, largeur, hauteur);
            for (var i = 0; i < flocons.length; i++) {
                var f = flocons[i];
                f.y += f.v;
                f.phase += 0.012;
                f.x += Math.sin(f.phase) * f.amplitude;
                if (f.y - f.r > hauteur || f.x < -20 || f.x > largeur + 20) {
                    flocons[i] = flocon(false);
                    continue;
                }
                ctx.beginPath();
                ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
                ctx.fillStyle = 'rgba(255,255,255,' + f.opacite + ')';
                ctx.shadowColor = 'rgba(30,58,95,.35)';
                ctx.shadowBlur = 2;
                ctx.fill();
            }
            animation = window.requestAnimationFrame(dessiner);
        }

        function demarrer() {
            if (reduit) return;
            if (!canvas) {
                canvas = document.createElement('canvas');
                canvas.className = 'noel-neige';
                canvas.setAttribute('aria-hidden', 'true');
                ctx = canvas.getContext('2d');
                if (!ctx) { canvas = null; return; }
                body.appendChild(canvas);
                dimensionner();
            }
            canvas.style.display = '';
            if (animation === null && !document.hidden) animation = window.requestAnimationFrame(dessiner);
        }

        function arreter(effacer) {
            if (animation !== null) window.cancelAnimationFrame(animation);
            animation = null;
            if (effacer && canvas) canvas.style.display = 'none';
        }

        window.addEventListener('resize', function () { if (canvas) dimensionner(); });

        return {
            demarrer: demarrer,
            arreter: arreter,
            active: function () { return canvas && canvas.style.display !== 'none'; }
        };
    })();

    var neigeVoulue = stockageLire(CLE_NEIGE) !== 'off';

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) neige.arreter(false);
        else if (neigeVoulue) neige.demarrer();
    });

    /* ------------------------------------------------- Bouton « ❄️ » (neige) */
    var bouton = null;
    if (!reduit) {
        bouton = document.createElement('button');
        bouton.type = 'button';
        bouton.className = 'noel-bouton-neige';
        bouton.textContent = '❄️';
        var majBouton = function () {
            bouton.setAttribute('aria-pressed', neigeVoulue ? 'true' : 'false');
            bouton.setAttribute('aria-label', neigeVoulue ? 'Arrêter la neige' : 'Faire tomber la neige');
            bouton.title = bouton.getAttribute('aria-label');
        };
        bouton.addEventListener('click', function () {
            neigeVoulue = !neigeVoulue;
            stockageEcrire(CLE_NEIGE, neigeVoulue ? 'on' : 'off');
            if (neigeVoulue) neige.demarrer(); else neige.arreter(true);
            majBouton();
        });
        majBouton();
        body.appendChild(bouton);
    }

    /* Remonte le bouton s'il chevauche un élément fixe en bas à gauche (« Trouver ma solution »…). */
    function placerBouton() {
        if (!bouton) return;
        bouton.style.bottom = '';
        var b = bouton.getBoundingClientRect();
        var plusHaut = null;
        var elements = body.querySelectorAll('a, button, div, aside');
        for (var i = 0; i < elements.length; i++) {
            var el = elements[i];
            if (el === bouton || el.contains(bouton)) continue;
            var style = window.getComputedStyle(el);
            if (style.position !== 'fixed' || style.display === 'none' || style.visibility === 'hidden') continue;
            var r = el.getBoundingClientRect();
            if (r.width === 0 || r.height === 0 || r.height > window.innerHeight / 2) continue;
            var chevauche = r.left < b.right && r.right > b.left && r.top < b.bottom && r.bottom > b.top;
            if (chevauche && (plusHaut === null || r.top < plusHaut)) plusHaut = r.top;
        }
        if (plusHaut !== null) bouton.style.bottom = (window.innerHeight - plusHaut + 10) + 'px';
    }

    /* ------------------------------------------------------------- Chapeaux */
    var chapeauxLogo = [];

    function chapeauLogo() {
        var logos = document.querySelectorAll('.navbar-brand img, img.logo');
        for (var i = 0; i < logos.length; i++) {
            var img = logos[i];
            var parent = img.parentElement;
            if (!parent || parent.querySelector(':scope > .noel-chapeau-logo')) continue;
            positionner(parent);
            var chapeau = nouveauChapeau('noel-chapeau-logo');
            parent.appendChild(chapeau);
            chapeauxLogo.push({ img: img, chapeau: chapeau });
        }
        placerChapeauxLogo();
    }

    function placerChapeauxLogo() {
        for (var i = 0; i < chapeauxLogo.length; i++) {
            var img = chapeauxLogo[i].img, chapeau = chapeauxLogo[i].chapeau;
            var h = img.offsetHeight;
            if (!h) { chapeau.style.display = 'none'; continue; }
            var w = Math.round(Math.min(Math.max(h * 0.75, 22), 54));
            chapeau.style.display = '';
            chapeau.style.width = w + 'px';
            // Le chapeau ne doit jamais sortir de l'écran (logo collé au bord sur mobile)
            var r = img.getBoundingClientRect();
            var decalageX = Math.max(0, 2 - (r.left - w * 0.3));
            var decalageY = Math.max(0, 2 - (r.top + window.pageYOffset - w * 0.55));
            chapeau.style.left = Math.round(img.offsetLeft - w * 0.3 + decalageX) + 'px';
            chapeau.style.top = Math.round(img.offsetTop - w * 0.55 + decalageY) + 'px';
        }
    }

    function chapeauxCartes() {
        // Pages d'accueil uniquement (calculé côté serveur dans partials/noel/theme.blade.php)
        var config = document.getElementById('noel-config');
        if (!config || config.getAttribute('data-accueil') !== '1') return;
        var selecteurs = ['.solution-card', '.bons-card', '.carte.particulier', '.carte.entreprise'];
        for (var s = 0; s < selecteurs.length; s++) {
            var cartes = document.querySelectorAll(selecteurs[s]);
            for (var i = 0; i < cartes.length && i < 3; i++) {
                if (cartes[i].querySelector(':scope > .noel-chapeau')) continue;
                positionner(cartes[i]);
                cartes[i].appendChild(nouveauChapeau('noel-chapeau-carte'));
            }
        }
    }

    function chapeauWhatsapp() {
        var liens = document.querySelectorAll('a[href*="wa.me"], a[href*="whatsapp"], .whatsapp-float, .whatsapp-btn');
        for (var i = 0; i < liens.length; i++) {
            var el = liens[i];
            var fixe = el;
            while (fixe && fixe !== body && window.getComputedStyle(fixe).position !== 'fixed') fixe = fixe.parentElement;
            if (!fixe || fixe === body || fixe.querySelector('.noel-chapeau-whatsapp')) continue;
            if (window.getComputedStyle(fixe).overflow === 'hidden') continue;
            fixe.appendChild(nouveauChapeau('noel-chapeau-whatsapp'));
        }
    }

    /* ---------------------------------------------- Guirlande sous le header */
    function guirlande() {
        var header = premier(['.navbar-moderne', 'header', 'nav.navbar', '.navbar']);
        if (!header || header.querySelector(':scope > .noel-guirlande')) return;
        if (window.getComputedStyle(header).overflow === 'hidden') return;
        positionner(header);
        var g = document.createElement('div');
        g.className = 'noel-guirlande';
        g.setAttribute('aria-hidden', 'true');
        var n = Math.max(8, Math.min(30, Math.round(header.offsetWidth / 48)));
        for (var i = 0; i < n; i++) g.appendChild(document.createElement('span'));
        header.appendChild(g);
    }

    /* --------------------------------------------- Liseré de neige du hero */
    function lisere() {
        var hero = premier(['.hero-nouveau', '.hero-section', '.hero', 'section[class*="hero"]']);
        if (!hero || hero.querySelector(':scope > .noel-lisere')) return;
        positionner(hero);
        var l = document.createElement('div');
        l.className = 'noel-lisere';
        l.setAttribute('aria-hidden', 'true');
        l.innerHTML = '<svg viewBox="0 0 1200 22" preserveAspectRatio="none" focusable="false">'
            + '<path fill="#FFFFFF" fill-opacity=".92" d="M0 22V10c40 0 50 8 90 8s55-12 105-12 60 10 110 10 50-9 100-9 '
            + '65 11 115 11 55-8 100-8 60 9 110 9 50-12 105-12 55 10 100 10 60-8 110-8 55 9 105 9 60-10 100-10V22Z"/></svg>';
        hero.appendChild(l);
    }

    /* ------------------------------------------------ Message du footer */
    function messageFooter() {
        var config = document.getElementById('noel-config');
        var message = config && config.getAttribute('data-message');
        var footers = document.querySelectorAll('footer');
        var footer = footers[footers.length - 1];
        if (!message || !footer || footer.querySelector('.noel-message-footer')) return;
        var p = document.createElement('p');
        p.className = 'noel-message-footer';
        p.textContent = message;
        footer.appendChild(p);
    }

    /* ------------------------------------------------------------- Lancement */
    function etape(fn) {
        try { fn(); } catch (e) { /* un décor manquant ne doit jamais casser la page */ }
    }

    function lancer() {
        etape(chapeauLogo);
        etape(chapeauxCartes);
        etape(chapeauWhatsapp);
        etape(guirlande);
        etape(lisere);
        etape(messageFooter);
        etape(placerBouton);
        if (neigeVoulue) etape(neige.demarrer);
    }

    var minuterie = null;
    window.addEventListener('resize', function () {
        window.clearTimeout(minuterie);
        minuterie = window.setTimeout(function () {
            etape(placerChapeauxLogo);
            etape(placerBouton);
        }, 150);
    });
    window.addEventListener('load', function () {
        etape(placerChapeauxLogo);
        etape(placerBouton);
    });

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', lancer);
    else lancer();
})();
