<?php

namespace App\Services\Admin;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;

/**
 * Membre de l'équipe connecté au dashboard /admin.
 *
 * Deux rôles (config/roles.php) : admin (tout) et commercial (Gestion commerciale).
 * Un seul écran de connexion, plusieurs tables de comptes :
 *  - admins       (garde admin)      -> rôle lu dans la colonne admins.role (admin | commercial)
 *  - super_admins (garde superadmin) -> rôle admin (+ accès aux réglages réservés aux super-admins)
 *  - comm         (garde comm)       -> rôle commercial (ancienne table, reprise dans admins par la migration)
 *  - pro_users avec role = commercial (garde entreprise) -> rôle commercial
 * Un compte désactivé (colonne actif = 0) n'est plus reconnu, même avec une session ouverte.
 */
final class Equipe
{
    public const ADMIN = 'admin';
    public const COMMERCIAL = 'commercial';
    /** @deprecated conservé pour compatibilité : un super-admin a le rôle admin (voir estSuperAdmin()). */
    public const SUPERADMIN = 'superadmin';

    /** Gardes essayées à la connexion, dans cet ordre. */
    public const GARDES = ['superadmin', 'admin', 'comm', 'entreprise'];

    public function __construct(
        public readonly string $garde,
        public readonly string $role,
        public readonly Authenticatable $compte,
    ) {
    }

    /** Membre connecté, ou null. */
    public static function connecte(): ?self
    {
        foreach (self::GARDES as $garde) {
            $compte = Auth::guard($garde)->user();
            if ($compte && self::compteAutorise($garde, $compte)) {
                return new self($garde, self::roleDe($garde, $compte), $compte);
            }
        }

        return null;
    }

    /** Rôle d'un compte selon sa table. */
    public static function roleDe(string $garde, Authenticatable $compte): string
    {
        return match ($garde) {
            'superadmin' => self::ADMIN,
            'admin' => array_key_exists((string) ($compte->role ?? ''), config('roles.roles')) ? $compte->role : self::ADMIN,
            default => self::COMMERCIAL,
        };
    }

    /** Un compte pro_users n'entre que s'il est commercial ; un compte désactivé n'entre pas. */
    public static function compteAutorise(string $garde, Authenticatable $compte): bool
    {
        if ($garde === 'entreprise' && ($compte->role ?? null) !== 'commercial') {
            return false;
        }

        return ! (isset($compte->actif) && ! $compte->actif);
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
        return config("roles.roles.{$this->role}.libelle", ucfirst($this->role));
    }

    /** Le membre a-t-il l'un de ces rôles ? (ex. aRole('admin', 'commercial')) */
    public function aRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /** Permission de config/roles.php (« * » = toutes). */
    public function peut(string $permission): bool
    {
        $permissions = config("roles.roles.{$this->role}.permissions", []);

        return in_array('*', $permissions, true) || in_array($permission, $permissions, true);
    }

    public function estAdmin(): bool
    {
        return $this->role === self::ADMIN;
    }

    public function estSuperAdmin(): bool
    {
        return $this->garde === 'superadmin';
    }

    public function initiales(): string
    {
        $mots = preg_split('/\s+/', trim($this->nom())) ?: ['?'];

        return mb_strtoupper(mb_substr($mots[0], 0, 1) . (isset($mots[1]) ? mb_substr($mots[1], 0, 1) : ''));
    }
}
