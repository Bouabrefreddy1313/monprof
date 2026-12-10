<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Envoi d'un e-mail de campagne (ou d'étape de séquence) à un contact, avec son suivi.
 */
class EmailSend extends Model
{
    public const STATUTS = [
        'en_attente' => 'En attente',
        'envoye' => 'Envoyé',
        'echec' => 'Échec',
        'annule' => 'Annulé',
    ];

    public const COULEURS_STATUTS = [
        'en_attente' => 'gris',
        'envoye' => 'vert',
        'echec' => 'rouge',
        'annule' => 'jaune',
    ];

    protected $table = 'mkt_email_sends';

    protected $fillable = ['contact_id', 'campaign_id', 'sequence_step_id', 'sequence_subscription_id', 'statut'];

    protected $casts = [
        'programme_pour' => 'datetime',
        'envoye_le' => 'datetime',
        'ouvert_le' => 'datetime',
        'clique_le' => 'datetime',
    ];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id')->withTrashed();
    }

    public function campagne(): BelongsTo
    {
        return $this->belongsTo(Campagne::class, 'campaign_id');
    }

    public function etape(): BelongsTo
    {
        return $this->belongsTo(SequenceStep::class, 'sequence_step_id');
    }

    public function inscription(): BelongsTo
    {
        return $this->belongsTo(SequenceSubscription::class, 'sequence_subscription_id');
    }

    public function clics(): HasMany
    {
        return $this->hasMany(EmailClick::class, 'email_send_id');
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    public function couleurStatut(): string
    {
        return self::COULEURS_STATUTS[$this->statut] ?? 'gris';
    }

    /** Enregistre une ouverture (pixel de suivi). */
    public function enregistrerOuverture(): void
    {
        $this->forceFill([
            'ouvert_le' => $this->ouvert_le ?? now(),
            'nb_ouvertures' => $this->nb_ouvertures + 1,
        ])->save();
    }

    /** Enregistre un clic (un clic vaut aussi ouverture si le pixel a été bloqué). */
    public function enregistrerClic(string $url): void
    {
        $this->forceFill([
            'ouvert_le' => $this->ouvert_le ?? now(),
            'nb_ouvertures' => max(1, $this->nb_ouvertures),
            'clique_le' => $this->clique_le ?? now(),
            'nb_clics' => $this->nb_clics + 1,
        ])->save();

        $this->clics()->create(['url' => mb_substr($url, 0, 2000), 'clique_le' => now()]);
    }
}
