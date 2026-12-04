<?php

namespace App\Services\Admin\Ressources;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Toutes les tables gérées par le moteur générique du dashboard (voir Ressource).
 * Les règles de validation reprennent celles des anciens formulaires admin.
 */
final class Registre
{
    private static ?array $cache = null;

    public static function trouver(string $cle): Ressource
    {
        return self::toutes()[$cle] ?? throw new NotFoundHttpException("Rubrique inconnue : {$cle}");
    }

    /** @return array<string, Ressource> */
    public static function toutes(): array
    {
        return self::$cache ??= collect(self::definitions())
            ->map(fn (array $d) => new Ressource($d))
            ->keyBy(fn (Ressource $r) => $r->cle())
            ->all();
    }

    // ---------------------------------------------------------------- aides

    private static function liste(string $table, string $affiche, ?\Closure $filtre = null): \Closure
    {
        return function () use ($table, $affiche, $filtre) {
            $q = DB::table($table)->orderBy($affiche);
            if ($filtre) {
                $filtre($q);
            }

            return $q->pluck($affiche, 'id')->all();
        };
    }

    private static function lien(string $libelle, string $route, $params, string $icone = 'lien'): ?array
    {
        return Route::has($route) ? [$libelle, route($route, $params), $icone] : null;
    }

    private const OUI_NON = ['1' => 'Oui', '0' => 'Non'];

    // ---------------------------------------------------------------- définitions

    private static function definitions(): array
    {
        $etiquettes = ['top_vente' => 'Top vente', 'nouveaute' => 'Nouveauté', 'incontournable' => 'Incontournable', 'premium' => 'Premium'];

        return [

            // ===================== FORMATIONS PROFESSIONNELLES : entreprises =====================
            [
                'cle' => 'pro-domaines', 'rubrique' => 'formations', 'groupe' => 'Entreprises',
                'titre' => 'Domaines', 'singulier' => 'domaine', 'table' => 'pro_domaines',
                'colonnes' => [
                    'titre' => ['label' => 'Domaine', 'principal' => true],
                    'nb' => ['label' => 'Formations', 'calcule' => true, 'valeur' => fn ($l) => DB::table('pro_formations')->where('domaine_id', $l->id)->count()],
                    'created_at' => ['label' => 'Créé le', 'type' => 'date'],
                ],
                'champs' => ['titre' => ['label' => 'Titre', 'regles' => 'required|string|max:255']],
                'recherche' => ['titre'], 'tri' => ['titre', 'asc'],
                'liens' => fn ($l) => [self::lien('Voir sur le site', 'entreprises.domaines.show', $l->id)],
                'confirmation' => 'Supprimer ce domaine supprime aussi ses formations et catalogues. Continuer ?',
            ],
            [
                'cle' => 'pro-formations', 'rubrique' => 'formations', 'groupe' => 'Entreprises',
                'titre' => 'Formations', 'singulier' => 'formation', 'table' => 'pro_formations',
                'colonnes' => [
                    'image' => ['label' => 'Image', 'type' => 'image', 'dossier' => 'formations'],
                    'nom' => ['label' => 'Formation', 'principal' => true],
                    'domaine_id' => ['label' => 'Domaine', 'type' => 'relation', 'relation' => ['pro_domaines', 'titre']],
                    'nb' => ['label' => 'Sous-formations', 'calcule' => true, 'valeur' => fn ($l) => DB::table('pro_sous_formations')->where('formation_id', $l->id)->count()],
                ],
                'champs' => [
                    'nom' => ['label' => 'Nom', 'regles' => 'required|string|max:255'],
                    'domaine_id' => ['label' => 'Domaine', 'type' => 'select', 'options' => self::liste('pro_domaines', 'titre'), 'regles' => 'required|exists:pro_domaines,id'],
                    'pour_entreprise' => ['label' => 'Pour entreprise', 'regles' => 'required|string|max:255', 'defaut' => 'a', 'aide' => 'Champ repris de l’ancien formulaire.'],
                    'description' => ['label' => 'Description', 'type' => 'zone', 'regles' => 'required|string'],
                    'image' => ['label' => 'Image', 'type' => 'image', 'dossier' => 'formations', 'regles' => 'nullable|image|max:2048'],
                ],
                'recherche' => ['nom', 'description'], 'tri' => ['nom', 'asc'],
                'filtres' => ['domaine_id' => ['label' => 'Domaine', 'options' => self::liste('pro_domaines', 'titre')]],
                'liens' => fn ($l) => [self::lien('Voir sur le site', 'entreprises.formations.show', $l->id)],
                'confirmation' => 'Supprimer cette formation supprime aussi ses sous-formations et leurs cours. Continuer ?',
            ],
            [
                'cle' => 'pro-sous-formations', 'rubrique' => 'formations', 'groupe' => 'Entreprises',
                'titre' => 'Sous-formations', 'singulier' => 'sous-formation', 'table' => 'pro_sous_formations',
                'colonnes' => [
                    'image' => ['label' => 'Image', 'type' => 'image'],
                    'nom' => ['label' => 'Sous-formation', 'principal' => true],
                    'formation_id' => ['label' => 'Formation', 'type' => 'relation', 'relation' => ['pro_formations', 'nom']],
                    'nb' => ['label' => 'Cours', 'calcule' => true, 'valeur' => fn ($l) => DB::table('pro_cours')->where('sous_formation_id', $l->id)->count()],
                ],
                'champs' => [
                    'nom' => ['label' => 'Nom', 'regles' => 'required|string|max:255'],
                    'formation_id' => ['label' => 'Formation', 'type' => 'select', 'options' => self::liste('pro_formations', 'nom'), 'regles' => 'required|exists:pro_formations,id'],
                    'description' => ['label' => 'Description', 'type' => 'zone', 'regles' => 'required|string'],
                    'image' => ['label' => 'Image', 'type' => 'image', 'dossier' => 'sousformations', 'regles' => 'nullable|image|max:2048'],
                ],
                'recherche' => ['nom', 'description'], 'tri' => ['nom', 'asc'],
                'filtres' => ['formation_id' => ['label' => 'Formation', 'options' => self::liste('pro_formations', 'nom')]],
                'liens' => fn ($l) => [self::lien('Voir sur le site', 'entreprises.sous-formations.show', $l->id)],
                'confirmation' => 'Supprimer cette sous-formation supprime aussi ses cours. Continuer ?',
            ],
            [
                'cle' => 'pro-cours', 'rubrique' => 'formations', 'groupe' => 'Entreprises',
                'titre' => 'Cours', 'singulier' => 'cours', 'table' => 'pro_cours',
                'colonnes' => [
                    'reference_formation' => ['label' => 'Réf.'],
                    'titre' => ['label' => 'Cours', 'principal' => true, 'limite' => 90],
                    'sous_formation_id' => ['label' => 'Sous-formation', 'type' => 'relation', 'relation' => ['pro_sous_formations', 'nom']],
                    'tarif' => ['label' => 'Tarif'],
                    'duree' => ['label' => 'Durée'],
                    'eligible' => ['label' => 'FDFP', 'type' => 'bool'],
                    'certifiante' => ['label' => 'Certifiant', 'type' => 'bool'],
                ],
                'champs' => [
                    'titre' => ['label' => 'Titre', 'regles' => 'required|string|max:255', 'pleine_largeur' => true],
                    'reference_formation' => ['label' => 'Référence', 'regles' => 'nullable|string|max:255'],
                    'sous_formation_id' => ['label' => 'Sous-formation', 'type' => 'select', 'options' => self::liste('pro_sous_formations', 'nom'), 'regles' => 'required|exists:pro_sous_formations,id'],
                    'tarif' => ['label' => 'Tarif', 'regles' => 'required|string|max:255'],
                    'duree' => ['label' => 'Durée', 'regles' => 'required|string|max:255'],
                    'lieu' => ['label' => 'Lieu', 'regles' => 'required|string|max:255'],
                    'formateur' => ['label' => 'Formateur', 'regles' => 'required|string|max:255'],
                    'public_cible' => ['label' => 'Public cible', 'type' => 'zone', 'regles' => 'required|string'],
                    'prerequis' => ['label' => 'Prérequis', 'type' => 'zone', 'regles' => 'required|string'],
                    'objectif' => ['label' => 'Objectifs', 'type' => 'zone', 'regles' => 'required|string'],
                    'programme' => ['label' => 'Programme', 'type' => 'zone', 'regles' => 'required|string'],
                    'description' => ['label' => 'Description', 'type' => 'zone', 'regles' => 'required|string'],
                    'methode_pedagogique' => ['label' => 'Méthode pédagogique', 'type' => 'zone', 'regles' => 'nullable|string'],
                    'POINTS_FORTS' => ['label' => 'Points forts', 'type' => 'zone', 'regles' => 'nullable|string'],
                    'modalite' => ['label' => 'Modalité', 'regles' => 'nullable|string|max:255'],
                    'NOMBRE_DE_PARTICIPANTS' => ['label' => 'Nombre de participants', 'regles' => 'nullable|string|max:255'],
                    'diplome_de_fin' => ['label' => 'Diplôme de fin', 'regles' => 'nullable|string|max:255'],
                    'date_sessions' => ['label' => 'Dates de sessions', 'regles' => 'nullable|string|max:255'],
                    'date_de_session' => ['label' => 'Date de session', 'regles' => 'nullable|string|max:255'],
                    'avis_participants' => ['label' => 'Avis des participants', 'type' => 'zone', 'regles' => 'nullable|string'],
                    'etiquette' => ['label' => 'Étiquette', 'type' => 'select', 'options' => $etiquettes, 'regles' => 'nullable|in:top_vente,nouveaute,incontournable,premium'],
                    'eligible' => ['label' => 'Éligible FDFP', 'type' => 'bool'],
                    'certifiante' => ['label' => 'Formation certifiante', 'type' => 'bool'],
                    'image' => ['label' => 'Image', 'type' => 'image', 'dossier' => 'cours', 'regles' => 'nullable|image|max:4096'],
                ],
                'recherche' => ['titre', 'reference_formation', 'lieu', 'formateur'], 'tri' => ['titre', 'asc'],
                'filtres' => [
                    'sous_formation_id' => ['label' => 'Sous-formation', 'options' => self::liste('pro_sous_formations', 'nom')],
                    'eligible' => ['label' => 'Éligible FDFP', 'options' => self::OUI_NON],
                    'certifiante' => ['label' => 'Certifiant', 'options' => self::OUI_NON],
                    'etiquette' => ['label' => 'Étiquette', 'options' => $etiquettes],
                ],
                'liens' => fn ($l) => [
                    self::lien('Voir sur le site', 'entreprises.cours.show', $l->id),
                    self::lien('Fiche PDF', 'entreprises.cours.pdf', $l->id, 'telechargement'),
                    self::lien("Lien d'évaluation", 'entreprises.cours.noter', $l->id, 'etoile'),
                ],
            ],
            [
                'cle' => 'pro-catalogues', 'rubrique' => 'formations', 'groupe' => 'Entreprises',
                'titre' => 'Catalogues PDF', 'singulier' => 'catalogue', 'table' => 'pro_catalogues',
                'colonnes' => [
                    'titre' => ['label' => 'Catalogue', 'principal' => true],
                    'domaine_id' => ['label' => 'Domaine', 'type' => 'relation', 'relation' => ['pro_domaines', 'titre']],
                    'fichier' => ['label' => 'Fichier', 'type' => 'fichier'],
                    'created_at' => ['label' => 'Ajouté le', 'type' => 'date'],
                ],
                'champs' => [
                    'titre' => ['label' => 'Titre', 'regles' => 'required|string|max:255'],
                    'domaine_id' => ['label' => 'Domaine', 'type' => 'select', 'options' => self::liste('pro_domaines', 'titre'), 'regles' => 'required|exists:pro_domaines,id'],
                    'fichier' => ['label' => 'Fichier PDF (10 Mo max.)', 'type' => 'fichier', 'dossier' => 'catalogues', 'accept' => 'application/pdf', 'regles' => 'required|mimes:pdf|max:10240'],
                ],
                'recherche' => ['titre'], 'tri' => ['created_at', 'desc'],
            ],
            [
                'cle' => 'pro-formateurs', 'rubrique' => 'formations', 'groupe' => 'Entreprises',
                'titre' => 'Formateurs', 'singulier' => 'formateur', 'table' => 'pro_formateurs',
                'commercial' => true, // les commerciaux gèrent aussi les formateurs (comme dans leur ancien dashboard)
                'colonnes' => [
                    'photo' => ['label' => 'Photo', 'type' => 'image', 'dossier' => 'formateurs', 'stockage' => 'nom'],
                    'nom' => ['label' => 'Formateur', 'principal' => true],
                    'fonction_actuelle' => ['label' => 'Fonction'],
                    'cours_id' => ['label' => 'Cours', 'type' => 'relation', 'relation' => ['pro_cours', 'titre'], 'limite' => 60],
                    'actif' => ['label' => 'Actif', 'type' => 'bool'],
                ],
                'champs' => [
                    'nom' => ['label' => 'Nom', 'regles' => 'required|string|max:255'],
                    'fonction_actuelle' => ['label' => 'Fonction actuelle', 'regles' => 'required|string|max:255'],
                    'cours_id' => ['label' => 'Cours animé', 'type' => 'recherche', 'recherche' => ['pro_cours', 'titre'], 'relation' => ['pro_cours', 'titre'], 'regles' => 'required|exists:pro_cours,id', 'pleine_largeur' => true],
                    'domaines_intervention' => ['label' => "Domaines d'intervention", 'type' => 'zone', 'regles' => 'required|string'],
                    'domaines_expertise' => ['label' => "Domaines d'expertise", 'type' => 'zone', 'regles' => 'required|string'],
                    'parcours_professionnel_academique' => ['label' => 'Parcours professionnel et académique', 'type' => 'zone', 'regles' => 'required|string'],
                    'style_pedagogique' => ['label' => 'Style pédagogique', 'type' => 'zone', 'regles' => 'required|string'],
                    'devise_philosophie' => ['label' => 'Devise / philosophie', 'type' => 'zone', 'regles' => 'nullable|string'],
                    'photo' => ['label' => 'Photo', 'type' => 'image', 'dossier' => 'formateurs', 'stockage' => 'nom', 'regles' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048'],
                    'actif' => ['label' => 'Visible sur le site', 'type' => 'bool', 'defaut' => true],
                ],
                'recherche' => ['nom', 'fonction_actuelle'], 'tri' => ['nom', 'asc'],
                'filtres' => ['actif' => ['label' => 'Actif', 'options' => self::OUI_NON]],
                'avant' => fn (array $v) => isset($v['nom']) ? $v + ['slug' => Str::slug($v['nom'])] : $v,
                'liens' => fn ($l) => [$l->slug ? self::lien('Voir sur le site', 'entreprises.formateurs.show', $l->slug) : null],
            ],

            // ===================== FORMATIONS PROFESSIONNELLES : particuliers =====================
            [
                'cle' => 'formations', 'rubrique' => 'formations', 'groupe' => 'Particuliers',
                'titre' => 'Formations', 'singulier' => 'formation', 'table' => 'formations',
                'colonnes' => [
                    'titre' => ['label' => 'Formation', 'principal' => true],
                    'categorie' => ['label' => 'Catégorie', 'type' => 'badge'],
                    'nb' => ['label' => 'Sous-formations', 'calcule' => true, 'valeur' => fn ($l) => DB::table('sous_formations')->where('formation_id', $l->id)->count()],
                ],
                'champs' => [
                    'titre' => ['label' => 'Titre', 'regles' => 'required|string|max:255', 'pleine_largeur' => true],
                    'categorie' => ['label' => 'Catégorie', 'type' => 'multi', 'options' => ['transversale' => 'Transversale', 'metier' => 'Métier'], 'defaut' => 'transversale'],
                    'description' => ['label' => 'Description', 'type' => 'zone', 'regles' => 'required|string'],
                    'pourquoi' => ['label' => 'Pourquoi cette formation ?', 'type' => 'zone', 'regles' => 'nullable|string'],
                    'qui' => ['label' => 'Pour qui ?', 'type' => 'zone', 'regles' => 'nullable|string'],
                    'importance' => ['label' => 'Importance', 'type' => 'zone', 'regles' => 'nullable|string'],
                ],
                'recherche' => ['titre', 'description'], 'tri' => ['titre', 'asc'],
                'filtres' => ['categorie' => ['label' => 'Catégorie', 'options' => ['transversale' => 'Transversale', 'metier' => 'Métier'],
                    'requete' => fn ($q, $v) => $q->where('categorie', 'like', "%{$v}%")]],
                'liens' => fn ($l) => [self::lien('Voir sur le site', 'particuliers.sous_formations', $l->id)],
            ],
            [
                'cle' => 'sous-formations', 'rubrique' => 'formations', 'groupe' => 'Particuliers',
                'titre' => 'Sous-formations', 'singulier' => 'sous-formation', 'table' => 'sous_formations',
                'colonnes' => [
                    'titre' => ['label' => 'Sous-formation', 'principal' => true],
                    'formation_id' => ['label' => 'Formation', 'type' => 'relation', 'relation' => ['formations', 'titre']],
                    'nb' => ['label' => 'Cours', 'calcule' => true, 'valeur' => fn ($l) => DB::table('cours')->where('sous_formation_id', $l->id)->count()],
                ],
                'champs' => [
                    'titre' => ['label' => 'Titre', 'regles' => 'required|string|max:255'],
                    'formation_id' => ['label' => 'Formation', 'type' => 'select', 'options' => self::liste('formations', 'titre'), 'regles' => 'required|exists:formations,id'],
                    'description' => ['label' => 'Description', 'type' => 'zone', 'regles' => 'nullable|string'],
                ],
                'recherche' => ['titre'], 'tri' => ['titre', 'asc'],
                'filtres' => ['formation_id' => ['label' => 'Formation', 'options' => self::liste('formations', 'titre')]],
                'liens' => fn ($l) => [self::lien('Voir sur le site', 'particuliers.sous_formation_cours', $l->id)],
            ],
            [
                'cle' => 'cours', 'rubrique' => 'formations', 'groupe' => 'Particuliers',
                'titre' => 'Cours', 'singulier' => 'cours', 'table' => 'cours',
                'colonnes' => [
                    'titre' => ['label' => 'Cours', 'principal' => true, 'limite' => 90],
                    'formation_id' => ['label' => 'Formation', 'type' => 'relation', 'relation' => ['formations', 'titre']],
                    'sous_formation_id' => ['label' => 'Sous-formation', 'type' => 'relation', 'relation' => ['sous_formations', 'titre'], 'limite' => 50],
                    'prix' => ['label' => 'Prix'],
                    'lieu' => ['label' => 'Lieu'],
                ],
                'champs' => [
                    'titre' => ['label' => 'Titre', 'regles' => 'required|string|max:255', 'pleine_largeur' => true],
                    'formation_id' => ['label' => 'Formation', 'type' => 'select', 'options' => self::liste('formations', 'titre'), 'regles' => 'required|exists:formations,id'],
                    'sous_formation_id' => ['label' => 'Sous-formation', 'type' => 'select', 'options' => self::liste('sous_formations', 'titre'), 'regles' => 'required|exists:sous_formations,id'],
                    'heure' => ['label' => 'Durée / heures', 'regles' => 'required|string|max:255'],
                    'lieu' => ['label' => 'Lieu', 'regles' => 'required|string|max:255'],
                    'prix' => ['label' => 'Prix', 'regles' => 'nullable|string|max:255'],
                    'formateur' => ['label' => 'Formateur', 'regles' => 'nullable|string|max:255'],
                    'cible' => ['label' => 'Public cible', 'type' => 'zone', 'regles' => 'required|string'],
                    'prerequis' => ['label' => 'Prérequis', 'type' => 'zone', 'regles' => 'nullable|string'],
                    'objectif' => ['label' => 'Objectifs', 'type' => 'zone', 'regles' => 'required|string'],
                    'programme' => ['label' => 'Programme', 'type' => 'zone', 'regles' => 'required|string'],
                    'description' => ['label' => 'Description', 'type' => 'zone', 'regles' => 'required|string'],
                    'methodes_pedagogiques' => ['label' => 'Méthodes pédagogiques', 'type' => 'zone', 'regles' => 'nullable|string'],
                    'evaluation' => ['label' => 'Évaluation', 'type' => 'zone', 'regles' => 'nullable|string'],
                    'image' => ['label' => 'Image', 'type' => 'image', 'dossier' => 'images', 'regles' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:30048'],
                ],
                'recherche' => ['titre', 'lieu', 'formateur'], 'tri' => ['titre', 'asc'],
                'filtres' => [
                    'formation_id' => ['label' => 'Formation', 'options' => self::liste('formations', 'titre')],
                ],
                'liens' => fn ($l) => [self::lien('Voir sur le site', 'particuliers.cours', $l->id)],
            ],

            // ===================== SOUTIEN SCOLAIRE =====================
            [
                'cle' => 'demandes-soutien', 'rubrique' => 'soutien',
                'titre' => 'Demandes de soutien', 'singulier' => 'demande', 'table' => 'reponses',
                'colonnes' => [
                    'nom' => ['label' => 'Élève / parent', 'principal' => true, 'valeur' => fn ($l) => trim($l->prenom . ' ' . $l->nom)],
                    'niveau_scolaire' => ['label' => 'Niveau'],
                    'cours' => ['label' => 'Cours', 'valeur' => fn ($l) => Str::ucfirst(str_replace('_', ' ', (string) $l->cours))],
                    'telephone' => ['label' => 'Téléphone'],
                    'etat' => ['label' => 'État', 'type' => 'badge', 'options' => ['vendu' => 'Vendu', 'annule' => 'Annulé']],
                    'created_at' => ['label' => 'Reçue le', 'type' => 'date'],
                ],
                'champs' => [
                    'prenom' => ['label' => 'Prénom', 'regles' => 'nullable|string|max:255'],
                    'nom' => ['label' => 'Nom', 'regles' => 'required|string|max:255'],
                    'email' => ['label' => 'E-mail', 'type' => 'email', 'regles' => 'nullable|email|max:255'],
                    'telephone' => ['label' => 'Téléphone', 'regles' => 'nullable|string|max:50'],
                    'niveau_scolaire' => ['label' => 'Niveau scolaire', 'regles' => 'nullable|string|max:255'],
                    'cours' => ['label' => 'Cours', 'regles' => 'nullable|string|max:255'],
                    'choix' => ['label' => 'Formule', 'regles' => 'nullable|string|max:255'],
                    'motif' => ['label' => 'Motif', 'regles' => 'nullable|string|max:255'],
                    'jour' => ['label' => 'Jour', 'regles' => 'nullable|string|max:255'],
                    'commentaire' => ['label' => 'Commentaire', 'type' => 'zone', 'regles' => 'nullable|string'],
                ],
                'recherche' => ['nom', 'prenom', 'email', 'telephone', 'cours', 'niveau_scolaire'], 'tri' => ['created_at', 'desc'],
                'liens' => fn ($l) => [['Paiement et facture', route('admin.commandes.show', ['demandes-soutien', $l->id]), 'panier']],
                'valeurs_creation' => ['statut' => 0],
            ],

            // ===================== PETITS BILINGUES =====================
            [
                'cle' => 'bilingues-groupes', 'rubrique' => 'bilingues',
                'titre' => "Groupes d'âge", 'singulier' => 'groupe', 'table' => 'tarif_groupes',
                'base' => fn ($q) => $q->where('page', 'petit'),
                'colonnes' => [
                    'emoji' => ['label' => ''],
                    'nom' => ['label' => 'Groupe', 'principal' => true],
                    'tranche_age' => ['label' => "Tranche d'âge"],
                    'sous_titre' => ['label' => 'Sous-titre'],
                    'nb' => ['label' => 'Ateliers', 'calcule' => true, 'valeur' => fn ($l) => DB::table('tarif_offres')->where('groupe_id', $l->id)->count()],
                    'ordre' => ['label' => 'Ordre', 'type' => 'nombre'],
                    'actif' => ['label' => 'Visible', 'type' => 'bool'],
                ],
                'champs' => [
                    'nom' => ['label' => 'Nom', 'regles' => 'required|string|max:255', 'aide' => 'Ex. « Groupe 1 »'],
                    'tranche_age' => ['label' => "Tranche d'âge", 'regles' => 'nullable|string|max:255', 'aide' => 'Ex. « 4 à 6 ans »'],
                    'sous_titre' => ['label' => 'Sous-titre', 'regles' => 'nullable|string|max:255', 'aide' => 'Ex. « Little English Explorers »'],
                    'emoji' => ['label' => 'Emoji', 'regles' => 'nullable|string|max:16'],
                    'icone' => ['label' => "Icône de l'onglet (Font Awesome)", 'regles' => 'nullable|string|max:60', 'defaut' => 'fa-child', 'aide' => 'Ex. fa-child, fa-star, fa-user-graduate'],
                    'ordre' => ['label' => "Ordre d'affichage", 'type' => 'nombre', 'regles' => 'nullable|integer|min:0', 'defaut' => 0],
                    'actif' => ['label' => 'Visible sur le site', 'type' => 'bool', 'defaut' => true],
                ],
                'tri' => ['ordre', 'asc'],
                'avant' => fn (array $v, $ex) => $v + ['ancre' => $ex->ancre ?? ('groupe-' . Str::slug($v['nom'] ?? Str::random(6)))],
                'valeurs_creation' => ['page' => 'petit'],
                'confirmation' => 'Les ateliers de ce groupe resteront en base mais ne seront plus affichés. Continuer ?',
                'liens' => fn ($l) => [['Ateliers et tarifs', route('admin.tarifs.index', ['rubrique' => 'bilingues']), 'ticket']],
            ],

            // ===================== AUTRES SERVICES =====================
            [
                'cle' => 'videos', 'rubrique' => 'autres',
                'titre' => 'Vidéos DCG / DSCG', 'singulier' => 'vidéo', 'table' => 'formation_videos',
                'colonnes' => [
                    'thumbnail' => ['label' => 'Miniature', 'type' => 'image'],
                    'titre' => ['label' => 'Vidéo', 'principal' => true],
                    'formation_type' => ['label' => 'Formation', 'type' => 'badge', 'options' => ['dcg' => 'DCG', 'dscg' => 'DSCG']],
                    'niveau' => ['label' => 'Niveau'],
                    'matiere' => ['label' => 'Matière'],
                    'prix' => ['label' => 'Prix (FCFA)', 'type' => 'fcfa'],
                    'ordre' => ['label' => 'Ordre', 'type' => 'nombre'],
                ],
                'champs' => [
                    'titre' => ['label' => 'Titre', 'regles' => 'required|string|max:255', 'pleine_largeur' => true],
                    'formation_type' => ['label' => 'Formation', 'type' => 'select', 'options' => ['dcg' => 'DCG', 'dscg' => 'DSCG'], 'regles' => 'required|in:dcg,dscg'],
                    'niveau' => ['label' => 'Niveau', 'regles' => 'required|string|max:255'],
                    'matiere' => ['label' => 'Matière', 'regles' => 'nullable|string|max:255'],
                    'prix' => ['label' => 'Prix (FCFA)', 'type' => 'nombre', 'regles' => 'required|integer|min:0'],
                    'duree' => ['label' => 'Durée', 'regles' => 'nullable|string|max:20'],
                    'ordre' => ['label' => 'Ordre', 'type' => 'nombre', 'regles' => 'nullable|integer|min:0'],
                    'description' => ['label' => 'Description', 'type' => 'zone', 'regles' => 'required|string'],
                    'video_path' => ['label' => 'Fichier vidéo (200 Mo max.)', 'type' => 'fichier', 'dossier' => 'videos', 'accept' => 'video/*', 'regles' => 'required|file|mimes:mp4,avi,mov,wmv,flv|max:204800'],
                    'thumbnail' => ['label' => 'Miniature', 'type' => 'image', 'dossier' => 'thumbnails', 'regles' => 'nullable|image|mimes:jpg,jpeg,png|max:2048'],
                ],
                'recherche' => ['titre', 'matiere', 'niveau'], 'tri' => ['ordre', 'asc'],
                'filtres' => ['formation_type' => ['label' => 'Formation', 'options' => ['dcg' => 'DCG', 'dscg' => 'DSCG']]],
                // Ordre automatique à la fin du niveau, comme l'ancien formulaire
                'avant' => fn (array $v, $ex) => ($ex || ! empty($v['ordre'])) ? $v : $v + ['ordre' => (int) DB::table('formation_videos')
                    ->where('formation_type', $v['formation_type'] ?? null)->where('niveau', $v['niveau'] ?? null)->max('ordre') + 1],
                'liens' => fn ($l) => [self::lien('Voir sur le site', 'particuliers.video.show', $l->id)],
            ],
            [
                'cle' => 'matieres', 'rubrique' => 'autres',
                'titre' => 'Matières', 'singulier' => 'matière', 'table' => 'matieres',
                'colonnes' => [
                    'image' => ['label' => 'Image', 'type' => 'image'],
                    'nom' => ['label' => 'Matière', 'principal' => true],
                    'type' => ['label' => 'Type'],
                    'prix' => ['label' => 'Prix (FCFA)', 'type' => 'fcfa'],
                    'nb' => ['label' => 'Leçons', 'calcule' => true, 'valeur' => fn ($l) => DB::table('lecons')->where('matiere_id', $l->id)->count()],
                ],
                'champs' => [
                    'nom' => ['label' => 'Nom', 'regles' => 'required|string|max:255'],
                    'type' => ['label' => 'Type', 'regles' => 'nullable|string|max:255', 'aide' => 'Ex. DCG, DSCG'],
                    'prix' => ['label' => 'Prix (FCFA)', 'type' => 'nombre', 'regles' => 'required|numeric|min:0'],
                    'admin_id' => ['label' => 'Administrateur', 'type' => 'select', 'options' => self::liste('admins', 'name'), 'regles' => 'required|exists:admins,id'],
                    'description' => ['label' => 'Description', 'type' => 'zone', 'regles' => 'nullable|string'],
                    'image' => ['label' => 'Image', 'type' => 'image', 'dossier' => 'images', 'regles' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048'],
                ],
                'recherche' => ['nom', 'type'], 'tri' => ['nom', 'asc'],
                'liens' => fn ($l) => [self::lien('Voir sur le site', 'particuliers.matieres.show', $l->id)],
            ],
            [
                'cle' => 'lecons', 'rubrique' => 'autres',
                'titre' => 'Leçons', 'singulier' => 'leçon', 'table' => 'lecons',
                'colonnes' => [
                    'titre' => ['label' => 'Leçon', 'principal' => true],
                    'matiere_id' => ['label' => 'Matière', 'type' => 'relation', 'relation' => ['matieres', 'nom']],
                    'video_url' => ['label' => 'Vidéo', 'type' => 'fichier'],
                    'created_at' => ['label' => 'Ajoutée le', 'type' => 'date'],
                ],
                'champs' => [
                    'matiere_id' => ['label' => 'Matière', 'type' => 'select', 'options' => self::liste('matieres', 'nom'), 'regles' => 'required|exists:matieres,id'],
                    'titre' => ['label' => 'Titre', 'regles' => 'required|string|max:255'],
                    'contenu' => ['label' => 'Contenu', 'type' => 'zone', 'regles' => 'required|string'],
                    'video_url' => ['label' => 'Vidéo (20 Mo max.)', 'type' => 'fichier', 'dossier' => 'videos', 'accept' => 'video/*', 'regles' => 'required|mimes:mp4,mov,ogg,qt|max:20000'],
                ],
                'recherche' => ['titre'], 'tri' => ['created_at', 'desc'],
                'filtres' => ['matiere_id' => ['label' => 'Matière', 'options' => self::liste('matieres', 'nom')]],
            ],

            // ===================== CLIENTS ET UTILISATEURS =====================
            [
                'cle' => 'clients-particuliers', 'rubrique' => 'clients',
                'titre' => 'Comptes particuliers', 'singulier' => 'compte particulier', 'table' => 'users',
                'colonnes' => [
                    'name' => ['label' => 'Nom', 'principal' => true],
                    'email' => ['label' => 'E-mail', 'type' => 'email'],
                    'achats' => ['label' => 'Achats vidéos', 'calcule' => true, 'valeur' => fn ($l) => DB::table('paiement_videos')->where('user_id', $l->id)->count()],
                    'created_at' => ['label' => 'Inscrit le', 'type' => 'date'],
                ],
                'champs' => [
                    'name' => ['label' => 'Nom', 'regles' => 'required|string|max:255'],
                    'email' => ['label' => 'E-mail', 'type' => 'email', 'regles' => 'required|email|max:255|unique:users,email'],
                    'password' => ['label' => 'Mot de passe', 'type' => 'motdepasse', 'regles' => 'required|string|min:8', 'aide' => 'Laisser vide pour ne pas le changer.'],
                ],
                'recherche' => ['name', 'email'], 'tri' => ['created_at', 'desc'],
            ],
            [
                'cle' => 'clients-entreprises', 'rubrique' => 'clients',
                'titre' => 'Comptes entreprises', 'singulier' => 'compte entreprise', 'table' => 'pro_users',
                'colonnes' => [
                    'name' => ['label' => 'Nom', 'principal' => true],
                    'email' => ['label' => 'E-mail', 'type' => 'email'],
                    'role' => ['label' => 'Rôle', 'type' => 'badge', 'options' => ['user' => 'Client', 'commercial' => 'Commercial', 'admin' => 'Admin']],
                    'created_at' => ['label' => 'Inscrit le', 'type' => 'date'],
                ],
                'champs' => [
                    'name' => ['label' => 'Nom', 'regles' => 'required|string|max:255'],
                    'email' => ['label' => 'E-mail', 'type' => 'email', 'regles' => 'required|email|max:255|unique:pro_users,email'],
                    'role' => ['label' => 'Rôle', 'type' => 'select', 'options' => ['user' => 'Client', 'commercial' => 'Commercial (accès au dashboard)', 'admin' => 'Admin'], 'regles' => 'required|in:user,commercial,admin', 'defaut' => 'user'],
                    'password' => ['label' => 'Mot de passe', 'type' => 'motdepasse', 'regles' => 'required|string|min:8', 'aide' => 'Laisser vide pour ne pas le changer.'],
                ],
                'recherche' => ['name', 'email'], 'tri' => ['created_at', 'desc'],
                'filtres' => ['role' => ['label' => 'Rôle', 'options' => ['user' => 'Client', 'commercial' => 'Commercial', 'admin' => 'Admin']]],
            ],

            // ===================== AVIS =====================
            [
                'cle' => 'avis', 'rubrique' => 'avis',
                'titre' => 'Avis', 'singulier' => 'avis', 'table' => 'pro_avis',
                'colonnes' => [
                    'nom' => ['label' => 'Auteur', 'principal' => true],
                    'etoiles' => ['label' => 'Note', 'valeur' => fn ($l) => str_repeat('★', (int) $l->etoiles) . str_repeat('☆', 5 - (int) $l->etoiles)],
                    'commentaire' => ['label' => 'Commentaire', 'limite' => 120],
                    'cours_id' => ['label' => 'Cours', 'type' => 'relation', 'relation' => ['pro_cours', 'titre'], 'limite' => 60],
                    'created_at' => ['label' => 'Date', 'type' => 'date'],
                ],
                'champs' => [
                    'cours_id' => ['label' => 'Cours', 'type' => 'recherche', 'recherche' => ['pro_cours', 'titre'], 'relation' => ['pro_cours', 'titre'], 'regles' => 'required|exists:pro_cours,id', 'pleine_largeur' => true],
                    'nom' => ['label' => 'Nom', 'regles' => 'required|string|max:255'],
                    'etoiles' => ['label' => 'Note', 'type' => 'select', 'options' => [5 => '★★★★★ (5)', 4 => '★★★★ (4)', 3 => '★★★ (3)', 2 => '★★ (2)', 1 => '★ (1)'], 'regles' => 'required|integer|min:1|max:5'],
                    'commentaire' => ['label' => 'Commentaire', 'type' => 'zone', 'regles' => 'required|string|min:3|max:3000'],
                ],
                'recherche' => ['nom', 'commentaire'], 'tri' => ['created_at', 'desc'],
                'filtres' => ['etoiles' => ['label' => 'Note', 'options' => [5 => '5 étoiles', 4 => '4 étoiles', 3 => '3 étoiles', 2 => '2 étoiles', 1 => '1 étoile']]],
                'liens' => fn ($l) => [self::lien('Voir le cours', 'entreprises.cours.show', $l->cours_id)],
            ],
            [
                'cle' => 'liens-evaluation', 'rubrique' => 'avis',
                'titre' => "Liens d'évaluation", 'singulier' => 'cours', 'table' => 'pro_cours',
                'ajout' => false, 'modification' => false, 'suppression' => false,
                'colonnes' => [
                    'titre' => ['label' => 'Cours', 'principal' => true, 'limite' => 90],
                    'nb' => ['label' => 'Avis', 'calcule' => true, 'valeur' => fn ($l) => DB::table('pro_avis')->where('cours_id', $l->id)->count()],
                    'lien' => ['label' => 'Lien à envoyer au client', 'calcule' => true, 'type' => 'copier', 'valeur' => fn ($l) => route('entreprises.cours.noter', $l->id)],
                ],
                'recherche' => ['titre', 'reference_formation'], 'tri' => ['titre', 'asc'],
                'aide' => "Envoyez ce lien au client après sa formation : il arrive directement sur le formulaire d'avis du cours.",
            ],

            // ===================== TÉLÉCHARGEMENTS =====================
            [
                'cle' => 'telechargements', 'rubrique' => 'telechargements',
                'titre' => 'Catalogues téléchargés', 'singulier' => 'téléchargement', 'table' => 'pro_telechargements',
                'ajout' => false,
                'colonnes' => [
                    'nom' => ['label' => 'Contact', 'principal' => true, 'valeur' => fn ($l) => trim($l->prenom . ' ' . $l->nom)],
                    'entreprise' => ['label' => 'Entreprise'],
                    'fonction' => ['label' => 'Fonction'],
                    'email' => ['label' => 'E-mail', 'type' => 'email'],
                    'telephone' => ['label' => 'Téléphone'],
                    'catalogue' => ['label' => 'Catalogue'],
                    'created_at' => ['label' => 'Date', 'type' => 'date'],
                ],
                'champs' => [
                    'prenom' => ['label' => 'Prénom', 'regles' => 'required|string|max:255'],
                    'nom' => ['label' => 'Nom', 'regles' => 'required|string|max:255'],
                    'email' => ['label' => 'E-mail', 'type' => 'email', 'regles' => 'required|email|max:255'],
                    'telephone' => ['label' => 'Téléphone', 'regles' => 'nullable|string|max:20'],
                    'entreprise' => ['label' => 'Entreprise', 'regles' => 'nullable|string|max:255'],
                    'fonction' => ['label' => 'Fonction', 'regles' => 'nullable|string|max:255'],
                ],
                'recherche' => ['nom', 'prenom', 'email', 'entreprise', 'catalogue'], 'tri' => ['created_at', 'desc'],
                'filtres' => ['catalogue' => ['label' => 'Catalogue', 'options' => fn () => DB::table('pro_telechargements')->distinct()->orderBy('catalogue')->pluck('catalogue', 'catalogue')->all()]],
                'resume' => fn () => [
                    ['Total', DB::table('pro_telechargements')->count()],
                    ["Aujourd'hui", DB::table('pro_telechargements')->whereDate('created_at', today())->count()],
                    ['Ce mois-ci', DB::table('pro_telechargements')->whereYear('created_at', now()->year)->whereMonth('created_at', now()->month)->count()],
                    ...DB::table('pro_telechargements')->select('catalogue', DB::raw('count(*) as n'))->groupBy('catalogue')->orderByDesc('n')->limit(3)->get()
                        ->map(fn ($r) => [Str::limit((string) $r->catalogue, 30), $r->n])->all(),
                ],
            ],
            [
                'cle' => 'telechargements-pdf', 'rubrique' => 'telechargements',
                'titre' => 'Fiches PDF des cours', 'singulier' => 'téléchargement', 'table' => 'pro_telechargements_pdf',
                'ajout' => false,
                'colonnes' => [
                    'nom' => ['label' => 'Contact', 'principal' => true],
                    'nom_entreprise' => ['label' => 'Entreprise'],
                    'email_entreprise' => ['label' => 'E-mail', 'type' => 'email'],
                    'telephone' => ['label' => 'Téléphone'],
                    'cours_id' => ['label' => 'Cours', 'type' => 'relation', 'relation' => ['pro_cours', 'titre'], 'limite' => 60],
                    'created_at' => ['label' => 'Date', 'type' => 'date'],
                ],
                'champs' => [
                    'nom' => ['label' => 'Nom', 'regles' => 'required|string|max:255'],
                    'nom_entreprise' => ['label' => 'Entreprise', 'regles' => 'required|string|max:255'],
                    'email_entreprise' => ['label' => 'E-mail', 'type' => 'email', 'regles' => 'required|email|max:255'],
                    'telephone' => ['label' => 'Téléphone', 'regles' => 'required|string|max:20'],
                ],
                'recherche' => ['nom', 'nom_entreprise', 'email_entreprise', 'telephone', 'nom_fichier_pdf'], 'tri' => ['created_at', 'desc'],
                'resume' => fn () => [
                    ['Total', DB::table('pro_telechargements_pdf')->count()],
                    ["Aujourd'hui", DB::table('pro_telechargements_pdf')->whereDate('created_at', today())->count()],
                    ['Ce mois-ci', DB::table('pro_telechargements_pdf')->whereYear('created_at', now()->year)->whereMonth('created_at', now()->month)->count()],
                ],
            ],

            // ===================== PROSPECTION =====================
            [
                'cle' => 'rappels', 'rubrique' => 'prospection',
                'titre' => 'Demandes de rappel', 'singulier' => 'demande de rappel', 'table' => 'rappels',
                'colonnes' => [
                    'nom' => ['label' => 'Nom', 'principal' => true],
                    'telephone' => ['label' => 'Téléphone', 'type' => 'telephone'],
                    'created_at' => ['label' => 'Demandé le', 'type' => 'date'],
                ],
                'champs' => [
                    'nom' => ['label' => 'Nom', 'regles' => 'required|string|max:255'],
                    'telephone' => ['label' => 'Téléphone', 'regles' => 'required|string|max:50'],
                ],
                'recherche' => ['nom', 'telephone'], 'tri' => ['created_at', 'desc'],
            ],
            [
                'cle' => 'newsletter', 'rubrique' => 'prospection',
                'titre' => 'Newsletter', 'singulier' => 'abonné', 'table' => 'subscribers',
                'colonnes' => [
                    'email' => ['label' => 'E-mail', 'principal' => true, 'type' => 'email'],
                    'nom' => ['label' => 'Nom'],
                    'interest_category' => ['label' => 'Intérêt'],
                    'is_active' => ['label' => 'Actif', 'type' => 'bool'],
                    'campaigns_sent_count' => ['label' => 'Campagnes reçues', 'type' => 'nombre'],
                    'subscribed_at' => ['label' => 'Inscrit le', 'type' => 'date'],
                ],
                'champs' => [
                    'email' => ['label' => 'E-mail', 'type' => 'email', 'regles' => 'required|email|max:255|unique:subscribers,email'],
                    'nom' => ['label' => 'Nom', 'regles' => 'nullable|string|max:255'],
                    'interest_category' => ['label' => 'Intérêt', 'regles' => 'nullable|string|max:255'],
                    'is_active' => ['label' => 'Abonnement actif', 'type' => 'bool', 'defaut' => true],
                ],
                'recherche' => ['email', 'nom', 'interest_category'], 'tri' => ['created_at', 'desc'],
                'filtres' => ['is_active' => ['label' => 'Actif', 'options' => self::OUI_NON]],
                'valeurs_creation' => ['subscribed_at' => now()],
                'resume' => fn () => [
                    ['Abonnés', DB::table('subscribers')->count()],
                    ['Actifs', DB::table('subscribers')->where('is_active', true)->count()],
                ],
            ],
            [
                'cle' => 'notifications', 'rubrique' => 'prospection',
                'titre' => 'Notifications', 'singulier' => 'notification', 'table' => 'notifications',
                'ajout' => false, 'modification' => false,
                'colonnes' => [
                    'message' => ['label' => 'Message', 'principal' => true, 'limite' => 140],
                    'type' => ['label' => 'Type', 'type' => 'badge', 'options' => ['new_lead' => 'Nouveau lead']],
                    'read_at' => ['label' => 'Lue', 'valeur' => fn ($l) => $l->read_at ? 'Lue' : 'Non lue'],
                    'created_at' => ['label' => 'Date', 'type' => 'date'],
                ],
                'recherche' => ['message'], 'tri' => ['created_at', 'desc'],
                'filtres' => ['read_at' => ['label' => 'État', 'options' => ['0' => 'Non lues', '1' => 'Lues'],
                    'requete' => fn ($q, $v) => $v === '1' ? $q->whereNotNull('read_at') : $q->whereNull('read_at')]],
                'actions_ligne' => fn ($l) => $l->read_at ? [] : [['Marquer comme lue', route('admin.notifications.lue', $l->id), 'coche']],
            ],

            // ===================== PARAMÈTRES =====================
            [
                'cle' => 'paiement', 'rubrique' => 'parametres',
                'titre' => 'Paiement CinetPay', 'singulier' => 'configuration de paiement', 'table' => 'payement_gateways',
                'colonnes' => [
                    'admin_id' => ['label' => 'Administrateur', 'type' => 'relation', 'relation' => ['admins', 'name']],
                    'site_id' => ['label' => 'Site ID', 'principal' => true],
                    'api_key' => ['label' => 'Clé API', 'valeur' => fn ($l) => $l->api_key ? Str::mask($l->api_key, '•', 4, -4) : '—'],
                    'secret_key' => ['label' => 'Clé secrète', 'valeur' => fn ($l) => $l->secret_key ? Str::mask($l->secret_key, '•', 4, -4) : '—'],
                    'updated_at' => ['label' => 'Modifié le', 'type' => 'date'],
                ],
                'champs' => [
                    'admin_id' => ['label' => 'Administrateur', 'type' => 'select', 'options' => self::liste('admins', 'name'), 'regles' => 'required|exists:admins,id'],
                    'site_id' => ['label' => 'Site ID', 'regles' => 'required|string|max:255'],
                    'api_key' => ['label' => 'Clé API', 'regles' => 'required|string|max:255', 'masque' => true],
                    'secret_key' => ['label' => 'Clé secrète', 'regles' => 'required|string|max:255', 'masque' => true],
                ],
                'tri' => ['updated_at', 'desc'],
                'masquer_dans_detail' => ['api_key', 'secret_key'],
            ],
            [
                'cle' => 'admins', 'rubrique' => 'parametres',
                'titre' => 'Administrateurs', 'singulier' => 'administrateur', 'table' => 'admins',
                'colonnes' => [
                    'name' => ['label' => 'Nom', 'principal' => true],
                    'email' => ['label' => 'E-mail', 'type' => 'email'],
                    'created_at' => ['label' => 'Créé le', 'type' => 'date'],
                ],
                'champs' => [
                    'name' => ['label' => 'Nom', 'regles' => 'required|string|max:255'],
                    'email' => ['label' => 'E-mail', 'type' => 'email', 'regles' => 'required|email|max:255|unique:admins,email'],
                    'password' => ['label' => 'Mot de passe', 'type' => 'motdepasse', 'regles' => 'required|string|min:8', 'aide' => 'Laisser vide pour ne pas le changer.'],
                ],
                'recherche' => ['name', 'email'], 'tri' => ['name', 'asc'],
                'role' => 'superadmin',
                'masquer_dans_detail' => ['password', 'remember_token'],
            ],
            [
                'cle' => 'super-admins', 'rubrique' => 'parametres',
                'titre' => 'Super-administrateurs', 'singulier' => 'super-administrateur', 'table' => 'super_admins',
                'colonnes' => [
                    'name' => ['label' => 'Nom', 'principal' => true],
                    'email' => ['label' => 'E-mail', 'type' => 'email'],
                    'created_at' => ['label' => 'Créé le', 'type' => 'date'],
                ],
                'champs' => [
                    'name' => ['label' => 'Nom', 'regles' => 'required|string|max:255'],
                    'email' => ['label' => 'E-mail', 'type' => 'email', 'regles' => 'required|email|max:255|unique:super_admins,email'],
                    'password' => ['label' => 'Mot de passe', 'type' => 'motdepasse', 'regles' => 'required|string|min:8', 'aide' => 'Laisser vide pour ne pas le changer.'],
                ],
                'recherche' => ['name', 'email'], 'tri' => ['name', 'asc'],
                'role' => 'superadmin',
                'masquer_dans_detail' => ['password', 'remember_token'],
            ],
            [
                'cle' => 'commerciaux', 'rubrique' => 'parametres',
                'titre' => 'Commerciaux', 'singulier' => 'commercial', 'table' => 'comm',
                'colonnes' => [
                    'name' => ['label' => 'Nom', 'principal' => true],
                    'email' => ['label' => 'E-mail', 'type' => 'email'],
                    'created_at' => ['label' => 'Créé le', 'type' => 'date'],
                ],
                'champs' => [
                    'name' => ['label' => 'Nom', 'regles' => 'required|string|max:255'],
                    'email' => ['label' => 'E-mail', 'type' => 'email', 'regles' => 'required|email|max:255|unique:comm,email'],
                    'password' => ['label' => 'Mot de passe', 'type' => 'motdepasse', 'regles' => 'required|string|min:8', 'aide' => 'Laisser vide pour ne pas le changer.'],
                ],
                'recherche' => ['name', 'email'], 'tri' => ['name', 'asc'],
                'role' => 'superadmin',
                'masquer_dans_detail' => ['password'],
            ],
        ];
    }
}
