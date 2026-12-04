<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Corrige les prix des inscriptions enregistrés avant le correctif du 05/12/2026.
 *
 * Les pages envoyaient « 40000 FCFA (4 séances) » et le serveur gardait TOUS les chiffres :
 * 40000 + 4 => 400004, 12000 + 1 => 120001, 35000 + 912 (« 9-12 ans ») => 35000912.
 * On retire 1 à 3 chiffres finaux jusqu'à retrouver un montant multiple de 500 FCFA.
 *
 *   php artisan inscriptions:corriger-prix              (simulation : affiche, ne modifie rien)
 *   php artisan inscriptions:corriger-prix --appliquer  (enregistre les corrections)
 */
class CorrigerPrixInscriptions extends Command
{
    protected $signature = 'inscriptions:corriger-prix {--appliquer : Enregistre les corrections (sinon simple simulation)}';

    protected $description = 'Corrige les prix des inscriptions faussés par l\'ancien calcul (ex. 400004 au lieu de 40000)';

    public function handle(): int
    {
        $corrections = [];
        foreach (DB::table('inscriptions')->select('id', 'activite', 'prix_formule', 'created_at')->orderBy('id')->get() as $i) {
            $nouveau = self::corriger((int) $i->prix_formule);
            if ($nouveau !== null) {
                $corrections[] = [$i->id, $i->activite, (int) $i->prix_formule, $nouveau, substr((string) $i->created_at, 0, 10)];
            }
        }

        if (! $corrections) {
            $this->info('Aucun prix à corriger.');

            return self::SUCCESS;
        }

        $this->table(['N°', 'Activité', 'Prix enregistré', 'Prix corrigé', 'Date'], array_map(
            fn ($c) => [$c[0], $c[1], number_format($c[2], 0, ',', ' '), number_format($c[3], 0, ',', ' '), $c[4]], $corrections));

        if (! $this->option('appliquer')) {
            $this->warn(count($corrections) . ' prix seraient corrigés. Relancez avec --appliquer pour les enregistrer.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($corrections) {
            foreach ($corrections as [$id, , , $nouveau]) {
                DB::table('inscriptions')->where('id', $id)->update(['prix_formule' => $nouveau, 'updated_at' => now()]);
            }
        });
        $this->info(count($corrections) . ' prix corrigés.');

        return self::SUCCESS;
    }

    /** Prix corrigé, ou null si le montant est déjà plausible (multiple de 500). */
    public static function corriger(int $valeur): ?int
    {
        if ($valeur <= 0 || $valeur % 500 === 0) {
            return null;
        }
        foreach ([1, 2, 3] as $chiffres) {
            $candidat = intdiv($valeur, 10 ** $chiffres);
            if ($candidat >= 1000 && $candidat % 500 === 0) {
                return $candidat;
            }
        }

        return null;
    }
}
