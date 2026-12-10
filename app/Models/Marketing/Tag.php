<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    /** Couleurs disponibles (mêmes clés que le composant <x-marketing::badge>). */
    public const COULEURS = [
        'orange' => 'Orange',
        'bleu' => 'Bleu',
        'vert' => 'Vert',
        'violet' => 'Violet',
        'jaune' => 'Jaune',
        'rouge' => 'Rouge',
        'gris' => 'Gris',
    ];

    protected $table = 'mkt_tags';

    protected $fillable = ['nom', 'couleur'];

    public function contacts(): BelongsToMany
    {
        return $this->belongsToMany(Contact::class, 'mkt_contact_tag', 'tag_id', 'contact_id')->withTimestamps();
    }
}
