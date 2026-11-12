<?php
// Navigation partagée. Les pages publiques gardent leur menu court;
// les pages applicatives réutilisent les liens de compte et de rôle.
$layout_public_header = $layout_public_header ?? true;
?>
<?php if (!$layout_public_header): include __DIR__ . '/app_nav.php'; else: ?>
<nav class="navbar navbar-expand-lg navbar-custom sticky-top" id="mainNav" aria-label="Navigation principale">
    <div class="container">
        <a class="navbar-brand navbar-brand-custom" href="<?php echo BASE_URL; ?>">
            <img class="pg-brand-wordmark" src="<?php echo BASE_URL; ?>assets/identite/logos/svg/pharmageo-logo-horizontal.svg" alt="PharmaGeo">
        </a>
        <button class="navbar-toggler" id="primaryNavToggle" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Ouvrir le menu">
            <span class="navbar-toggler-icon" aria-hidden="true"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
                <li class="nav-item"><a class="nav-link nav-link-custom" href="<?php echo BASE_URL; ?>"><i class="fas fa-home me-1"></i>Accueil</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom" href="<?php echo BASE_URL; ?>pages/patient/recherche.php"><i class="fas fa-search me-1"></i>Rechercher</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom" href="<?php echo BASE_URL; ?>pages/patient/carte.php"><i class="fas fa-map-marker-alt me-1"></i>Carte</a></li>
                <?php if (estConnecte()): ?>
                    <li class="nav-item"><a class="nav-link nav-link-custom" href="<?php echo BASE_URL . lienDashboard(); ?>"><i class="fas fa-user me-1"></i>Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link btn-nav-connect" href="<?php echo BASE_URL; ?>deconnexion.php"><i class="fas fa-sign-out-alt me-1"></i>Déconnexion</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link btn-nav-connect" href="<?php echo BASE_URL; ?>connexion.php"><i class="fas fa-sign-in-alt me-1"></i>Connexion</a></li>
                    <li class="nav-item"><a class="nav-link btn-nav-register" href="<?php echo BASE_URL; ?>inscription.php"><i class="fas fa-user-plus me-1"></i>S'inscrire</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<?php endif; ?>
