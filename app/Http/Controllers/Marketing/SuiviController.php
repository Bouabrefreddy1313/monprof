<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Marketing\EmailSend;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Suivi public des e-mails (sans authentification, URL signées).
 */
class SuiviController extends Controller
{
    /** GIF transparent 1x1. */
    private const PIXEL = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    /** /t/o/{envoi} : pixel d'ouverture. Toujours une image, même si la signature est invalide. */
    public function ouverture(Request $request, int $envoi): Response
    {
        if ($request->hasValidRelativeSignature()) {
            EmailSend::find($envoi)?->enregistrerOuverture();
        }

        return response(base64_decode(self::PIXEL))
            ->header('Content-Type', 'image/gif')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /** /t/c/{envoi}?u=URL : enregistre le clic puis redirige. Signature obligatoire (pas de redirection ouverte). */
    public function clic(Request $request, int $envoi): RedirectResponse
    {
        $url = (string) $request->query('u');

        abort_unless($request->hasValidRelativeSignature() &&preg_match('#^https?://#i', $url), 403, 'Lien invalide ou expiré.');

        EmailSend::find($envoi)?->enregistrerClic($url);

        return redirect()->away($url);
    }
}
