<?php

namespace App\Services\Marketing;

use App\Models\Marketing\Contact;
use DOMDocument;
use DOMElement;
use DOMXPath;
use HTMLPurifier;
use HTMLPurifier_Config;
use Illuminate\Support\Facades\URL;

/**
 * Traitement du contenu des e-mails marketing :
 * nettoyage du HTML de l'éditeur, personnalisation, styles inline, suivi des clics, version texte.
 */
class ContenuEmail
{
    /** Variables insérables dans l'objet, le preheader et le contenu. */
    public const VARIABLES = [
        'prenom' => 'Prénom',
        'nom' => 'Nom',
        'entreprise' => 'Entreprise',
    ];

    /** Styles inline appliqués aux balises du contenu (clients mail sans CSS). */
    private const STYLES = [
        'p' => 'margin:0 0 16px; font-size:16px; line-height:1.6; color:#334155;',
        'h1' => 'margin:0 0 16px; font-size:26px; line-height:1.3; font-weight:bold; color:#0A1628;',
        'h2' => 'margin:24px 0 12px; font-size:21px; line-height:1.35; font-weight:bold; color:#0A1628;',
        'h3' => 'margin:20px 0 10px; font-size:18px; line-height:1.4; font-weight:bold; color:#0A1628;',
        'a' => 'color:#2563EB; text-decoration:underline;',
        'ul' => 'margin:0 0 16px; padding-left:24px;',
        'ol' => 'margin:0 0 16px; padding-left:24px;',
        'li' => 'margin:0 0 6px; font-size:16px; line-height:1.6; color:#334155;',
        'blockquote' => 'margin:0 0 16px; padding:12px 16px; border-left:4px solid #FF6B35; background:#FFF5F0; color:#334155;',
    ];

    /** Jeton à insérer pour une variable, ex. « {{prenom}} » (évite les accolades dans les vues Blade). */
    public static function jeton(string $variable): string
    {
        return '{{' . $variable . '}}';
    }

    /** Nettoie le HTML de l'éditeur : seules les balises de mise en forme sûres sont gardées. */
    public static function nettoyer(?string $html): string
    {
        $html = str_replace('&nbsp;', ' ', (string) $html);

        $config = HTMLPurifier_Config::createDefault();
        $config->set('Cache.DefinitionImpl', null);
        $config->set('HTML.Allowed', 'p[style],br,strong,b,em,i,u,s,a[href|title|target],h1[style],h2[style],h3[style],ul,ol,li,blockquote,span[style]');
        $config->set('CSS.AllowedProperties', 'color,background-color,text-align,font-weight,font-style,text-decoration');
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);

        $propre = trim((new HTMLPurifier($config))->purify($html));

        return preg_match('/^(<p>(<br\s*\/?>)?<\/p>\s*)*$/', $propre) ? '' : $propre;
    }

    /**
     * Remplace {{prenom}}, {{nom}}, {{entreprise}} (et {{prenom|valeur par défaut}}).
     * Sans valeur : « Bonjour {{prenom}}, » devient « Bonjour, ».
     */
    public static function personnaliser(?string $texte, ?Contact $contact, bool $html = false): string
    {
        $vide = "\u{E000}"; // marque l'emplacement d'une variable sans valeur (caractère Unicode privé)

        $resultat = preg_replace_callback(
            '/\{\{\s*(prenom|nom|entreprise|email)\s*(?:\|([^}]*))?\}\}/u',
            function (array $m) use ($contact, $html, $vide) {
                $valeur = trim((string) ($contact?->{$m[1]} ?? ''));
                if ($valeur === '') {
                    $valeur = trim(html_entity_decode($m[2] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                }
                if ($valeur === '') {
                    return $vide;
                }

                return $html ? e($valeur) : $valeur;
            },
            (string) $texte
        );

        // Variable vide : « Bonjour {{prenom}}, » -> « Bonjour, » (« Bonjour {{prenom}} ! » -> « Bonjour ! »).
        // Seuls les espaces autour de la variable sont touchés : la typographie du reste du texte est conservée.
        $resultat = preg_replace('/[ \x{00A0}]*' . $vide . '(?=[ \x{00A0}]*[,.!?;:])/u', '', $resultat);

        return preg_replace('/[ \x{00A0}]*' . $vide . '[ \x{00A0}]*/u', ' ', $resultat);
    }

    /**
     * Prépare le HTML final : styles inline + liens suivis (sauf désinscription, mailto, tel).
     */
    public static function preparer(string $html, ?int $envoiId = null): string
    {
        if (trim($html) === '') {
            return '';
        }

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><div id="mkt-racine">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        foreach (self::STYLES as $balise => $style) {
            foreach ($xpath->query('//' . $balise) as $element) {
                /** @var DOMElement $element */
                $element->setAttribute('style', $style . ' ' . $element->getAttribute('style'));
            }
        }

        if ($envoiId) {
            foreach ($xpath->query('//a[@href]') as $lien) {
                /** @var DOMElement $lien */
                $href = trim($lien->getAttribute('href'));
                if (preg_match('#^https?://#i', $href) && ! str_contains($href, '/desinscription/')) {
                    $lien->setAttribute('href', self::urlClic($envoiId, $href));
                }
            }
        }

        $racine = $dom->getElementById('mkt-racine');
        $resultat = '';
        foreach ($racine->childNodes as $noeud) {
            $resultat .= $dom->saveHTML($noeud);
        }

        return $resultat;
    }

    /** Version texte brut du contenu (liens écrits en clair). */
    public static function texte(?string $html): string
    {
        $texte = (string) $html;
        $texte = preg_replace_callback('#<a\s[^>]*href="([^"]*)"[^>]*>(.*?)</a>#is', function ($m) {
            $libelle = trim(strip_tags($m[2]));
            $url = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');

            return $libelle === '' || $libelle === $url ? $url : "{$libelle} ({$url})";
        }, $texte);
        $texte = preg_replace('#<li[^>]*>#i', '- ', $texte);
        $texte = preg_replace('#<br\s*/?>#i', "\n", $texte);
        $texte = preg_replace('#</li>#i', "\n", $texte);
        $texte = preg_replace('#</(p|h1|h2|h3|blockquote|ul|ol)>#i', "\n\n", $texte);
        $texte = html_entity_decode(strip_tags($texte), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texte = preg_replace("/[ \t]+\n/", "\n", $texte);
        $texte = preg_replace("/\n{3,}/", "\n\n", $texte);

        return trim($texte);
    }

    /*
     * URL de suivi signées sur le chemin seulement (vérifiées par hasValidRelativeSignature) :
     * elles restent valides que le site soit appelé avec ou sans www, en http ou https.
     */
    public static function urlOuverture(int $envoiId): string
    {
        return self::absolue(URL::signedRoute('marketing.public.ouverture', ['envoi' => $envoiId], absolute: false));
    }

    public static function urlClic(int $envoiId, string $url): string
    {
        return self::absolue(URL::signedRoute('marketing.public.clic', ['envoi' => $envoiId, 'u' => $url], absolute: false));
    }

    private static function absolue(string $chemin): string
    {
        return rtrim((string) config('app.url'), '/') . $chemin;
    }
}
