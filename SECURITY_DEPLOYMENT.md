# Sécurité de déploiement PharmaGeo

## Variables à configurer hors du dépôt

En production, configurer ces variables dans l’environnement du service PHP (Apache/PHP-FPM), jamais dans un fichier accessible depuis le web :

- `PHARMAGEO_ENV=production`
- `PHARMAGEO_BASE_URL=https://pharmageo.yes.bj/`
- `PHARMAGEO_DB_HOST`, `PHARMAGEO_DB_NAME`, `PHARMAGEO_DB_USER`, `PHARMAGEO_DB_PASS`
- `PHARMAGEO_MAIL_ENABLE=1`, `PHARMAGEO_MAIL_HOST`, `PHARMAGEO_MAIL_PORT`, `PHARMAGEO_MAIL_USERNAME`, `PHARMAGEO_MAIL_PASSWORD`, `PHARMAGEO_MAIL_FROM`
- Après validation complète de HTTPS : `PHARMAGEO_FORCE_HTTPS=1` et `PHARMAGEO_HSTS=1`

`PHARMAGEO_TRUST_PROXY_HTTPS=1` ne doit être activé que si un proxy de confiance termine TLS et remplace lui-même l’en-tête `X-Forwarded-Proto`. Sinon, un client pourrait falsifier cet en-tête.

La configuration URL partagée (`includes/url_config.php`) refuse les valeurs de base `localhost` et `127.0.0.1` hors du développement local. En production, elle utilise toujours `https://pharmageo.yes.bj/`, même si une ancienne valeur locale est restée dans l’environnement du serveur. En local, `PHARMAGEO_ENV=development` garde les URLs sous le sous-dossier XAMPP.

Le compte SQL de l’application doit être dédié, limité à la base PharmaGeo et privé des droits d’administration globale. Les identifiants ne doivent pas être ceux de `root`.

## Actions nécessaires sur l’hébergement

Ce dépôt est une application XAMPP locale; il ne contient ni le certificat du domaine public ni la configuration du réseau de production. Avant d’ouvrir le site au public :

1. Installer un certificat TLS valide sur le serveur et vérifier son renouvellement automatique.
2. Vérifier les redirections HTTPS et HSTS dans le navigateur après activation des variables ci-dessus. Ne pas activer HSTS avant que HTTPS fonctionne sur toutes les pages et sous-domaines concernés.
3. N’exposer que les ports web nécessaires; interdire les connexions publiques directes au serveur SQL et aux outils d’administration.
4. Mettre en place des sauvegardes chiffrées, séparées du serveur, avec des essais réguliers de restauration.
5. Activer une limite de requêtes au proxy/WAF, en particulier sur la connexion et la demande de réinitialisation de mot de passe. Le limiteur de connexion applicatif est local au serveur et ne remplace pas cette protection périphérique.
6. Adapter `RewriteBase` et `auto_prepend_file` dans le `.htaccess` au chemin réel si mod_php est utilisé. Pour PHP-FPM, configurer le préchargement dans la configuration du pool/service; la directive `.htaccess` ne s’y applique pas.
7. Vérifier que les journaux PHP et Apache sont privés, protégés contre l’accès web et soumis à une durée de conservation définie. Les journaux d’accès ne doivent pas conserver le paramètre `token` des liens de réinitialisation.

## Protections applicatives ajoutées

- Cookies de session `HttpOnly`, `SameSite=Lax`, mode strict, cookies uniquement et attribut `Secure` sous HTTPS.
- Jetons CSRF sur connexion, inscription, réinitialisation du mot de passe, déconnexion et actions d’administration/stock/réservation; rejet des origines intersites pour les mutations.
- Renouvellement de l’identifiant de session après authentification.
- Contrôle de cohérence de session sur chaque requête : un mot de passe changé, un compte désactivé/supprimé ou un rôle modifié invalide les sessions existantes.
- Limitation locale des échecs de connexion (par adresse et identifiant), avec délai de 15 minutes.
- Remise à zéro de base limitée à l’administrateur, en POST, avec jeton CSRF et vérification du mot de passe; le code fixe n’est plus présent dans le navigateur.
- Actions de modification et suppression converties de GET à POST; les opérations de stock du pharmacien vérifient aussi l’appartenance du stock à sa pharmacie.
- Réponses d’erreur génériques côté utilisateur, erreurs détaillées consignées côté serveur, configuration et erreurs sensibles non affichées en production.
- Secrets DB/SMTP sortis du code et chargés depuis l’environnement; URL de base de production non dérivée de l’en-tête `Host`.
- En-têtes de protection HTTP, refus des fichiers cachés et du contenu de `.git`, indexation des dossiers désactivée.
- L’API publique des stocks ne permet plus de contourner les filtres de disponibilité avec `all=1`.

