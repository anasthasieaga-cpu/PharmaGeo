<?php
// ============================================================
// PharmaGeo — Gestion des sessions
// Démarre la session PHP une seule fois et prépare la logique
// liée à la session (expiration, régénération d'ID, etc.).
// ============================================================

// ===== GESTION DES SESSIONS =====
// Ce fichier doit toujours être inclus APRÈS includes/config.php
// (config.php doit être chargé en premier pour définir les constantes/fonctions utilitaires).
require_once __DIR__ . '/url_config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name('PHARMAGEO_SESSID');
    $https = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
    if (getenv('PHARMAGEO_TRUST_PROXY_HTTPS') === '1') {
        $proxyProto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        $https = $https || $proxyProto === 'https';
    }
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_trans_sid', '0');
    $cookiePath = '/';
    $cookieBase = defined('BASE_URL') ? BASE_URL : pharma_base_url();
    if ($cookieBase !== '') {
        $cookiePath = (string)(parse_url($cookieBase, PHP_URL_PATH) ?: '/');
    } else {
        $projectRoot = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
        $documentRoot = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
        if ($projectRoot !== '' && $documentRoot !== '' && stripos($projectRoot, rtrim($documentRoot, '/')) === 0) {
            $relativeRoot = substr($projectRoot, strlen(rtrim($documentRoot, '/')));
            if ($relativeRoot !== '') $cookiePath = '/' . trim($relativeRoot, '/') . '/';
        }
    }
    if ($cookiePath[0] !== '/' || strpos($cookiePath, '..') !== false) $cookiePath = '/';
    $cookiePath = rtrim($cookiePath, '/') . '/';
    session_set_cookie_params(['lifetime' => 0, 'path' => $cookiePath, 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// Espace disponible pour toute logique supplémentaire liée à la session
// (ex: régénération d'ID de session, expiration automatique, etc.)

function csrf_token() {
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_champ() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_token_valide($candidate = null) {
    if ($candidate === null) $candidate = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    return isset($_SESSION['csrf_token']) && is_string($candidate) && $candidate !== '' && hash_equals($_SESSION['csrf_token'], $candidate);
}

function csrf_origine_autorisee() {
    if (strtolower((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '')) === 'cross-site') return false;
    $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
    if ($origin === '' && !empty($_SERVER['HTTP_REFERER'])) $origin = (string)$_SERVER['HTTP_REFERER'];
    if ($origin === '') return true;
    $source = parse_url($origin);
    $target = parse_url('//' . (string)($_SERVER['HTTP_HOST'] ?? ''));
    if (!is_array($source) || !is_array($target) || empty($source['scheme']) || empty($source['host']) || empty($target['host'])) return false;
    $requestIsHttps = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
    if (getenv('PHARMAGEO_TRUST_PROXY_HTTPS') === '1') {
        $forwardedProto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        $requestIsHttps = $requestIsHttps || $forwardedProto === 'https';
    }
    if (strtolower($source['scheme']) !== ($requestIsHttps ? 'https' : 'http')) return false;
    if (isset($source['user']) || isset($source['pass']) || isset($source['query']) || isset($source['fragment'])) return false;
    if (isset($source['path']) && $source['path'] !== '' && $source['path'] !== '/') return false;
    if (strcasecmp($source['host'], $target['host']) !== 0) return false;
    $sourcePort = isset($source['port']) ? (int)$source['port'] : null;
    $targetPort = isset($target['port']) ? (int)$target['port'] : null;
    if ($sourcePort !== null || $targetPort !== null) {
        if ($sourcePort === null) $sourcePort = strtolower($source['scheme']) === 'https' ? 443 : 80;
        if ($targetPort === null) $targetPort = strtolower($source['scheme']) === 'https' ? 443 : 80;
        if ($sourcePort !== $targetPort) return false;
    }
    return true;
}

function csrf_verifier_origine_requete() {
    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) || csrf_origine_autorisee()) return;
    http_response_code(403);
    header('Cache-Control: no-store');
    if (stripos((string)($_SERVER['REQUEST_URI'] ?? ''), '/api/') !== false) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Origine de requête refusée.']);
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Requête refusée.';
    }
    exit;
}

// Limiteur simple côté application pour les échecs de connexion.
// Les fichiers ne contiennent que des horodatages et des clés hachées.
function auth_limiter_fichier($cle, $limite = 8, $fenetre = 900, $echec = false) {
    $dir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'pharmageo-auth-rate';
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) return false;
    @chmod($dir, 0700);
    $path = $dir . DIRECTORY_SEPARATOR . hash('sha256', $cle) . '.json';
    $fp = @fopen($path, 'c+');
    if (!$fp) return false;
    try {
        if (!flock($fp, LOCK_EX)) return false;
        $raw = stream_get_contents($fp);
        $times = json_decode($raw ?: '[]', true);
        if (!is_array($times)) $times = [];
        $now = time();
        $times = array_values(array_filter($times, static function($t) use ($now, $fenetre) { return is_int($t) && $t > $now - $fenetre; }));
        if ($echec) $times[] = $now;
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($times));
        fflush($fp);
        @chmod($path, 0600);
        return count($times) < $limite;
    } finally {
        flock($fp, LOCK_UN);
        fclose($fp);
    }
}

function auth_connexion_autorisee($email) {
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $emailKey = strtolower(trim((string)$email));
    return auth_limiter_fichier('account:' . $ip . ':' . $emailKey, 6, 900)
        && auth_limiter_fichier('address:' . $ip, 30, 900);
}

function auth_connexion_echec($email) {
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $emailKey = strtolower(trim((string)$email));
    auth_limiter_fichier('account:' . $ip . ':' . $emailKey, 6, 900, true);
    auth_limiter_fichier('address:' . $ip, 30, 900, true);
}

function auth_connexion_reussie($email) {
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $path = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'pharmageo-auth-rate' . DIRECTORY_SEPARATOR . hash('sha256', 'account:' . $ip . ':' . strtolower(trim((string)$email))) . '.json';
    if (is_file($path)) @unlink($path);
}
