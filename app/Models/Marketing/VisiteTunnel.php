<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;

/**
 * Visite d'une étape de tunnel (une par session et par étape).
 */
class VisiteTunnel extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'mkt_funnel_visits';

    protected $fillable = ['funnel_step_id', 'session_id', 'ip_hash', 'user_agent', 'utm_source', 'utm_medium', 'utm_campaign'];
}
