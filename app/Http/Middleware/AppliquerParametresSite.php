<?php

namespace App\Http\Middleware;

use App\Support\ParametresSite;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Applique Paramètres › Informations du site aux pages publiques (voir App\Support\ParametresSite). */
class AppliquerParametresSite
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is('admin', 'admin/*') || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            || $response instanceof \Symfony\Component\HttpFoundation\StreamedResponse || $response instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse) {
            return $response;
        }

        $remplacements = ParametresSite::remplacements();
        if ($remplacements && is_string($contenu = $response->getContent())) {
            $response->setContent(strtr($contenu, $remplacements));
        }

        return $response;
    }
}
