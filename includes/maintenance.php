<?php
// ============================================================
require_once __DIR__ . '/session.php';
// PharmaGeo — Mode maintenance
// Lecture/écriture du paramètre maintenance_mode dans la table
// `settings` et blocage de la plateforme pour tous les
// utilisateurs qui ne sont pas administrateurs.
//
// Ce fichier est autonome : il n'exécute aucun include et n'exécute
// que des `define()` protégés pour rester compatible avec les pages
// qui chargent includes/config.php (chargé plus tard dans la requête).
// ============================================================

/**
 * Accès aux paramètres de connexion MySQL.
 * Réutilise les constantes définies par includes/config.php si elles
 * existent déjà, sinon retombe sur les valeurs par défaut (XAMPP)
 * SANS définir de constante globale (pour ne pas écraser config.php).
 */
function maintenance_parametres_bdd() {
    $production = strtolower(trim((string)(getenv('PHARMAGEO_ENV') ?: ''))) === 'production';
    return [
        'hote' => defined('DB_HOST') ? DB_HOST : (getenv('PHARMAGEO_DB_HOST') !== false ? getenv('PHARMAGEO_DB_HOST') : ($production ? '' : 'localhost')),
        'base' => defined('DB_NAME') ? DB_NAME : (getenv('PHARMAGEO_DB_NAME') !== false ? getenv('PHARMAGEO_DB_NAME') : ($production ? '' : 'gestion_soutenance')),
        'user' => defined('DB_USER') ? DB_USER : (getenv('PHARMAGEO_DB_USER') !== false ? getenv('PHARMAGEO_DB_USER') : ($production ? '' : 'root')),
        'pass' => defined('DB_PASS') ? DB_PASS : (getenv('PHARMAGEO_DB_PASS') !== false ? getenv('PHARMAGEO_DB_PASS') : '')
    ];
}

/**
 * Connexion PDO dédiée à la gestion du mode maintenance.
 * Retourne null si la base est inaccessible (aucune levée d'exception).
 */
function maintenance_obtenir_pdo() {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $params = maintenance_parametres_bdd();
    if ($params['hote'] === '' || $params['base'] === '' || $params['user'] === '') return null;
    try {
        $pdo = new PDO(
            'mysql:host=' . $params['hote'] . ';dbname=' . $params['base'] . ';charset=utf8mb4',
            $params['user'],
            $params['pass'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => true,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
            ]
        );
    } catch (PDOException $e) {
        return null;
    }
    return $pdo;
}

/**
 * Indique si le mode maintenance est actuellement actif.
 * $forcer_relecture = true relit la base et ignore le cache de la requête
 * (utilisé après un enregistrement pour refléter immédiatement le nouvel état).
 */
function maintenance_est_active($forcer_relecture = false) {
    static $actif = null;
    if ($actif !== null && !$forcer_relecture) {
        return $actif;
    }
    $pdo = maintenance_obtenir_pdo();
    if ($pdo === null) {
        $actif = false;
        return $actif;
    }
    try {
        $stmt = $pdo->prepare("SELECT Valeur FROM settings WHERE Cle = :cle");
        $stmt->execute([':cle' => 'maintenance_mode']);
        $row = $stmt->fetch();
        $actif = ($row && $row['Valeur'] === '1');
    } catch (PDOException $e) {
        $actif = false;
    }
    return $actif;
}

/**
 * Enregistre le mode maintenance (true = actif, false = inactif).
 * Crée la table `settings` si besoin.
 */
function maintenance_enregistrer($actif) {
    $pdo = maintenance_obtenir_pdo();
    if ($pdo === null) {
        return;
    }
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS settings (
                Cle              VARCHAR(50) NOT NULL,
                Valeur           TEXT DEFAULT NULL,
                Date_mise_a_jour TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                                 ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (Cle)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch (PDOException $e) {
        // déjà créée ou aucune permission
    }
    $valeur = $actif ? '1' : '0';
    try {
        $stmt = $pdo->prepare("INSERT INTO settings (Cle, Valeur) VALUES (:cle, :valeur)
                               ON DUPLICATE KEY UPDATE Valeur = VALUES(Valeur)");
        $stmt->execute([':cle' => 'maintenance_mode', ':valeur' => $valeur]);
    } catch (PDOException $e) {
        // ignorer silencieusement
    }
    // Invalide le cache pour que la page en cours reflète l'état enregistré.
    maintenance_est_active(true);
}

/**
 * Chemin de la page courante relatif à la racine du projet
 * (ex : "/connexion.php", "/admin/parametres.php").
 */
function maintenance_chemin_relatif() {
    static $chemin = null;
    if ($chemin !== null) {
        return $chemin;
    }
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
    $racine = str_replace('\\', '/', dirname(__DIR__));
    $chemin = '/' . ltrim(str_replace($racine, '', $script), '/');
    return $chemin;
}

/**
 * Pages autorisées pendant une maintenance (connexion des
 * administrateurs, réinitialisation de mot de passe, déconnexion).
 */
function maintenance_page_autorisee($chemin_relatif = null) {
    if ($chemin_relatif === null) {
        $chemin_relatif = maintenance_chemin_relatif();
    }
    $basename = basename($chemin_relatif);
    return in_array($basename, [
        'connexion.php',
        'deconnexion.php',
        'motdepasse-oublie.php',
        'reinitialiser-mot-de-passe.php'
    ], true);
}

/**
 * URL de base du projet, utilisable AVANT que includes/config.php ne soit
 * chargé (c'est le cas lorsque cette page est affichée par l'auto_prepend).
 * La valeur est déduite de l'emplacement du fichier sur le disque par rapport
 * à la racine web, ce qui reste juste quelle que soit la profondeur de la page
 * demandée (/connexion.php, /admin/dashboard.php, ...).
 */
function maintenance_base_url() {
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    if (defined('BASE_URL')) {
        $base = BASE_URL;
        return $base;
    }
    $configured = trim((string)(getenv('PHARMAGEO_BASE_URL') ?: ''));
    $parts = $configured !== '' ? parse_url($configured) : false;
    if (is_array($parts) && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) && !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['query']) && !isset($parts['fragment'])) {
        $base = strtolower($parts['scheme']) . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '') . rtrim(($parts['path'] ?? '/') ?: '/', '/') . '/';
        return $base;
    }
    $localHost = strtolower((string)(parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST) ?: ''));
    $isLocal = in_array($localHost, ['localhost', '127.0.0.1', '::1'], true) && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    if (getenv('PHARMAGEO_TRUST_PROXY_HTTPS') === '1') {
        $forwardedProto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        if ($forwardedProto === 'https') $scheme = 'https';
    }
    $host = $isLocal ? ($_SERVER['HTTP_HOST'] ?? 'localhost') : '';
    $racine = str_replace('\\', '/', dirname(__DIR__));
    $docroot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/\\'));
    if ($docroot !== '' && stripos($racine, $docroot) === 0) {
        $prefixe = rtrim(substr($racine, strlen($docroot)), '/');
        $base = ($host !== '' ? $scheme . '://' . $host : '') . $prefixe . '/';
    } else {
        // Repli : le projet n'est pas sous la racine web (alias Apache).
        $base = $host !== '' ? $scheme . '://' . $host . '/' : '/';
    }
    return $base;
}

/**
 * Affiche la page de maintenance (HTML, ou JSON pour /api) puis arrête
 * l'exécution du script.
 */
function maintenance_afficher_page() {
    $chemin_relatif = maintenance_chemin_relatif();
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $est_api = stripos($uri, '/api/') !== false || stripos($chemin_relatif, '/api/') !== false;

    if ($est_api) {
        http_response_code(503);
        header('Content-Type: application/json');
        echo json_encode([
            'succes' => false,
            'erreur' => 'La plateforme est temporairement indisponible pour maintenance.',
            'code' => 'MAINTENANCE'
        ]);
        exit();
    }

    http_response_code(503);
    header('Retry-After: 3600');
    ?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance - PharmaGeo</title>
    <link rel="icon" href="<?php echo htmlspecialchars(maintenance_base_url(), ENT_QUOTES, 'UTF-8'); ?>assets/identite/favicons/favicon.ico" sizes="any">
    <link rel="icon" type="image/svg+xml" href="<?php echo htmlspecialchars(maintenance_base_url(), ENT_QUOTES, 'UTF-8'); ?>assets/identite/favicons/favicon.svg">
    <link rel="apple-touch-icon" href="<?php echo htmlspecialchars(maintenance_base_url(), ENT_QUOTES, 'UTF-8'); ?>assets/identite/favicons/apple-touch-icon.png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(maintenance_base_url(), ENT_QUOTES, 'UTF-8'); ?>assets/css/palette.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #F4F9F6;
            padding: 26px;
            overflow-x: hidden;
            position: relative;
        }
        body::after {
            content: '';
            position: fixed;
            inset: 0;
            background:
                radial-gradient(circle at 12% 14%, rgba(22,163,74,0.08) 0%, transparent 28%),
                radial-gradient(circle at 88% 86%, rgba(22,83,52,0.07) 0%, transparent 30%);
            z-index: 0;
            pointer-events: none;
        }
        .card-maintenance {
            position: relative;
            z-index: 1;
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            align-items: stretch;
            background: rgba(255,255,255,0.96);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border-radius: 30px;
            box-shadow: 0 30px 90px rgba(15,46,25,.13);
            border: 1px solid rgba(22,163,74,.10);
            max-width: 1000px;
            width: 100%;
            padding: 14px;
            animation: fadeUp 0.7s ease-out;
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(40px) scale(0.97); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .maintenance-visual { position:relative; display:flex; align-items:center; justify-content:center; min-height:430px; overflow:hidden; border-radius:22px; background:linear-gradient(145deg,#EAF8EE 0%,#F7FCF8 62%,#E2F4E8 100%); }
        .maintenance-visual::before,.maintenance-visual::after { content:""; position:absolute; inset:0; border-radius:inherit; }
        .maintenance-visual::before { z-index:1; background:linear-gradient(135deg,rgba(12,64,37,.46),rgba(22,163,74,.18) 56%,rgba(255,255,255,.08)); }
        .maintenance-visual::after { z-index:2; border:1px solid rgba(255,255,255,.26); pointer-events:none; }
        .maintenance-photo-scene { position:absolute; z-index:0; inset:0; overflow:hidden; width:auto; height:auto; }
        .maintenance-photo { position:absolute; display:block; inset:0; width:100%; height:100%; overflow:hidden; margin:0; object-fit:cover; background:#dceee1; }
        .maintenance-photo--main { animation:maintenancePhotoKenBurns 27s ease-in-out infinite alternate; }
        .maintenance-photo--detail { opacity:0; }
        .maintenance-photo--detail { animation:maintenancePhotoCrossfade 24s ease-in-out 5s infinite,maintenancePhotoKenBurns 28s ease-in-out infinite alternate-reverse; }
        @keyframes maintenancePhotoKenBurns { from { transform:scale(1.02); } to { transform:scale(1.13); } }
        @keyframes maintenancePhotoCrossfade { 0%,15%{opacity:0} 35%,72%{opacity:1} 92%,100%{opacity:0} }
        .maintenance-content { display:flex; flex-direction:column; justify-content:center; padding:38px 44px; }
        .maintenance-brand { display:inline-flex; width:fit-content; margin-bottom:30px; }
        .maintenance-brand img { display:block; width:auto; height:42px; max-width:210px; object-fit:contain; }
        .maintenance-status { display:flex; align-items:center; gap:10px; color:#64748B; font-size:.88rem; font-weight:600; margin-top:4px; }
        .maintenance-status__dot { width:9px; height:9px; border-radius:50%; background:#D4880F; box-shadow:0 0 0 5px rgba(212,136,15,.12); animation:maintenanceSignal 2.6s ease-in-out infinite; }
        @keyframes maintenanceSignal { 50% { opacity:.55; box-shadow:0 0 0 8px rgba(212,136,15,.05); } }
        .card-maintenance h1 {
            font-size: clamp(1.65rem,2.6vw,2.1rem);
            font-weight: 800;
            color: #1F2937;
            margin-bottom: 8px;
            line-height:1.16;
        }
        .card-maintenance h1 span {
            background: linear-gradient(135deg, #16A34A, #166534);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .card-maintenance .badge-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(22,163,74,0.10);
            color: #166534;
            padding: 6px 18px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 18px;
        }
        .card-maintenance p {
            color: #64748b;
            font-size: 0.98rem;
            line-height: 1.75;
            margin-bottom: 26px;
        }
        .btn-maintenance {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, #16A34A, #166534);
            color: white;
            border: none;
            padding: 13px 34px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 0.95rem;
            text-decoration: none;
            box-shadow: 0 10px 36px rgba(22,163,74,0.28);
            transition: all 0.3s ease;
        }
        .btn-maintenance:hover {
            transform: translateY(-3px);
            box-shadow: 0 16px 46px rgba(22,163,74,0.36);
            color: white;
        }
        @media (max-width: 576px) {
            body { padding:14px; }
            .card-maintenance { grid-template-columns:1fr; padding:9px; border-radius:24px; }
            .maintenance-visual { min-height:220px; border-radius:17px; }
            .maintenance-content { padding:22px 18px 25px; }
            .maintenance-brand { margin-bottom:20px; }
            .maintenance-brand img { height:34px; max-width:180px; }
            .card-maintenance h1 { font-size: 1.5rem; }
            .card-maintenance p { font-size:.92rem; }
            .btn-maintenance { justify-content:center; width:100%; }
        }
        @media (prefers-reduced-motion: reduce) { *,*::before,*::after { animation-duration:.01ms!important; animation-iteration-count:1!important; scroll-behavior:auto!important; } }
    </style>
</head>
<body>
    <main class="card-maintenance">
        <div class="maintenance-visual" role="img" aria-label="Photos d’un technicien intervenant sur un serveur et de développeurs travaillant sur du code">
            <div class="maintenance-photo-scene" aria-hidden="true">
                <img class="maintenance-photo maintenance-photo--main" src="https://images.unsplash.com/photo-1753964724380-2c5ae02512a8?auto=format&amp;fit=crop&amp;fm=jpg&amp;q=78&amp;w=1200" alt="" fetchpriority="high" decoding="async">
                <img class="maintenance-photo maintenance-photo--detail" src="https://images.unsplash.com/photo-1629904853893-c2c8981a1dc5?auto=format&amp;fit=crop&amp;fm=jpg&amp;q=76&amp;w=1200" alt="" loading="lazy" decoding="async">
            </div>
        </div>
        <div class="maintenance-content">
            <a class="maintenance-brand" href="<?php echo htmlspecialchars(maintenance_base_url(), ENT_QUOTES, 'UTF-8'); ?>" aria-label="PharmaGeo, accueil">
                <img src="<?php echo htmlspecialchars(maintenance_base_url(), ENT_QUOTES, 'UTF-8'); ?>assets/identite/logos/svg/pharmageo-logo-horizontal.svg" alt="PharmaGeo">
            </a>
            <span class="badge-pill"><i class="fas fa-shield-heart" aria-hidden="true"></i> Bientôt de retour</span>
            <h1>Maintenance <span>en cours</span></h1>
            <p>
                La plateforme <strong>PharmaGeo</strong> est actuellement en maintenance.
                Nous travaillons à améliorer votre expérience. Merci de revenir plus tard.
            </p>
            <div class="maintenance-status" role="status"><span class="maintenance-status__dot" aria-hidden="true"></span>Mise à jour des services en cours</div>
            <a href="<?php echo htmlspecialchars(maintenance_base_url(), ENT_QUOTES, 'UTF-8'); ?>connexion.php" class="btn-maintenance">
                <i class="fas fa-sign-in-alt"></i> Espace administrateur
            </a>
        </div>
    </main>
</body>
</html>
<?php
    exit();
}

/**
 * Vérifie le mode maintenance : si actif et que l'utilisateur n'est
 * pas administrateur (sauf pages de connexion), on bloque l'accès.
 * Sans argument PDO : ce fichier gère lui-même sa connexion.
 * À appeler le plus tôt possible (fichier auto-prepend).
 */
function bloquer_si_maintenance() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $est_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'administrateur';

    // Aperçu réservé aux administrateurs : affiche la page de maintenance
    // telle qu'un visiteur la verrait (via index.php?maintenance_preview=1),
    // quelle que soit l'état réel du mode.
    if ($est_admin && isset($_GET['maintenance_preview']) && $_GET['maintenance_preview'] === '1') {
        maintenance_afficher_page();
    }

    if (maintenance_est_active() && !$est_admin && !maintenance_page_autorisee()) {
        maintenance_afficher_page();
    }
}
