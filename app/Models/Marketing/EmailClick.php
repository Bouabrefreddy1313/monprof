<?php

namespace App\Models\Marketing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailClick extends Model
{
    public $timestamps = false;

    protected $table = 'mkt_email_clicks';

    protected $fillable = ['email_send_id', 'url', 'clique_le'];

    protected $casts = [
        'clique_le' => 'datetime',
    ];

    public function envoi(): BelongsTo
    {
        return $this->belongsTo(EmailSend::class, 'email_send_id');
    }
}
