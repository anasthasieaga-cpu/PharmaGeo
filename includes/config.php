<?php
// ============================================================
// PharmaGeo — Configuration globale
// Centralise les constantes de connexion, l'URL de base,
// la connexion PDO et les fonctions utilitaires partagées.
// ============================================================

// ===== ENVIRONNEMENT ET ERREURS =====
$pharmaEnv = strtolower(trim((string)(getenv('PHARMAGEO_ENV') ?: '')));
$requestHost = strtolower((string)(parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST) ?: ''));
$loopback = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$localHost = in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true) || preg_match('/\.test$/', $requestHost);
$pharmaLocalDev = $pharmaEnv !== 'production' && $localHost && $loopback;
error_reporting(E_ALL);
ini_set('display_errors', $pharmaLocalDev ? '1' : '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');

$pharmaHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off');
if (getenv('PHARMAGEO_TRUST_PROXY_HTTPS') === '1') {
    $proxyProto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    $pharmaHttps = $pharmaHttps || $proxyProto === 'https';
}

// En production, PHARMAGEO_BASE_URL doit être configurée côté serveur.
// Sans cette valeur, les liens générés restent relatifs et ne font pas confiance à HTTP_HOST.
$configuredBaseUrl = trim((string)(getenv('PHARMAGEO_BASE_URL') ?: ''));
$configuredBaseParts = $configuredBaseUrl !== '' ? parse_url($configuredBaseUrl) : false;
if ($configuredBaseUrl !== '' && (!is_array($configuredBaseParts) || !in_array(strtolower($configuredBaseParts['scheme'] ?? ''), ['http', 'https'], true) || empty($configuredBaseParts['host']) || isset($configuredBaseParts['user']) || isset($configuredBaseParts['pass']) || isset($configuredBaseParts['query']) || isset($configuredBaseParts['fragment']))) {
    error_log('[PharmaGeo] PHARMAGEO_BASE_URL invalide; URL relative utilisée.');
    $configuredBaseUrl = '';
    $configuredBaseParts = false;
}

$forceHttps = getenv('PHARMAGEO_FORCE_HTTPS') === '1';
if ($forceHttps && !$pharmaHttps) {
    if ($configuredBaseUrl === '' || strtolower($configuredBaseParts['scheme']) !== 'https') {
        http_response_code(500);
        exit('Configuration HTTPS requise sur le serveur.');
    }
    $requestUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
    if ($requestUri === '' || $requestUri[0] !== '/') $requestUri = '/';
    $httpsOrigin = 'https://' . $configuredBaseParts['host'] . (isset($configuredBaseParts['port']) ? ':' . $configuredBaseParts['port'] : '');
    header('Location: ' . $httpsOrigin . $requestUri, true, 308);
    exit;
}

if ($pharmaHttps && getenv('PHARMAGEO_HSTS') === '1' && $configuredBaseUrl !== '' && strtolower($configuredBaseParts['scheme']) === 'https') {
    header('Strict-Transport-Security: max-age=15552000');
}
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(self), camera=(), microphone=()');

// ===== CONFIGURATION DE LA BASE DE DONNÉES =====
// Nom confirmé par ton dump phpMyAdmin (gestion_soutenance__1_.sql).
// Si tu importes ce dump sous un autre nom de base, adapte cette ligne.
// Les define() sont protégés : un fichier auto-prepend (mode
// maintenance) peut déjà avoir défini ces constantes.
if (!defined('DB_HOST')) { define('DB_HOST', (string)(getenv('PHARMAGEO_DB_HOST') !== false ? getenv('PHARMAGEO_DB_HOST') : ($pharmaLocalDev ? 'localhost' : ''))); }
if (!defined('DB_NAME')) { define('DB_NAME', (string)(getenv('PHARMAGEO_DB_NAME') !== false ? getenv('PHARMAGEO_DB_NAME') : ($pharmaLocalDev ? 'gestion_soutenance' : ''))); }
if (!defined('DB_USER')) { define('DB_USER', (string)(getenv('PHARMAGEO_DB_USER') !== false ? getenv('PHARMAGEO_DB_USER') : ($pharmaLocalDev ? 'root' : ''))); }
if (!defined('DB_PASS')) { define('DB_PASS', (string)(getenv('PHARMAGEO_DB_PASS') !== false ? getenv('PHARMAGEO_DB_PASS') : '')); }

// ===== URL DE BASE =====
// Détection automatique de l'URL de base.
// BASE_URL représente TOUJOURS la racine du projet, quel que soit le
// sous-dossier de la page courante (pages/patient, admin, pharmacien...).
// On se base sur l'emplacement physique d'includes/config.php plutôt que
// sur le dossier de la page, pour éviter les URLs doublées
// (ex : /pharmageo/pages/patient/pages/patient/carte.php).
$base_path = '/';
if (isset($_SERVER['DOCUMENT_ROOT']) && !empty($_SERVER['DOCUMENT_ROOT'])) {
    // Le dossier réel d'includes (où se trouve ce fichier)
    $includes_dir = str_replace('\\', '/', rtrim(realpath(__DIR__), '/'));
    $doc_root = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/'));
    // Racine du projet = parent d'includes, exprimée en relatif par rapport à DOCUMENT_ROOT
    if (!empty($doc_root) && strpos($includes_dir, $doc_root) === 0) {
        $rel = substr($includes_dir, strlen($doc_root));
        $rel = rtrim($rel, '/');
        if (strpos($rel, '/includes') !== false) {
            $rel = substr($rel, 0, strpos($rel, '/includes'));
        }
        $base_path = rtrim($rel, '/') . '/';
    }
}

$baseUrl = $base_path;
if ($configuredBaseUrl !== '') {
    $baseUrl = strtolower($configuredBaseParts['scheme']) . '://' . $configuredBaseParts['host']
        . (isset($configuredBaseParts['port']) ? ':' . $configuredBaseParts['port'] : '')
        . rtrim(($configuredBaseParts['path'] ?? '/') ?: '/', '/') . '/';
} elseif ($pharmaLocalDev) {
    $hostHeader = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(?::\d{1,5})?$/i', $hostHeader)) {
        $hostHeader = 'localhost';
    }
    $baseUrl = ($pharmaHttps ? 'https://' : 'http://') . $hostHeader . $base_path;
}
define('BASE_URL', $baseUrl);
define('BASE_PATH', realpath(__DIR__ . '/..') . '/');

// ===== GESTION DES PHOTOS (profil / pharmacie) =====
require_once __DIR__ . '/images.php';

// ===== CONFIGURATION EMAIL (SMTP) =====
// Utilisée par includes/mailer.php (PHPMailer) pour l'envoi des emails.
// Exemples de serveurs SMTP :
//   - Gmail    : smtp.gmail.com, port 587, TLS (active l'authentification
//                à deux facteurs, puis crée un "mot de passe d'application")
//   - Outlook  : smtp-mail.outlook.com, port 587, STARTTLS
//   - Mailtrap : sandbox.smtp.mailtrap.io, port 587 (tests uniquement)
// MAIL_ENABLE = false ⇒ mode démo : aucun email envoyé, le lien de
// réinitialisation est affiché à l'écran (environnement local).
$mailHost = trim((string)(getenv('PHARMAGEO_MAIL_HOST') ?: ''));
$mailUsername = trim((string)(getenv('PHARMAGEO_MAIL_USERNAME') ?: ''));
$mailPassword = (string)(getenv('PHARMAGEO_MAIL_PASSWORD') ?: '');
$mailFrom = trim((string)(getenv('PHARMAGEO_MAIL_FROM') ?: $mailUsername));
$mailEncryption = strtolower(trim((string)(getenv('PHARMAGEO_MAIL_ENCRYPTION') ?: 'tls')));
$mailConfigured = $mailHost !== '' && $mailUsername !== '' && $mailPassword !== '' && filter_var($mailFrom, FILTER_VALIDATE_EMAIL);
define('MAIL_ENABLE', getenv('PHARMAGEO_MAIL_ENABLE') === '1' && $mailConfigured);
define('MAIL_HOST', $mailHost);
define('MAIL_PORT', max(1, min(65535, (int)(getenv('PHARMAGEO_MAIL_PORT') ?: 587))));
define('MAIL_USERNAME', $mailUsername);
define('MAIL_PASSWORD', $mailPassword);
define('MAIL_ENCRYPTION', in_array($mailEncryption, ['tls', 'ssl'], true) ? $mailEncryption : 'tls');
define('MAIL_FROM', $mailConfigured ? $mailFrom : '');
define('MAIL_FROM_NAME', trim((string)(getenv('PHARMAGEO_MAIL_FROM_NAME') ?: 'PharmaGeo')));

// ===== CONNEXION À LA BASE DE DONNÉES =====
if (DB_HOST === '' || DB_NAME === '' || DB_USER === '') {
    $pdo = null;
    error_log('[PharmaGeo] Paramètres de base de données non configurés.');
    http_response_code(503);
    exit('Service temporairement indisponible.');
}

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // L'émulation des requêtes préparées doit rester INACTIVE ailleurs :
            // avec PDO::ATTR_EMULATE_PREPARES => false, un même paramètre nommé
            // réutilisé plusieurs fois dans une requête (ex : :terme, :lat) déclenche
            // l'erreur SQLSTATE[HY093] "Invalid parameter number".
            PDO::ATTR_EMULATE_PREPARES => true,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        ]
    );
} catch (PDOException $e) {
        $pdo = null;
    error_log('[PharmaGeo] Connexion à la base de données indisponible (code ' . $e->getCode() . ').');
    if (!empty($GLOBALS['PHARMAGEO_DB_OPTIONAL'])) {
        // Certaines pages, comme la déconnexion, peuvent fonctionner sans journalisation.
    } elseif (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Erreur de connexion à la base de données.']);
        exit;
    } else {
        http_response_code(503);
        exit('Service temporairement indisponible.');
    }
}

// ===== FONCTIONS UTILITAIRES =====

/**
 * Nettoyer une entrée utilisateur
 */
function cleanInput($data) {
    if (is_array($data)) {
        return array_map('cleanInput', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Vérifier si l'utilisateur est connecté
 */
function estConnecte() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Vérifier si l'utilisateur a un rôle spécifique
 */
function aRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Récupérer l'ID de l'utilisateur connecté
 */
function getIdUtilisateur() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Récupérer le rôle de l'utilisateur
 */
function getRoleUtilisateur() {
    return $_SESSION['role'] ?? null;
}

/**
 * Lien vers le tableau de bord selon le rôle
 */
function lienDashboard() {
    switch ($_SESSION['role'] ?? '') {
        case 'administrateur': return 'admin/dashboard.php';
        case 'pharmacien': return 'pharmacien/dashboard.php';
        default: return 'pages/patient/dashboard.php';
    }
}

/**
 * Lien vers le profil selon le rôle
 */
function lienProfil() {
    switch ($_SESSION['role'] ?? '') {
        case 'administrateur': return 'admin/profil.php';
        case 'pharmacien': return 'pharmacien/profil.php';
        default: return 'pages/patient/profil.php';
    }
}

/**
 * Lien vers l'historique selon le rôle
 */
function lienHistorique() {
    switch ($_SESSION['role'] ?? '') {
        case 'administrateur': return 'admin/logs.php';
        case 'pharmacien': return 'pharmacien/historique_stocks.php';
        default: return 'pages/patient/historique.php';
    }
}

/**
 * Lien vers la liste des notifications. La page est commune à tous les
 * rôles : elle n'affiche que les notifications de la personne connectée.
 */
function lienNotifications() {
    return 'notifications.php';
}

/**
 * Rediriger si non connecté
 */
function requireAuth() {
    if (!estConnecte()) {
        header('Location: ' . BASE_URL . 'connexion.php');
        exit();
    }
}

/**
 * Rediriger si n'a pas le rôle requis
 */
function requireRole($role) {
    requireAuth();
    if (!aRole($role)) {
        header('Location: ' . BASE_URL . 'index.php');
        exit();
    }
}

/**
 * Fonction de debug
 */
function debug($data, $die = false) {
    echo '<pre style="background: #F0FDF4; padding: 15px; border: 2px solid #DC2626; border-radius: 8px; margin: 10px; font-size: 14px; max-height: 500px; overflow: auto;">';
    if (is_array($data) || is_object($data)) {
        print_r($data);
    } else {
        var_dump($data);
    }
    echo '</pre>';
    if ($die) {
        die();
    }
}

/**
 * Générer une alerte Bootstrap
 */
function showAlert($message, $type = 'info', $dismissible = true) {
    $classes = [
        'success' => 'alert-success',
        'danger' => 'alert-danger',
        'warning' => 'alert-warning',
        'info' => 'alert-info'
    ];
    $icon = [
        'success' => 'fa-check-circle',
        'danger' => 'fa-exclamation-circle',
        'warning' => 'fa-exclamation-triangle',
        'info' => 'fa-info-circle'
    ];
    $class = $classes[$type] ?? 'alert-info';
    $iconClass = $icon[$type] ?? 'fa-info-circle';
    $dismiss = $dismissible ? 'alert-dismissible fade show' : '';

    return '<div class="alert ' . $class . ' ' . $dismiss . '" role="alert">
                <i class="fas ' . $iconClass . ' me-2"></i>' . $message . '
                ' . ($dismissible ? '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' : '') . '
            </div>';
}

/**
 * Formater une distance.
 *
 * @deprecated Utiliser geoFormaterDistance() (includes/geo.php), qui travaille
 *             en mètres et applique le format retenu : arrondi à 10 m sous
 *             1 km, une décimale avec virgule au-delà. Cette fonction est
 *             conservée pour compatibilité et délègue à celle-ci.
 */
function formatDistance($km) {
    if ($km === null || !is_numeric($km)) return '';
return (string)geoFormaterDistance((float)$km * 1000);
}

/**
 * Formater la date
 */
function formatDate($date, $format = 'd/m/Y H:i') {
    if (empty($date)) return '';
    $timestamp = is_numeric($date) ? $date : strtotime($date);
    return date($format, $timestamp);
}

/**
 * Tronquer un texte
 */
function truncateText($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . $suffix;
}

// ===== CONSTANTES DE STATUT =====
define('STATUTS_RESERVATION', [
    'en_attente' => 'En attente',
    'confirmee' => 'Confirmée',
    'refusee' => 'Refusée',
    'expiree' => 'Expirée',
    'retiree' => 'Retirée',
    'annulee' => 'Annulée'
]);

define('STATUTS_STOCK', [
    'disponible' => 'Disponible',
    'stock_faible' => 'Stock faible',
    'rupture' => 'Rupture de stock',
    'en_approvisionnement' => 'En approvisionnement',
    'desactive' => 'Désactivé'
]);

define('STATUTS_PHARMACIE', [
    'en_attente' => 'En attente de validation',
    'active' => 'Active',
    'suspendue' => 'Suspendue'
]);

define('ROLES_UTILISATEUR', [
    'administrateur' => 'Administrateur',
    'pharmacien' => 'Pharmacien',
    'patient' => 'Patient'
]);
