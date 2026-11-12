<?php
// ============================================================
// PharmaGeo — En-tête du site
// Bloc commun affiché en haut de chaque page : navigation
// principale, méta-données et récupération des notifications.
// ============================================================

// ===== VARIABLES PAR DÉFAUT =====
$page_title = $page_title ?? 'PharmaGeo - Recherche de médicaments';
$page_description = $page_description ?? 'Plateforme de géolocalisation des pharmacies et recherche de disponibilité des médicaments à Porto-Novo';
$page_keywords = $page_keywords ?? 'pharmacie, médicaments, Porto-Novo, géolocalisation, santé, Bénin';
$page_author = 'PharmaGeo';

// Récupérer les notifications non lues si l'utilisateur est connecté
$notifications_non_lues = 0;
if (estConnecte() && isset($pdo)) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM notification WHERE Id_utilisateur = :user AND Lu = 0");
        $stmt->execute([':user' => getIdUtilisateur()]);
        $result = $stmt->fetch();
        $notifications_non_lues = $result['total'] ?? 0;
    } catch(PDOException $e) {
        // Ignorer les erreurs de notification
    }
}

// Récupérer le nom complet de l'utilisateur
$user_fullname = '';
if (estConnecte()) {
    $user_fullname = ($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '');
    $user_fullname = trim($user_fullname) ?: 'Utilisateur';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($page_description); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($page_keywords); ?>">
    <meta name="author" content="<?php echo htmlspecialchars($page_author); ?>">
    <meta name="robots" content="index, follow">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?php echo htmlspecialchars($page_title); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($page_description); ?>">
    <meta property="og:url" content="<?php echo BASE_URL; ?>">
    <meta property="og:image" content="<?php echo BASE_URL; ?>assets/identite/reseaux-sociaux/og-image-1200x630.png">
    
    <!-- Favicon & identité visuelle PharmaGéo -->
    <link rel="icon" href="<?php echo BASE_URL; ?>assets/identite/favicons/favicon.ico" sizes="any">
    <link rel="icon" type="image/svg+xml" href="<?php echo BASE_URL; ?>assets/identite/favicons/favicon.svg">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo BASE_URL; ?>assets/identite/favicons/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="<?php echo BASE_URL; ?>assets/identite/favicons/favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="<?php echo BASE_URL; ?>assets/identite/favicons/apple-touch-icon.png">
    <link rel="manifest" href="<?php echo BASE_URL; ?>assets/identite/favicons/site.webmanifest">
    <meta name="theme-color" content="#16A34A">
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Leaflet CSS pour la cartographie -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.css" />
    
    <!-- Styles personnalisés -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    
    <!-- Responsivité globale -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/responsive.css">
    
    <!-- Palette verte PharmaGeo : harmonise les composants Bootstrap -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/palette.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/site-layout.css">
    
    <?php if (isset($extra_css)): ?>
        <?php echo $extra_css; ?>
    <?php endif; ?>
</head>
<body>
    <!-- ===== NAVIGATION PRINCIPALE ===== -->
    <?php
    $layout_public_header = false;
    include __DIR__ . '/site_nav.php';
    ?>

    <!-- Menus de la barre de navigation. Bootstrap 5 les gère ; ce script
         prend le relais si la bibliothèque JavaScript n'est pas chargée. -->
    <script src="<?php echo BASE_URL; ?>assets/js/navbar_dropdown.js"></script>
    
    <!-- ===== CONTENU PRINCIPAL ===== -->
    <main class="py-4">
        <?php if (empty($layout_content_full_width)): ?><div class="container"><?php endif; ?>
            <?php
            // Afficher les messages flash s'il y en a
            if (isset($_SESSION['flash_message'])) {
                echo showAlert($_SESSION['flash_message']['message'], $_SESSION['flash_message']['type']);
                unset($_SESSION['flash_message']);
            }
            ?>
