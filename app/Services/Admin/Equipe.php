<?php

namespace App\Services\Admin;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;

/**
 * Membre de l'équipe connecté au dashboard /admin.
 *
 * Un seul écran de connexion, plusieurs tables de comptes (rien n'est fusionné en base) :
 *  - super_admins  (garde superadmin) -> rôle superadmin
 *  - admins        (garde admin)      -> rôle admin
 *  - comm          (garde comm)       -> rôle commercial
 *  - pro_users avec role = commercial (garde entreprise) -> rôle commercial
 */
final class Equipe
{
    public const SUPERADMIN = 'superadmin';
    public const ADMIN = 'admin';
    public const COMMERCIAL = 'commercial';

    /** Gardes essayées à la connexion, dans cet ordre. */
    public const GARDES = [
        'superadmin' => self::SUPERADMIN,
        'admin' => self::ADMIN,
        'comm' => self::COMMERCIAL,
        'entreprise' => self::COMMERCIAL,
    ];

    public function __construct(
        public readonly string $garde,
        public readonly string $role,
        public readonly Authenticatable $compte,
    ) {
    }

    /** Membre connecté, ou null. */
    public static function connecte(): ?self
    {
        foreach (self::GARDES as $garde => $role) {
            $compte = Auth::guard($garde)->user();
            if ($compte && self::compteAutorise($garde, $compte)) {
                return new self($garde, $role, $compte);
            }
        }

        return null;
    }

    /** Un compte pro_users n'entre dans l'admin que s'il est commercial. */
    public static function compteAutorise(string $garde, Authenticatable $compte): bool
    {
        return $garde !== 'entreprise' || ($compte->role ?? null) === 'commercial';
    }

    public function nom(): string
    {
        return $this->compte->name ?? $this->compte->email ?? 'Équipe';
    }

    public function email(): ?string
    {
        return $this->compte->email ?? null;
    }

    public function roleLibelle(): string
    {
        return match ($this->role) {
            self::SUPERADMIN => 'Super-administrateur',
            self::ADMIN => 'Administrateur',
            default => 'Commercial',
        };
    }

    public function estAdmin(): bool
    {
        return in_array($this->role, [self::ADMIN, self::SUPERADMIN], true);
    }

    public function estSuperAdmin(): bool
    {
        return $this->role === self::SUPERADMIN;
    }

    public function initiales(): string
    {
        $mots = preg_split('/\s+/', trim($this->nom())) ?: ['?'];

        return mb_strtoupper(mb_substr($mots[0], 0, 1) . (isset($mots[1]) ? mb_substr($mots[1], 0, 1) : ''));
    }
}
