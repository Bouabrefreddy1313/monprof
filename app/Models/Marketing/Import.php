<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Import de contacts (CSV / XLSX) et son avancement.
 */
class Import extends Model
{
    public const STATUTS = [
        'brouillon' => 'À configurer',
        'en_attente' => 'En attente',
        'en_cours' => 'En cours',
        'termine' => 'Terminé',
        'echec' => 'Échec',
    ];

    public const COULEURS_STATUTS = [
        'brouillon' => 'gris',
        'en_attente' => 'jaune',
        'en_cours' => 'bleu',
        'termine' => 'vert',
        'echec' => 'rouge',
    ];

    public const DOUBLONS = [
        'ignorer' => 'Ignorer les contacts existants',
        'mettre_a_jour' => 'Mettre à jour leurs informations (+ tags et listes)',
        'tags_seulement' => 'Seulement leur ajouter les tags et les listes',
    ];

    protected $table = 'mkt_imports';

    protected $fillable = ['user_id', 'fichier_original', 'chemin', 'statut', 'entetes', 'correspondance', 'options', 'total_lignes'];

    protected $casts = [
        'entetes' => 'array',
        'correspondance' => 'array',
        'options' => 'array',
        'rejets' => 'array',
        'consentement_at' => 'datetime',
        'demarre_at' => 'datetime',
        'termine_at' => 'datetime',
    ];

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    public function couleurStatut(): string
    {
        return self::COULEURS_STATUTS[$this->statut] ?? 'gris';
    }

    public function estFini(): bool
    {
        return in_array($this->statut, ['termine', 'echec'], true);
    }

    public function pourcentage(): int
    {
        if ($this->statut === 'termine') {
            return 100;
        }

        return $this->total_lignes > 0 ? (int) min(99, floor($this->lignes_traitees / $this->total_lignes * 100)) : 0;
    }

    public function option(string $cle, mixed $defaut = null): mixed
    {
        return data_get($this->options, $cle, $defaut);
    }
}
