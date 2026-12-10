<?php

namespace App\Services\Marketing;

use App\Http\Requests\Marketing\EtapeTunnelRequest;
use App\Models\Marketing\EtapeTunnel;

/**
 * Construit le contenu JSON d'une page de tunnel à partir du formulaire du dashboard :
 * textes nettoyés, images optimisées, lignes vides des répéteurs retirées.
 */
class ContenuTunnel
{
    public static function construire(EtapeTunnelRequest $request, EtapeTunnel $etape, string $modele): array
    {
        $saisie = $request->input('contenu', []);
        $contenu = [];

        foreach (ModelesTunnel::champsAPlat($etape->type, $modele) as $cle => $champ) {
            $valeur = $saisie[$cle] ?? null;

            $contenu[$cle] = match ($champ['type']) {
                'riche' => ContenuEmail::nettoyer($valeur),
                'image' => self::image($request, "fichiers.$cle", $request->boolean("supprimer.$cle") ? null : $valeur, $etape),
                'liste' => array_values(array_filter(array_map(fn ($l) => trim((string) $l), (array) $valeur), fn ($l) => $l !== '')),
                'repeteur' => self::repeteur($request, $cle, $champ['champs'], (array) $valeur, $etape),
                default => trim((string) $valeur),
            };
        }

        $contenu['couleur_bouton'] = $saisie['couleur_bouton'] ?? '#FF6B35';
        $contenu['image_partage'] = self::image($request, 'fichiers.image_partage', $request->boolean('supprimer.image_partage') ? null : ($saisie['image_partage'] ?? null), $etape, 'jpg', 1200);

        if ($etape->type === 'capture') {
            $champs = $saisie['reglages']['champs'] ?? [];
            $contenu['reglages'] = [
                'champs' => [
                    'prenom' => $champs['prenom'] ?? 'masque',
                    'nom' => $champs['nom'] ?? 'masque',
                    'telephone' => $champs['telephone'] ?? 'masque',
                    'entreprise' => $champs['entreprise'] ?? 'masque',
                ],
                'consentement_texte' => trim((string) ($saisie['reglages']['consentement_texte'] ?? '')),
                'tags' => array_map('intval', $request->validated('tags', [])),
                'sequence_id' => $request->validated('sequence_id') ? (int) $request->validated('sequence_id') : null,
            ];
        }

        if ($etape->type === 'vente') {
            $reglages = $saisie['reglages'] ?? [];
            $contenu['reglages'] = [
                'action' => $reglages['action'] ?? 'suivante',
                'action_url' => trim((string) ($reglages['action_url'] ?? '')),
                'whatsapp_numero' => preg_replace('/\D/', '', (string) ($reglages['whatsapp_numero'] ?? '')),
                'whatsapp_message' => trim((string) ($reglages['whatsapp_message'] ?? '')),
            ];
        }

        return $contenu;
    }

    private static function repeteur(EtapeTunnelRequest $request, string $cle, array $sousChamps, array $lignes, EtapeTunnel $etape): array
    {
        $resultat = [];
        // Index d'origine conservés : ils relient chaque ligne à son image envoyée (fichiers_rep.{cle}.{i}).
        foreach ($lignes as $i => $ligne) {
            if (! is_array($ligne)) {
                continue;
            }
            $element = [];
            foreach ($sousChamps as $sous => $def) {
                $element[$sous] = $def['type'] === 'image'
                    ? self::image($request, "fichiers_rep.$cle.$i.$sous", ($ligne["supprimer_$sous"] ?? false) ? null : ($ligne[$sous] ?? null), $etape)
                    : trim((string) ($ligne[$sous] ?? ''));
            }
            // Ligne entièrement vide : ignorée
            if (collect($element)->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty()) {
                $resultat[] = $element;
            }
        }

        return $resultat;
    }

    /** Nouvelle image envoyée (optimisée), sinon l'image actuelle. */
    private static function image(EtapeTunnelRequest $request, string $champ, ?string $actuelle, EtapeTunnel $etape, string $format = 'webp', int $largeur = 1600): ?string
    {
        $fichier = $request->file($champ);
        if ($fichier && $fichier->isValid()) {
            return ImagesTunnel::enregistrer($fichier, $etape->funnel_id, $format, $largeur);
        }

        // Seuls les chemins de nos propres images sont acceptés.
        return $actuelle && str_starts_with($actuelle, 'mkt-tunnels/') ? $actuelle : null;
    }
}
