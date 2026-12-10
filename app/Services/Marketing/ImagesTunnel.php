<?php

namespace App\Services\Marketing;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Images des pages de tunnel : redimensionnées et compressées à l'envoi (pages légères).
 * Stockées sur le disque « public » (storage/app/public/mkt-tunnels, URL /storage/…).
 */
class ImagesTunnel
{
    /**
     * @param  string  $format  « webp » pour les pages, « jpg » pour l'image de partage (Facebook / WhatsApp)
     * @return string chemin sur le disque public
     */
    public static function enregistrer(UploadedFile $fichier, int $tunnelId, string $format = 'webp', int $largeurMax = 1600): string
    {
        $source = self::charger($fichier);
        [$largeur, $hauteur] = [imagesx($source), imagesy($source)];

        if ($largeur > $largeurMax) {
            $nouvelleHauteur = (int) round($hauteur * $largeurMax / $largeur);
            $redimensionnee = imagecreatetruecolor($largeurMax, $nouvelleHauteur);
            imagealphablending($redimensionnee, false);
            imagesavealpha($redimensionnee, true);
            imagecopyresampled($redimensionnee, $source, 0, 0, 0, 0, $largeurMax, $nouvelleHauteur, $largeur, $hauteur);
            imagedestroy($source);
            $source = $redimensionnee;
        }

        $chemin = 'mkt-tunnels/' . $tunnelId . '/' . Str::random(24) . '.' . $format;
        ob_start();
        if ($format === 'jpg') {
            // Fond blanc pour les images transparentes (le JPEG ne gère pas la transparence)
            $fond = imagecreatetruecolor(imagesx($source), imagesy($source));
            imagefill($fond, 0, 0, imagecolorallocate($fond, 255, 255, 255));
            imagecopy($fond, $source, 0, 0, 0, 0, imagesx($source), imagesy($source));
            imageinterlace($fond, true);
            imagejpeg($fond, null, 82);
            imagedestroy($fond);
        } else {
            imagesavealpha($source, true);
            imagewebp($source, null, 80);
        }
        $donnees = ob_get_clean();
        imagedestroy($source);

        Storage::disk('public')->put($chemin, $donnees);

        return $chemin;
    }

    public static function url(?string $chemin): ?string
    {
        return $chemin ? Storage::disk('public')->url($chemin) : null;
    }

    /** URL absolue (balises Open Graph). */
    public static function urlAbsolue(?string $chemin): ?string
    {
        if (! $chemin) {
            return null;
        }

        return rtrim((string) config('app.url'), '/') . '/storage/' . ltrim($chemin, '/');
    }

    private static function charger(UploadedFile $fichier)
    {
        $chemin = $fichier->getRealPath();
        $image = match ($fichier->getMimeType()) {
            'image/jpeg' => @imagecreatefromjpeg($chemin),
            'image/png' => @imagecreatefrompng($chemin),
            'image/webp' => @imagecreatefromwebp($chemin),
            default => false,
        };

        if (! $image) {
            throw new RuntimeException('Image illisible.');
        }

        // Photos de téléphone : on applique l'orientation EXIF.
        if ($fichier->getMimeType() === 'image/jpeg' && function_exists('exif_read_data')) {
            $orientation = @exif_read_data($chemin)['Orientation'] ?? 1;
            $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
            if ($angle) {
                $tournee = imagerotate($image, $angle, 0);
                imagedestroy($image);
                $image = $tournee;
            }
        }

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        return $image;
    }
}
