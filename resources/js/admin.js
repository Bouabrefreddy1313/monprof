// Dashboard /admin — Alpine.js
import Alpine from 'alpinejs';

/**
 * Champ de recherche de formation entreprise (Demandes de devis).
 * Usage : x-data="rechercheCours('/admin/devis/recherche-cours', 12, 'Titre actuel')"
 */
Alpine.data('rechercheCours', (url, idInitial = null, titreInitial = '') => ({
    q: titreInitial || '',
    id: idInitial,
    resultats: [],
    ouvert: false,
    chargement: false,
    minuteur: null,

    chercher() {
        this.id = null;
        clearTimeout(this.minuteur);
        if (this.q.trim().length < 2) {
            this.resultats = [];
            this.ouvert = false;
            return;
        }
        this.minuteur = setTimeout(async () => {
            this.chargement = true;
            try {
                const reponse = await fetch(`${url}?q=${encodeURIComponent(this.q.trim())}`, {
                    headers: { Accept: 'application/json' },
                });
                this.resultats = reponse.ok ? await reponse.json() : [];
                this.ouvert = true;
            } finally {
                this.chargement = false;
            }
        }, 250);
    },

    choisir(cours) {
        this.id = cours.id;
        this.q = cours.titre;
        this.ouvert = false;
    },

    vider() {
        this.id = null;
        this.q = '';
        this.resultats = [];
    },
}));

window.Alpine = Alpine;
Alpine.start();
