<?php

namespace App\Services\Admin;

use App\Services\Admin\Ressources\Registre;

/**
 * Sidebar et onglets des rubriques du dashboard /admin : Tableau de bord, puis deux groupes
 * (Gestion commerciale : admin + commercial ; Gestion opérationnelle : admin), voir GROUPES.
 *
 * Une rubrique = un élément de la sidebar. Elle a soit une page propre (route), soit des onglets :
 *   ['ressource', cle, groupe?]                      : table gérée par le moteur générique (Registre)
 *   ['route', libellé, nom de route, params, groupe?] : page dédiée
 * Le groupe sert à séparer les onglets sur deux lignes (ex. Formations : Particuliers | Entreprises).
 *
 * Règle : les montants et la validation des paiements ne se trouvent que dans « Commandes – À traiter ».
 */
final class Menu
{
    /** cle => [libellé, icône, rôle minimum (null = toute l'équipe), route propre | onglets] */
    public static function rubriques(): array
    {
        $tarifs = 'Programmes et tarifs';

        return [
            'tableau' => ['Tableau de bord', 'grille', null, 'admin.accueil'],
            // ----- GESTION COMMERCIALE (admin + commercial)
            'commandes' => ['Commandes – À traiter', 'panier', null, 'admin.commandes.index'],
            'leads' => ['Nouveaux leads – À relancer', 'cible', null, [
                ['route', 'Leads SMS', 'admin.prospects.index', ['canal' => 'sms'], 'À relancer'],
                ['route', 'Leads e-mail', 'admin.prospects.index', ['canal' => 'email'], 'À relancer'],
                ['ressource', 'rappels', 'Listes'],
                ['ressource', 'newsletter', 'Listes'],
                ['route', 'Envoyer une campagne e-mail', 'admin.newsletter.campagne', [], 'Listes', 'admin'],
                ['ressource', 'notifications', 'Listes'],
            ]],
            'bons' => ['Bons', 'ticket', null, 'admin.bons.index'],
            // ----- GESTION OPÉRATIONNELLE (administrateurs)
            'soutien' => ['Soutien scolaire', 'livre', 'admin', [
                ['route', 'Primaire', 'admin.tarifs.index', ['rubrique' => 'soutien', 'niveau' => 'primaire'], $tarifs],
                ['route', 'Collège', 'admin.tarifs.index', ['rubrique' => 'soutien', 'niveau' => 'college'], $tarifs],
                ['route', 'Lycée', 'admin.tarifs.index', ['rubrique' => 'soutien', 'niveau' => 'lycee'], $tarifs],
                ['route', 'Les Petits Bilingues', 'admin.tarifs.index', ['rubrique' => 'bilingues'], $tarifs],
                ['ressource', 'bilingues-groupes', $tarifs],
                ['ressource', 'inscriptions-soutien', 'Suivi'],
                ['ressource', 'commandes-cours', 'Suivi'],
                ['ressource', 'demandes-soutien', 'Suivi'],
            ]],
            'formations' => ['Formations', 'chapeau', 'admin', [
                ['ressource', 'formations', 'Particuliers'], ['ressource', 'sous-formations', 'Particuliers'], ['ressource', 'cours', 'Particuliers'],
                ['ressource', 'reservations', 'Particuliers'], ['ressource', 'videos', 'Particuliers'], ['ressource', 'matieres', 'Particuliers'],
                ['ressource', 'lecons', 'Particuliers'],
                ['ressource', 'pro-domaines', 'Entreprises'], ['ressource', 'pro-formations', 'Entreprises'], ['ressource', 'pro-sous-formations', 'Entreprises'],
                ['ressource', 'pro-cours', 'Entreprises'], ['ressource', 'pro-catalogues', 'Entreprises'], ['ressource', 'pro-formateurs', 'Entreprises'],
                ['route', 'Demandes de devis', 'admin.devis.index', [], 'Entreprises'],
            ]],
            'activites' => ['Activités extrascolaires', 'grille', 'admin', [
                ['ressource', 'inscriptions-activites'],
                ['route', 'Feuille de présence', 'admin.activites.presences', []],
                ['ressource', 'progressions'],
                ['ressource', 'activites'],
                ['route', 'Tarifs des activités', 'admin.tarifs.index', ['rubrique' => 'activites']],
            ]],
            'clients' => ['Clients et utilisateurs', 'personnes', 'admin', 'admin.clients.index'],
            'avis' => ['Avis', 'etoile', 'admin', [['ressource', 'avis'], ['ressource', 'liens-evaluation']]],
            'telechargements' => ['Téléchargements', 'telechargement', 'admin', [
                ['ressource', 'telechargements'], ['ressource', 'telechargements-pdf'],
            ]],
            'statistiques' => ['Statistiques', 'graphique', 'admin', 'admin.statistiques'],
            'parametres' => ['Paramètres', 'reglages', 'admin', [
                ['route', 'Informations du site', 'admin.parametres.site', []],
                ['route', 'Comptes du dashboard', 'admin.comptes.index', []],
                ['ressource', 'paiement'],
                ['ressource', 'super-admins'],
                ['route', 'Diagnostic', 'admin.parametres.diagnostic', []],
                ['route', 'Liens utiles', 'admin.parametres.liens', []],
            ]],
        ];
    }

    /** Groupes de la sidebar : cle => [titre, sous-titre, rubriques]. Le tableau de bord est au-dessus des groupes. */
    public const GROUPES = [
        'commercial' => ['Gestion commerciale', 'Espace commercial', ['commandes', 'leads', 'bons']],
        'operationnel' => ['Gestion opérationnelle', 'Administration & Fonctionnement',
            ['soutien', 'formations', 'activites', 'avis', 'clients', 'telechargements', 'statistiques', 'parametres']],
    ];

    /**
     * Sidebar groupée pour ce membre : [['titre' => null|..., 'sous_titre' => ..., 'items' => [...]], ...].
     * Un groupe sans rubrique visible (ex. Gestion opérationnelle pour un commercial) n'apparaît pas du tout.
     */
    public static function groupes(Equipe $equipe): array
    {
        $items = collect(self::pour($equipe))->keyBy('cle');
        $groupes = [['titre' => null, 'sous_titre' => null, 'items' => $items->only('tableau')->values()->all()]];
        foreach (self::GROUPES as [$titre, $sousTitre, $cles]) {
            $visibles = collect($cles)->map(fn ($c) => $items->get($c))->filter()->values()->all();
            if ($visibles) {
                $groupes[] = ['titre' => $titre, 'sous_titre' => $sousTitre, 'items' => $visibles];
            }
        }

        return $groupes;
    }

    /** Rubriques visibles par ce membre de l'équipe (sidebar). */
    public static function pour(Equipe $equipe): array
    {
        $courante = self::rubriqueCourante();
        $items = [];
        foreach (self::rubriques() as $cle => [$libelle, $icone, $role, $cible]) {
            if ($role === 'admin' && ! $equipe->estAdmin()) {
                continue;
            }
            $onglets = is_array($cible) ? self::onglets($cle, $equipe) : [];
            $url = is_array($cible) ? ($onglets[0]['url'] ?? null) : route($cible);
            if (! $url) {
                continue;
            }
            $actif = $courante === $cle;
            $items[] = compact('cle', 'libelle', 'icone', 'url', 'actif');
        }

        return $items;
    }

    /** Onglets d'une rubrique visibles par ce membre de l'équipe. */
    public static function onglets(string $rubrique, Equipe $equipe): array
    {
        $cible = self::rubriques()[$rubrique][3] ?? null;
        if (! is_array($cible)) {
            return [];
        }

        $req = request();
        $onglets = [];
        foreach ($cible as $o) {
            switch ($o[0]) {
                case 'ressource':
                    $r = Registre::trouver($o[1]);
                    if (($r->role() === 'superadmin' && ! $equipe->estSuperAdmin()) || ! $r->existe()
                        || (! $equipe->estAdmin() && ! ($r->commercial ?? false))) {
                        continue 2;
                    }
                    $onglets[] = [
                        'libelle' => $r->titre(), 'groupe' => $o[2] ?? $r->groupe,
                        'url' => route('admin.ressources.index', $r->cle()),
                        'actif' => $req->routeIs('admin.ressources.*') && $req->route('ressource') === $r->cle(),
                    ];
                    break;
                case 'route':
                    if (($o[5] ?? null) === 'admin' && ! $equipe->estAdmin()) {
                        continue 2;
                    }
                    $onglets[] = [
                        'libelle' => $o[1], 'groupe' => $o[4] ?? null, 'url' => route($o[2], $o[3]),
                        'actif' => $req->routeIs(str_replace('.index', '.*', $o[2]))
                            && collect($o[3])->every(fn ($v, $k) => $req->route($k) === $v || $req->query($k) === $v
                                || ($k === 'canal' && $req->attributes->get('canal_lead') === $v)), // fiche d'un lead : onglet de son canal
                    ];
                    break;
            }
        }

        return $onglets;
    }

    /** Rubrique de la page affichée (pour la sidebar et les onglets). */
    public static function rubriqueCourante(): ?string
    {
        $req = request();

        return match (true) {
            $req->routeIs('admin.accueil') => 'tableau',
            $req->routeIs('admin.commandes.*') => 'commandes',
            $req->routeIs('admin.prospects.*', 'admin.leads.*', 'admin.newsletter.*', 'admin.notifications.*') => 'leads',
            $req->routeIs('admin.bons.*') => 'bons',
            $req->routeIs('admin.devis.*') => 'formations',
            $req->routeIs('admin.clients.*') => 'clients',
            $req->routeIs('admin.activites.*') => 'activites',
            $req->routeIs('admin.ressources.*') => rescue(fn () => Registre::trouver((string) $req->route('ressource'))->rubrique, null, false),
            $req->routeIs('admin.tarifs.*') => match ($req->route('rubrique')) {
                'activites' => 'activites',
                default => 'soutien',
            },
            $req->routeIs('admin.statistiques') => 'statistiques',
            $req->routeIs('admin.parametres.*', 'admin.comptes.*') => 'parametres',
            default => null,
        };
    }

    /** Liens utiles (anciennement dans le dashboard admin particuliers). */
    public static function liensUtiles(): array
    {
        return [
            ['AppSheet – Bibliothèque Formation', 'https://www.appsheet.com/start/933fa91a-f650-4656-baed-96af45dcc013?platform=desktop#appName=BIBLIFORMATIONPROFESSIONNELLEMPCM-201748984&vss=H4sIAAAAAAAAA6XOsQ7CIBgE4He5mSdgM9qhMa1DjYs4YPmbEFtoClUbwrtL1cZZHTny3X8BV023ysv6An4Mn9eWJnAEgf3UkwAXWFvjB9sKMIFSdq9wsytWeZlVAhHxxBbvyYGH7zj_7zqDVmS8bjQNc9csU8fbpe9ZpWAxiAzd6OW5pefgZGJMWWPr0ZE6pCk_THC5ye69NKqwKlU2snUUHze2GRllAQAA&view=DOMAINES'],
            ['AppSheet – VentePILOT', 'https://www.appsheet.com/start/510585af-da97-43cb-bbce-5c6727751961?platform=desktop#appName=VENTEETSTATCLIENTSENT-201748984&vss=H4sIAAAAAAAAA63PvwrCMBAG8FcpN-cJspYiIrooLsYhNlcIpknppdUS8u5e_YObix3z5fjddwlGi7d91PUV5Cl9XxucQEJScJg6VCAVlMHHPjgFQsFOt69whRRt8EVROos-UlHxEHa9JSQFGfJZfMyIBDL9T8rlWwqwhnPbWOxnf9bYfVv8PUsc_HIgC2iHqC8On8eykzNnTagHQnPkygtVpbWv7p32ZhsMr2m0I8wPR7EHx8kBAAA=&view=Gestion%20%20Clients%20Entreprises'],
            ['Tableau de bord des commandes (Lovable)', 'https://tableau-debord-commande.lovable.app'],
        ];
    }
}
