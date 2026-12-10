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
