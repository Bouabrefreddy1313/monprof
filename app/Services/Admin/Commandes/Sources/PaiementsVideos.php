<?php

namespace App\Services\Admin\Commandes\Sources;

use App\Services\Admin\Commandes\Categorie;
use App\Services\Admin\Commandes\Source;
use App\Services\Admin\Commandes\Statut;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Achats de vidéos DCG / DSCG (paiement_videos).
 * Statuts en base : en_attente, complete, echec.
 */
class PaiementsVideos extends Source
{
    public function cle(): string { return 'videos'; }
    public function section(): string { return 'particuliers'; }
    public function nom(): string { return 'Achat de vidéo DCG / DSCG'; }
    protected function prefixe(): string { return 'VID'; }
    protected function table(): string { return 'paiement_videos'; }

    protected function requete(): Builder
    {
        return DB::table('paiement_videos')
            ->leftJoin('users', 'users.id', '=', 'paiement_videos.user_id')
            ->leftJoin('formation_videos', 'formation_videos.id', '=', 'paiement_videos.video_id')
            ->select('paiement_videos.*', 'users.name as user_nom', 'users.email as user_email',
                'formation_videos.titre as video_titre', 'formation_videos.formation_type as video_type');
    }

    protected function convertir(object $r): array
    {
        return $this->ligneCommune($r, [
            'categorie' => Categorie::VIDEOS,
            'categorie_libelle' => Categorie::libelle(Categorie::VIDEOS),
            'client' => $r->user_nom ?: '—',
            'email' => $r->user_email,
            'service' => trim(($r->video_type ? strtoupper($r->video_type) . ' – ' : '') . ($r->video_titre ?: 'Vidéo #' . $r->video_id)),
            'montant' => (float) $r->montant,
            'statut' => Statut::depuis($r->statut),
            'statut_brut' => $r->statut,
            'precisions' => collect([
                $r->methode_paiement ? 'Paiement : ' . $r->methode_paiement : null,
                $r->transaction_id ? 'Transaction ' . $r->transaction_id : null,
            ])->filter()->implode(' · ') ?: null,
            'details' => [
                'type_video' => $r->video_type ? strtoupper($r->video_type) : null,
                'methode' => $r->methode_paiement,
                'transaction' => $r->transaction_id,
            ],
        ]);
    }

    public function ecrireStatut(int $id, string $statut): void
    {
        $valeurs = ['statut' => match ($statut) {
            Statut::VALIDE => 'complete',
            Statut::ANNULE => 'echec',
            default => 'en_attente',
        }];
        if ($statut === Statut::VALIDE) {
            $valeurs['date_paiement'] = DB::raw('COALESCE(date_paiement, NOW())');
        }
        $this->maj($id, $valeurs);
    }

    public function champsModifiables(): array
    {
        return ['montant' => 'Montant (FCFA)', 'methode_paiement' => 'Méthode de paiement'];
    }
}
