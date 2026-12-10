// Dashboard /marketing — Alpine.js
import Alpine from 'alpinejs';

/**
 * Modale de confirmation (remplace confirm()).
 * Usage : <form data-confirmer="Supprimer ce contact ?" data-confirmer-titre="Suppression"
 *               data-confirmer-bouton="Supprimer" data-confirmer-variante="danger">
 */
Alpine.store('confirmation', {
    ouverte: false,
    titre: '',
    message: '',
    bouton: 'Confirmer',
    variante: 'danger',
    formulaire: null,

    ouvrir(formulaire) {
        this.formulaire = formulaire;
        this.titre = formulaire.dataset.confirmerTitre || 'Confirmer l’action';
        this.message = formulaire.dataset.confirmer;
        this.bouton = formulaire.dataset.confirmerBouton || 'Confirmer';
        this.variante = formulaire.dataset.confirmerVariante || 'danger';
        this.ouverte = true;
    },

    fermer() {
        this.ouverte = false;
        this.formulaire = null;
    },

    valider() {
        const formulaire = this.formulaire;
        this.fermer();
        if (formulaire) {
            formulaire.dataset.confirme = '1';
            formulaire.requestSubmit();
        }
    },
});

/**
 * Sélection multiple dans un tableau (actions groupées).
 * Usage : x-data="selection([1, 2, 3])" — ids des lignes de la page.
 */
Alpine.data('selection', (idsPage = []) => ({
    idsPage,
    choisis: [],
    modale: null,

    get toutCoche() {
        return this.idsPage.length > 0 && this.idsPage.every((id) => this.choisis.includes(id));
    },

    basculerTout() {
        this.choisis = this.toutCoche ? [] : [...this.idsPage];
    },

    vider() {
        this.choisis = [];
        this.modale = null;
    },

    /** Envoie le formulaire d'actions groupées avec l'action demandée. */
    lancer(action) {
        const formulaire = this.$refs.formulaireActions;
        formulaire.querySelector('[name="action"]').value = action;
        this.modale = null;
        formulaire.requestSubmit();
    },
}));

/**
 * Suivi d'un import en cours (interroge le serveur toutes les 3 secondes).
 * Usage : x-data="suiviImport('/marketing/contacts/import/1/progression', {...état initial})"
 */
Alpine.data('suiviImport', (url, etat) => ({
    etat,
    minuteur: null,

    init() {
        if (!this.etat.fini) {
            this.minuteur = setInterval(() => this.actualiser(), 3000);
        }
    },

    async actualiser() {
        try {
            const reponse = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!reponse.ok) return;
            this.etat = await reponse.json();
            if (this.etat.fini) {
                clearInterval(this.minuteur);
                // Recharge la page pour afficher le rapport complet.
                setTimeout(() => window.location.reload(), 800);
            }
        } catch (e) {
            // Réseau indisponible : nouvel essai au prochain passage.
        }
    },

    destroy() {
        clearInterval(this.minuteur);
    },
}));

/**
 * Timeline des étapes d'une séquence : réordonnancement par glisser-déposer (ou flèches sur mobile).
 * Usage : x-data="ordreEtapes([{id, delai, …}], '/marketing/sequences/1/ordre')"
 */
Alpine.data('ordreEtapes', (etapes, url) => ({
    etapes,
    glisse: null,
    modifie: false,
    message: '',
    erreur: false,

    debutGlisser(index, evenement) {
        this.glisse = index;
        this.modifie = false;
        evenement.dataTransfer.effectAllowed = 'move';
    },

    survol(index) {
        if (this.glisse === null || this.glisse === index) return;
        const [etape] = this.etapes.splice(this.glisse, 1);
        this.etapes.splice(index, 0, etape);
        this.glisse = index;
        this.modifie = true;
    },

    finGlisser() {
        this.glisse = null;
        if (this.modifie) this.enregistrer();
    },

    deplacer(index, sens) {
        const cible = index + sens;
        if (cible < 0 || cible >= this.etapes.length) return;
        const [etape] = this.etapes.splice(index, 1);
        this.etapes.splice(cible, 0, etape);
        this.enregistrer();
    },

    /** Délai plus court que l'étape précédente : l'e-mail partira juste après elle. */
    desordre(index) {
        return index > 0 && this.etapes[index].delai < this.etapes[index - 1].delai;
    },

    async enregistrer() {
        this.message = 'Enregistrement…';
        this.erreur = false;
        try {
            const reponse = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ ordre: this.etapes.map((e) => e.id) }),
            });
            const donnees = await reponse.json();
            this.erreur = !reponse.ok;
            this.message = reponse.ok ? donnees.message : donnees.errors?.ordre?.[0] || 'Impossible d\'enregistrer l\'ordre.';
        } catch (e) {
            this.erreur = true;
            this.message = 'Connexion impossible : l\'ordre n\'a pas été enregistré.';
        }
        if (!this.erreur) setTimeout(() => (this.message = ''), 2500);
    },
}));

document.addEventListener('submit', (evenement) => {
    const formulaire = evenement.target;

    // Confirmation demandée et pas encore donnée : on ouvre la modale.
    if (formulaire.dataset.confirmer && !formulaire.dataset.confirme) {
        evenement.preventDefault();
        Alpine.store('confirmation').ouvrir(formulaire);
        return;
    }
    delete formulaire.dataset.confirme;

    // Indicateur de chargement sur les boutons d'envoi du formulaire
    // (désactivés juste après l'envoi pour garder le name/value du bouton cliqué).
    // Formulaires en GET (filtres, recherche) : pas d'indicateur, la page se recharge aussitôt.
    if (!evenement.defaultPrevented && formulaire.method.toLowerCase() === 'post') {
        const boutons = [...formulaire.querySelectorAll('button[type="submit"]'), ...document.querySelectorAll(`button[type="submit"][form="${formulaire.id}"]`)]
            .filter((bouton) => bouton.matches('[class*="mkt-btn"]') && (!bouton.form || bouton.form === formulaire));
        boutons.forEach((bouton) => {
            // Boutons écrits sans le composant <x-marketing::bouton> : on ajoute l'indicateur.
            if (!bouton.querySelector('.mkt-spinner')) {
                bouton.insertAdjacentHTML('afterbegin', '<span class="mkt-spinner" aria-hidden="true"></span>');
            }
            bouton.dataset.enCours = '1';
        });
        setTimeout(() => boutons.forEach((bouton) => (bouton.disabled = true)));
    }
});

// Retour arrière du navigateur (cache de page) : on réactive les boutons.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('.mkt-btn[data-en-cours]').forEach((bouton) => {
        delete bouton.dataset.enCours;
        bouton.disabled = false;
    });
});

window.Alpine = Alpine;
Alpine.start();
