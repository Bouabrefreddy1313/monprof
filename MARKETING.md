# Module marketing (/marketing) – mise en production et recette

Dashboard marketing dédié : contacts, tags et listes, import CSV/Excel, campagnes, séquences automatiques,
tunnels de vente (`/p/...`). Espace séparé du site et de `/admin` (connexion propre, table `mkt_users`).

---

## 1. Mise en production sur Hostinger

> **Ordre important** : le cron doit tourner **avant** de passer `QUEUE_CONNECTION=database`,
> sinon les e-mails du site mis en file (inscriptions, bons cadeaux, leads) ne partent plus.

### 1.1 Sauvegarde
- hPanel → Bases de données → phpMyAdmin → **Exporter** la base.
- hPanel → Fichiers → sauvegarde (ou copie de `public_html`).

### 1.2 Fichiers à envoyer
Tout le dépôt, en particulier :
- `app/`, `config/marketing.php`, `config/auth.php`, `database/migrations/2026_12_10_*`, `resources/views/`, `routes/`
- **`public/build/` complet** (CSS/JS compilés : il n'y a pas de npm sur l'hébergement)
- `composer.json` et `composer.lock`

### 1.3 Commandes en SSH
```bash
cd ~/domains/monprofchezmoi-ci.com/public_html

# Dépendances PHP (maatwebsite/excel, htmlpurifier)
composer install --no-dev --optimize-autoloader

# Tables du module, une par une (ne pas lancer « php artisan migrate » seul)
php artisan migrate --force --path=database/migrations/2026_12_10_100000_create_mkt_users_table.php
php artisan migrate --force --path=database/migrations/2026_12_10_110000_create_queue_tables_if_missing.php
php artisan migrate --force --path=database/migrations/2026_12_10_110100_create_mkt_settings_and_envois_tables.php
php artisan migrate --force --path=database/migrations/2026_12_10_120000_create_mkt_contacts_tables.php
php artisan migrate --force --path=database/migrations/2026_12_10_130000_create_mkt_campaigns_tables.php
php artisan migrate --force --path=database/migrations/2026_12_10_140000_create_mkt_sequences_tables.php
php artisan migrate --force --path=database/migrations/2026_12_10_150000_create_mkt_funnels_tables.php

# Lien des images publiques (seulement si public/storage n'existe pas encore)
php artisan storage:link

# Premier compte du dashboard (nom, e-mail, mot de passe demandés)
php artisan marketing:create-user --role=admin

php artisan optimize:clear
```

### 1.4 Fichier `.env` du serveur
```ini
APP_ENV=production
APP_DEBUG=false                       # OBLIGATOIRE : sinon une page d'erreur peut afficher MAIL_PASSWORD
APP_URL=https://monprofchezmoi-ci.com # utilisé pour les liens de suivi et de désinscription

MAIL_MAILER=smtp
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=info@monprofchezmoi-ci.com
MAIL_PASSWORD=...                     # mot de passe de la boîte Hostinger
MAIL_FROM_ADDRESS="info@monprofchezmoi-ci.com"
MAIL_FROM_NAME="Monprofchezmoi"

MKT_EMAILS_PER_CAMPAIGN=50
MKT_DELAY_SECONDS=45
MKT_DAILY_LIMIT=150

QUEUE_CONNECTION=sync                 # passer à « database » à l'étape 1.6 seulement
```
Après chaque modification du `.env` : `php artisan config:clear`.

### 1.5 Tâche cron (hPanel → Avancé → Tâches Cron)
- Fréquence : **toutes les minutes** (`* * * * *`)
- Commande :
```
/usr/bin/php /home/uXXXXXXXXX/domains/monprofchezmoi-ci.com/public_html/artisan schedule:run >> /dev/null 2>&1
```
Remplacer `uXXXXXXXXX` par votre identifiant (visible en SSH avec `pwd`). Si `/usr/bin/php -v` affiche
une version inférieure à 8.1, utiliser `/opt/alt/php83/usr/bin/php`.

Tâches lancées par ce cron : séquences et campagnes (chaque minute), file d'attente des e-mails
(chaque minute, s'arrête dès qu'elle est vide), nettoyage des visites de plus de 12 mois (dimanche 3 h).

**Vérifier** : `/marketing/settings` → bloc « File d'attente » → « Tâche cron : **Active** » (après 1 à 2 minutes).

### 1.6 Activer la file d'attente
Seulement quand la tâche cron est **Active** :
```bash
# dans .env : QUEUE_CONNECTION=database
php artisan config:clear
```

### 1.7 Délivrabilité (avant la première vraie campagne)
- hPanel → Emails → votre domaine : **SPF, DKIM et DMARC** actifs.
- `/marketing/settings` → envoyer l'e-mail de test à l'adresse donnée par **mail-tester.com** → viser 9/10 ou plus.

### 1.8 En cas de problème
| Symptôme | Vérification |
|---|---|
| Rien ne part | `/marketing/settings` : cron actif ? `php artisan schedule:list` ; `QUEUE_CONNECTION` |
| E-mails en échec | `/marketing/settings` → derniers tests ; `php artisan queue:failed` puis `php artisan queue:retry all` |
| Page blanche / erreur 500 | `storage/logs/laravel.log` (jamais `APP_DEBUG=true` en production) |
| Styles absents | `public/build/` bien envoyé ? `php artisan optimize:clear` |
| Images de tunnel absentes | `php artisan storage:link` |

---

## 2. Checklist de recette

Cocher chaque point. Prévoir **3 adresses e-mail de test** sur des messageries différentes
(ex. une Gmail, une Outlook/Hotmail, une Yahoo ou une adresse @monprofchezmoi-ci.com).

### A. Accès et paramètres
- [ ] `/marketing` sans être connecté → redirection vers `/marketing/login`.
- [ ] Connexion avec le compte créé ; 6 mauvais mots de passe d'affilée → message « Trop de tentatives ».
- [ ] « Mot de passe oublié » → e-mail reçu en français → nouveau mot de passe accepté.
- [ ] Menu profil → **Mon profil** : changer le nom ; changer le mot de passe (l'ancien est demandé).
- [ ] **Paramètres** : hôte, port, expéditeur affichés ; mot de passe indiqué « Défini » (jamais en clair).
- [ ] Envoyer un e-mail de test → reçu ; compteur « Emails marketing envoyés aujourd'hui » +1.
- [ ] Bloc File d'attente : connexion `database`, tâche cron **Active**.
- [ ] Un compte **éditeur** (`php artisan marketing:create-user --role=editeur`) voit les paramètres en lecture seule.

### B. Import d'un CSV
- [ ] Contacts → Importer → **Télécharger le fichier modèle** ; l'ouvrir dans Excel.
- [ ] Y mettre 6 lignes : vos 3 adresses de test (prénoms avec accents : Aïcha, Koné…), 1 adresse invalide
      (`test@`), 1 ligne sans e-mail, 1 doublon d'une ligne précédente ; enregistrer en CSV.
- [ ] Envoyer le fichier → l'aperçu affiche les accents correctement et les colonnes sont reconnues.
- [ ] Options : créer le tag **« Test interne »**, cocher la case de consentement → Lancer.
- [ ] Rapport (après 1 à 2 minutes) : 3 importés, 1 ignoré (doublon), 2 rejetés, raisons affichées.
- [ ] « Télécharger (CSV) » des lignes non importées s'ouvre dans Excel.
- [ ] Contacts → filtre tag « Test interne » → 3 contacts, prénoms et accents corrects.
- [ ] Bonus : réimporter le même fichier → 0 importé (contacts déjà présents).

### C. Campagne de test à 3 adresses
- [ ] Campagnes → Nouvelle campagne : objet `{{prenom}}, test de la campagne`, texte d'aperçu rempli.
- [ ] Contenu : « Bonjour {{prenom}}, » + un lien vers `https://monprofchezmoi-ci.com/particuliers`.
- [ ] Ciblage : tag « Test interne » → le compteur affiche **3**.
- [ ] Aperçu : vues Ordinateur / Mobile / Version texte ; « Envoyer un test à mon adresse » → reçu avec « [TEST] ».
- [ ] Envoi : Maintenant → confirmation dans une modale → page de résultats « En cours ».
- [ ] Les 3 e-mails arrivent **un par un** (environ 1 par minute) ; vérifier qu'ils sont en boîte de réception
      et pas en spam ; le prénom est personnalisé.
- [ ] Dans Gmail, le lien « Se désabonner » apparaît à côté de l'expéditeur (en-tête List-Unsubscribe).
- [ ] La campagne passe « Terminée » ; « Mettre en pause / Reprendre » testé sur une 2e campagne si besoin.

### D. Ouvertures et clics
- [ ] Ouvrir l'e-mail sur 2 adresses (afficher les images si demandé) → résultats : ouvertures comptées.
- [ ] Cliquer le lien sur 1 adresse → redirection vers la bonne page → résultats : clic compté,
      lien listé dans « Liens les plus cliqués ».
- [ ] Filtres Ouverts / Cliqués de la liste des destinataires.
- [ ] Fiche d'un contact → Historique des e-mails : ouvert / cliqué.
- [ ] « Qualifier les contacts intéressés » : ajouter un tag à ceux qui ont ouvert → tag visible sur leurs fiches.
- [ ] Tableau de bord : taux d'ouverture et de clic moyens mis à jour.

### E. Désinscription
- [ ] Dans un e-mail reçu, cliquer « Se désinscrire » en bas → page aux couleurs du site → « Me désinscrire ».
- [ ] La fiche du contact affiche **Désabonné** ; ses séquences en cours sont **Arrêtées**.
- [ ] Nouvelle campagne ciblant « Test interne » → le compteur affiche **2** (le désabonné est exclu).
- [ ] Paramètres → e-mail de test vers l'adresse désabonnée → **envoi bloqué**.
- [ ] Rouvrir le lien de désinscription → « Me réabonner » → statut Abonné.
- [ ] Bonus Gmail : bouton « Se désabonner » de Gmail → contact désabonné aussi.

### F. Séquence déclenchée par un tag
- [ ] Tags & listes → créer le tag **« Séquence test »**.
- [ ] Séquences → Nouvelle séquence : déclencheur « Quand un tag est ajouté » → « Séquence test ».
- [ ] Ajouter 2 e-mails : J+0 « Bienvenue {{prenom}} » et J+1 « Suite » ; aperçu et e-mail de test.
- [ ] Glisser-déposer pour inverser puis remettre l'ordre (message « Ordre enregistré »).
- [ ] **Activer** la séquence.
- [ ] Sur la fiche d'un contact de test, ajouter le tag « Séquence test » → carte Séquences : « En cours ».
- [ ] L'e-mail J+0 arrive dans les 2 minutes ; le J+1 le lendemain à l'heure prévue.
- [ ] Statistiques de la séquence : inscrits en cours, envoyés, taux d'ouverture par e-mail.
- [ ] Ajouter le même tag à nouveau → pas de 2e inscription.
- [ ] Bonus : inscription manuelle (liste des contacts → cocher → « Inscrire à une séquence »).

### G. Formulaire d'un tunnel
- [ ] Tunnels → Nouveau tunnel (pages de base cochées) → schéma : Inscription → Merci.
- [ ] Page Inscription : titre, image (photo de téléphone), champs Prénom obligatoire + Téléphone facultatif,
      tag « Test tunnel », séquence « Séquence test » → Enregistrer → **Prévisualiser** (nouvel onglet).
- [ ] Ajouter une page de vente entre les deux (bouton WhatsApp avec votre numéro) ; la déplacer avec les flèches.
- [ ] **Publier** → « Copier l'URL ».
- [ ] Sur un téléphone, en navigation privée : ouvrir l'URL + `?utm_source=test` → page rapide, bien affichée.
- [ ] Formulaire sans cocher le consentement → message d'erreur ; puis formulaire complet avec une 4e adresse.
- [ ] Redirection vers la page suivante ; la page Merci affiche « Merci {prénom} ! ».
- [ ] Contacts : nouveau contact, source **Tunnel**, tag « Test tunnel », inscrit à « Séquence test » (e-mail J+0 reçu).
- [ ] Schéma du tunnel : visites et conversions de la page Inscription ; recharger la page → visites inchangées.
- [ ] Bouton de la page de vente → ouvre WhatsApp avec le message ; clic compté une seule fois.
- [ ] Partager l'URL dans WhatsApp : aperçu avec titre, description et image.
- [ ] Envoyer le formulaire 6 fois en moins d'une minute → la 6e est refusée (anti-spam).
- [ ] Dépublier → l'URL publique renvoie une erreur 404 ; la prévisualisation fonctionne toujours.
- [ ] Dupliquer le tunnel → copie en brouillon avec les mêmes pages.

### H. Affichage mobile (téléphone réel ou outils de développement à 390 px)
- [ ] Menu ☰ : la sidebar s'ouvre et se ferme ; le menu profil fonctionne.
- [ ] Tableau de bord, Contacts, fiche contact, Import, Tags & listes, Campagnes (liste, création, résultats),
      Séquences (frise, statistiques), Tunnels (schéma vertical, éditeur de page), Paramètres, Mon profil :
      rien ne dépasse de l'écran, boutons cliquables, barre « Enregistrer » en bas des longs formulaires.
- [ ] Pages publiques : capture, vente (FAQ qui se déplie), merci, désinscription.

### I. Sécurité
- [ ] `APP_DEBUG=false` sur le serveur.
- [ ] Une URL de suivi modifiée à la main (`/t/c/...`) → erreur 403, pas de redirection.
- [ ] Toutes les pages `/marketing/...` demandent la connexion (tester dans une fenêtre privée).

---

## 3. Commandes utiles

| Commande | Rôle |
|---|---|
| `php artisan marketing:create-user` | Créer un compte du dashboard (`--role=admin` ou `--role=editeur`) |
| `php artisan schedule:list` | Voir les tâches planifiées |
| `php artisan marketing:campagnes` | Planifier tout de suite les envois des campagnes |
| `php artisan marketing:sequences` | Planifier tout de suite les e-mails de séquences dus |
| `php artisan queue:work --stop-when-empty` | Traiter la file d'attente à la main |
| `php artisan queue:failed` / `queue:retry all` | Voir / relancer les tâches en échec |
| `php artisan marketing:nettoyer` | Supprimer les visites de tunnels de plus de 12 mois |
| `php artisan optimize:clear` | Vider les caches après une mise à jour |

En local, sans cron : laisser `php artisan schedule:work` ouvert dans un terminal.
