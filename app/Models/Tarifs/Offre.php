<?php

namespace App\Models\Tarifs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Une carte de tarif affichée sur une page publique :
 *  - carte   : programme de soutien scolaire (primaire, collège, lycée, DYS, méthodologie)
 *  - atelier : atelier Petits Bilingues (formules au mois)
 *  - stage   : stage de vacances Petits Bilingues (prix unique)
 */
class Offre extends Model
{
    protected $table = 'tarif_offres';

    public const TYPES = ['carte' => 'Carte programme', 'atelier' => 'Atelier (formules)', 'stage' => 'Stage (prix unique)'];

    protected $fillable = [
        'page', 'groupe_id', 'type', 'titre', 'libelle_inscription', 'badge', 'image', 'image_alt', 'icone', 'couleur',
        'prix_reference', 'unite', 'duree', 'libelle_choix', 'caracteristiques', 'meta', 'populaire', 'ordre', 'actif',
    ];

    protected $casts = [
        'caracteristiques' => 'array',
        'meta' => 'array',
        'populaire' => 'boolean',
        'actif' => 'boolean',
        'prix_reference' => 'integer',
        'ordre' => 'integer',
    ];

    public function groupe(): BelongsTo
    {
        return $this->belongsTo(Groupe::class, 'groupe_id');
    }

    public function formules(): HasMany
    {
        return $this->hasMany(Formule::class, 'offre_id')->orderBy('ordre')->orderBy('id');
    }

    /** Prix affiché en tête de carte : saisi, sinon le prix d'une unité de la formule la moins chère. */
    public function prixAffiche(): ?int
    {
        if ($this->prix_reference) {
            return $this->prix_reference;
        }
        $formule = $this->formules->where('actif', true)->sortBy('prix')->first();

        return $formule ? (int) round($formule->prix / max(1, (int) $formule->quantite)) : null;
    }

    /** Formule sélectionnée par défaut dans la liste déroulante. */
    public function formuleParDefaut(): ?Formule
    {
        $actives = $this->formules->where('actif', true);

        return $actives->firstWhere('par_defaut', true) ?? $actives->first();
    }
}
