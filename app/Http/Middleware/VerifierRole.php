<?php

namespace App\Http\Middleware;

use App\Services\Admin\Equipe;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restreint une route du dashboard à certains rôles (config/roles.php).
 *
 *   ->middleware('role:admin')              : administrateurs seulement
 *   ->middleware('role:admin,commercial')   : administrateurs et commerciaux
 *
 * À placer après « admin.acces » (connexion obligatoire). Refus : page 403 propre.
 */
class VerifierRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $equipe = $request->attributes->get('equipe') ?? Equipe::connecte();

        if (! $equipe) {
            return $request->expectsJson() ? abort(401) : redirect()->guest(route('admin.login'));
        }

        if (! $equipe->aRole(...$roles)) {
            return self::refus($request);
        }

        return $next($request);
    }

    /** Page 403 du dashboard (ou JSON pour les appels AJAX). */
    public static function refus(Request $request, string $message = "Vous n'avez pas accès à cette page."): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return response()->view('admin.erreurs.403', ['message' => $message], 403);
    }
}
