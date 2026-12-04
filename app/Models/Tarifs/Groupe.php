<?php

namespace App\Models\Tarifs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Groupe d'âge (Petits Bilingues). */
class Groupe extends Model
{
    protected $table = 'tarif_groupes';

    protected $fillable = ['page', 'ancre', 'nom', 'tranche_age', 'sous_titre', 'emoji', 'icone', 'ordre', 'actif'];

    protected $casts = ['actif' => 'boolean', 'ordre' => 'integer'];

    public function offres(): HasMany
    {
        return $this->hasMany(Offre::class, 'groupe_id')->orderBy('ordre')->orderBy('id');
    }

    /** « Groupe 1 — 4 à 6 ans — Little English Explorers » (transmis au formulaire d'inscription). */
    public function description(): string
    {
        return collect([$this->nom, $this->tranche_age, $this->sous_titre])->filter()->implode(' — ');
    }
}
