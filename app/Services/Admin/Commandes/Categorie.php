<?php

namespace App\Services\Admin\Commandes;

/**
 * Catégories de l'onglet Particuliers (filtre « Catégorie »).
 *
 * Les inscriptions et les demandes de prestation n'ont pas de colonne « catégorie » :
 * on la déduit du libellé de l'activité (inscriptions.activite, contacts.part).
 */
final class Categorie
{
    public const SOUTIEN = 'soutien';
    public const BILINGUES = 'bilingues';
    public const ACTIVITES = 'activites';
    public const FORMATIONS = 'formations';
    public const VIDEOS = 'videos';
    public const BONS = 'bons';

    public const PARTICULIERS = [
        self::SOUTIEN => 'Soutien scolaire',
        self::BILINGUES => 'Les Petits Bilingues',
        self::ACTIVITES => 'Activités et ateliers',
        self::FORMATIONS => 'Formations',
        self::VIDEOS => 'Vidéos DCG / DSCG',
        self::BONS => 'Bons cadeaux',
    ];

    public static function libelle(?string $categorie): ?string
    {
        return $categorie ? (self::PARTICULIERS[$categorie] ?? $categorie) : null;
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
        if (preg_match('/sport|boxing|robotique|musique|animation|cabine|danse|fit_|champion|codage|pionnier|ia_|adulte|prestation|chant|lecteur|livre/u', $a)) {
            return self::ACTIVITES;
        }
        if (preg_match('/programme|soutien|brevet|bac|m[ée]thodo|coaching|accompagnement|dys|orientation|bouge|primaire|coll[eè]ge|lyc[ée]e|oraux|seconde|premi[eè]re|terminale|devoirs|professeur/u', $a)) {
            return self::SOUTIEN;
        }

        return self::ACTIVITES;
    }
}
