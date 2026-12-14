<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Deux comptes de test du dashboard /admin, un par rôle (config/roles.php) :
 *   admin.test@monprofchezmoi-ci.com       -> Administrateur
 *   commercial.test@monprofchezmoi-ci.com  -> Commercial
 *
 *   php artisan db:seed --class=ComptesTestSeeder
 *
 * Les mots de passe sont tirés au hasard à chaque lancement et affichés UNE fois dans le terminal.
 * Relancer le seeder génère de nouveaux mots de passe. Une fois les tests finis, désactivez
 * ces comptes dans Paramètres › Comptes du dashboard.
 * Refusé en production sauf si SEED_COMPTES_TEST=1 est défini.
 */
class ComptesTestSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production') && ! env('SEED_COMPTES_TEST')) {
            $this->command?->error('Environnement de production : relancez avec SEED_COMPTES_TEST=1 si vous voulez vraiment créer ces comptes.');

            return;
        }

        $comptes = [
            ['admin.test@monprofchezmoi-ci.com', 'Admin Test', 'admin'],
            ['commercial.test@monprofchezmoi-ci.com', 'Commercial Test', 'commercial'],
        ];

        $lignes = [];
        foreach ($comptes as [$email, $nom, $role]) {
            $motDePasse = Str::password(14, symbols: false);
            DB::table('admins')->updateOrInsert(['email' => $email], [
                'name' => $nom, 'password' => Hash::make($motDePasse), 'role' => $role, 'actif' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $lignes[] = [config("roles.roles.$role.libelle"), $email, $motDePasse];
        }

        $this->command?->table(['Rôle', 'E-mail', 'Mot de passe (à noter maintenant)'], $lignes);
        $this->command?->info('Connexion : ' . url('/admin/login'));
    }
}
