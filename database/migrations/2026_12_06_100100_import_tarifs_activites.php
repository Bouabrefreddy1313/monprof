<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/*
 * Importe les prix des pages d'activités (musique, sport, codage, cabine à lire, bouge, mini-métiers,
 * sport adulte) depuis database/data/tarifs.json (offres de type « activite »), une seule fois.
 */
return new class extends Migration
{
    public function up(): void
    {
        $fichier = database_path('data/tarifs.json');
        if (! Schema::hasTable('tarif_offres') || ! File::exists($fichier) || DB::table('tarif_offres')->where('type', 'activite')->exists()) {
            return;
        }

        $donnees = json_decode(File::get($fichier), true);
        $maintenant = now();

        DB::transaction(function () use ($donnees, $maintenant) {
            foreach ($donnees['offres'] as $o) {
                if (($o['type'] ?? '') !== 'activite') {
                    continue;
                }
                $offreId = DB::table('tarif_offres')->insertGetId([
                    'page' => $o['page'], 'type' => 'activite', 'titre' => $o['titre'], 'ordre' => $o['ordre'] ?? 1, 'actif' => true,
                    'created_at' => $maintenant, 'updated_at' => $maintenant,
                ]);
                foreach ($o['formules'] as $f) {
                    DB::table('tarif_formules')->insert([
                        'offre_id' => $offreId, 'libelle' => $f['libelle'], 'detail' => $f['detail'], 'prix' => $f['prix'],
                        'libelle_inscription' => $f['libelle_inscription'], 'ordre' => $f['ordre'], 'actif' => true,
                        'created_at' => $maintenant, 'updated_at' => $maintenant,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('tarif_offres')) {
            DB::table('tarif_offres')->where('type', 'activite')->delete();
        }
    }
};
