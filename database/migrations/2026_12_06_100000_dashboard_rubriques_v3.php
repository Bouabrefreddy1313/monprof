<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Dashboard admin : nouvelle organisation en 11 rubriques.
 *
 *  - prospect_suivis / lead_relances : statut de relance et historique des relances de tous les leads
 *    (diagnostic, demandes de rappel, demandes de prestation, newsletter)
 *  - pro_demande_devis / pro_formation_clients : statuts « nouvelle, en cours, envoyée, acceptée, refusée »
 *  - pro_avis.publie : modération des avis
 *  - gift_vouchers.image, pro_bons.image : image des bons
 *  - activites, activite_presences, activite_progressions : catalogue des activités extrascolaires,
 *    feuille de présence et suivi de progression des inscrits
 *  - parametres_site : coordonnées, réseaux sociaux et logo du site
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('prospect_suivis')) {
            Schema::create('prospect_suivis', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('source', 30);           // diagnostic | rappels | prestations | newsletter
                $table->unsignedBigInteger('source_id');
                $table->string('statut', 20)->default('nouveau'); // nouveau | relance | en_discussion | converti | perdu
                $table->text('notes')->nullable();
                $table->unsignedInteger('nb_relances')->default(0);
                $table->timestamp('derniere_relance_at')->nullable();
                $table->timestamps();
                $table->unique(['source', 'source_id']);
            });
        }

        if (! Schema::hasTable('lead_relances')) {
            Schema::create('lead_relances', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('source', 30);
                $table->unsignedBigInteger('source_id');
                $table->string('canal', 20);            // email | sms | whatsapp | appel | note
                $table->string('sujet')->nullable();
                $table->text('message')->nullable();
                $table->string('auteur')->nullable();
                $table->timestamps();
                $table->index(['source', 'source_id']);
            });
        }

        // Devis : « convertie » devient « acceptee » ; nouveaux statuts « en_cours » et « envoyee »
        foreach (['pro_demande_devis', 'pro_formation_clients'] as $t) {
            if (Schema::hasTable($t) && Schema::hasColumn($t, 'statut')) {
                DB::table($t)->where('statut', 'convertie')->update(['statut' => 'acceptee']);
            }
        }

        if (Schema::hasTable('pro_avis') && ! Schema::hasColumn('pro_avis', 'publie')) {
            Schema::table('pro_avis', fn (Blueprint $t) => $t->boolean('publie')->default(true));
        }

        foreach (['gift_vouchers', 'pro_bons'] as $t) {
            if (Schema::hasTable($t) && ! Schema::hasColumn($t, 'image')) {
                Schema::table($t, fn (Blueprint $table) => $table->string('image')->nullable());
            }
        }

        if (! Schema::hasTable('activites')) {
            Schema::create('activites', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('titre');
                $table->string('slug')->unique();
                $table->string('categorie')->nullable();      // Sport, Musique, Numérique...
                $table->string('public')->nullable();         // « Enfants de 6 à 12 ans »
                $table->string('accroche')->nullable();
                $table->text('description')->nullable();
                $table->json('points_forts')->nullable();
                $table->string('image')->nullable();
                $table->string('page_existante')->nullable(); // page historique du site (musique, sportenf...) sinon page générée
                $table->unsignedInteger('ordre')->default(0);
                $table->boolean('actif')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('activite_presences')) {
            Schema::create('activite_presences', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('inscription_id')->index();
                $table->date('date_seance');
                $table->boolean('present')->default(true);
                $table->string('remarque')->nullable();
                $table->timestamps();
                $table->unique(['inscription_id', 'date_seance']);
            });
        }

        if (! Schema::hasTable('activite_progressions')) {
            Schema::create('activite_progressions', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('inscription_id')->index();
                $table->date('date');
                $table->unsignedTinyInteger('niveau')->nullable(); // 1 à 5
                $table->text('commentaire');
                $table->string('auteur')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('parametres_site')) {
            Schema::create('parametres_site', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->string('cle')->unique();
                $table->text('valeur')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('parametres_site');
        Schema::dropIfExists('activite_progressions');
        Schema::dropIfExists('activite_presences');
        Schema::dropIfExists('activites');
        Schema::dropIfExists('lead_relances');
        Schema::dropIfExists('prospect_suivis');
        foreach (['pro_demande_devis', 'pro_formation_clients'] as $t) {
            if (Schema::hasTable($t)) {
                DB::table($t)->where('statut', 'acceptee')->update(['statut' => 'convertie']);
            }
        }
    }
};
