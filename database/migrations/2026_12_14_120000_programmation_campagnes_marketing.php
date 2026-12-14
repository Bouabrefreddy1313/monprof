<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dashboard marketing : programmation des campagnes.
 *  - statut « annulee » (campagne arrêtée en cours d'envoi)
 *  - récurrence (chaque semaine / chaque mois) : la campagne sert de modèle, chaque occurrence est une copie (parent_id)
 *  - suivi des notifications envoyées à l'administrateur (démarrage, fin)
 * Les colonnes et lignes existantes ne changent pas.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE mkt_campaigns MODIFY statut ENUM('brouillon','programmee','en_cours','en_pause','terminee','annulee') NOT NULL DEFAULT 'brouillon'");
        }

        Schema::table('mkt_campaigns', function (Blueprint $table) {
            if (! Schema::hasColumn('mkt_campaigns', 'recurrence')) {
                $table->json('recurrence')->nullable()->after('programmee_le'); // {frequence: semaine|mois, fin: Y-m-d|null}
                $table->boolean('recurrence_active')->default(false)->after('recurrence');
                $table->foreignId('parent_id')->nullable()->after('recurrence_active')->constrained('mkt_campaigns')->nullOnDelete();
                $table->timestamp('annulee_le')->nullable()->after('terminee_le');
                $table->timestamp('notifie_demarrage_le')->nullable()->after('annulee_le');
                $table->timestamp('notifie_fin_le')->nullable()->after('notifie_demarrage_le');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mkt_campaigns', function (Blueprint $table) {
            if (Schema::hasColumn('mkt_campaigns', 'recurrence')) {
                $table->dropConstrainedForeignId('parent_id');
                $table->dropColumn(['recurrence', 'recurrence_active', 'annulee_le', 'notifie_demarrage_le', 'notifie_fin_le']);
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::table('mkt_campaigns')->where('statut', 'annulee')->update(['statut' => 'terminee']);
            DB::statement("ALTER TABLE mkt_campaigns MODIFY statut ENUM('brouillon','programmee','en_cours','terminee','en_pause') NOT NULL DEFAULT 'brouillon'");
        }
    }
};
