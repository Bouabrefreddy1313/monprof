<?php

namespace App\Models\Marketing;

use App\Services\Marketing\ModelesTunnel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Étape (page) d'un tunnel : capture, vente, remerciement (paiement : plus tard).
 */
class EtapeTunnel extends Model
{
    public const TYPES = [
        'capture' => 'Page de capture',
        'vente' => 'Page de vente',
        'remerciement' => 'Page de remerciement',
        'paiement' => 'Paiement en ligne',
    ];

    /** Types qu'on peut créer aujourd'hui (le paiement intégré viendra plus tard). */
    public const TYPES_ACTIFS = ['capture', 'vente', 'remerciement'];

    public const COULEURS_TYPES = [
        'capture' => 'orange',
        'vente' => 'bleu',
        'remerciement' => 'vert',
        'paiement' => 'gris',
    ];

    protected $table = 'mkt_funnel_steps';

    protected $fillable = ['ordre', 'type', 'nom', 'slug', 'modele', 'contenu', 'meta_titre', 'meta_description'];

    protected $casts = [
        'contenu' => 'array',
        'ordre' => 'integer',
    ];

    public function tunnel(): BelongsTo
    {
        return $this->belongsTo(Tunnel::class, 'funnel_id');
    }

    public function visites(): HasMany
    {
        return $this->hasMany(VisiteTunnel::class, 'funnel_step_id');
    }

    public function soumissions(): HasMany
    {
        return $this->hasMany(SoumissionTunnel::class, 'funnel_step_id');
    }

    public function libelleType(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function couleurType(): string
    {
        return self::COULEURS_TYPES[$this->type] ?? 'gris';
    }

    /**
     * Valeur du contenu. Le contenu d'exemple du modèle ne sert que si la clé n'existe pas encore
     * (un champ vidé volontairement, ex. plus aucun témoignage, reste vide).
     */
    public function c(string $cle, mixed $defaut = null): mixed
    {
        $absent = new \stdClass();
        $valeur = data_get($this->contenu, $cle, $absent);

        if ($valeur === $absent || $valeur === null) {
            $valeur = data_get(ModelesTunnel::defauts($this->type, $this->modele), $cle);
        }

        return $valeur ?? $defaut;
    }

    /** Étape suivante du tunnel (dans l'ordre), ou null si c'est la dernière. */
    public function suivante(): ?self
    {
        return $this->tunnel->etapes->first(fn (self $e) => $e->ordre > $this->ordre || ($e->ordre === $this->ordre && $e->id > $this->id));
    }

    public function urlPublique(): string
    {
        return rtrim((string) config('app.url'), '/') . route('marketing.public.tunnel', [$this->tunnel->slug, $this->slug], false);
    }

    /** Slug libre dans le tunnel. */
    public static function slugDisponible(int $tunnelId, string $base, ?int $ignorer = null): string
    {
        $base = Str::slug($base) ?: 'page';
        $slug = $base;
        $n = 2;
        while (self::where('funnel_id', $tunnelId)->where('slug', $slug)->when($ignorer, fn ($q) => $q->whereKeyNot($ignorer))->exists()) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }
}
