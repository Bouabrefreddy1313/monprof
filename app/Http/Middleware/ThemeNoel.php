<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Thème de Noël du site public (config/noel.php).
 *
 * Le site public n'a pas de layout commun (plus de 130 pages ont leur propre <body>) :
 * plutôt que de modifier chaque page, ce middleware ajoute la classe « theme-noel »
 * sur <body> et insère partials.noel.theme une seule fois juste avant </body>.
 * Aucune page n'est modifiée ; NOEL_THEME=false retire tout.
 */
class ThemeNoel
{
    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        $response = $next($request);

        if (! self::actif() || ! $this->concerne($request, $response)) {
            return $response;
        }

        $html = $response->getContent();
        $fin = strripos($html, '</body>');
        if ($fin === false || str_contains($html, 'id="noel-config"')) {
            return $response;
        }

        $html = substr_replace($html, view('partials.noel.theme')->render(), $fin, 0);

        // Classe « theme-noel » sur la première balise <body>
        $html = preg_replace_callback('/<body\b([^>]*)>/i', function (array $m) {
            if (preg_match('/\bclass\s*=\s*(["\'])(.*?)\1/i', $m[1])) {
                return '<body' . preg_replace('/\bclass\s*=\s*(["\'])(.*?)\1/i', 'class=$1$2 theme-noel$1', $m[1], 1) . '>';
            }

            return '<body class="theme-noel"' . $m[1] . '>';
        }, $html, 1);

        $response->setContent($html);

        return $response;
    }

    /** Thème activé et date du jour entre le début et la fin (inclus), heure d'Abidjan. */
    public static function actif(): bool
    {
        if (! filter_var(config('noel.actif'), FILTER_VALIDATE_BOOL)) {
            return false;
        }

        $maintenant = now('Africa/Abidjan');

        return $maintenant->gte(Carbon::parse(config('noel.debut'), 'Africa/Abidjan')->startOfDay())
            && $maintenant->lte(Carbon::parse(config('noel.fin'), 'Africa/Abidjan')->endOfDay());
    }

    /** Pages HTML publiques uniquement (pas l'admin, le marketing, les tunnels, l'AJAX, les fichiers…). */
    private function concerne(Request $request, SymfonyResponse $response): bool
    {
        return $request->isMethod('GET')
            && ! $request->ajax()
            && ! $request->expectsJson()
            && $response instanceof Response
            && $response->getStatusCode() === 200
            && str_contains((string) $response->headers->get('Content-Type', 'text/html'), 'text/html')
            && ! $request->is(...config('noel.exclusions', []));
    }
}
