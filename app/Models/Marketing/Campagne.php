<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Campagne d'e-mails (table mkt_campaigns).
 */
class Campagne extends Model
{
    public const STATUTS = [
        'brouillon' => 'Brouillon',
        'programmee' => 'Programmée',
        'en_cours' => 'En cours',
        'en_pause' => 'En pause',
        'terminee' => 'Terminée',
    ];

    public const COULEURS_STATUTS = [
        'brouillon' => 'gris',
        'programmee' => 'violet',
        'en_cours' => 'bleu',
        'en_pause' => 'jaune',
        'terminee' => 'vert',
    ];

    /** Étapes du formulaire de création. */
    public const ETAPES = [
        1 => ['libelle' => 'Paramètres', 'route' => 'marketing.campagnes.parametres'],
        2 => ['libelle' => 'Contenu', 'route' => 'marketing.campagnes.contenu'],
        3 => ['libelle' => 'Ciblage', 'route' => 'marketing.campagnes.ciblage'],
        4 => ['libelle' => 'Aperçu', 'route' => 'marketing.campagnes.apercu'],
        5 => ['libelle' => 'Envoi', 'route' => 'marketing.campagnes.envoi'],
    ];

    protected $table = 'mkt_campaigns';

    protected $fillable = ['user_id', 'nom', 'objet', 'preheader', 'contenu_html', 'contenu_texte', 'ciblage'];

    protected $casts = [
        'ciblage' => 'array',
        'programmee_le' => 'datetime',
        'envoyee_le' => 'datetime',
        'terminee_le' => 'datetime',
    ];

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function envois(): HasMany
    {
        return $this->hasMany(EmailSend::class, 'campaign_id');
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    public function couleurStatut(): string
    {
        return self::COULEURS_STATUTS[$this->statut] ?? 'gris';
    }

    /** Contenu modifiable : brouillon ou programmée (pas encore partie). */
    public function estModifiable(): bool
    {
        return in_array($this->statut, ['brouillon', 'programmee'], true);
    }

    public function estLancee(): bool
    {
        return in_array($this->statut, ['en_cours', 'en_pause', 'terminee'], true);
    }

    /** Étapes dont les informations sont remplies (pour l'indicateur d'étapes). */
    public function etapeCompletee(int $etape): bool
    {
        return match ($etape) {
            1 => filled($this->objet),
            2 => filled(trim(strip_tags((string) $this->contenu_html))),
            3 => ! empty($this->ciblage),
            default => false,
        };
    }

    public function cible(string $cle, mixed $defaut = []): mixed
    {
        return data_get($this->ciblage, $cle, $defaut);
    }
}
