<?php

namespace App\Services\Admin\Commandes;

/**
 * Catégories des commandes (sous-onglets de la page Commandes) et leurs colonnes spécifiques.
 *
 * Particuliers : les inscriptions et les demandes de prestation n'ont pas de colonne « catégorie » :
 * on la déduit du libellé de l'activité (inscriptions.activite, contacts.part).
 * Entreprises : une catégorie par type de commande (bons, devis convertis, formations sur-mesure).
 */
final class Categorie
{
    // Particuliers
    public const SOUTIEN = 'soutien';
    public const BILINGUES = 'bilingues';
    public const ACTIVITES = 'activites';
    public const FORMATIONS = 'formations';
    public const VIDEOS = 'videos';
    public const BONS = 'bons';

    // Entreprises
    public const BONS_ENTREPRISE = 'bons-entreprise';
    public const DEVIS = 'devis';
    public const SUR_MESURE = 'sur-mesure';

    public const PARTICULIERS = [
        self::SOUTIEN => 'Soutien scolaire',
        self::BILINGUES => 'Les Petits Bilingues',
        self::ACTIVITES => 'Activités et ateliers',
        self::FORMATIONS => 'Formations',
        self::VIDEOS => 'Vidéos DCG / DSCG',
        self::BONS => 'Bons cadeaux',
    ];

    public const ENTREPRISES = [
        self::BONS_ENTREPRISE => 'Bons de formation',
        self::DEVIS => 'Devis acceptés',
        self::SUR_MESURE => 'Formations sur-mesure',
    ];

    /** Icône de chaque sous-onglet (voir <x-admin::icone>). */
    public const ICONES = [
        self::SOUTIEN => 'livre', self::BILINGUES => 'bulle', self::ACTIVITES => 'grille', self::FORMATIONS => 'chapeau',
        self::VIDEOS => 'oeil', self::BONS => 'ticket', self::BONS_ENTREPRISE => 'ticket', self::DEVIS => 'document',
        self::SUR_MESURE => 'personnes',
    ];

    /**
     * Colonnes spécifiques affichées quand un sous-onglet est ouvert : clé de ligne['details'] => libellé.
     * Elles remplacent la ligne « précisions » sous le service.
     */
    public const COLONNES = [
        self::SOUTIEN => ['eleve' => 'Élève', 'niveau' => 'Niveau', 'programme' => 'Programme / matière', 'lieu' => 'Lieu', 'jours' => 'Jours et horaire'],
        self::BILINGUES => ['eleve' => 'Enfant', 'groupe' => 'Groupe', 'formule' => 'Formule', 'lieu' => 'Lieu', 'jours' => 'Jours et horaire'],
        self::ACTIVITES => ['eleve' => 'Participant', 'lieu' => 'Lieu / ville', 'jours' => 'Jours et horaire', 'note' => 'Commentaire'],
        self::FORMATIONS => ['formule' => 'Formule', 'session' => 'Session', 'places' => 'Places', 'paye' => 'Déjà payé'],
        self::VIDEOS => ['type_video' => 'Formation', 'methode' => 'Paiement', 'transaction' => 'Transaction'],
        self::BONS => ['code' => 'Code du bon', 'utilise' => 'Utilisé'],
        self::BONS_ENTREPRISE => ['code' => 'Code du bon'],
        self::DEVIS => ['ville' => 'Ville', 'participants' => 'Participants'],
        self::SUR_MESURE => ['participants' => 'Participants', 'periode' => 'Période'],
    ];

    /**
     * Onglets de la page Commandes et catégories (sous-onglets) de chacun.
     * Petits Bilingues est rangé avec le soutien scolaire, comme dans la sidebar.
     */
    public const SECTIONS = [
        'entreprises' => [self::BONS_ENTREPRISE, self::DEVIS, self::SUR_MESURE],
        'particuliers' => [self::ACTIVITES, self::FORMATIONS],
        'soutien' => [self::SOUTIEN, self::BILINGUES],
        'autres' => [self::VIDEOS, self::BONS],
    ];

    /** Onglet (section) d'une catégorie. */
    public static function section(?string $categorie): string
    {
        foreach (self::SECTIONS as $section => $categories) {
            if (in_array($categorie, $categories, true)) {
                return $section;
            }
        }

        return 'autres';
    }

    /** Catégories (sous-onglets) d'un onglet : cle => libellé. */
    public static function pour(string $section): array
    {
        $toutes = self::PARTICULIERS + self::ENTREPRISES;

        return collect(self::SECTIONS[$section] ?? [])->mapWithKeys(fn ($c) => [$c => $toutes[$c]])->all();
    }

    public static function libelle(?string $categorie): ?string
    {
        return $categorie ? (self::PARTICULIERS[$categorie] ?? self::ENTREPRISES[$categorie] ?? $categorie) : null;
    }

    /**
     * Déduit la catégorie d'une activité à partir de son libellé.
     * Ordre : Petits Bilingues, puis activités (sport, musique, robotique...), puis soutien scolaire.
     */
    public static function depuisActivite(?string $activite): string
    {
        $a = mb_strtolower((string) $activite);

        if (preg_match('/petits?[\s_-]*bilingues?/u', $a)) {
            return self::BILINGUES;
        }
        // Activités ajoutées depuis le dashboard : « Activité - Titre - Formule »
        if (str_starts_with($a, 'activité') || str_starts_with($a, 'activite')) {
            return self::ACTIVITES;
        }
        if (preg_match('/sport|boxing|robotique|musique|animation|cabine|danse|fit_|champion|codage|pionnier|ia_|adulte|prestation|chant|lecteur|livre/u', $a)) {
            return self::ACTIVITES;
        }
        if (preg_match('/programme|soutien|brevet|bac|m[ée]thodo|coaching|accompagnement|dys|orientation|bouge|primaire|coll[eè]ge|lyc[ée]e|oraux|seconde|premi[eè]re|terminale|devoirs|professeur/u', $a)) {
            return self::SOUTIEN;
        }

        return self::ACTIVITES;
    }

    /**
     * Même classement que depuisActivite(), en SQL (REGEXP sur inscriptions.activite),
     * pour filtrer les listes directement en base. Motifs sans accents (compatibles MySQL 5.7).
     */
    public static function sqlInscriptions(\Illuminate\Database\Query\Builder $q, string $categorie, string $colonne = 'activite'): void
    {
        $bilingue = 'petits?[ _-]*bilingue';
        $activite = '^activit|sport|boxing|robotique|musique|animation|cabine|danse|fit_|champion|codage|pionnier|ia_|adulte|prestation|chant|lecteur|livre';
        $soutien = 'programme|soutien|brevet|bac|thodo|coaching|accompagnement|dys|orientation|bouge|primaire|coll|lyc|oraux|seconde|premi|terminale|devoirs|professeur';

        match ($categorie) {
            self::BILINGUES => $q->whereRaw("LOWER(COALESCE($colonne, '')) REGEXP ?", [$bilingue]),
            self::SOUTIEN => $q->whereRaw("LOWER(COALESCE($colonne, '')) NOT REGEXP ?", [$bilingue])
                ->whereRaw("LOWER(COALESCE($colonne, '')) NOT REGEXP ?", [$activite])
                ->whereRaw("LOWER(COALESCE($colonne, '')) REGEXP ?", [$soutien]),
            default => $q->whereRaw("LOWER(COALESCE($colonne, '')) NOT REGEXP ?", [$bilingue])
                ->where(fn ($w) => $w->whereRaw("LOWER(COALESCE($colonne, '')) REGEXP ?", [$activite])
                    ->orWhereRaw("LOWER(COALESCE($colonne, '')) NOT REGEXP ?", [$soutien])),
        };
    }

    // ---------------------------------------------------------------- aides de lecture

    /** Niveau scolaire lu dans un libellé (« Programme Ivoirien - Collège » -> Collège). */
    public static function niveau(?string $texte): ?string
    {
        $niveaux = ['primaire' => 'Primaire', 'coll[eè]ge' => 'Collège', 'brevet' => 'Collège (Brevet)', 'lyc[ée]e' => 'Lycée',
            'seconde' => 'Seconde', 'premi[eè]re' => 'Première', 'terminale' => 'Terminale', 'bac' => 'Lycée (BAC)', 'sup[ée]rieur' => 'Supérieur'];
        foreach ($niveaux as $motif => $libelle) {
            if (preg_match('/\b' . $motif . '/iu', (string) $texte)) {
                return $libelle;
            }
        }

        return null;
    }

    /** Lieu d'une inscription (domicile / en_ligne / centre). */
    public static function lieu(?string $lieu): ?string
    {
        return match ($lieu) {
            'domicile' => 'À domicile',
            'en_ligne' => 'En ligne',
            'centre' => 'Au centre',
            null, '' => null,
            default => $lieu,
        };
    }

    /** « ["Mardi","Jeudi"] » + « 17h-19h » -> « Mardi, Jeudi · 17h-19h ». */
    public static function jours(?string $jours, ?string $horaire): ?string
    {
        $liste = json_decode((string) $jours, true);
        $liste = is_array($liste) ? implode(', ', $liste) : (string) $jours;

        return collect([trim($liste), trim((string) $horaire)])->filter()->implode(' · ') ?: null;
    }

    public static function lisible(?string $texte): ?string
    {
        return $texte === null || $texte === '' ? null : ucfirst(str_replace('_', ' ', $texte));
    }
}
