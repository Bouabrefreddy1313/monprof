<?php

namespace App\Http\Middleware;

use App\Services\Admin\Equipe;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protège le dashboard /admin.
 *
 *   ->middleware('admin.acces')              : toute l'équipe (admins, super-admins, commerciaux)
 *   ->middleware('admin.acces:admin')        : admins et super-admins seulement
 *   ->middleware('admin.acces:superadmin')   : super-admins seulement
 */
class AccesAdmin
{
    public function handle(Request $request, Closure $next, string $niveau = 'equipe'): Response
    {
        $equipe = Equipe::connecte();

        if (! $equipe) {
            if ($request->expectsJson()) {
                abort(401);
            }

            return redirect()->guest(route('admin.login'));
        }

        $autorise = match ($niveau) {
            'superadmin' => $equipe->estSuperAdmin(),
            'admin' => $equipe->estAdmin(),
            default => true,
        };

        if (! $autorise) {
            if ($request->isMethod('GET')) {
                return redirect()->route('admin.commandes.index')
                    ->with('erreur', "Cette page est réservée aux administrateurs.");
            }
            abort(403, 'Action réservée aux administrateurs.');
        }

        $request->attributes->set('equipe', $equipe);
        View::share('equipe', $equipe);

        return $next($request);
    }
}
