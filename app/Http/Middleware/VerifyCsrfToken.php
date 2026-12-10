<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        'particuliers/api/diagnostic/*',
        // Marketing : désinscription en un clic depuis Gmail / Outlook (protégée par le jeton du contact)
        'desinscription/*',
    ];
}
