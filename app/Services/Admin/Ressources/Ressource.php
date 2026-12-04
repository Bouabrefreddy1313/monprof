<?php

namespace App\Services\Admin\Ressources;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Une table gérée par le dashboard (liste, recherche, filtres, ajout, modification, suppression, export).
 *
 * Définie par un tableau dans Registre::definitions(). Clés principales :
 *   cle, rubrique, titre, singulier, table
 *   colonnes   : [colonne => [label, type, ...]]  colonnes du tableau (types : texte, nombre, fcfa, date, bool, image, email, relation, badge, lien)
 *   champs     : [colonne => [label, type, regles, ...]] champs du formulaire (types : texte, zone, nombre, email, select, multi, bool, date, image, fichier, motdepasse, recherche, lignes)
 *   recherche  : colonnes cherchées par la barre de recherche
 *   filtres    : [colonne => [label, options]]
 *   tri        : [colonne, asc|desc]
 *   base       : fn (Builder $q) => restriction permanente (ex. role = commercial)
 *   avant      : fn (array $valeurs, ?object $existant) => array (valeurs calculées : slug, ordre...)
 *   liens      : fn (object $ligne) => [[libellé, url, icône]] (liens supplémentaires d'une ligne)
 *   resume     : fn () => [[libellé, valeur]] (cartes de chiffres au-dessus de la liste)
 *   ajout / modification / suppression : bool ; suppression réservée aux admins
 *   role       : null (toute l'équipe admin) | 'superadmin'
 */
class Ressource
{
    public function __construct(public readonly array $def)
    {
    }

    public function __get(string $cle): mixed
    {
        return $this->def[$cle] ?? null;
    }

    public function cle(): string { return $this->def['cle']; }
    public function table(): string { return $this->def['table']; }
    public function titre(): string { return $this->def['titre']; }
    public function singulier(): string { return $this->def['singulier'] ?? Str::singular(mb_strtolower($this->def['titre'])); }
    public function colonnes(): array { return $this->def['colonnes'] ?? []; }
    public function champs(): array { return $this->def['champs'] ?? []; }
    public function filtres(): array { return $this->def['filtres'] ?? []; }
    public function peutAjouter(): bool { return ($this->def['ajout'] ?? true) && $this->champs(); }
    public function peutModifier(): bool { return ($this->def['modification'] ?? true) && $this->champs(); }
    public function peutSupprimer(): bool { return $this->def['suppression'] ?? true; }
    public function role(): ?string { return $this->def['role'] ?? null; }

    public function existe(): bool
    {
        return Schema::hasTable($this->table());
    }

    /** Requête de base (avec la restriction permanente éventuelle). */
    public function requete(): Builder
    {
        $q = DB::table($this->table());
        if ($base = $this->def['base'] ?? null) {
            $base($q);
        }

        return $q;
    }

    /** Liste filtrée, triée, paginée. */
    public function lister(array $filtres, int $parPage = 20)
    {
        $q = $this->requete()->select($this->table() . '.*');

        $texte = trim((string) ($filtres['q'] ?? ''));
        if ($texte !== '' && ($cols = $this->def['recherche'] ?? [])) {
            $q->where(function ($w) use ($cols, $texte) {
                foreach ($cols as $col) {
                    $w->orWhere($this->table() . '.' . $col, 'like', '%' . $texte . '%');
                }
                if (ctype_digit($texte)) {
                    $w->orWhere($this->table() . '.id', (int) $texte);
                }
            });
        }

        foreach ($this->filtres() as $col => $f) {
            $v = $filtres['f'][$col] ?? null;
            if ($v !== null && $v !== '') {
                ($f['requete'] ?? null)
                    ? $f['requete']($q, $v)
                    : $q->where($this->table() . '.' . $col, $v);
            }
        }

        [$triDefaut, $sensDefaut] = $this->def['tri'] ?? ['id', 'desc'];
        $tri = in_array($filtres['tri'] ?? null, array_keys($this->colonnes()), true) && ! ($this->colonnes()[$filtres['tri']]['calcule'] ?? false)
            ? $filtres['tri'] : $triDefaut;
        $sens = in_array($filtres['sens'] ?? null, ['asc', 'desc'], true) ? $filtres['sens'] : $sensDefaut;
        $q->orderBy($this->table() . '.' . $tri, $sens);

        return $q->paginate($parPage)->withQueryString();
    }

    public function trouver(int $id): ?object
    {
        return $this->requete()->where($this->table() . '.id', $id)->first();
    }

    /** Libellés des lignes liées (colonnes « relation »), chargés en une requête par relation. */
    public function relations(Collection $lignes): array
    {
        $libelles = [];
        foreach ($this->colonnes() + $this->champs() as $col => $c) {
            if (! isset($c['relation'])) {
                continue;
            }
            [$table, $affiche] = $c['relation'];
            $ids = $lignes->pluck($col)->filter()->unique()->values();
            $libelles[$col] = $ids->isEmpty() ? [] : DB::table($table)->whereIn('id', $ids)->pluck($affiche, 'id')->all();
        }

        return $libelles;
    }

    /** Options d'un champ select / multi / filtre. */
    public static function options(array $c): array
    {
        $o = $c['options'] ?? [];

        return $o instanceof \Closure ? $o() : $o;
    }

    /** Règles de validation du formulaire (ajout ou modification). */
    public function regles(?object $existant): array
    {
        $regles = [];
        foreach ($this->champs() as $col => $c) {
            if (($c['type'] ?? 'texte') === 'lecture') {
                continue;
            }
            $r = $c['regles'] ?? 'nullable';
            $r = is_array($r) ? $r : explode('|', $r);
            // Fichiers et mots de passe : facultatifs en modification (on garde l'existant si vide)
            if ($existant && in_array($c['type'] ?? '', ['image', 'fichier', 'motdepasse'], true)) {
                $r = array_map(fn ($x) => $x === 'required' ? 'nullable' : $x, $r);
            }
            // unique:table,colonne -> ignorer la ligne modifiée
            $r = array_map(fn ($x) => is_string($x) && $existant && str_starts_with($x, 'unique:') && substr_count($x, ',') === 1
                ? $x . ',' . $existant->id : $x, $r);
            if (($c['type'] ?? '') === 'multi') {
                $regles[$col . '.*'] = ['string'];
                $r = array_values(array_diff($r, ['string']));
                $r[] = 'array';
            }
            $regles[$col] = $r;
        }

        return $regles;
    }

    /** Valeurs à enregistrer à partir de la requête validée. */
    public function valeurs(Request $request, array $valides, ?object $existant): array
    {
        $valeurs = [];
        foreach ($this->champs() as $col => $c) {
            $type = $c['type'] ?? 'texte';
            if ($type === 'lecture') {
                continue;
            }
            switch ($type) {
                case 'bool':
                    $valeurs[$col] = $request->boolean($col);
                    break;
                case 'multi':
                    $valeurs[$col] = implode(',', $valides[$col] ?? []) ?: ($c['defaut'] ?? null);
                    break;
                case 'lignes':
                    $lignes = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($valides[$col] ?? '')))));
                    $valeurs[$col] = ($c['json'] ?? false) ? json_encode($lignes, JSON_UNESCAPED_UNICODE) : implode("\n", $lignes);
                    break;
                case 'motdepasse':
                    if (! empty($valides[$col])) {
                        $valeurs[$col] = Hash::make($valides[$col]);
                    }
                    break;
                case 'image':
                case 'fichier':
                    $fichier = $request->file($col);
                    if ($fichier instanceof UploadedFile) {
                        $chemin = $fichier->store($c['dossier'] ?? 'uploads', 'public');
                        $valeurs[$col] = ($c['stockage'] ?? 'chemin') === 'nom' ? basename($chemin) : $chemin;
                        if ($existant && $existant->$col) {
                            $this->supprimerFichier($c, $existant->$col);
                        }
                    } elseif ($request->boolean($col . '_supprimer') && $existant) {
                        $this->supprimerFichier($c, $existant->$col);
                        $valeurs[$col] = null;
                    }
                    break;
                default:
                    if (array_key_exists($col, $valides)) {
                        $valeurs[$col] = $valides[$col];
                    }
            }
        }

        if ($avant = $this->def['avant'] ?? null) {
            $valeurs = $avant($valeurs, $existant);
        }

        return $valeurs;
    }

    public function creer(array $valeurs): int
    {
        return DB::table($this->table())->insertGetId($valeurs + $this->horodatage(true) + ($this->def['valeurs_creation'] ?? []));
    }

    public function maj(int $id, array $valeurs): void
    {
        DB::table($this->table())->where('id', $id)->update($valeurs + $this->horodatage(false));
    }

    public function supprimer(object $ligne): void
    {
        foreach ($this->champs() as $col => $c) {
            if (in_array($c['type'] ?? '', ['image', 'fichier'], true) && ! empty($ligne->$col)) {
                $this->supprimerFichier($c, $ligne->$col);
            }
        }
        DB::table($this->table())->where('id', $ligne->id)->delete();
    }

    /** URL publique d'un fichier stocké. */
    public static function urlFichier(array $c, ?string $valeur): ?string
    {
        if (! $valeur) {
            return null;
        }
        if (Str::startsWith($valeur, ['http://', 'https://', '/'])) {
            return $valeur;
        }
        $chemin = ($c['stockage'] ?? 'chemin') === 'nom' ? trim(($c['dossier'] ?? ''), '/') . '/' . $valeur : $valeur;

        return asset('storage/' . $chemin);
    }

    private function supprimerFichier(array $c, ?string $valeur): void
    {
        if (! $valeur || Str::startsWith($valeur, ['http://', 'https://', '/'])) {
            return;
        }
        $chemin = ($c['stockage'] ?? 'chemin') === 'nom' ? trim(($c['dossier'] ?? ''), '/') . '/' . $valeur : $valeur;
        Storage::disk('public')->delete($chemin);
    }

    private function horodatage(bool $creation): array
    {
        $cols = Schema::getColumnListing($this->table());
        $v = [];
        if (in_array('updated_at', $cols, true)) {
            $v['updated_at'] = now();
        }
        if ($creation && in_array('created_at', $cols, true)) {
            $v['created_at'] = now();
        }

        return $v;
    }

    /** Valeur lisible d'une cellule (export CSV, page « Voir »). */
    public function texte(object $ligne, string $col, array $c, array $relations): string
    {
        $v = $ligne->$col ?? null;
        if (isset($c['valeur'])) {
            return strip_tags((string) $c['valeur']($ligne));
        }

        return match ($c['type'] ?? 'texte') {
            'bool' => $v ? 'Oui' : 'Non',
            'fcfa' => $v === null ? '' : number_format((float) $v, 0, ',', ' '),
            'date' => $v ? \Illuminate\Support\Carbon::parse($v)->format('d/m/Y H:i') : '',
            'relation' => (string) ($relations[$col][$v] ?? $v),
            'badge', 'select' => (string) (Arr::get(self::options($c), $v) ?? $v),
            default => is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE),
        };
    }
}
