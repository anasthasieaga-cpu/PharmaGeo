# Architecture partagée de PharmaGeo

## Initialisation commune

Toute page PHP qui utilise la base de données ou la session charge une fois le bootstrap correspondant à sa profondeur :

```php
require_once __DIR__ . '/includes/bootstrap.php';       // fichier à la racine
require_once __DIR__ . '/../includes/bootstrap.php';    // admin/ ou pharmacien/
require_once __DIR__ . '/../../includes/bootstrap.php'; // pages/patient/
```

`includes/bootstrap.php` charge `includes/config.php` puis `includes/session.php`. La configuration fournit `BASE_URL`, `BASE_PATH`, l'unique connexion PDO `$pdo` et les fonctions partagées. Ne recréez pas PDO ou `BASE_URL` dans une page.

Les API chargent le même bootstrap. En cas d'échec de connexion, la configuration renvoie une réponse JSON 500 pour `/api/`. La page de déconnexion peut poursuivre sans base en définissant `$GLOBALS['PHARMAGEO_DB_OPTIONAL'] = true` avant le bootstrap. `includes/maintenance.php` conserve sa connexion autonome, car elle peut s'exécuter dans `auto_prepend_file` avant le chargement de la configuration principale.

## Navigation et pied de page

- `includes/site_nav.php` est le point d'entrée partagé du menu. Il affiche la navigation publique ou délègue à `includes/app_nav.php` pour les liens de compte, notifications et rôle.
- `includes/site_footer.php` contient le pied de page public commun.
- `includes/header.php` ajoute le document HTML, les ressources partagées et l'ouverture du contenu pour les pages applicatives classiques.
- `includes/footer.php` ferme le contenu applicatif, réutilise le pied de page commun et charge les scripts partagés.

Les pages publiques avec un `<head>` spécifique incluent `site_nav.php` et `site_footer.php` sans remplacer leurs styles ni leurs scripts métier. Les consoles qui ont une barre latérale et un shell dédié gardent leur shell visuel; leurs fichiers de rendu partagé se trouvent dans `includes/dashboard.php`.

## Règles pour les nouvelles pages

1. Charger `bootstrap.php` avant toute sortie HTML et avant tout traitement qui utilise la session.
2. Utiliser `BASE_URL` pour les liens et `$pdo` pour les requêtes.
3. Pour une page applicative standard, inclure `header.php` après le traitement PHP et `footer.php` à la fin du contenu.
4. Pour une page publique avec une tête personnalisée, inclure `site_nav.php` puis `site_footer.php`; charger `assets/css/site-layout.css` et `assets/js/responsive.js`.
5. Garder les autorisations, requêtes et traitements spécifiques dans la page ou dans un module métier; les composants de layout ne font que présenter l'interface.
