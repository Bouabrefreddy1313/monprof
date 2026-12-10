<?php

namespace App\Services\Marketing;

use App\Imports\Marketing\LignesImport;
use App\Models\Marketing\Contact;
use App\Models\Marketing\Import;
use App\Models\Marketing\Sequence;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as TypeExcel;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

/**
 * Import de contacts : lecture du fichier et traitement des lignes.
 */
class ImportContacts
{
    /** Champs proposés dans la correspondance des colonnes. */
    public const CHAMPS = [
        'email' => 'E-mail (obligatoire)',
        'prenom' => 'Prénom',
        'nom' => 'Nom',
        'telephone' => 'Téléphone',
        'entreprise' => 'Entreprise',
        'poste' => 'Poste',
        'ville' => 'Ville',
        'custom' => 'Champ personnalisé',
        'ignorer' => 'Ignorer cette colonne',
    ];

    /** Longueur maximale des colonnes de mkt_contacts. */
    private const LONGUEURS = ['prenom' => 100, 'nom' => 100, 'telephone' => 50, 'entreprise' => 150, 'poste' => 150, 'ville' => 100];

    /** Nombre maximum de lignes rejetées conservées dans le rapport. */
    public const REJETS_MAX = 10000;

    /** @var array<int, Sequence|null> séquences déjà chargées pendant le lot */
    private static array $sequences = [];

    // ================= Lecture du fichier

    /** Type de lecteur maatwebsite selon l'extension du fichier stocké. */
    public static function typeLecteur(string $chemin): string
    {
        return Str::lower(pathinfo($chemin, PATHINFO_EXTENSION)) === 'xlsx' ? TypeExcel::XLSX : TypeExcel::CSV;
    }

    /**
     * Prépare un CSV envoyé : le convertit en UTF-8 (Excel Windows : Windows-1252, Excel Mac : Mac Roman)
     * et détecte le séparateur (Excel français : « ; »).
     */
    public static function reglagesCsv(string $chemin): array
    {
        if (self::typeLecteur($chemin) !== TypeExcel::CSV) {
            return [];
        }

        $fichier = Storage::disk('local')->path($chemin);
        $contenu = preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($fichier));
        $encodage = self::encodage($contenu);

        if ($encodage !== 'UTF-8') {
            $converti = @iconv($encodage, 'UTF-8//TRANSLIT', $contenu);
            $contenu = $converti !== false ? $converti : mb_convert_encoding($contenu, 'UTF-8', 'Windows-1252');
        }
        file_put_contents($fichier, $contenu);

        $premiereLigne = strtok($contenu, "\r\n") ?: '';
        $separateurs = [';' => 0, ',' => 0, "\t" => 0, '|' => 0];
        foreach (array_keys($separateurs) as $separateur) {
            $separateurs[$separateur] = substr_count($premiereLigne, $separateur);
        }
        arsort($separateurs);

        return [
            'delimiter' => array_key_first($separateurs),
            'input_encoding' => 'UTF-8',
            'encodage_origine' => $encodage,
        ];
    }

    /**
     * Encodage d'un CSV : UTF-8, sinon Mac Roman ou Windows-1252.
     * En Mac Roman, les lettres accentuées françaises (é, è, à, ç, É…) et l'espace insécable d'Excel Mac
     * sont entre 0x80 et 0x9F (+ 0xCA) ; en Windows-1252 elles sont entre 0xC0 et 0xFF.
     */
    private static function encodage(string $octets): string
    {
        if (mb_check_encoding($octets, 'UTF-8')) {
            return 'UTF-8';
        }

        $mac = preg_match_all('/[\x80-\x9F\xCA]/', $octets);
        $windows = preg_match_all('/[\xC0-\xC9\xCB-\xFF]/', $octets);

        return $mac > $windows ? 'MACINTOSH' : 'WINDOWS-1252';
    }

    /**
     * Lit $nombre lignes à partir de la ligne $debut (1 = première ligne du fichier).
     *
     * @return array<int, array<int, string|null>>
     */
    public static function lire(Import $import, int $debut, int $nombre): array
    {
        $lignes = Excel::toArray(
            new LignesImport($debut, $nombre, $import->option('csv', [])),
            $import->chemin,
            'local',
            self::typeLecteur($import->chemin)
        )[0] ?? [];

        // Espaces (y compris insécables, fréquentes dans les exports Excel) retirées en bord de cellule.
        return array_map(fn ($ligne) => array_map(
            fn ($valeur) => $valeur === null ? null : preg_replace('/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', (string) $valeur),
            $ligne
        ), $lignes);
    }

    /** Nombre de lignes du fichier, en-tête comprise. */
    public static function compterLignes(Import $import): int
    {
        $chemin = Storage::disk('local')->path($import->chemin);

        if (self::typeLecteur($import->chemin) === TypeExcel::XLSX) {
            $lecteur = new Xlsx();
        } else {
            $lecteur = new Csv();
            $lecteur->setDelimiter($import->option('csv.delimiter', ','));
            $lecteur->setInputEncoding($import->option('csv.input_encoding', 'UTF-8'));
        }

        return (int) ($lecteur->listWorksheetInfo($chemin)[0]['totalRows'] ?? 0);
    }

    /** Correspondance proposée d'après le nom des colonnes. */
    public static function devinerChamp(string $entete): string
    {
        $cle = Str::of($entete)->ascii()->lower()->replaceMatches('/[^a-z]/', '')->toString();

        return match (true) {
            in_array($cle, ['email', 'mail', 'courriel', 'adresseemail', 'adressemail', 'emailaddress'], true) => 'email',
            in_array($cle, ['prenom', 'firstname', 'prenoms'], true) => 'prenom',
            in_array($cle, ['nom', 'lastname', 'name', 'nomdefamille'], true) => 'nom',
            in_array($cle, ['telephone', 'tel', 'phone', 'mobile', 'portable', 'contact', 'whatsapp'], true) => 'telephone',
            in_array($cle, ['entreprise', 'societe', 'company', 'organisation', 'structure', 'etablissement'], true) => 'entreprise',
            in_array($cle, ['poste', 'fonction', 'jobtitle', 'titre', 'job'], true) => 'poste',
            in_array($cle, ['ville', 'city', 'commune', 'localite'], true) => 'ville',
            default => 'ignorer',
        };
    }

    // ================= Traitement

    /**
     * Traite une ligne du fichier et renvoie le résultat : importe, mis_a_jour, ignore ou rejete.
     *
     * @param  array<int, string|null>  $ligne
     * @param  array<string, true>  $vus  e-mails déjà rencontrés dans ce lot
     * @return array{0: string, 1: ?string, 2: ?string}  [résultat, e-mail, raison]
     */
    public static function traiterLigne(Import $import, array $ligne, array &$vus): array
    {
        if (collect($ligne)->filter(fn ($v) => $v !== null && $v !== '')->isEmpty()) {
            return ['vide', null, null];
        }

        $donnees = [];
        $personnalises = [];
        foreach ($import->correspondance as $index => $champ) {
            $valeur = $ligne[$index] ?? null;
            if ($valeur === null || $valeur === '' || $champ === 'ignorer') {
                continue;
            }
            if ($champ === 'custom') {
                $cle = trim((string) ($import->entetes[$index] ?? '')) ?: 'Colonne ' . ($index + 1);
                $personnalises[$cle] = Str::limit($valeur, 500, '');
            } elseif ($champ === 'email') {
                $donnees['email'] = Contact::normaliserEmail($valeur);
            } else {
                $donnees[$champ] = mb_substr($valeur, 0, self::LONGUEURS[$champ] ?? 150);
            }
        }

        $email = $donnees['email'] ?? '';
        if ($email === '') {
            return ['rejete', null, 'E-mail manquant'];
        }
        if (mb_strlen($email) > 191 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['rejete', $email, 'E-mail invalide'];
        }
        if (isset($vus[$email])) {
            return ['ignore', $email, 'Doublon dans le fichier'];
        }
        $vus[$email] = true;

        $contact = Contact::withTrashed()->where('email', $email)->first();

        // Règle absolue : un contact désabonné n'est jamais réimporté.
        if ($contact && $contact->statut === 'desabonne') {
            return ['ignore', $email, 'Contact désabonné : jamais réimporté'];
        }

        if (! $contact) {
            $contact = Contact::create(array_merge($donnees, [
                'source' => 'import',
                'statut' => 'abonne',
                'custom_fields' => $personnalises ?: null,
            ]));
            self::associer($import, $contact);

            return ['importe', $email, null];
        }

        // Contact supprimé auparavant : on le restaure avec les nouvelles informations.
        if ($contact->trashed()) {
            $contact->restore();
            self::mettreAJour($contact, $donnees, $personnalises);
            self::associer($import, $contact);

            return ['mis_a_jour', $email, null];
        }

        switch ($import->option('doublons', 'ignorer')) {
            case 'mettre_a_jour':
                self::mettreAJour($contact, $donnees, $personnalises);
                self::associer($import, $contact);

                return ['mis_a_jour', $email, null];

            case 'tags_seulement':
                self::associer($import, $contact);

                return ['mis_a_jour', $email, null];

            default:
                return ['ignore', $email, 'Contact déjà présent'];
        }
    }

    private static function mettreAJour(Contact $contact, array $donnees, array $personnalises): void
    {
        unset($donnees['email']);
        $contact->fill($donnees);
        if ($personnalises) {
            $contact->custom_fields = array_merge($contact->custom_fields ?? [], $personnalises);
        }
        $contact->save();
    }

    private static function associer(Import $import, Contact $contact): void
    {
        // Les nouveaux tags et listes déclenchent les séquences qui leur sont liées.
        if ($tags = $import->option('tags', [])) {
            EnvoiSequences::tagsAjoutes([$contact->id], $contact->tags()->syncWithoutDetaching($tags)['attached']);
        }
        if ($listes = $import->option('listes', [])) {
            EnvoiSequences::listesRejointes([$contact->id], $contact->listes()->syncWithoutDetaching($listes)['attached']);
        }

        // Séquence à démarrer choisie à l'étape « Options » de l'import.
        if ($sequenceId = $import->option('sequence_id')) {
            self::$sequences[$sequenceId] ??= Sequence::find($sequenceId);
            if (self::$sequences[$sequenceId]) {
                EnvoiSequences::inscrire($contact, self::$sequences[$sequenceId], 'import');
            }
        }
    }
}
