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
    if (!evenement.defaultPrevented) {
        const boutons = formulaire.querySelectorAll('button[type="submit"].mkt-btn');
        boutons.forEach((bouton) => (bouton.dataset.enCours = '1'));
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
