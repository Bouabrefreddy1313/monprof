<?php

namespace App\Jobs\Marketing;

use App\Models\Marketing\Import;
use App\Services\Marketing\ImportContacts;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Traite un lot de lignes d'un import puis se relance pour le lot suivant.
 * Des lots courts gardent chaque tâche sous la minute du worker lancé par le cron.
 */
class TraiterImportContacts implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const TAILLE_LOT = 300;

    public int $timeout = 170;

    /** Une seule tentative : rejouer un lot fausserait les compteurs du rapport. */
    public int $tries = 1;

    /** @param int $debut numéro de la première ligne du lot (2 = première ligne après l'en-tête) */
    public function __construct(public int $importId, public int $debut = 2)
    {
        $this->onQueue(config('marketing.queue'));
    }

    public function handle(): void
    {
        $import = Import::find($this->importId);
        if (! $import || $import->estFini()) {
            return;
        }

        if ($import->statut !== 'en_cours') {
            $import->forceFill(['statut' => 'en_cours', 'demarre_at' => $import->demarre_at ?? now()])->save();
        }

        $lignes = ImportContacts::lire($import, $this->debut, self::TAILLE_LOT);

        $compteurs = ['importe' => 0, 'mis_a_jour' => 0, 'ignore' => 0, 'rejete' => 0];
        $rejets = [];
        $vus = [];

        foreach ($lignes as $i => $ligne) {
            [$resultat, $email, $raison] = ImportContacts::traiterLigne($import, $ligne, $vus);
            if ($resultat === 'vide') {
                continue;
            }
            $compteurs[$resultat]++;
            if ($raison) {
                $rejets[] = ['ligne' => $this->debut + $i, 'email' => $email, 'raison' => $raison];
            }
        }

        // Les lecteurs peuvent renvoyer des lignes vides au-delà des données : on ne compte
        // que les lignes du fichier (total_lignes = lignes après l'en-tête).
        $derniereLigne = $import->total_lignes + 1;
        $lignesDuLot = max(0, min(count($lignes), $derniereLigne - $this->debut + 1));

        DB::transaction(function () use ($import, $lignesDuLot, $compteurs, $rejets) {
            $import = Import::lockForUpdate()->find($import->id);
            $import->forceFill([
                'lignes_traitees' => min($import->total_lignes, $import->lignes_traitees + $lignesDuLot),
                'nb_importes' => $import->nb_importes + $compteurs['importe'],
                'nb_mis_a_jour' => $import->nb_mis_a_jour + $compteurs['mis_a_jour'],
                'nb_ignores' => $import->nb_ignores + $compteurs['ignore'],
                'nb_rejetes' => $import->nb_rejetes + $compteurs['rejete'],
                'rejets' => array_slice(array_merge($import->rejets ?? [], $rejets), 0, ImportContacts::REJETS_MAX),
            ])->save();
        });

        if (count($lignes) < self::TAILLE_LOT || $this->debut + self::TAILLE_LOT > $derniereLigne) {
            $this->terminer($import->fresh());

            return;
        }

        self::dispatch($this->importId, $this->debut + self::TAILLE_LOT);
    }

    public function failed(Throwable $e): void
    {
        $import = Import::find($this->importId);
        if (! $import) {
            return;
        }

        $import->forceFill([
            'statut' => 'echec',
            'erreur' => Str::limit($e->getMessage(), 1000),
            'termine_at' => now(),
        ])->save();
        $this->supprimerFichier($import);
    }

    private function terminer(Import $import): void
    {
        $import->forceFill([
            'statut' => 'termine',
            'lignes_traitees' => $import->total_lignes,
            'termine_at' => now(),
        ])->save();
        $this->supprimerFichier($import);
    }

    private function supprimerFichier(Import $import): void
    {
        if ($import->chemin) {
            Storage::disk('local')->delete($import->chemin);
        }
    }
}
