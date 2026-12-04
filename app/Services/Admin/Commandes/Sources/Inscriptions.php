<?php

namespace App\Services\Admin\Commandes\Sources;

use App\Services\Admin\Commandes\Categorie;
use App\Services\Admin\Commandes\Source;
use App\Services\Admin\Commandes\Statut;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Inscriptions de l'espace particuliers (soutien scolaire, Petits Bilingues, sport, musique...).
 * Statuts en base : en_attente, contacte, confirme, annule.
 */
class Inscriptions extends Source
{
    public function cle(): string { return 'inscriptions'; }
    public function section(): string { return 'particuliers'; }
    public function nom(): string { return 'Inscription'; }
    protected function prefixe(): string { return 'INS'; }
    protected function table(): string { return 'inscriptions'; }

    protected function requete(): Builder
    {
        return DB::table('inscriptions')->select('inscriptions.*');
    }

    protected function convertir(object $r): array
    {
        $categorie = Categorie::depuisActivite($r->activite);
        $enfant = $r->nom_enfant ? trim($r->nom_enfant . ($r->age_enfant ? ' (' . $r->age_enfant . ' ans)' : '')) : null;

        // « Programme Ivoirien - Primaire » -> programme + niveau ;
        // « Petits Bilingues - Groupe 1 (4-6 ans) - Hebdomadaire - 6 mois » -> groupe + formule
        $activite = (string) $r->activite;
        $niveau = Categorie::niveau($activite);
        $morceaux = array_map('trim', explode(' - ', $activite));
        $programme = collect($morceaux)->reject(fn ($m) => Categorie::niveau($m) !== null && mb_strlen($m) <= 12)->implode(' - ');
        preg_match('/Groupe\s*\d+\s*(\([^)]*\))?/u', $activite, $groupe);
        $formule = trim((string) preg_replace(['/^Petits Bilingues\s*-\s*/iu', '/Groupe\s*\d+\s*(\([^)]*\))?\s*-?\s*/u'], '', $activite));

        $details = [
            'eleve' => $enfant,
            'niveau' => $niveau,
            'programme' => Categorie::lisible($programme ?: $activite),
            'groupe' => $groupe[0] ?? null,
            'formule' => Categorie::lisible($formule),
            'lieu' => Categorie::lieu($r->lieu),
            'jours' => Categorie::jours($r->jours, $r->horaire),
        ];

        return $this->ligneCommune($r, [
            'categorie' => $categorie,
            'categorie_libelle' => Categorie::libelle($categorie),
            'client' => $r->nom_parent ?: '—',
            'email' => $r->email,
            'telephone' => $r->telephone,
            'service' => $r->activite ?: 'Inscription',
            'montant' => (float) ($r->prix_formule ?: $r->frais_reservation),
            'statut' => $r->statut === 'contacte' ? Statut::ATTENTE : Statut::depuis($r->statut),
            'statut_brut' => $r->statut,
            'precisions' => collect([
                $enfant ? 'Enfant : ' . $enfant : null,
                $r->type_paiement ? 'Paiement ' . $r->type_paiement : null,
                $r->statut === 'contacte' ? 'Déjà contacté' : null,
            ])->filter()->implode(' · ') ?: null,
            'details' => $details,
        ]);
    }

    public function ecrireStatut(int $id, string $statut): void
    {
        $valeurs = ['statut' => match ($statut) {
            Statut::VALIDE => 'confirme',
            Statut::ANNULE => 'annule',
            default => 'en_attente',
        }];
        if ($statut === Statut::VALIDE) {
            $valeurs['date_paiement'] = DB::raw('COALESCE(date_paiement, NOW())');
        }
        $this->maj($id, $valeurs);
    }

    public function champsModifiables(): array
    {
        return ['nom_parent' => 'Nom du parent', 'nom_enfant' => "Nom de l'enfant", 'age_enfant' => "Âge de l'enfant",
            'email' => 'E-mail', 'telephone' => 'Téléphone', 'activite' => 'Activité', 'lieu' => 'Lieu',
            'jours' => 'Jours', 'horaire' => 'Horaire', 'prix_formule' => 'Prix de la formule (FCFA)',
            'notes_admin' => 'Notes internes'];
    }
}
