<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Suivi des demandes de l'espace entreprises dans le dashboard admin :
 *  - statut          : nouvelle | convertie | refusee
 *  - statut_paiement : en_attente | valide | annule (une fois convertie en commande)
 *  - montant         : montant de la commande (FCFA), saisi à la conversion
 *  - notes_admin     : notes internes
 *  - converti_le     : date de conversion en commande
 *
 * Concerne pro_demande_devis (demandes de devis) et pro_formation_clients (formations sur-mesure).
 * Les demandes existantes passent en « nouvelle ».
 */
return new class extends Migration
{
    private const TABLES = ['pro_demande_devis', 'pro_formation_clients'];

    public function up(): void
    {
        foreach (self::TABLES as $nom) {
            if (! Schema::hasTable($nom) || Schema::hasColumn($nom, 'statut')) {
                continue;
            }

            Schema::table($nom, function (Blueprint $table) {
                $table->string('statut', 20)->default('nouvelle')->index();
                $table->string('statut_paiement', 20)->nullable();
                $table->decimal('montant', 12, 2)->nullable();
                $table->text('notes_admin')->nullable();
                $table->timestamp('converti_le')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $nom) {
            if (Schema::hasTable($nom) && Schema::hasColumn($nom, 'statut')) {
                Schema::table($nom, function (Blueprint $table) {
                    $table->dropIndex([ 'statut' ]);
                    $table->dropColumn(['statut', 'statut_paiement', 'montant', 'notes_admin', 'converti_le']);
                });
            }
        }
    }
};
