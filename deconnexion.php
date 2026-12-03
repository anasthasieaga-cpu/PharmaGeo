<?php
// ============================================================
// PharmaGeo — Déconnexion
// Déconnecte l'utilisateur, journalise l'action, détruit la
// session puis affiche une page de confirmation.
// ============================================================
$GLOBALS['PHARMAGEO_DB_OPTIONAL'] = true;
require_once __DIR__ . '/includes/bootstrap.php';

// ===== VÉRIFICATION SI L'UTILISATEUR EST CONNECTÉ =====
$is_logged_in = isset($_SESSION['user_id']);

// ===== APRES DÉCONNEXION =====
// En mode maintenance, l'accueil public est bloqué : on renvoie alors vers
// la page de connexion (toujours accessible) au lieu de l'accueil.
$en_maintenance = function_exists('maintenance_est_active') && maintenance_est_active();
$url_apres_deconnexion = $en_maintenance ? BASE_URL . 'connexion.php' : BASE_URL . 'index.php';

// ===== TRAITEMENT DE LA DÉCONNEXION =====
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['confirm'] ?? '') === 'yes' && csrf_token_valide()) {
    
    // Journalisation de la déconnexion
    if ($is_logged_in && $pdo !== null) {
        try {
            $log_stmt = $pdo->prepare("
                INSERT INTO log (Action, Adresse_ip, Navigateur, Resultat, Id_utilisateur)
                VALUES ('Déconnexion', :ip, :user_agent, 'succes', :user_id)
            ");
            $log_stmt->execute([
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
                ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                ':user_id' => $_SESSION['user_id']
            ]);
        } catch(PDOException $e) {
            // Ignorer
        }
    }

    // Détruire la session
    $_SESSION = array();
    
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $params['path'], 'domain' => $params['domain'], 'secure' => $params['secure'], 'httponly' => $params['httponly'], 'samesite' => $params['samesite'] ?? 'Lax']);
    }
    
    session_destroy();
    
    // Redirection après 2 secondes
    header('Refresh: 2; url=' . $url_apres_deconnexion);
    $deconnexion_reussie = true;
    
} else {
    $deconnexion_reussie = false;
}

$page_title = 'Déconnexion - PharmaGeo';
?>
<!DOCTYPE html>
<html lang="fr">
<!-- ===== EN-TÊTE DE PAGE (META ET RESSOURCES) ===== -->
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        /* ===== VARIABLES & BASE ===== */
        :root {
            --primary-green: #16A34A;
            --primary-orange: #166534;
            --white: #ffffff;
            --dark-text: #1F2937;
            --gray-text: #64748B;
            --shadow-xl: 0 30px 80px rgba(0,0,0,0.16);
            --shadow-glow-green: 0 8px 40px rgba(22,163,74, 0.20);
            --radius-lg: 24px;
            --transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f4f9f6;
            padding: 28px;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: radial-gradient(circle at 14% 18%, rgba(22,163,74,.09), transparent 28%), radial-gradient(circle at 86% 82%, rgba(22,83,52,.07), transparent 30%);
            z-index: 0;
        }

        body::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(ellipse at center, transparent 25%, rgba(15,46,25,.025) 100%);
            z-index: 1;
            pointer-events: none;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(40px) scale(0.96); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-15px); }
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @keyframes sceneFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-7px); }
        }

        @keyframes scenePulse {
            0%, 100% { opacity: .78; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.06); }
        }

        .animate-fade-up { animation: fadeInUp 0.8s ease-out forwards; }
        .animate-float { animation: float 3s ease-in-out infinite; }

        /* ===== CARTE DE DÉCONNEXION ===== */
        .logout-card {
            position: relative;
            z-index: 2;
            display: grid;
            grid-template-columns: minmax(0, 1.02fr) minmax(0, .98fr);
            align-items: stretch;
            background: rgba(255, 255, 255, 0.97);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 30px;
            box-shadow: 0 30px 90px rgba(15,46,25,.13);
            border: 1px solid rgba(22,163,74,.10);
            max-width: 1000px;
            width: 100%;
            padding: 14px;
            transition: var(--transition);
        }

        .logout-card:hover { box-shadow: 0 34px 100px rgba(15,46,25,.16); }

        .logout-visual {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 430px;
            overflow: hidden;
            border-radius: 22px;
            background: linear-gradient(145deg, #EAF8EE 0%, #F7FCF8 62%, #E2F4E8 100%);
        }
        .logout-visual::before,
        .logout-visual::after { content:''; position:absolute; inset:0; border-radius:inherit; }
        .logout-visual::before { z-index:1; background:linear-gradient(135deg,rgba(12,64,37,.46),rgba(22,163,74,.18) 56%,rgba(255,255,255,.08)); }
        .logout-visual::after { z-index:2; border:1px solid rgba(255,255,255,.26); pointer-events:none; }
        .logout-photo-scene { position:absolute; z-index:0; inset:0; overflow:hidden; width:auto; height:auto; }
        .logout-photo { position:absolute; display:block; inset:0; width:100%; height:100%; overflow:hidden; margin:0; object-fit:cover; background:#dceee1; }
        .logout-photo img { display:block; width:100%; height:100%; object-fit:cover; }
        .logout-photo--main { animation:logoutPhotoKenBurns 26s ease-in-out infinite alternate; }
        .logout-photo--detail { opacity:0; animation:logoutPhotoCrossfade 24s ease-in-out 5s infinite,logoutPhotoKenBurns 28s ease-in-out infinite alternate-reverse; }
        @keyframes logoutPhotoKenBurns { from { transform:scale(1.02); } to { transform:scale(1.13); } }
        @keyframes logoutPhotoCrossfade { 0%,15% { opacity:0; } 35%,72% { opacity:1; } 92%,100% { opacity:0; } }
        .logout-content { display: flex; flex-direction: column; justify-content: center; padding: 38px 44px; }
        .logout-brand { display: inline-flex; align-items: center; width: fit-content; margin-bottom: 30px; }
        .logout-brand img { display: block; width: auto; height: 42px; max-width: 210px; object-fit: contain; }
        .logout-kicker { display: block; margin-bottom: 12px; color: #15803D; font-size: .76rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
        .logout-icon { display: inline-flex; align-items: center; justify-content: center; width: 42px; height: 42px; padding: 0; margin-bottom: 14px; border-radius: 14px; background: #EAF8EE; color: #15803D; font-size: 1.1rem; }
        .logout-icon.is-success { background: #EAF8EE; color: #15803D; }
        .logout-icon.is-warning { background: #FFF4E5; color: #B45309; }
        .logout-copy { max-width: 430px; }
        .logout-progress { display: flex; align-items: center; gap: 9px; margin: 0 0 20px; color: #64748B; font-size: .84rem; font-weight: 600; }
        .logout-progress__dot { width: 8px; height: 8px; border-radius: 50%; background: #16A34A; box-shadow: 0 0 0 5px rgba(22,163,74,.10); animation: scenePulse 2.6s ease-in-out infinite; }

        .logout-icon {
            background: #FFF0EF;
            color: #B91C1C;
        }

        .logout-card h2 {
            font-size: clamp(1.65rem, 2.6vw, 2.15rem);
            font-weight: 800;
            color: var(--dark-text);
            line-height: 1.16;
            margin-bottom: 12px;
        }

        .logout-card h2 .highlight {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-orange));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .logout-card p {
            color: var(--gray-text);
            font-size: 1rem;
            line-height: 1.7;
            margin-bottom: 22px;
        }

        /* ===== BOUTONS D'ACTION ===== */
        .btn-group-custom {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-orange));
            color: white;
            border: none;
            padding: 12px 32px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 0.95rem;
            transition: var(--transition);
            box-shadow: var(--shadow-glow-green);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-primary-custom:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 40px rgba(22,163,74,0.4);
            color: white;
        }

        .btn-danger-custom {
            background: #DC2626;
            color: white;
            border: none;
            padding: 12px 32px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 0.95rem;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-danger-custom:hover {
            background: #B91C1C;
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(220,38,38,0.3);
            color: white;
        }

        .btn-outline-custom {
            border: 2px solid var(--gray-text);
            color: var(--gray-text);
            background: transparent;
            padding: 10px 28px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.95rem;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-outline-custom:hover {
            border-color: var(--primary-green);
            color: var(--primary-green);
            transform: translateY(-3px);
        }

        .spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #D8EDE0;
            border-top-color: #16A34A;
            border-radius: 50%;
            animation: spin 1.5s linear infinite;
            margin-right: 8px;
        }

        /* ===== FORMES FLOTTANTES EN ARRIÈRE-PLAN ===== */
        .floating-shapes {
            position: fixed;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            overflow: hidden;
            pointer-events: none;
            z-index: 0;
        }

        .floating-shapes .shape {
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,0.05);
            animation: float 8s ease-in-out infinite;
        }

        .floating-shapes .shape:nth-child(1) {
            width: 400px;
            height: 400px;
            top: -150px;
            right: -100px;
            animation-delay: 0s;
            background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, transparent 70%);
        }

        .floating-shapes .shape:nth-child(2) {
            width: 250px;
            height: 250px;
            bottom: 80px;
            left: -80px;
            animation-delay: 2s;
            background: radial-gradient(circle, rgba(255,255,255,0.06) 0%, transparent 70%);
        }

        .floating-shapes .shape:nth-child(3) {
            width: 180px;
            height: 180px;
            top: 40%;
            right: 15%;
            animation-delay: 4s;
            background: radial-gradient(circle, rgba(255,255,255,0.05) 0%, transparent 70%);
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 576px) {
            body { padding: 14px; }
            .logout-card { grid-template-columns: 1fr; padding: 9px; border-radius: 24px; }
            .logout-visual { min-height: 225px; border-radius: 17px; }
            .logout-content { padding: 22px 18px 24px; }
            .logout-brand { margin-bottom: 20px; }
            .logout-brand img { height: 34px; max-width: 180px; }
            .logout-card h2 { font-size: 1.55rem; }
            .logout-card p { font-size: .92rem; }
            .btn-group-custom { flex-direction: column; align-items: stretch; }
            .btn-primary-custom, .btn-danger-custom, .btn-outline-custom { 
                justify-content: center; 
                padding: 12px 20px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; scroll-behavior: auto !important; }
        }
    </style>
    <link rel="stylesheet" href="assets/css/responsive.css">    <!-- Palette verte PharmaGeo -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/palette.css">
    <!-- Favicon & identité visuelle PharmaGéo -->
    <link rel="icon" href="<?php echo BASE_URL; ?>assets/identite/favicons/favicon.ico" sizes="any">
    <link rel="icon" type="image/svg+xml" href="<?php echo BASE_URL; ?>assets/identite/favicons/favicon.svg">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo BASE_URL; ?>assets/identite/favicons/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="<?php echo BASE_URL; ?>assets/identite/favicons/favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="<?php echo BASE_URL; ?>assets/identite/favicons/apple-touch-icon.png">
    <link rel="manifest" href="<?php echo BASE_URL; ?>assets/identite/favicons/site.webmanifest">
    <meta property="og:image" content="<?php echo BASE_URL; ?>assets/identite/reseaux-sociaux/og-image-1200x630.png">
</head>
<body>

    <!-- ===== FLOATING SHAPES ===== -->
    <div class="floating-shapes">
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
    </div>

    <!-- ===== CONFIRMATION DE SESSION ===== -->
    <main class="logout-card animate-fade-up">
        <div class="logout-visual" role="img" aria-label="Photos de médicaments en arrière-plan, animées en fondu">
            <div class="logout-photo-scene" aria-hidden="true">
                <img class="logout-photo logout-photo--main" src="https://images.unsplash.com/photo-1655313719848-23d645684e4a?auto=format&amp;fit=crop&amp;fm=jpg&amp;q=78&amp;w=1200" alt="" fetchpriority="high" decoding="async">
                <img class="logout-photo logout-photo--detail" src="https://images.unsplash.com/photo-1631980838568-8859e153f037?auto=format&amp;fit=crop&amp;fm=jpg&amp;q=76&amp;w=1200" alt="" loading="lazy" decoding="async">
            </div>
        </div>
        <div class="logout-content">
            <a class="logout-brand" href="<?php echo BASE_URL; ?>index.php" aria-label="PharmaGeo, accueil">
                <img src="<?php echo BASE_URL; ?>assets/identite/logos/svg/pharmageo-logo-horizontal.svg" alt="PharmaGeo">
            </a>
            <div class="logout-copy">
                <span class="logout-kicker">PharmaGeo · Votre espace</span>
        <?php if ($deconnexion_reussie): ?>
            <!-- ===== DÉCONNEXION RÉUSSIE ===== -->
            <div class="logout-icon is-success">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2>Déconnexion <span class="highlight">réussie</span></h2>
            <?php if ($en_maintenance): ?>
                <p>Merci d’avoir utilisé PharmaGeo. Votre session est fermée et vous allez être redirigé vers la page de connexion.</p>
            <?php else: ?>
                <p>Merci d’avoir utilisé PharmaGeo. Votre session est fermée et vous allez être redirigé vers la page d’accueil.</p>
            <?php endif; ?>
            <div class="logout-progress"><span class="logout-progress__dot" aria-hidden="true"></span>Retour automatique en cours</div>
            <div class="spinner" style="margin: 0 auto 16px; display: block;"></div>
            <a href="<?php echo $url_apres_deconnexion; ?>" class="btn-primary-custom">
                <?php if ($en_maintenance): ?>
                    <i class="fas fa-sign-in-alt"></i> Aller à la connexion
                <?php else: ?>
                    <i class="fas fa-home"></i> Retour à l'accueil
                <?php endif; ?>
            </a>

        <?php elseif ($is_logged_in): ?>
            <!-- ===== CONFIRMATION DE DÉCONNEXION ===== -->
            <div class="logout-icon is-warning">
                <i class="fas fa-sign-out-alt"></i>
            </div>
            <h2>Déconnexion</h2>
            <p>Êtes-vous sûr de vouloir vous déconnecter de votre compte ?</p>
            <div class="btn-group-custom">
                <form method="POST" action="<?php echo BASE_URL; ?>deconnexion.php" class="d-inline"><?php echo csrf_champ(); ?><input type="hidden" name="confirm" value="yes"><button type="submit" class="btn-danger-custom"><i class="fas fa-sign-out-alt"></i> Oui, me déconnecter</button></form>
                <a href="javascript:history.back()" class="btn-outline-custom">
                    <i class="fas fa-arrow-left"></i> Annuler
                </a>
            </div>

        <?php else: ?>
            <!-- ===== NON CONNECTÉ ===== -->
            <div class="logout-icon is-success">
                <i class="fas fa-info-circle"></i>
            </div>
            <h2>Déjà <span class="highlight">déconnecté</span></h2>
            <p>Vous n'êtes pas connecté à votre compte.</p>
            <div class="btn-group-custom">
                <a href="<?php echo BASE_URL; ?>connexion.php" class="btn-primary-custom">
                    <i class="fas fa-sign-in-alt"></i> Se connecter
                </a>
                <a href="<?php echo BASE_URL; ?>" class="btn-outline-custom">
                    <i class="fas fa-home"></i> Accueil
                </a>
            </div>
        <?php endif; ?>

            </div>
        </div>
    </main>

    <!-- ===== SCRIPTS ===== -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            <?php if ($deconnexion_reussie): ?>
            // Compteur de redirection
            let seconds = 3;
            const counter = setInterval(function() {
                seconds--;
                if (seconds <= 0) {
                    clearInterval(counter);
                    window.location.href = '<?php echo $url_apres_deconnexion; ?>';
                }
            }, 1000);
            <?php endif; ?>

            // ===== CONSOLE LOG =====
            console.log('%c PharmaGeo - Déconnexion ', 'background: linear-gradient(135deg, #16A34A, #166534); color: white; font-size: 16px; font-weight: bold; padding: 10px 20px; border-radius: 8px;');
            console.log('%c À bientôt sur PharmaGeo !', 'color: #666; font-size: 14px;');

        });
    </script>

</body>
</html>
