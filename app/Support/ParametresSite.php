<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Paramètres › Informations du site (table parametres_site).
 *
 * Les pages publiques ont leurs coordonnées écrites en dur (plus de 150 pages). Plutôt que de modifier
 * chaque page, le middleware AppliquerParametresSite remplace, dans le HTML envoyé, les valeurs d'origine
 * (DEFAUTS) par celles saisies dans le dashboard. Sans modification, rien n'est remplacé.
 */
final class ParametresSite
{
    /** cle => [libellé, valeur d'origine écrite dans les pages, aide] */
    public const CHAMPS = [
        'telephone' => ['Téléphone (site particuliers)', '+225 01 53 75 15 44', 'Format affiché, ex. +225 01 53 75 15 44. Sert aussi aux liens « Appeler » et WhatsApp.'],
        'telephone_entreprises' => ['Téléphone (site entreprises)', '+225 07 10 00 05 88', 'Numéro affiché sur le site entreprises.'],
        'email' => ['E-mail de contact', 'info@monprofchezmoi-ci.com', ''],
        'email_entreprises' => ['E-mail formations entreprises', 'formationpro@monprofchezmoi-ci.com', ''],
        'adresse' => ['Adresse', 'Riviera 4 Synacassi 1, Abidjan', 'Ex. Riviera 4 Synacassi 1, Abidjan'],
        'facebook' => ['Lien Facebook', 'https://lc.cx/bI7TWa', ''],
        'linkedin' => ['Lien LinkedIn', 'https://lc.cx/bRCp37', ''],
        'instagram' => ['Lien Instagram', 'https://lc.cx/apXwPN', ''],
        'youtube' => ['Lien YouTube', 'https://youtube.com/@Monprofchezmoi', ''],
        'logo' => ['Logo', '/asset/img/logo.png', 'Image carrée (PNG), affichée dans l’en-tête et le pied de page.'],
    ];

    /** Valeurs enregistrées (cle => valeur), vides exclues. */
    public static function tous(): array
    {
        try {
            return Cache::rememberForever('parametres_site', fn () => Schema::hasTable('parametres_site')
                ? DB::table('parametres_site')->whereNotNull('valeur')->where('valeur', '!=', '')->pluck('valeur', 'cle')->all()
                : []);
        } catch (\Throwable $e) {
            report($e);

            return [];
        }
    }

    public static function get(string $cle): string
    {
        return self::tous()[$cle] ?? self::CHAMPS[$cle][1];
    }

    public static function enregistrer(array $valeurs): void
    {
        foreach ($valeurs as $cle => $valeur) {
            DB::table('parametres_site')->updateOrInsert(['cle' => $cle], ['valeur' => $valeur, 'updated_at' => now(), 'created_at' => now()]);
        }
        Cache::forget('parametres_site');
    }

    /** Remplacements à appliquer au HTML (texte d'origine => nouvelle valeur), seulement pour les valeurs modifiées. */
    public static function remplacements(): array
    {
        $r = [];
        foreach (self::tous() as $cle => $valeur) {
            $origine = self::CHAMPS[$cle][1] ?? null;
            if ($origine === null || $valeur === $origine) {
                continue;
            }
            $r[$origine] = $valeur;
            if (in_array($cle, ['telephone', 'telephone_entreprises'], true)) {
                $avant = preg_replace('/\D/', '', $origine);
                $apres = preg_replace('/\D/', '', $valeur);
                $r['tel:+' . $avant] = 'tel:+' . $apres;
                $r['wa.me/' . $avant] = 'wa.me/' . $apres;
                $r[$origine . ' '] = $valeur . ' ';
            }
            if ($cle === 'telephone_entreprises') {
                $r['tel:+225071000588'] = 'tel:+' . preg_replace('/\D/', '', $valeur); // variante mal saisie présente dans une page
            }
        }

        return $r;
    }
}
