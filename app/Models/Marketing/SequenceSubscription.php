<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Inscription d'un contact à une séquence.
 */
class SequenceSubscription extends Model
{
    public const STATUTS = [
        'active' => 'En cours',
        'terminee' => 'Terminée',
        'arretee' => 'Arrêtée',
    ];

    public const COULEURS_STATUTS = [
        'active' => 'bleu',
        'terminee' => 'vert',
        'arretee' => 'gris',
    ];

    public const ORIGINES = [
        'tag' => 'Tag ajouté',
        'liste' => 'Liste rejointe',
        'tunnel' => 'Formulaire de tunnel',
        'manuel' => 'Inscription manuelle',
        'import' => 'Import',
    ];

    protected $table = 'mkt_sequence_subscriptions';

    protected $fillable = ['contact_id', 'sequence_id', 'etape_actuelle', 'demarree_le', 'prochain_envoi_le', 'statut', 'origine'];

    protected $casts = [
        'demarree_le' => 'datetime',
        'prochain_envoi_le' => 'datetime',
        'etape_actuelle' => 'integer',
    ];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id')->withTrashed();
    }

    public function sequence(): BelongsTo
    {
        return $this->belongsTo(Sequence::class, 'sequence_id');
    }

    public function envois(): HasMany
    {
        return $this->hasMany(EmailSend::class, 'sequence_subscription_id');
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    public function couleurStatut(): string
    {
        return self::COULEURS_STATUTS[$this->statut] ?? 'gris';
    }

    /** Prochaine étape à envoyer : la première (dans l'ordre) qui n'a pas encore d'envoi pour cette inscription. */
    public function prochaineEtape(): ?SequenceStep
    {
        $faites = $this->envois()->pluck('sequence_step_id');

        return $this->sequence->etapes()->whereNotIn('id', $faites)->first();
    }

    /** Après un envoi : avance d'une étape et calcule la date de la suivante, ou termine l'inscription. */
    public function planifierSuite(): void
    {
        if ($this->statut !== 'active') {
            return;
        }

        $this->etape_actuelle = $this->envois()->whereIn('statut', ['envoye', 'echec', 'annule'])->count();
        $suivante = $this->prochaineEtape();

        if ($suivante) {
            $this->prochain_envoi_le = $suivante->dateEnvoi($this->demarree_le);
        } else {
            $this->statut = 'terminee';
            $this->prochain_envoi_le = null;
        }
        $this->save();
    }

    public function arreter(): void
    {
        if ($this->statut === 'active') {
            $this->forceFill(['statut' => 'arretee', 'prochain_envoi_le' => null])->save();
        }
    }
}
