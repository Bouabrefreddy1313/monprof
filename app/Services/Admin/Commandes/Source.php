<?php

namespace App\Services\Admin\Commandes;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Une table de commandes (ou d'inscriptions, de réservations...) vue par le dashboard.
 *
 * Chaque source sait :
 *  - lire ses lignes et les mettre au format commun (voir ligne()) ;
 *  - écrire un statut harmonisé dans SA colonne avec SES valeurs ;
 *  - dire quels champs sont modifiables ;
 *  - supprimer une ligne.
 */
abstract class Source
{
    /** Identifiant utilisé dans les URL : /admin/commandes/{cle}/{id}. */
    abstract public function cle(): string;

    /** 'entreprises' ou 'particuliers'. */
    abstract public function section(): string;

    /** Nom lisible de la source (ex. « Inscriptions »). */
    abstract public function nom(): string;

    /** Préfixe du numéro de commande (ex. ENT-CMD). */
    abstract protected function prefixe(): string;

    /** Table principale. */
    abstract protected function table(): string;

    /** Lignes brutes (stdClass) avec les jointures utiles. */
    abstract protected function requete(): \Illuminate\Database\Query\Builder;

    /** Transforme une ligne brute en ligne commune. */
    abstract protected function convertir(object $r): array;

    /** Écrit un statut harmonisé (Statut::VALIDE...) dans la table. */
    abstract public function ecrireStatut(int $id, string $statut): void;

    /**
     * Champs modifiables : ['colonne' => 'Libellé', ...].
     * Seules ces colonnes sont acceptées par le formulaire « Modifier ».
     */
    public function champsModifiables(): array
    {
        return [];
    }

    /** @return Collection<int, array> */
    public function lignes(): Collection
    {
        return $this->requete()->get()->map(fn ($r) => $this->convertir($r));
    }

    public function ligne(int $id): ?array
    {
        $r = $this->requete()->where($this->table() . '.id', $id)->first();

        return $r ? $this->convertir($r) : null;
    }

    /** Enregistrement complet (toutes les colonnes de la table), pour la page « Voir ». */
    public function brut(int $id): ?object
    {
        return DB::table($this->table())->where('id', $id)->first();
    }

    public function modifier(int $id, array $valeurs): void
    {
        $autorisees = array_intersect_key($valeurs, $this->champsModifiables());

        if ($autorisees) {
            DB::table($this->table())->where('id', $id)->update($autorisees + $this->horodatage());
        }
    }

    public function supprimer(int $id): void
    {
        DB::table($this->table())->where('id', $id)->delete();
    }

    /** Met à jour updated_at si la table en a un. */
    protected function horodatage(): array
    {
        return \Illuminate\Support\Facades\Schema::hasColumn($this->table(), 'updated_at') ? ['updated_at' => now()] : [];
    }

    protected function maj(int $id, array $valeurs): void
    {
        DB::table($this->table())->where('id', $id)->update($valeurs + $this->horodatage());
    }

    /**
     * Format commun d'une ligne du tableau des commandes.
     * Les clés absentes sont complétées avec des valeurs neutres.
     */
    protected function ligneCommune(object $r, array $valeurs): array
    {
        return array_merge([
            'source' => $this->cle(),
            'source_nom' => $this->nom(),
            'id' => (int) $r->id,
            // Numéro lisible : préfixe, année de la commande, numéro (ex. INS-2026-0042)
            'numero' => $this->prefixe() . '-' . (isset($r->created_at) && $r->created_at ? substr((string) $r->created_at, 0, 4) . '-' : '')
                . str_pad((string) $r->id, 4, '0', STR_PAD_LEFT),
            'section' => $this->section(),
            'categorie' => null,
            'categorie_libelle' => null,
            'client' => '—',
            'entreprise' => null,
            'email' => null,
            'telephone' => null,
            'service' => '—',
            'montant' => 0.0,
            'statut' => Statut::ATTENTE,
            'statut_brut' => null,
            'date' => isset($r->created_at) && $r->created_at ? \Illuminate\Support\Carbon::parse($r->created_at) : null,
            'participants' => null,
            'precisions' => null,
            // Colonnes spécifiques des sous-onglets (voir Categorie::COLONNES)
            'details' => [],
        ], $valeurs);
    }

    /** Extrait un montant d'un texte libre (« 25 000 FCFA » -> 25000). */
    protected static function montantTexte(?string $texte): float
    {
        if ($texte === null || trim($texte) === '') {
            return 0.0;
        }
        if (is_numeric($texte)) {
            return (float) $texte;
        }
        $chiffres = preg_replace('/[^\d]/', '', $texte);

        return $chiffres === '' ? 0.0 : (float) $chiffres;
    }

    protected static function nomComplet(?string ...$parties): string
    {
        $nom = trim(implode(' ', array_filter($parties, fn ($p) => $p !== null && trim($p) !== '')));

        return $nom !== '' ? $nom : '—';
    }
}
