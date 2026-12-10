<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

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

    protected $fillable = ['type', 'reference_id', 'email', 'sujet', 'statut', 'erreur', 'envoye_at'];

    protected $casts = [
        'envoye_at' => 'datetime',
    ];

    public function scopeReussis(Builder $query): Builder
    {
        return $query->where('statut', 'envoye');
    }

    public function scopeAujourdhui(Builder $query): Builder
    {
        return $query->where('envoye_at', '>=', today());
    }
}
