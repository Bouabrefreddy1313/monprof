<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;

/**
 * Paramètre du dashboard marketing (clé / valeur). Lecture via App\Services\Marketing\Parametres.
 */
class Setting extends Model
{
    protected $table = 'mkt_settings';

    protected $fillable = ['cle', 'valeur'];
}
