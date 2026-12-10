<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Journal des e-mails marketing envoyés (campagnes, séquences, tests).
 */
class Envoi extends Model
{
    public const TYPES = [
        'campagne' => 'Campagne',
        'sequence' => 'Séquence',
        'test' => 'E-mail de test',
    ];

    protected $table = 'mkt_envois';

    protected $fillable = ['type', 'reference_id', 'contact_id', 'email', 'sujet', 'statut', 'erreur', 'envoye_at', 'ouvert_at', 'clique_at'];

    protected $casts = [
        'envoye_at' => 'datetime',
        'ouvert_at' => 'datetime',
        'clique_at' => 'datetime',
    ];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id')->withTrashed();
    }

    public function scopeReussis(Builder $query): Builder
    {
        return $query->where('statut', 'envoye');
    }

    public function scopeAujourdhui(Builder $query): Builder
    {
        return $query->where('envoye_at', '>=', today());
    }
}
