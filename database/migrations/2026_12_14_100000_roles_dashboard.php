<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Rôles du dashboard /admin (voir config/roles.php) :
 *  - admins : colonnes role (admin | commercial, « admin » par défaut pour les comptes existants),
 *             actif, derniere_connexion_at
 *  - super_admins : actif, derniere_connexion_at (ces comptes restent administrateurs)
 *  - les commerciaux de l'ancienne table comm sont repris dans admins avec le rôle « commercial »
 *    (même e-mail, même mot de passe), sauf si l'e-mail y existe déjà. La table comm n'est pas modifiée.
 *  - journal_actions : qui a fait quoi (validation de paiement, statut de commande, relance de lead, bon utilisé…)
 *  - commande_suivis : état de traitement d'une commande (à traiter, en cours, client contacté, traitée)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            if (! Schema::hasColumn('admins', 'role')) {
                $table->string('role', 30)->default('admin')->after('password');
            }
            if (! Schema::hasColumn('admins', 'actif')) {
                $table->boolean('actif')->default(true)->after('role');
            }
            if (! Schema::hasColumn('admins', 'derniere_connexion_at')) {
                $table->timestamp('derniere_connexion_at')->nullable()->after('actif');
            }
            if (! Schema::hasColumn('admins', 'importe_de')) {
                $table->string('importe_de', 30)->nullable()->after('derniere_connexion_at'); // « comm » si repris de l'ancienne table
            }
        });

        Schema::table('super_admins', function (Blueprint $table) {
            if (! Schema::hasColumn('super_admins', 'actif')) {
                $table->boolean('actif')->default(true);
            }
            if (! Schema::hasColumn('super_admins', 'derniere_connexion_at')) {
                $table->timestamp('derniere_connexion_at')->nullable();
            }
        });

        if (Schema::hasTable('comm')) {
            foreach (DB::table('comm')->get() as $c) {
                if (! $c->email || DB::table('admins')->where('email', $c->email)->exists()) {
                    continue;
                }
                DB::table('admins')->insert([
                    'name' => $c->name, 'email' => $c->email, 'password' => $c->password,
                    'role' => 'commercial', 'actif' => true, 'importe_de' => 'comm',
                    'created_at' => $c->created_at ?? now(), 'updated_at' => now(),
                ]);
            }
        }

        if (! Schema::hasTable('journal_actions')) {
            Schema::create('journal_actions', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('garde', 30)->nullable();
                $table->unsignedBigInteger('compte_id')->nullable();
                $table->string('auteur')->nullable();          // nom affiché (conservé même si le compte est supprimé)
                $table->string('role', 30)->nullable();
                $table->string('action', 60);                  // ex. commande.paiement_valide
                $table->string('cible_type', 40);              // commande, lead, bon
                $table->string('cible_cle', 120);              // ex. inscriptions:12, rappels:4, bon:ABC123
                $table->string('libelle')->nullable();         // phrase lisible
                $table->json('details')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->index(['cible_type', 'cible_cle']);
                $table->index('created_at');
            });
        }

        if (! Schema::hasTable('commande_suivis')) {
            Schema::create('commande_suivis', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('source', 40);
                $table->unsignedBigInteger('source_id');
                $table->string('etat', 30)->default('a_traiter');
                $table->timestamps();
                $table->unique(['source', 'source_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('commande_suivis');
        Schema::dropIfExists('journal_actions');

        if (Schema::hasColumn('admins', 'importe_de')) {
            DB::table('admins')->where('importe_de', 'comm')->delete();
        }
        Schema::table('admins', function (Blueprint $table) {
            foreach (['role', 'actif', 'derniere_connexion_at', 'importe_de'] as $col) {
                if (Schema::hasColumn('admins', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::table('super_admins', function (Blueprint $table) {
            foreach (['actif', 'derniere_connexion_at'] as $col) {
                if (Schema::hasColumn('super_admins', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
