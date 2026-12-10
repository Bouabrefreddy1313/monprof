<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Séquence automatique d'e-mails (table mkt_sequences).
 */
class Sequence extends Model
{
    public const DECLENCHEURS = [
        'tag_ajoute' => 'Quand un tag est ajouté',
        'inscription_liste' => 'Quand le contact rejoint une liste',
        'formulaire_tunnel' => 'Inscription via un formulaire de tunnel',
        'manuel' => 'Inscription manuelle uniquement',
    ];

    protected $table = 'mkt_sequences';

    protected $fillable = ['nom', 'description', 'declencheur', 'declencheur_id'];

    protected $casts = [
        'actif' => 'boolean',
    ];

    public function etapes(): HasMany
    {
        return $this->hasMany(SequenceStep::class, 'sequence_id')->orderBy('ordre')->orderBy('id');
    }

    public function inscriptions(): HasMany
    {
        return $this->hasMany(SequenceSubscription::class, 'sequence_id');
    }

    public function tagDeclencheur(): ?Tag
    {
        return $this->declencheur === 'tag_ajoute' ? Tag::find($this->declencheur_id) : null;
    }

    public function listeDeclencheur(): ?Liste
    {
        return $this->declencheur === 'inscription_liste' ? Liste::find($this->declencheur_id) : null;
    }

    public function pageDeclencheur(): ?EtapeTunnel
    {
        return $this->declencheur === 'formulaire_tunnel' ? EtapeTunnel::with('tunnel')->find($this->declencheur_id) : null;
    }

    /** Description lisible du déclencheur, ex. « Quand le tag « Parents » est ajouté ». */
    public function libelleDeclencheur(): string
    {
        return match ($this->declencheur) {
            'tag_ajoute' => 'Quand le tag « ' . ($this->tagDeclencheur()?->nom ?? 'supprimé') . ' » est ajouté',
            'inscription_liste' => 'Quand le contact rejoint la liste « ' . ($this->listeDeclencheur()?->nom ?? 'supprimée') . ' »',
            'formulaire_tunnel' => 'Inscription via la page « ' . ($this->pageDeclencheur() ? $this->pageDeclencheur()->tunnel->nom . ' › ' . $this->pageDeclencheur()->nom : 'supprimée') . ' »',
            default => self::DECLENCHEURS[$this->declencheur] ?? $this->declencheur,
        };
    }
}
