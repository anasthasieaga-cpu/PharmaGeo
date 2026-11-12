        <?php if (empty($layout_content_full_width)): ?></div><?php endif; ?>
    </main>
    
    <!-- ============================================================
         PharmaGeo — Pied de page du site
         Bloc commun affiché en bas de chaque page : coordonnées,
         liens utiles et chargement des scripts globaux.
         ============================================================ -->
    <!-- ===== FOOTER ===== -->
    <?php include __DIR__ . '/site_footer.php'; ?>
    
    <!-- ===== SCRIPTS ===== -->
    <!-- URL de base injectée pour les requêtes JS -->
    <script>
        window.BASE_URL = <?php echo json_encode(BASE_URL); ?>;
    </script>

    <!-- Position de la personne servant de référence au calcul des distances.
         $geo_reload = true dans une page signifie : recharger si le navigateur
         détecte une position différente de celle utilisée pour le rendu. -->
    <?php
    require_once __DIR__ . '/geo.php';
    if (!isset($geo_position)) {
        $geo_position = getPositionUtilisateur(isset($pdo) ? $pdo : null);
    }
    ?>
    <script>
        window.PHARMA_GEO = <?php echo geoConfigJS($geo_position); ?>;
        window.PHARMA_GEO.endpoint = <?php echo json_encode(BASE_URL . 'api/geoloc_api.php'); ?>;
        window.PHARMA_GEO.reload = <?php echo !empty($geo_reload) ? 'true' : 'false'; ?>;
    </script>

    <!-- Bootstrap 5 Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Leaflet JS pour la cartographie -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.js"></script>
    
    <!-- jQuery (optionnel, pour certaines fonctionnalités) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Scripts personnalisés -->
    <script src="<?php echo BASE_URL; ?>assets/js/app.js"></script>

    <!-- Détection automatique de la position de la personne -->
    <script src="<?php echo BASE_URL; ?>assets/js/position.js"></script>
    
    <!-- Responsivité globale -->
    <script src="<?php echo BASE_URL; ?>assets/js/responsive.js"></script>
    
    <?php if (isset($extra_js)): ?>
        <?php echo $extra_js; ?>
    <?php endif; ?>
    
    <!-- Script de gestion du footer -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Ajouter la classe hover-opacity-100
        document.querySelectorAll('.hover-opacity-100').forEach(el => {
            el.addEventListener('mouseenter', function() {
                this.style.opacity = '1';
            });
            el.addEventListener('mouseleave', function() {
                this.style.opacity = '0.75';
            });
        });
    });
    </script>
</body>
</html>
