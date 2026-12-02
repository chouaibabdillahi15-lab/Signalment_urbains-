# Signalement de problèmes urbains — Djibouti-Ville

Application web (HTML, CSS, JavaScript, PHP, MySQL) permettant aux citoyens de Djibouti-Ville de signaler
des problèmes urbains et aux agents de les suivre et les traiter.

## Installation avec WampServer (nouveau design)

1. Démarrer WampServer (icône **verte**).
2. Copier le dossier `djib-signal` dans `C:\wamp64\www\` → `C:\wamp64\www\djib-signal`.
3. Base de données : **inchangée**. Sur le PC où elle existe déjà, rien à faire.
   Sur un nouveau PC sans la base, ouvrir `http://localhost/phpmyadmin` → **Importer** → `database/signalement_djibouti.sql`.
   (Attention : cet import efface et recrée les tables ; ne pas le faire sur une base qui contient déjà des données.)
4. Ouvrir `http://localhost/djib-signal/` (ou le lien depuis la page d'accueil de WampServer).
5. Les maquettes et le prototype (images) sont dans le dossier `maquettes/`.

Nouveau design : `assets/css/redesign.css` (couleurs vives, assistant DjiBot, tableau de bord), `index.php` (accueil), `login.php` (connexion violet et blanc).

## Assistant DjiBot (IA connectée à internet)

DjiBot fonctionne comme ChatGPT / Claude : il envoie la question au serveur (`assistant.php`), qui interroge l'IA Claude d'Anthropic
et renvoie la réponse. La clé API reste **côté serveur**, jamais dans le navigateur.

1. Créer une clé API sur https://console.anthropic.com (menu « API keys »).
2. Ouvrir `config/config.php` et la coller : `define('ANTHROPIC_API_KEY', 'sk-ant-...');`
3. WampServer : l'extension PHP **cURL** doit être active (icône Wamp > PHP > Extensions > `php_curl`).
   Si l'assistant indique une erreur de certificat SSL, télécharger https://curl.se/ca/cacert.pem et indiquer son chemin dans `CURL_CAINFO`.
4. Sans clé ou sans internet, DjiBot répond avec ses réponses de base (un petit message en bas du chat explique pourquoi).

Sécurité : jeton CSRF, 20 questions / 10 min / session, historique limité, réponses affichées en texte échappé.

## Menu

Le bouton ☰ fait « redescendre » le menu sous la barre du haut ; les liens apparaissent l'un après l'autre.

## GPS

Latitude/longitude acceptent maintenant le point **et la virgule** (clavier mobile), un couple collé depuis Google Maps (`11.5721, 43.1456`),
et le message d'erreur précise le champ en cause. Le bouton GPS essaie d'abord la position précise puis la position approximative,
et explique si le navigateur bloque la localisation (le GPS exige `localhost` ou HTTPS).

## Installation sur PC (Windows) avec XAMPP

1. Installer **XAMPP** (https://www.apachefriends.org) puis démarrer **Apache** et **MySQL**.
2. Dézipper le dossier `djib-signal` dans `C:\xampp\htdocs\`  → `C:\xampp\htdocs\djib-signal`
3. Ouvrir **http://localhost/phpmyadmin** → onglet **Importer** → choisir `database/signalement_djibouti.sql` → **Exécuter**.
4. Ouvrir **http://localhost/djib-signal/**

Si vous avez un mot de passe MySQL ou renommé le dossier, modifier `config/config.php`
(`DB_PASS`, `BASE_URL`).

## Compte administrateur initial

- E-mail : `admin@djib-signal.dj`
- Mot de passe : `Admin@2026!`

**Changez-le immédiatement** (créer votre propre admin depuis Admin > Utilisateurs, puis désactiver celui-ci),
ou remplacez le hash dans la table `users`.

## Fonctionnalités

- Inscription / connexion citoyen
- Nouveau signalement : catégorie, quartier, description, photo, position GPS
- Suivi : « Mes signalements », historique des statuts, commentaires
- Espace agent/admin : tableau de bord, filtres, changement de statut/priorité, assignation, gestion des utilisateurs

## Sécurité mise en place

| Menace | Protection |
|---|---|
| Injection SQL | PDO, requêtes préparées (émulation désactivée) |
| XSS | Échappement systématique (`e()`), en-tête Content-Security-Policy sans script inline |
| CSRF | Jeton par session sur tous les formulaires POST (y compris déconnexion) |
| Mots de passe | `password_hash` (bcrypt), politique minimale, re-hachage automatique |
| Brute-force | Blocage 15 min après 5 échecs (e-mail + IP), vérification à temps constant |
| Vol / fixation de session | Cookie HttpOnly + SameSite=Strict, `session_regenerate_id`, expiration 30 min |
| Contrôle d'accès | Rôles citoyen / agent / admin vérifiés côté serveur, un citoyen ne voit que ses signalements |
| Upload malveillant | Contrôle du vrai type MIME + image réelle, nom aléatoire, taille max, exécution PHP interdite dans `uploads/` |
| Clickjacking & autres | `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` |
| Fichiers internes | `.htaccess` bloquant `config/`, `includes/`, `database/` |
| Anti-spam | 10 signalements/heure par utilisateur |

### Avant une mise en ligne réelle
- Activer **HTTPS** (le cookie passe alors automatiquement en `Secure`) et décommenter la redirection dans `.htaccess`.
- Créer un utilisateur MySQL dédié avec droits limités (pas `root` sans mot de passe).
- Garder `DEBUG = false` dans `config/config.php`.

## Structure

```
djib-signal/
├── index.php, login.php, register.php, logout.php
├── report_new.php, my_reports.php, report_view.php
├── admin/            (index, reports, report_edit, users)
├── config/config.php
├── includes/         (db, security, header, footer)
├── assets/css, assets/js
├── database/signalement_djibouti.sql
└── uploads/          (photos)
```

## Version 2 — nouveautés

- **Carte** des signalements géolocalisés (`/map.php`, Leaflet + OpenStreetMap, connexion internet requise)
- **Notifications** : le citoyen est prévenu (🔔) quand le statut de son signalement change ou que l'équipe répond
- **Profil** (`/profile.php`) : modifier nom/téléphone, changer le mot de passe
- **Mot de passe oublié** : l'admin génère un mot de passe provisoire (Admin > Utilisateurs > 🔑)
- **Export Excel (CSV)** et **rapport PDF** (Imprimer > Enregistrer au format PDF) pour l'équipe
- Le citoyen peut **modifier ou supprimer** son signalement tant qu'il est « Nouveau »
- **Catégories et quartiers** gérables par l'admin (Tableau de bord > Catégories et quartiers)
- **Recherche publique** (`/liste.php`) et **pagination** sur toutes les listes

### Mise à jour d'une base déjà installée
Rien à faire : la table des notifications est créée automatiquement à la première visite.
(`database/migration_v2.sql` reste disponible pour l'importer à la main si besoin.
Une nouvelle installation utilise directement `signalement_djibouti.sql`.)

## Version 3 — Application mobile (PWA)

Le site est installable sur téléphone comme une application (icône, plein écran).

- **Démonstration sur le même Wi-Fi** : trouver l'IP du PC (`ipconfig` > Adresse IPv4), ouvrir `http://IP/djib-signal/`
  sur le téléphone. WampServer doit être « Mettre en ligne » (Put Online) et le pare-feu Windows doit autoriser Apache.
- **Installation** : Chrome Android > menu ⋮ > « Installer l'application » ; iPhone Safari > Partager > « Sur l'écran d'accueil ».
- Le service worker (`sw.js`) et le bouton d'installation exigent **HTTPS** (ou `localhost`) ; sans HTTPS le site
  reste utilisable normalement dans le navigateur. Le GPS exige aussi HTTPS sur téléphone.
- Les pages PHP ne sont jamais mises en cache (données privées) ; seule une page « hors ligne » est prévue.
