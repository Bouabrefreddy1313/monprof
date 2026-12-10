<?php

namespace App\Models\Marketing;

use App\Notifications\Marketing\ReinitialisationMotDePasse;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Compte du dashboard marketing (guard « marketing », table mkt_users).
 */
class User extends Authenticatable
{
    use Notifiable;

    public const ROLES = [
        'admin' => 'Administrateur',
        'editeur' => 'Éditeur',
    ];

    protected $table = 'mkt_users';

    protected $fillable = ['nom', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'dernier_login' => 'datetime',
        'password' => 'hashed',
    ];

    public function estAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function libelleRole(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    /** Initiales affichées dans l'avatar de la barre du haut. */
    public function initiales(): string
    {
        $mots = preg_split('/\s+/u', trim($this->nom)) ?: [];
        $initiales = '';
        foreach (array_slice($mots, 0, 2) as $mot) {
            $initiales .= mb_strtoupper(mb_substr($mot, 0, 1));
        }

        return $initiales ?: '?';
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ReinitialisationMotDePasse($token));
    }
}
