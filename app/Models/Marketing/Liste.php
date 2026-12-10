<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Liste de contacts (table mkt_lists ; « List » est un mot réservé en PHP).
 */
class Liste extends Model
{
    protected $table = 'mkt_lists';

    protected $fillable = ['nom', 'description'];

    public function contacts(): BelongsToMany
    {
        return $this->belongsToMany(Contact::class, 'mkt_contact_list', 'list_id', 'contact_id')->withTimestamps();
    }
}
