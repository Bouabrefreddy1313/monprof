<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Étape d'une séquence : un e-mail envoyé J+N jours après l'inscription, à une heure donnée.
 */
class SequenceStep extends Model
{
    protected $table = 'mkt_sequence_steps';

    protected $fillable = ['ordre', 'delai_jours', 'heure_envoi', 'objet', 'preheader', 'contenu_html', 'contenu_texte'];

    protected $casts = [
        'delai_jours' => 'integer',
        'ordre' => 'integer',
    ];

    public function sequence(): BelongsTo
    {
        return $this->belongsTo(Sequence::class, 'sequence_id');
    }

    public function envois(): HasMany
    {
        return $this->hasMany(EmailSend::class, 'sequence_step_id');
    }

    /** « 09:00:00 » -> « 09:00 » */
    public function heure(): string
    {
        return substr((string) $this->heure_envoi, 0, 5) ?: '09:00';
    }

    public function libelleDelai(): string
    {
        return 'J+' . $this->delai_jours;
    }

    /**
     * Date d'envoi pour une inscription démarrée à $debut.
     * J+0 : tout de suite. J+N : N jours après, à l'heure d'envoi de l'étape.
     */
    public function dateEnvoi(Carbon $debut): Carbon
    {
        if ($this->delai_jours === 0) {
            return $debut->copy();
        }

        [$heures, $minutes] = array_map('intval', explode(':', $this->heure()));

        return $debut->copy()->startOfDay()->addDays($this->delai_jours)->setTime($heures, $minutes);
    }
}
