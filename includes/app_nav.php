<?php
// Navigation applicative avec compte, notifications et liens par rôle.
?>
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top <?php echo !empty($layout_public_header) ? 'navbar-custom' : ''; ?>" style="background: linear-gradient(135deg, var(--primary-green), var(--night-green)); box-shadow: 0 4px 20px rgba(0,0,0,0.2);">
        <div class="container">
            <!-- Logo / Marque -->
            <a class="navbar-brand navbar-brand-custom fw-bold d-flex align-items-center" href="<?php echo BASE_URL; ?>">
                <img class="pg-brand-wordmark" src="<?php echo BASE_URL; ?>assets/identite/logos/svg/pharmageo-logo-horizontal-blanc.svg" alt="PharmaGeo">
            </a>
            
            <!-- Bouton Toggle pour mobile -->
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" 
                    aria-controls="navbarNav" aria-expanded="false" aria-label="Ouvrir le menu" id="primaryNavToggle">
                <span class="pg-menu-icon" aria-hidden="true"><span></span><span></span><span></span></span>
            </button>
            
            <!-- Navigation -->
            <div class="collapse navbar-collapse" id="navbarNav">
                <!-- Menu principal -->
                <?php if (!empty($layout_public_header)): ?><ul class="navbar-nav ms-auto align-items-lg-center gap-1">
                    <li class="nav-item"><a class="nav-link nav-link-custom" href="<?php echo BASE_URL; ?>"><i class="fas fa-home me-1"></i>Accueil</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-custom" href="<?php echo BASE_URL; ?>pages/patient/recherche.php"><i class="fas fa-search me-1"></i>Rechercher</a></li>
                    <li class="nav-item"><a class="nav-link nav-link-custom" href="<?php echo BASE_URL; ?>pages/patient/carte.php"><i class="fas fa-map-marker-alt me-1"></i>Carte</a></li>
                    <?php if (estConnecte()): ?><li class="nav-item"><a class="nav-link nav-link-custom" href="<?php echo BASE_URL . lienDashboard(); ?>"><i class="fas fa-user me-1"></i>Dashboard</a></li><li class="nav-item"><a class="nav-link btn-nav-connect" href="<?php echo BASE_URL; ?>deconnexion.php"><i class="fas fa-sign-out-alt me-1"></i>Déconnexion</a></li>
                    <?php else: ?><li class="nav-item"><a class="nav-link btn-nav-connect" href="<?php echo BASE_URL; ?>connexion.php"><i class="fas fa-sign-in-alt me-1"></i>Connexion</a></li><li class="nav-item"><a class="nav-link btn-nav-register" href="<?php echo BASE_URL; ?>inscription.php"><i class="fas fa-user-plus me-1"></i>S'inscrire</a></li><?php endif; ?>
                </ul><?php else: ?><ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" 
                           href="<?php echo BASE_URL; ?>">
                            <i class="fas fa-home"></i> Accueil
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'recherche.php') !== false ? 'active' : ''; ?>" 
                           href="<?php echo BASE_URL; ?>pages/patient/recherche.php">
                            <i class="fas fa-search"></i> Rechercher
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'carte.php') !== false ? 'active' : ''; ?>" 
                           href="<?php echo BASE_URL; ?>pages/patient/carte.php">
                            <i class="fas fa-map-marker-alt"></i> Carte
                        </a>
                    </li>
                    <?php if (estConnecte() && aRole('pharmacien')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'pharmacien') !== false ? 'active' : ''; ?>" 
                               href="<?php echo BASE_URL; ?>pharmacien/dashboard.php">
                                <i class="fas fa-store"></i> Mon officine
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (estConnecte() && aRole('administrateur')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'admin') !== false ? 'active' : ''; ?>" 
                               href="<?php echo BASE_URL; ?>admin/dashboard.php">
                                <i class="fas fa-crown"></i> Administration
                            </a>
                        </li>
                    <?php endif; ?>
                </ul><?php endif; ?>

                <?php if (estConnecte() && aRole('pharmacien')): ?>
                    <a class="btn btn-light text-success fw-semibold rounded-pill px-3 ms-lg-2 my-2 my-lg-0"
                       href="<?php echo BASE_URL; ?>index.php">
                        <i class="fas fa-house me-2"></i>Retour à l’accueil
                    </a>
                <?php endif; ?>
                
                <!-- Menu utilisateur -->
                <ul class="navbar-nav">
                    <?php if (estConnecte()): ?>
                        <!-- Notifications : ouvre le menu au clic, et mène
                             directement à la page des notifications. -->
                        <li class="nav-item dropdown">
                            <a class="nav-link position-relative" href="<?php echo BASE_URL . lienNotifications(); ?>"
                               id="notificationsDropdown" role="button"
                               data-navbar-dropdown aria-expanded="false" title="Mes notifications">
                                <i class="fas fa-bell"></i>
                                <?php if ($notifications_non_lues > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge"
                                          style="font-size: 0.6rem;" data-unread="<?php echo $notifications_non_lues; ?>">
                                        <?php echo $notifications_non_lues; ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationsDropdown" style="min-width: 300px;">
                                <li><h6 class="dropdown-header"><i class="fas fa-bell me-2"></i>Notifications</h6></li>
                                <li><hr class="dropdown-divider"></li>
                                <?php if ($notifications_non_lues > 0): ?>
                                    <li><a class="dropdown-item text-primary" href="<?php echo BASE_URL . lienNotifications(); ?>">
                                        <i class="fas fa-circle text-primary" style="font-size: 0.5rem;"></i>
                                        <?php echo $notifications_non_lues; ?> notification(s) non lue(s)
                                    </a></li>
                                <?php else: ?>
                                    <li><a class="dropdown-item text-muted" href="<?php echo BASE_URL . lienNotifications(); ?>">
                                        <i class="fas fa-check-circle text-success"></i> Aucune notification
                                    </a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-center text-muted small" href="<?php echo BASE_URL . lienNotifications(); ?>">
                                    Voir toutes les notifications
                                </a></li>
                            </ul>
                        </li>
                        
                        <!-- Profil utilisateur : vraie balise select. Le navigateur
                             affiche la liste au clic, comme un select
                             classique, et le choix ouvre la page.
                             Sans JavaScript, le bouton "Valider" du
                             <noscript> fait la même chose. -->
                        <li class="nav-item">
                            <form class="d-flex align-items-center" method="get"
                                  action="<?php echo BASE_URL; ?>redirection.php">
                                <i class="fas fa-user-circle me-1 navbar-select-icone" style="font-size: 1.3rem;"></i>
                                <select name="vers" class="navbar-select" title="Menu du compte"
                                        aria-label="Menu du compte"
                                        onchange="this.form.submit()">
                                    <option value="" selected disabled><?php echo htmlspecialchars($user_fullname); ?></option>
                                    <option value="dashboard">Tableau de bord</option>
                                    <option value="profil">Mon profil</option>
                                    <option value="historique">Historique</option>
                                    <?php if (aRole('pharmacien')): ?>
                                        <option value="officine">Gérer ma pharmacie</option>
                                    <?php endif; ?>
                                    <?php if (aRole('administrateur')): ?>
                                        <option value="administration">Administration</option>
                                    <?php endif; ?>
                                    <option value="deconnexion">Déconnexion</option>
                                </select>
                                <noscript>
                                    <button type="submit" class="btn btn-sm btn-light ms-1">Valider</button>
                                </noscript>
                            </form>
                        </li>
                    <?php else: ?>
                        <!-- Utilisateur non connecté -->
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo BASE_URL; ?>connexion.php">
                                <i class="fas fa-sign-in-alt me-1"></i>Connexion
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link btn btn-light text-dark px-3 rounded-pill mx-1" 
                               href="<?php echo BASE_URL; ?>inscription.php" 
                               style="background: rgba(255,255,255,0.9);">
                                <i class="fas fa-user-plus me-1"></i>S'inscrire
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
