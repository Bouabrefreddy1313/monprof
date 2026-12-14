<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Campagne d'e-mails (table mkt_campaigns).
 */
class Campagne extends Model
{
    public const STATUTS = [
        'brouillon' => 'Brouillon',
        'programmee' => 'Programmée',
        'en_cours' => 'En cours',
        'en_pause' => 'En pause',
        'terminee' => 'Terminée',
        'annulee' => 'Annulée',
    ];

    public const COULEURS_STATUTS = [
        'brouillon' => 'gris',
        'programmee' => 'violet',
        'en_cours' => 'bleu',
        'en_pause' => 'jaune',
        'terminee' => 'vert',
        'annulee' => 'rouge',
    ];

    /** Couleurs du calendrier (même code que les badges). */
    public const COULEURS_CALENDRIER = [
        'brouillon' => '#94a3b8', 'programmee' => '#8b5cf6', 'en_cours' => '#2563eb',
        'en_pause' => '#f59e0b', 'terminee' => '#10b981', 'annulee' => '#ef4444',
    ];

    public const FREQUENCES = ['semaine' => 'Chaque semaine', 'mois' => 'Chaque mois'];

    /** Étapes du formulaire de création. */
    public const ETAPES = [
        1 => ['libelle' => 'Paramètres', 'route' => 'marketing.campagnes.parametres'],
        2 => ['libelle' => 'Contenu', 'route' => 'marketing.campagnes.contenu'],
        3 => ['libelle' => 'Ciblage', 'route' => 'marketing.campagnes.ciblage'],
        4 => ['libelle' => 'Aperçu', 'route' => 'marketing.campagnes.apercu'],
        5 => ['libelle' => 'Envoi', 'route' => 'marketing.campagnes.envoi'],
    ];

    protected $table = 'mkt_campaigns';

    protected $fillable = ['user_id', 'nom', 'objet', 'preheader', 'contenu_html', 'contenu_texte', 'ciblage'];

    protected $casts = [
        'ciblage' => 'array',
        'programmee_le' => 'datetime',
        'envoyee_le' => 'datetime',
        'terminee_le' => 'datetime',
        'annulee_le' => 'datetime',
        'notifie_demarrage_le' => 'datetime',
        'notifie_fin_le' => 'datetime',
        'recurrence' => 'array',
        'recurrence_active' => 'boolean',
    ];

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function envois(): HasMany
    {
        return $this->hasMany(EmailSend::class, 'campaign_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function occurrences(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** Campagne programmée qui n'est pas partie à l'heure (cron arrêté) : mise en pause avant tout envoi. */
    public function estEnRetard(): bool
    {
        return $this->statut === 'en_pause' && $this->envoyee_le === null && $this->programmee_le !== null;
    }

    /** Modèle de campagne récurrente : chaque occurrence est une copie envoyée séparément. */
    public function estRecurrente(): bool
    {
        return $this->recurrence_active && ! empty($this->recurrence['frequence']);
    }

    /** « Chaque semaine le lundi à 09:00 », « Chaque mois le 15 à 09:00 » (heure d'Abidjan). */
    public function libelleRecurrence(): ?string
    {
        if (! $this->estRecurrente() || ! $this->programmee_le) {
            return null;
        }
        $local = \App\Services\Marketing\Fuseau::local($this->programmee_le)->locale('fr');
        $texte = $this->recurrence['frequence'] === 'mois'
            ? 'Chaque mois le ' . ($this->recurrence['jour'] ?? $local->day) . ' à ' . $local->format('H:i')
            : 'Chaque semaine le ' . $local->translatedFormat('l') . ' à ' . $local->format('H:i');
        if (! empty($this->recurrence['fin'])) {
            $texte .= ', jusqu\'au ' . \Illuminate\Support\Carbon::parse($this->recurrence['fin'])->format('d/m/Y');
        }

        return $texte;
    }

    /** Occurrence suivant celle donnée, ou null si la date de fin est dépassée. */
    public function occurrenceSuivante(\DateTimeInterface $apres): ?\Illuminate\Support\Carbon
    {
        if (! $this->estRecurrente()) {
            return null;
        }
        $local = \App\Services\Marketing\Fuseau::local($apres)->copy();
        if ($this->recurrence['frequence'] === 'mois') {
            $jour = (int) ($this->recurrence['jour'] ?? $local->day);
            $mois = $local->copy()->startOfMonth()->addMonthNoOverflow();
            $suivante = $mois->setDay(min($jour, $mois->daysInMonth))->setTime($local->hour, $local->minute);
        } else {
            $suivante = $local->addWeek();
        }
        if (! empty($this->recurrence['fin']) && $suivante->toDateString() > $this->recurrence['fin']) {
            return null;
        }

        return $suivante->setTimezone(config('app.timezone'));
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    public function couleurStatut(): string
    {
        return self::COULEURS_STATUTS[$this->statut] ?? 'gris';
    }

    /** Contenu modifiable : brouillon ou programmée (pas encore partie). */
    public function estModifiable(): bool
    {
        return in_array($this->statut, ['brouillon', 'programmee'], true);
    }

    public function estLancee(): bool
    {
        return in_array($this->statut, ['en_cours', 'en_pause', 'terminee'], true);
    }

    /** Étapes dont les informations sont remplies (pour l'indicateur d'étapes). */
    public function etapeCompletee(int $etape): bool
    {
        return match ($etape) {
            1 => filled($this->objet),
            2 => filled(trim(strip_tags((string) $this->contenu_html))),
            3 => ! empty($this->ciblage),
            default => false,
        };
    }

    public function cible(string $cle, mixed $defaut = []): mixed
    {
        return data_get($this->ciblage, $cle, $defaut);
    }
}
