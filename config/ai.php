<?php
declare(strict_types=1);

/* ============================================================
   Assistant IA DjiBot : réglages
   ------------------------------------------------------------
   1. Créez un compte sur https://console.anthropic.com
   2. Menu « API Keys » > « Create Key », puis copiez la clé (sk-ant-...)
   3. Collez-la ci-dessous entre les guillemets et enregistrez ce fichier.
   Sans clé, l'assistant répond quand même avec ses réponses de base
   (mode hors ligne), mais il ne fonctionne pas « comme ChatGPT / Claude ».
   Ne partagez jamais ce fichier : la clé donne accès à votre compte.
   ============================================================ */
define('AI_API_KEY', '');

// Modèle utilisé (rapide et économique). Autre choix possible : 'claude-sonnet-5-5'
define('AI_MODEL', 'claude-haiku-5-5');

// Nombre maximum de questions par visiteur et par tranche de 10 minutes (contrôle du coût)
define('AI_MAX_PER_10MIN', 20);

// Mettre à false UNIQUEMENT si WampServer affiche une erreur de certificat SSL (erreur cURL 60)
define('AI_SSL_VERIFY', true);
