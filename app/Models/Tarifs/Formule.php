<?php

namespace App\Models\Tarifs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Formule d'une offre (1 séance, 4 séances, 6 mois...) et son prix total en FCFA. */
class Formule extends Model
{
    protected $table = 'tarif_formules';

    protected $fillable = [
        'offre_id', 'libelle', 'sous_titre', 'detail', 'libelle_inscription', 'prix', 'quantite', 'prix_affiche',
        'unite_affichee', 'badge', 'badge_icone', 'note', 'mise_en_avant', 'par_defaut', 'ordre', 'actif',
    ];

    protected $casts = [
        'prix' => 'integer',
        'quantite' => 'integer',
        'prix_affiche' => 'integer',
        'mise_en_avant' => 'boolean',
        'par_defaut' => 'boolean',
        'actif' => 'boolean',
        'ordre' => 'integer',
    ];

    public function offre(): BelongsTo
    {
        return $this->belongsTo(Offre::class, 'offre_id');
    }

    /** Libellé envoyé au formulaire d'inscription (sert à classer l'inscription dans le dashboard). */
    public function libelleInscription(): string
    {
        return $this->libelle_inscription ?: ($this->offre->libelle_inscription ?: $this->offre->titre);
    }

    /** Détail envoyé au formulaire d'inscription (« 4 séances », « 6 mois »...). */
    public function detailInscription(): string
    {
        return $this->detail ?: $this->libelle;
    }
}
