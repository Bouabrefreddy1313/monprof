<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/*
 * Tarifs et programmes gérés depuis le dashboard (Soutien scolaire, Petits Bilingues).
 *
 *  tarif_groupes  : groupes d'âge (Petits Bilingues)
 *  tarif_offres   : une carte de tarif (programme, atelier, stage) affichée sur une page publique
 *  tarif_formules : les formules d'une offre (1 séance, 4 séances, 6 mois...) avec leur prix
 *
 * Les données initiales viennent de database/data/tarifs.json : ce sont les tarifs qui
 * étaient écrits en dur dans les pages (primaire, collège, lycée, accompagnement DYS,
 * méthodologie, Petits Bilingues) au moment de la migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tarif_groupes')) {
            Schema::create('tarif_groupes', function (Blueprint $table) {
                $table->engine = 'InnoDB'; // transactions et clés étrangères (le moteur par défaut peut être MyISAM)
                $table->id();
                $table->string('page', 60)->index();
                $table->string('ancre', 60);
                $table->string('nom');
                $table->string('tranche_age')->nullable();
                $table->string('sous_titre')->nullable();
                $table->string('emoji', 16)->nullable();
                $table->string('icone', 60)->nullable();
                $table->unsignedInteger('ordre')->default(0);
                $table->boolean('actif')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tarif_offres')) {
            Schema::create('tarif_offres', function (Blueprint $table) {
                $table->engine = 'InnoDB'; // transactions et clés étrangères (le moteur par défaut peut être MyISAM)
                $table->id();
                $table->string('page', 60)->index();
                $table->foreignId('groupe_id')->nullable()->constrained('tarif_groupes')->nullOnDelete();
                $table->string('type', 20)->default('carte'); // carte | atelier | stage
                $table->string('titre');
                $table->string('libelle_inscription')->nullable();
                $table->string('badge')->nullable();
                $table->string('image')->nullable();
                $table->string('image_alt')->nullable();
                $table->string('icone', 60)->nullable();
                $table->string('couleur')->nullable();
                $table->unsignedInteger('prix_reference')->nullable();
                $table->string('unite')->nullable();
                $table->string('duree')->nullable();
                $table->string('libelle_choix')->nullable();
                $table->json('caracteristiques')->nullable();
                $table->json('meta')->nullable();
                $table->boolean('populaire')->default(false);
                $table->unsignedInteger('ordre')->default(0);
                $table->boolean('actif')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tarif_formules')) {
            Schema::create('tarif_formules', function (Blueprint $table) {
                $table->engine = 'InnoDB'; // transactions et clés étrangères (le moteur par défaut peut être MyISAM)
                $table->id();
                $table->foreignId('offre_id')->constrained('tarif_offres')->cascadeOnDelete();
                $table->string('libelle');
                $table->string('sous_titre')->nullable();
                $table->string('detail')->nullable();
                $table->string('libelle_inscription')->nullable();
                $table->unsignedInteger('prix');
                $table->unsignedInteger('quantite')->nullable();
                $table->unsignedInteger('prix_affiche')->nullable();
                $table->string('unite_affichee')->nullable();
                $table->string('badge')->nullable();
                $table->string('badge_icone', 60)->nullable();
                $table->string('note')->nullable();
                $table->boolean('mise_en_avant')->default(false);
                $table->boolean('par_defaut')->default(false);
                $table->unsignedInteger('ordre')->default(0);
                $table->boolean('actif')->default(true);
                $table->timestamps();
            });
        }

        $this->importer();
    }

    /** Import des tarifs actuels, une seule fois (tables vides). */
    private function importer(): void
    {
        $fichier = database_path('data/tarifs.json');
        if (! File::exists($fichier) || DB::table('tarif_offres')->exists()) {
            return;
        }

        $donnees = json_decode(File::get($fichier), true);
        $maintenant = now();

        DB::transaction(function () use ($donnees, $maintenant) {
            $groupes = [];
            foreach ($donnees['groupes'] as $g) {
                $groupes[$g['page'] . '#' . $g['ancre']] = DB::table('tarif_groupes')->insertGetId([
                    'page' => $g['page'], 'ancre' => $g['ancre'], 'nom' => $g['nom'], 'tranche_age' => $g['tranche_age'],
                    'sous_titre' => $g['sous_titre'], 'emoji' => $g['emoji'], 'icone' => $g['icone'], 'ordre' => $g['ordre'],
                    'actif' => true, 'created_at' => $maintenant, 'updated_at' => $maintenant,
                ]);
            }

            foreach ($donnees['offres'] as $o) {
                $offreId = DB::table('tarif_offres')->insertGetId([
                    'page' => $o['page'],
                    'groupe_id' => isset($o['groupe']) ? ($groupes[$o['page'] . '#' . $o['groupe']] ?? null) : null,
                    'type' => $o['type'], 'titre' => $o['titre'], 'libelle_inscription' => $o['libelle_inscription'] ?? null,
                    'badge' => $o['badge'] ?? null, 'image' => $o['image'] ?? null, 'image_alt' => $o['image_alt'] ?? null,
                    'icone' => $o['icone'] ?? null, 'couleur' => $o['couleur'] ?? null, 'prix_reference' => $o['prix_reference'] ?? null,
                    'unite' => $o['unite'] ?? null, 'duree' => $o['duree'] ?? null, 'libelle_choix' => $o['libelle_choix'] ?? null,
                    'caracteristiques' => isset($o['caracteristiques']) ? json_encode($o['caracteristiques'], JSON_UNESCAPED_UNICODE) : null,
                    'meta' => isset($o['meta']) ? json_encode($o['meta'], JSON_UNESCAPED_UNICODE) : null,
                    'populaire' => (bool) ($o['populaire'] ?? false), 'ordre' => $o['ordre'], 'actif' => true,
                    'created_at' => $maintenant, 'updated_at' => $maintenant,
                ]);

                foreach ($o['formules'] as $f) {
                    DB::table('tarif_formules')->insert([
                        'offre_id' => $offreId, 'libelle' => $f['libelle'], 'sous_titre' => $f['sous_titre'] ?? null,
                        'detail' => $f['detail'] ?? null, 'libelle_inscription' => $f['libelle_inscription'] ?? null,
                        'prix' => $f['prix'], 'quantite' => $f['quantite'] ?? null, 'prix_affiche' => $f['prix_affiche'] ?? null,
                        'unite_affichee' => $f['unite_affichee'] ?? null, 'badge' => $f['badge'] ?? null,
                        'badge_icone' => $f['badge_icone'] ?? null, 'note' => $f['note'] ?? null,
                        'mise_en_avant' => (bool) ($f['mise_en_avant'] ?? false), 'par_defaut' => (bool) ($f['par_defaut'] ?? false),
                        'ordre' => $f['ordre'], 'actif' => true, 'created_at' => $maintenant, 'updated_at' => $maintenant,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarif_formules');
        Schema::dropIfExists('tarif_offres');
        Schema::dropIfExists('tarif_groupes');
    }
};
