<?php
declare(strict_types=1);

/* ---------- Configuration générale ---------- */
// Dossier du projet dans htdocs (ex: http://localhost/djib-signal)
define('BASE_URL', '/djib-signal');

// Base de données (valeurs par défaut de XAMPP)
define('DB_HOST', 'localhost');
define('DB_NAME', 'signalement_djibouti');
define('DB_USER', 'root');
define('DB_PASS', '');

// Sécurité
define('SESSION_TIMEOUT', 1800);          // 30 min d'inactivité
define('MAX_LOGIN_ATTEMPTS', 5);          // essais max
define('LOGIN_LOCK_MINUTES', 15);         // durée du blocage
define('MAX_UPLOAD_BYTES', 3 * 1024 * 1024);
define('UPLOAD_DIR', __DIR__ . '/../uploads/');

// Assistant DjiBot (IA Claude) — clé API à créer sur https://console.anthropic.com
// Collez-la entre les guillemets (ne la partagez jamais). Sans clé, DjiBot répond avec ses réponses de base.
define('ANTHROPIC_API_KEY', getenv('ANTHROPIC_API_KEY') ?: '');
define('ANTHROPIC_MODEL', 'claude-haiku-5-5');
// WampServer : si l'assistant affiche une erreur de certificat SSL, indiquez ici le chemin de cacert.pem
// (ex. 'C:/wamp64/bin/php/cacert.pem' — téléchargeable sur https://curl.se/ca/cacert.pem). Laisser vide sinon.
define('CURL_CAINFO', '');

// Mettre à false en production : n'affiche aucune erreur technique
define('DEBUG', false);

ini_set('display_errors', DEBUG ? '1' : '0');
error_reporting(E_ALL);
date_default_timezone_set('Africa/Djibouti');
