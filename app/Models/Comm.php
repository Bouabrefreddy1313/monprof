<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable; // ✅ important

// Authenticatable (et non plus Model) : les commerciaux se connectent au dashboard /admin
// avec la garde « comm » déjà déclarée dans config/auth.php.
class Comm extends Authenticatable
{
    use HasFactory;

    protected $table = 'comm'; // Spécifie la table utilisée par le modèle
    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password'];
}