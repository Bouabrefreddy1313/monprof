<?php

namespace App\Services\Marketing;

/**
 * Modèles des pages de tunnel : champs à remplir dans le dashboard et contenu d'exemple.
 *
 * Types de champ : texte, textarea, riche (éditeur), image, video (YouTube), url, liste (répéteur de lignes),
 * repeteur (sous-champs : texte, textarea, image).
 */
class ModelesTunnel
{
    public const MODELES = [
        'capture' => [
            'A' => ['nom' => 'Modèle A – Image + formulaire', 'description' => 'Titre et sous-titre, image à gauche, formulaire à droite.'],
            'B' => ['nom' => 'Modèle B – Centré avec vidéo', 'description' => 'Page centrée, vidéo YouTube facultative au-dessus du formulaire.'],
        ],
        'vente' => [
            'A' => ['nom' => 'Modèle A – Essentiel', 'description' => 'Accroche, bénéfices, témoignages, prix, bouton d\'action, FAQ.'],
            'B' => ['nom' => 'Modèle B – Version longue', 'description' => 'Vidéo, introduction, plusieurs sections détaillées, puis l\'offre.'],
        ],
        'remerciement' => [
            'A' => ['nom' => 'Modèle A – Confirmation', 'description' => 'Message de confirmation et prochaine étape.'],
            'B' => ['nom' => 'Modèle B – Vidéo + WhatsApp', 'description' => 'Message, vidéo et bouton WhatsApp.'],
        ],
    ];

    private const TEMOIGNAGES = [
        'type' => 'repeteur', 'libelle' => 'Témoignages', 'ajout' => 'Ajouter un témoignage',
        'champs' => [
            'nom' => ['type' => 'texte', 'libelle' => 'Nom'],
            'role' => ['type' => 'texte', 'libelle' => 'Qualité (ex. Maman d\'élève en 3e)'],
            'texte' => ['type' => 'textarea', 'libelle' => 'Témoignage'],
            'photo' => ['type' => 'image', 'libelle' => 'Photo (facultatif)'],
        ],
    ];

    private const FAQ = [
        'type' => 'repeteur', 'libelle' => 'Questions fréquentes (FAQ)', 'ajout' => 'Ajouter une question',
        'champs' => [
            'question' => ['type' => 'texte', 'libelle' => 'Question'],
            'reponse' => ['type' => 'textarea', 'libelle' => 'Réponse'],
        ],
    ];

    /** Champs de contenu de chaque modèle, regroupés par blocs. */
    public static function champs(string $type, string $modele): array
    {
        $prix = [
            'prix' => ['type' => 'texte', 'libelle' => 'Prix', 'aide' => 'ex. 25 000 FCFA / mois'],
            'prix_barre' => ['type' => 'texte', 'libelle' => 'Ancien prix barré (facultatif)'],
            'prix_mention' => ['type' => 'texte', 'libelle' => 'Mention sous le prix', 'aide' => 'ex. Sans engagement · Premier cours offert'],
            'bouton_texte' => ['type' => 'texte', 'libelle' => 'Texte du bouton'],
            'garantie' => ['type' => 'texte', 'libelle' => 'Garantie / réassurance (facultatif)'],
        ];

        return match ("{$type}-{$modele}") {
            'capture-A' => [
                'En-tête' => [
                    'surtitre' => ['type' => 'texte', 'libelle' => 'Surtitre'],
                    'titre' => ['type' => 'texte', 'libelle' => 'Titre principal'],
                    'sous_titre' => ['type' => 'riche', 'libelle' => 'Sous-titre'],
                    'image' => ['type' => 'image', 'libelle' => 'Image (à gauche)', 'aide' => 'Format portrait ou carré, 1 200 px de large suffisent.'],
                    'puces' => ['type' => 'liste', 'libelle' => 'Points clés', 'ajout' => 'Ajouter un point'],
                ],
                'Formulaire' => [
                    'formulaire_titre' => ['type' => 'texte', 'libelle' => 'Titre du formulaire'],
                    'bouton_texte' => ['type' => 'texte', 'libelle' => 'Texte du bouton'],
                    'mention' => ['type' => 'texte', 'libelle' => 'Mention sous le bouton'],
                ],
            ],
            'capture-B' => [
                'En-tête' => [
                    'surtitre' => ['type' => 'texte', 'libelle' => 'Surtitre'],
                    'titre' => ['type' => 'texte', 'libelle' => 'Titre principal'],
                    'sous_titre' => ['type' => 'riche', 'libelle' => 'Sous-titre'],
                    'video' => ['type' => 'video', 'libelle' => 'Vidéo YouTube (facultatif)', 'aide' => 'Lien YouTube, ex. https://www.youtube.com/watch?v=…'],
                ],
                'Formulaire' => [
                    'formulaire_titre' => ['type' => 'texte', 'libelle' => 'Titre du formulaire'],
                    'bouton_texte' => ['type' => 'texte', 'libelle' => 'Texte du bouton'],
                    'mention' => ['type' => 'texte', 'libelle' => 'Mention sous le bouton'],
                ],
            ],
            'vente-A' => [
                'Accroche' => [
                    'surtitre' => ['type' => 'texte', 'libelle' => 'Surtitre'],
                    'titre' => ['type' => 'texte', 'libelle' => 'Accroche'],
                    'sous_titre' => ['type' => 'riche', 'libelle' => 'Sous-titre'],
                    'image' => ['type' => 'image', 'libelle' => 'Image principale'],
                ],
                'Bénéfices et preuves' => [
                    'benefices_titre' => ['type' => 'texte', 'libelle' => 'Titre des bénéfices'],
                    'benefices' => ['type' => 'liste', 'libelle' => 'Bénéfices', 'ajout' => 'Ajouter un bénéfice'],
                    'temoignages' => self::TEMOIGNAGES,
                ],
                'Offre' => $prix,
                'FAQ' => ['faq' => self::FAQ],
            ],
            'vente-B' => [
                'Accroche' => [
                    'surtitre' => ['type' => 'texte', 'libelle' => 'Surtitre'],
                    'titre' => ['type' => 'texte', 'libelle' => 'Accroche'],
                    'sous_titre' => ['type' => 'riche', 'libelle' => 'Sous-titre'],
                    'video' => ['type' => 'video', 'libelle' => 'Vidéo YouTube (facultatif)'],
                    'image' => ['type' => 'image', 'libelle' => 'Image (si pas de vidéo)'],
                ],
                'Contenu' => [
                    'intro' => ['type' => 'riche', 'libelle' => 'Introduction (le problème, la promesse)'],
                    'sections' => [
                        'type' => 'repeteur', 'libelle' => 'Sections', 'ajout' => 'Ajouter une section',
                        'champs' => [
                            'titre' => ['type' => 'texte', 'libelle' => 'Titre'],
                            'texte' => ['type' => 'textarea', 'libelle' => 'Texte'],
                            'image' => ['type' => 'image', 'libelle' => 'Image (facultatif)'],
                        ],
                    ],
                    'benefices_titre' => ['type' => 'texte', 'libelle' => 'Titre des bénéfices'],
                    'benefices' => ['type' => 'liste', 'libelle' => 'Bénéfices', 'ajout' => 'Ajouter un bénéfice'],
                    'temoignages' => self::TEMOIGNAGES,
                ],
                'Offre' => $prix,
                'FAQ et conclusion' => [
                    'faq' => self::FAQ,
                    'conclusion' => ['type' => 'riche', 'libelle' => 'Dernier mot (avant le bouton final)'],
                ],
            ],
            'remerciement-A' => [
                'Confirmation' => [
                    'titre' => ['type' => 'texte', 'libelle' => 'Titre', 'aide' => '{{prenom}} est remplacé par le prénom saisi dans le formulaire.'],
                    'message' => ['type' => 'riche', 'libelle' => 'Message'],
                ],
                'Prochaine étape' => [
                    'etape_titre' => ['type' => 'texte', 'libelle' => 'Titre'],
                    'etape_texte' => ['type' => 'riche', 'libelle' => 'Texte'],
                    'bouton_texte' => ['type' => 'texte', 'libelle' => 'Texte du bouton (facultatif)'],
                    'bouton_url' => ['type' => 'url', 'libelle' => 'Lien du bouton'],
                ],
            ],
            'remerciement-B' => [
                'Confirmation' => [
                    'titre' => ['type' => 'texte', 'libelle' => 'Titre', 'aide' => '{{prenom}} est remplacé par le prénom saisi dans le formulaire.'],
                    'message' => ['type' => 'riche', 'libelle' => 'Message'],
                    'video' => ['type' => 'video', 'libelle' => 'Vidéo YouTube (facultatif)'],
                ],
                'WhatsApp' => [
                    'whatsapp_numero' => ['type' => 'texte', 'libelle' => 'Numéro WhatsApp', 'aide' => 'Avec l\'indicatif, ex. 2250707070707'],
                    'whatsapp_message' => ['type' => 'texte', 'libelle' => 'Message pré-rempli'],
                    'bouton_texte' => ['type' => 'texte', 'libelle' => 'Texte du bouton'],
                ],
            ],
            default => [],
        };
    }

    /** Liste « à plat » des champs d'un modèle (clé => définition). */
    public static function champsAPlat(string $type, string $modele): array
    {
        return array_merge(...array_values(self::champs($type, $modele)) ?: [[]]);
    }

    /** Contenu d'exemple : la page est présentable dès sa création. */
    public static function defauts(string $type, string $modele): array
    {
        $communs = ['couleur_bouton' => '#FF6B35'];

        $temoignages = [
            ['nom' => 'Mariam K.', 'role' => 'Maman d\'un élève de 3e, Cocody', 'texte' => 'Mon fils a gagné 4 points de moyenne en maths en un trimestre. Le professeur est ponctuel et très pédagogue.'],
            ['nom' => 'Serge A.', 'role' => 'Papa d\'une élève de Terminale', 'texte' => 'Un suivi sérieux et des comptes rendus après chaque séance. Ma fille aborde le bac avec confiance.'],
        ];
        $faq = [
            ['question' => 'Où se déroulent les cours ?', 'reponse' => 'À votre domicile, partout à Abidjan, ou en ligne selon votre préférence.'],
            ['question' => 'Comment sont choisis les professeurs ?', 'reponse' => 'Chaque professeur est diplômé, testé et suivi par notre équipe pédagogique.'],
            ['question' => 'Puis-je arrêter à tout moment ?', 'reponse' => 'Oui, nos formules sont sans engagement.'],
        ];

        return $communs + match ("{$type}-{$modele}") {
            'capture-A', 'capture-B' => [
                'surtitre' => 'Guide gratuit',
                'titre' => 'Les 7 méthodes pour aider votre enfant à réussir son année',
                'sous_titre' => '<p>Des conseils simples, testés par nos professeurs, pour organiser les révisions et retrouver la motivation.</p>',
                'puces' => ['Organiser une semaine de révisions efficace', 'Retrouver la motivation en 15 minutes', 'Préparer les examens sans stress'],
                'formulaire_titre' => 'Recevez le guide par e-mail',
                'bouton_texte' => 'Je reçois le guide gratuit',
                'mention' => 'Vos données restent confidentielles. Désinscription en un clic.',
                'reglages' => [
                    'champs' => ['prenom' => 'obligatoire', 'nom' => 'masque', 'telephone' => 'facultatif', 'entreprise' => 'masque'],
                    'consentement_texte' => 'J\'accepte de recevoir les conseils et offres de Monprofchezmoi par e-mail.',
                ],
            ],
            'vente-A', 'vente-B' => [
                'surtitre' => 'Soutien scolaire à domicile',
                'titre' => 'Un professeur qualifié chez vous pour faire progresser votre enfant',
                'sous_titre' => '<p>Cours particuliers du primaire au supérieur, dans toutes les matières, à Abidjan.</p>',
                'intro' => '<p>Votre enfant décroche dans une matière, perd confiance ou prépare un examen ? Un accompagnement personnalisé fait toute la différence.</p>',
                'sections' => [
                    ['titre' => 'Un bilan pour commencer', 'texte' => 'Nous identifions les points à travailler et fixons des objectifs clairs avec vous.'],
                    ['titre' => 'Un professeur adapté', 'texte' => 'Nous sélectionnons le professeur selon le niveau, la matière et la personnalité de votre enfant.'],
                    ['titre' => 'Un suivi régulier', 'texte' => 'Après chaque séance, vous recevez un compte rendu des progrès.'],
                ],
                'benefices_titre' => 'Pourquoi les parents nous font confiance',
                'benefices' => ['Professeurs diplômés et vérifiés', 'Cours à domicile ou en ligne', 'Compte rendu après chaque séance', 'Sans engagement'],
                'temoignages' => $temoignages,
                'prix' => '25 000 FCFA / mois',
                'prix_barre' => '',
                'prix_mention' => '4 séances d\'1 h 30 · Sans engagement',
                'bouton_texte' => 'Je réserve un cours',
                'garantie' => 'Premier cours non satisfaisant ? Nous changeons de professeur sans frais.',
                'faq' => $faq,
                'conclusion' => '<p>Chaque semaine compte : donnez à votre enfant les moyens de réussir dès maintenant.</p>',
                'reglages' => ['action' => 'suivante', 'action_url' => '', 'whatsapp_numero' => '', 'whatsapp_message' => 'Bonjour, je souhaite réserver un cours.'],
            ],
            'remerciement-A' => [
                'titre' => 'Merci {{prenom}} !',
                'message' => '<p>Votre demande est bien enregistrée. Vérifiez votre boîte e-mail (et les courriers indésirables) : notre message arrive dans quelques minutes.</p>',
                'etape_titre' => 'Et maintenant ?',
                'etape_texte' => '<p>Découvrez nos formules de cours particuliers et réservez un premier cours.</p>',
                'bouton_texte' => 'Voir nos formules',
                'bouton_url' => 'https://monprofchezmoi-ci.com/particuliers',
            ],
            'remerciement-B' => [
                'titre' => 'Merci {{prenom}} !',
                'message' => '<p>Votre demande est bien enregistrée. Un conseiller vous contacte très vite.</p>',
                'whatsapp_numero' => '',
                'whatsapp_message' => 'Bonjour, je viens de m\'inscrire sur votre page.',
                'bouton_texte' => 'Discuter sur WhatsApp',
            ],
            default => [],
        };
    }

    /** Identifiant d'une vidéo YouTube à partir de son lien (watch, youtu.be, shorts, embed). */
    public static function idYoutube(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return $m[1];
        }

        return null;
    }
}
