<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Conversion sur une étape de tunnel : formulaire de capture envoyé,
 * ou clic sur le bouton d'une page de vente (donnees.action = « clic »).
 */
class SoumissionTunnel extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'mkt_funnel_submissions';

    protected $fillable = ['funnel_step_id', 'contact_id', 'donnees'];

    protected $casts = [
        'donnees' => 'array',
    ];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id')->withTrashed();
    }

    public function etape(): BelongsTo
    {
        return $this->belongsTo(EtapeTunnel::class, 'funnel_step_id');
    }
}
