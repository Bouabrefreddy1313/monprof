<?php

namespace App\Services\Marketing;

use App\Models\Marketing\Contact;
use App\Models\Marketing\EtapeTunnel;
use App\Models\Marketing\Tunnel;
use App\Models\Marketing\VisiteTunnel;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Pages publiques des tunnels (/p/{tunnel}/{etape}) : recherche, affichage, visites.
 */
class PageTunnel
{
    /** Robots et aperçus de liens (Facebook, WhatsApp…) : pas comptés comme visites. */
    private const ROBOTS = '/bot|crawl|spider|slurp|facebookexternalhit|facebot|whatsapp|telegram|preview|curl|wget|python|headless|lighthouse/i';

    private const UTM = ['utm_source', 'utm_medium', 'utm_campaign'];

    /**
     * Étape d'un tunnel publié (ou de n'importe quel tunnel en aperçu). Sans slug d'étape : la première.
     */
    public static function trouver(string $slugTunnel, ?string $slugEtape, bool $apercu = false): EtapeTunnel
    {
        $tunnel = Tunnel::with('etapes')->where('slug', $slugTunnel)->firstOrFail();
        abort_unless($apercu || $tunnel->estPublie(), 404);

        $etapes = $tunnel->etapes->whereIn('type', EtapeTunnel::TYPES_ACTIFS);
        $etape = $slugEtape ? $etapes->firstWhere('slug', $slugEtape) : $etapes->first();
        abort_unless($etape, 404);

        return $etape->setRelation('tunnel', $tunnel);
    }

    public static function vue(EtapeTunnel $etape, bool $apercu): View
    {
        $tunnel = $etape->tunnel;
        $suivante = $etape->suivante();

        // Prénom saisi dans le formulaire de capture : « Merci {{prenom}} ! »
        $visiteur = new Contact(['prenom' => session('mkt_tunnel_prenom')]);
        $texte = fn (?string $valeur) => ContenuEmail::personnaliser($valeur, $visiteur);
        $riche = fn (?string $valeur) => ContenuEmail::personnaliser($valeur, $visiteur, html: true);

        return view('marketing.tunnels.public.' . $etape->type . '-' . $etape->modele, [
            'tunnel' => $tunnel,
            'etape' => $etape,
            'apercu' => $apercu,
            'texte' => $texte,
            'riche' => $riche,
            'urlSuivante' => $suivante ? self::url($tunnel, $suivante, $apercu) : null,
            'urlAction' => $etape->type === 'vente' ? self::urlAction($etape, $suivante, $apercu) : null,
            'video' => ModelesTunnel::idYoutube($etape->c('video')),
            'meta' => [
                'titre' => $etape->meta_titre ?: strip_tags($texte($etape->c('titre')) ?: $tunnel->nom),
                'description' => $etape->meta_description ?: Str::limit(trim(strip_tags((string) $etape->c('sous_titre', ''))), 160),
                'image' => ImagesTunnel::urlAbsolue($etape->c('image_partage') ?: $etape->c('image')),
                'url' => $etape->urlPublique(),
            ],
        ]);
    }

    /** Une visite par session et par étape, avec les UTM de l'arrivée. */
    public static function enregistrerVisite(EtapeTunnel $etape, Request $request): void
    {
        // Les UTM de la première page sont gardés pour les pages suivantes du tunnel.
        foreach (self::UTM as $utm) {
            if ($request->filled($utm)) {
                session(["mkt_$utm" => Str::limit((string) $request->query($utm), 150, '')]);
            }
        }

        $agent = (string) $request->userAgent();
        if ($agent === '' || preg_match(self::ROBOTS, $agent)) {
            return;
        }

        VisiteTunnel::insertOrIgnore([
            'funnel_step_id' => $etape->id,
            'session_id' => $request->session()->getId(),
            'ip_hash' => self::hashIp($request->ip()),
            'user_agent' => Str::limit($agent, 250, ''),
            'utm_source' => session('mkt_utm_source'),
            'utm_medium' => session('mkt_utm_medium'),
            'utm_campaign' => session('mkt_utm_campaign'),
            'created_at' => now(),
        ]);
    }

    public static function utm(): array
    {
        return array_filter(['utm_source' => session('mkt_utm_source'), 'utm_medium' => session('mkt_utm_medium'), 'utm_campaign' => session('mkt_utm_campaign')]);
    }

    /** IP non stockée en clair (hash salé avec la clé de l'application). */
    public static function hashIp(?string $ip): ?string
    {
        return $ip ? hash('sha256', $ip . '|' . config('app.key')) : null;
    }

    public static function url(Tunnel $tunnel, EtapeTunnel $etape, bool $apercu = false): string
    {
        return $apercu
            ? route('marketing.tunnels.etapes.apercu', [$tunnel, $etape])
            : route('marketing.public.tunnel', [$tunnel->slug, $etape->slug]);
    }

    /** Destination du bouton d'une page de vente (WhatsApp, lien externe ou étape suivante). */
    public static function destinationAction(EtapeTunnel $etape, ?EtapeTunnel $suivante, bool $apercu = false): string
    {
        return match ($etape->c('reglages.action', 'suivante')) {
            'url' => $etape->c('reglages.action_url') ?: '#',
            'whatsapp' => 'https://wa.me/' . $etape->c('reglages.whatsapp_numero') . '?text=' . rawurlencode((string) $etape->c('reglages.whatsapp_message', '')),
            default => $suivante ? self::url($etape->tunnel, $suivante, $apercu) : '#',
        };
    }

    /** Lien du bouton : passe par /action (clic compté) sauf en aperçu. */
    private static function urlAction(EtapeTunnel $etape, ?EtapeTunnel $suivante, bool $apercu): string
    {
        return $apercu
            ? self::destinationAction($etape, $suivante, true)
            : route('marketing.public.tunnel.action', [$etape->tunnel->slug, $etape->slug]);
    }
}
