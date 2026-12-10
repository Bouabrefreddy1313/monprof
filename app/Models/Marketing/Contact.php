<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Contact du dashboard marketing.
 * Règle absolue : un contact qui n'est pas « abonne » ne reçoit aucun e-mail marketing
 * (voir peutRecevoir() et le garde-fou App\Listeners\Marketing\BloquerEnvoiNonAbonne).
 */
class Contact extends Model
{
    use SoftDeletes;

    public const STATUTS = [
        'abonne' => 'Abonné',
        'desabonne' => 'Désabonné',
        'rebond' => 'Rebond',
        'invalide' => 'Invalide',
    ];

    public const COULEURS_STATUTS = [
        'abonne' => 'vert',
        'desabonne' => 'gris',
        'rebond' => 'jaune',
        'invalide' => 'rouge',
    ];

    public const SOURCES = [
        'import' => 'Import',
        'formulaire' => 'Formulaire',
        'tunnel' => 'Tunnel',
        'manuel' => 'Manuel',
    ];

    /** Champs standard renseignables à la main ou par import. */
    public const CHAMPS = [
        'email' => 'E-mail',
        'prenom' => 'Prénom',
        'nom' => 'Nom',
        'telephone' => 'Téléphone',
        'entreprise' => 'Entreprise',
        'poste' => 'Poste',
        'ville' => 'Ville',
    ];

    protected $table = 'mkt_contacts';

    protected $fillable = [
        'email', 'prenom', 'nom', 'telephone', 'entreprise', 'poste', 'ville',
        'source', 'statut', 'custom_fields',
    ];

    protected $casts = [
        'custom_fields' => 'array',
        'last_email_at' => 'datetime',
        'desabonne_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Contact $contact) {
            $contact->email = self::normaliserEmail($contact->email);
            $contact->unsubscribe_token ??= self::nouveauJeton();
        });

        static::updating(function (Contact $contact) {
            $contact->email = self::normaliserEmail($contact->email);
        });

        // Désabonné, rebond, invalide ou supprimé : ses séquences en cours s'arrêtent.
        static::updated(function (Contact $contact) {
            if ($contact->wasChanged('statut') && $contact->statut !== 'abonne') {
                $contact->arreterSequences();
            }
        });
        static::deleted(fn (Contact $contact) => $contact->arreterSequences());
    }

    public function arreterSequences(): void
    {
        $this->inscriptions()->where('statut', 'active')->update(['statut' => 'arretee', 'prochain_envoi_le' => null, 'updated_at' => now()]);
    }

    public static function normaliserEmail(?string $email): string
    {
        return mb_strtolower(preg_replace('/\s+/u', '', (string) $email));
    }

    public static function nouveauJeton(): string
    {
        do {
            $jeton = Str::random(48);
        } while (self::withTrashed()->where('unsubscribe_token', $jeton)->exists());

        return $jeton;
    }

    // ---------- Relations

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'mkt_contact_tag', 'contact_id', 'tag_id')->withTimestamps();
    }

    public function listes(): BelongsToMany
    {
        return $this->belongsToMany(Liste::class, 'mkt_contact_list', 'contact_id', 'list_id')->withTimestamps();
    }

    public function envois(): HasMany
    {
        return $this->hasMany(Envoi::class, 'contact_id');
    }

    public function inscriptions(): HasMany
    {
        return $this->hasMany(SequenceSubscription::class, 'contact_id');
    }

    /** E-mails de campagnes et de séquences reçus, avec ouvertures et clics. */
    public function emailSends(): HasMany
    {
        return $this->hasMany(EmailSend::class, 'contact_id');
    }

    // ---------- Scopes

    public function scopeRecherche(Builder $query, ?string $terme): Builder
    {
        $terme = trim((string) $terme);
        if ($terme === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($terme) {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $terme) . '%';
            $q->where('email', 'like', $like)
                ->orWhere('prenom', 'like', $like)
                ->orWhere('nom', 'like', $like)
                ->orWhere('entreprise', 'like', $like)
                ->orWhereRaw("CONCAT(COALESCE(prenom, ''), ' ', COALESCE(nom, '')) like ?", [$like]);
        });
    }

    /** Contacts qui peuvent recevoir un e-mail marketing. */
    public function scopeEnvoyables(Builder $query): Builder
    {
        return $query->where('statut', 'abonne');
    }

    // ---------- Aides

    public function peutRecevoir(): bool
    {
        return $this->statut === 'abonne' && ! $this->trashed();
    }

    public function nomComplet(): string
    {
        return trim(($this->prenom ?? '') . ' ' . ($this->nom ?? ''));
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    public function couleurStatut(): string
    {
        return self::COULEURS_STATUTS[$this->statut] ?? 'gris';
    }

    public function initiales(): string
    {
        $base = $this->nomComplet() ?: $this->email;
        $mots = preg_split('/[\s.@_-]+/u', $base) ?: [];
        $initiales = '';
        foreach (array_slice(array_filter($mots), 0, 2) as $mot) {
            $initiales .= mb_strtoupper(mb_substr($mot, 0, 1));
        }

        return $initiales ?: '?';
    }

    /** Lien absolu construit sur APP_URL (identique depuis une page web ou le worker de la file d'attente). */
    public function lienDesinscription(): string
    {
        return rtrim((string) config('app.url'), '/') . route('marketing.public.desinscription', $this->unsubscribe_token, false);
    }

    public function desabonner(): void
    {
        if ($this->statut !== 'desabonne') {
            $this->forceFill(['statut' => 'desabonne', 'desabonne_at' => now()])->save();
        }
    }
}
