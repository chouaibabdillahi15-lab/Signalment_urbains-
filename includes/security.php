<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

/* ---------- En-têtes de sécurité ---------- */
header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(self), camera=(), microphone=()');
if (defined('MAP_PAGE')) {
    // Page carte : autorise uniquement Leaflet (unpkg) et les tuiles OpenStreetMap
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://tile.openstreetmap.org https://*.tile.openstreetmap.org https://unpkg.com; style-src 'self' https://unpkg.com; script-src 'self' https://unpkg.com; connect-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
} else {
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
}

/* ---------- Session sécurisée ---------- */
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('DJIBSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// Expiration par inactivité
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
    $_SESSION = [];
    session_destroy();
    session_start();
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Session expirée, veuillez vous reconnecter.'];
}
$_SESSION['last_activity'] = time();

/* ---------- Mise à jour automatique de la base (v2) ----------
   Crée la table des notifications si elle n'existe pas encore (une seule vérification par session). */
if (empty($_SESSION['schema_v2'])) {
    try {
        db()->exec(
            'CREATE TABLE IF NOT EXISTS notifications (
               id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
               user_id        INT UNSIGNED NOT NULL,
               signalement_id INT UNSIGNED NULL,
               message        VARCHAR(255) NOT NULL,
               lu             TINYINT(1) NOT NULL DEFAULT 0,
               created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
               CONSTRAINT fk_not_user FOREIGN KEY (user_id)        REFERENCES users(id)        ON DELETE CASCADE,
               CONSTRAINT fk_not_sig  FOREIGN KEY (signalement_id) REFERENCES signalements(id) ON DELETE CASCADE,
               INDEX idx_notif (user_id, lu, created_at)
             ) ENGINE=InnoDB'
        );
        $_SESSION['schema_v2'] = true;
    } catch (Throwable $e) {
        error_log('schema_v2: ' . $e->getMessage());
    }
}

/* ---------- Helpers ---------- */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function get_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Coordonnées GPS ----------
   Accepte : virgule décimale (« 11,5721 » sur clavier mobile français), espaces, signe « − » typographique,
   chiffres arabes-indiens, et un couple collé depuis Google Maps (« 11.5721, 43.1456 » dans un seul champ).
   Retourne [latitude|null, longitude|null, message d'erreur|null]. Deux champs vides = pas de GPS (valide). */
function parse_gps(string $latRaw, string $lngRaw): array
{
    $norm = static function (string $v): string {
        $v = strtr($v, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','٫'=>'.','−'=>'-','–'=>'-','—'=>'-',"\u{00A0}"=>' ','°'=>'']);
        return trim($v);
    };
    $latRaw = $norm($latRaw);
    $lngRaw = $norm($lngRaw);
    if ($latRaw === '' && $lngRaw === '') return [null, null, null];

    // Un couple collé dans un seul champ
    if ($lngRaw === '' && $latRaw !== '') {
        $pair = null;
        if (preg_match('/^(-?\d+[.,]?\d*)\s*;\s*(-?\d+[.,]?\d*)$/', $latRaw, $m)) $pair = $m;
        elseif (preg_match('/^(-?\d+\.\d+)\s*,\s*(-?\d+\.\d+)$/', $latRaw, $m)) $pair = $m;
        elseif (preg_match('/^(-?\d+[.,]\d+)\s*,\s+(-?\d+[.,]\d+)$/', $latRaw, $m)) $pair = $m;
        elseif (preg_match('/^(-?\d+[.,]\d+)\s+(-?\d+[.,]\d+)$/', $latRaw, $m)) $pair = $m;
        if ($pair) { $latRaw = $pair[1]; $lngRaw = $pair[2]; }
    }
    if ($latRaw === '' || $lngRaw === '') return [null, null, 'Renseignez la latitude ET la longitude (ou laissez les deux vides).'];

    $num = static function (string $v): ?float {
        $v = str_replace([' ', ','], ['', '.'], $v);
        return preg_match('/^-?\d+(\.\d+)?$/', $v) ? (float)$v : null;
    };
    $lat = $num($latRaw);
    $lng = $num($lngRaw);
    if ($lat === null) return [null, null, 'Latitude invalide : utilisez des chiffres, par ex. 11.5721.'];
    if ($lng === null) return [null, null, 'Longitude invalide : utilisez des chiffres, par ex. 43.1456.'];
    if (abs($lat) > 90)  return [null, null, 'Latitude hors limites (entre -90 et 90). Les deux valeurs sont peut-être inversées.'];
    if (abs($lng) > 180) return [null, null, 'Longitude hors limites (entre -180 et 180).'];
    return [round($lat, 7), round($lng, 7), null];
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(403);
        exit('Requête refusée (jeton CSRF invalide). Retournez en arrière et réessayez.');
    }
}

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Méthode non autorisée.');
    }
    csrf_check();
}

/* ---------- Authentification ---------- */
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['uid'])) {
            $st = db()->prepare('SELECT id, nom, email, role, actif FROM users WHERE id = ?');
            $st->execute([$_SESSION['uid']]);
            $u = $st->fetch();
            if ($u && (int)$u['actif'] === 1) {
                $user = $u;
            } else {
                unset($_SESSION['uid']);
            }
        }
    }
    return $user;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        flash('error', 'Veuillez vous connecter.');
        redirect('login.php');
    }
    return $u;
}

function require_role(array $roles): array
{
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        exit('Accès interdit.');
    }
    return $u;
}

function is_staff(?array $u): bool
{
    return $u !== null && in_array($u['role'], ['agent', 'admin'], true);
}

/* ---------- Anti brute-force ---------- */
function client_ip(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

function login_blocked(string $email): bool
{
    $st = db()->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE email = ? AND ip = ? AND created_at > (NOW() - INTERVAL ' . (int)LOGIN_LOCK_MINUTES . ' MINUTE)'
    );
    $st->execute([$email, client_ip()]);
    return (int)$st->fetchColumn() >= MAX_LOGIN_ATTEMPTS;
}

function login_fail(string $email): void
{
    db()->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)')->execute([$email, client_ip()]);
}

function login_clear(string $email): void
{
    db()->prepare('DELETE FROM login_attempts WHERE email = ? AND ip = ?')->execute([$email, client_ip()]);
}

/* ---------- Libellés ---------- */
const STATUTS = [
    'nouveau'  => 'Nouveau',
    'en_cours' => 'En cours',
    'resolu'   => 'Résolu',
    'rejete'   => 'Rejeté',
];
const PRIORITES = ['basse' => 'Basse', 'moyenne' => 'Moyenne', 'haute' => 'Haute'];

function badge(string $statut): string
{
    return '<span class="badge badge-' . e($statut) . '">' . e(STATUTS[$statut] ?? $statut) . '</span>';
}

/* ---------- Notifications ---------- */
function notify(int $userId, ?int $sigId, string $msg): void
{
    try {
        db()->prepare('INSERT INTO notifications (user_id, signalement_id, message) VALUES (?,?,?)')
            ->execute([$userId, $sigId, mb_substr($msg, 0, 255)]);
    } catch (Throwable $e) {
        error_log('notify: ' . $e->getMessage());   // table absente (migration non faite) : on ignore
    }
}

/** Notifie l'auteur d'un signalement (sauf s'il est lui-même l'acteur). $format contient un %s pour le titre. */
function notify_owner(int $sigId, int $actorId, string $format): void
{
    $st = db()->prepare('SELECT user_id, titre FROM signalements WHERE id = ?');
    $st->execute([$sigId]);
    $r = $st->fetch();
    if (!$r || (int)$r['user_id'] === $actorId) {
        return;
    }
    notify((int)$r['user_id'], $sigId, sprintf($format, $r['titre']));
}

function notify_status(int $sigId, string $newStatut, int $actorId): void
{
    notify_owner($sigId, $actorId, 'Votre signalement « %s » est maintenant : ' . (STATUTS[$newStatut] ?? $newStatut) . '.');
}

function unread_count(int $uid): int
{
    try {
        $st = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND lu = 0');
        $st->execute([$uid]);
        return (int)$st->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/* ---------- Pagination ---------- */
function page_number(): int
{
    return max(1, (int)($_GET['page'] ?? 1));
}

function pager(int $total, int $perPage, int $page): string
{
    $pages = (int)ceil($total / $perPage);
    if ($pages <= 1) {
        return '';
    }
    $q = $_GET;
    unset($q['page']);
    $link = function (int $p, string $label, bool $active = false) use ($q): string {
        return '<a class="' . ($active ? 'active' : '') . '" href="?' . e(http_build_query($q + ['page' => $p])) . '">' . e($label) . '</a>';
    };
    $html = '<div class="pager">';
    if ($page > 1) {
        $html .= $link($page - 1, '‹ Précédent');
    }
    for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++) {
        $html .= $link($p, (string)$p, $p === $page);
    }
    if ($page < $pages) {
        $html .= $link($page + 1, 'Suivant ›');
    }
    return $html . '<span class="muted small">' . $total . ' résultat(s)</span></div>';
}

/* ---------- Changement de statut (avec historique) ---------- */
function change_statut(int $sigId, string $old, string $new, int $uid, ?int $agent = null): void
{
    if ($old === $new || !isset(STATUTS[$new])) {
        return;
    }
    $pdo = db();
    $pdo->beginTransaction();
    if ($agent !== null) {
        // l'agent qui prend en charge est assigné s'il n'y en a pas déjà un
        $pdo->prepare('UPDATE signalements SET statut = ?, agent_id = COALESCE(agent_id, ?) WHERE id = ?')
            ->execute([$new, $agent, $sigId]);
    } else {
        $pdo->prepare('UPDATE signalements SET statut = ? WHERE id = ?')->execute([$new, $sigId]);
    }
    $pdo->prepare('INSERT INTO historique_statuts (signalement_id, user_id, ancien_statut, nouveau_statut) VALUES (?,?,?,?)')
        ->execute([$sigId, $uid, $old, $new]);
    $pdo->commit();
    notify_status($sigId, $new, $uid);
}

/* ---------- Validation mot de passe ---------- */
function password_ok(string $p): bool
{
    return strlen($p) >= 8 && preg_match('/[A-Za-z]/', $p) && preg_match('/\d/', $p);
}

/* ---------- Upload d'image sécurisé ---------- */
function save_image(array $file): ?string
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('Photo invalide ou trop lourde (3 Mo max).');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $ext   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Format non autorisé (JPG, PNG ou WEBP uniquement).');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        throw new RuntimeException("Impossible d'enregistrer la photo.");
    }
    return $name;
}
