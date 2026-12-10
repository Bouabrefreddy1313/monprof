<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Str;

/**
 * Tunnel de vente (table mkt_funnels), publié sur /p/{slug}.
 */
class Tunnel extends Model
{
    public const STATUTS = [
        'brouillon' => 'Brouillon',
        'publie' => 'Publié',
    ];

    protected $table = 'mkt_funnels';

    protected $fillable = ['nom', 'slug'];

    public function etapes(): HasMany
    {
        return $this->hasMany(EtapeTunnel::class, 'funnel_id')->orderBy('ordre')->orderBy('id');
    }

    public function visites(): HasManyThrough
    {
        return $this->hasManyThrough(VisiteTunnel::class, EtapeTunnel::class, 'funnel_id', 'funnel_step_id');
    }

    public function soumissions(): HasManyThrough
    {
        return $this->hasManyThrough(SoumissionTunnel::class, EtapeTunnel::class, 'funnel_id', 'funnel_step_id');
    }

    public function estPublie(): bool
    {
        return $this->statut === 'publie';
    }

    public function urlPublique(): string
    {
        return rtrim((string) config('app.url'), '/') . route('marketing.public.tunnel', $this->slug, false);
    }

    /** Slug libre : « rentree-2026 », « rentree-2026-2 »… */
    public static function slugDisponible(string $base, ?int $ignorer = null): string
    {
        $base = Str::slug($base) ?: 'tunnel';
        $slug = $base;
        $n = 2;
        while (self::where('slug', $slug)->when($ignorer, fn ($q) => $q->whereKeyNot($ignorer))->exists()) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }
}
