<?php
// Initialisation commune aux pages web et aux points d'API.
// Les scripts métiers restent responsables de leur autorisation et de leur rendu.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/fonctions.php';
require_once __DIR__ . '/session.php';
csrf_verifier_origine_requete();

// Invalide les sessions si le compte est désactivé, change de rôle ou change
// de mot de passe. Le hash reste côté serveur dans la session PHP.
if (isset($_SESSION['user_id']) && $pdo instanceof PDO) {
    try {
        $authCheck = $pdo->prepare('SELECT Mot_de_passe, Role, Statut FROM utilisateur WHERE Id_utilisateur = :id LIMIT 1');
        $authCheck->execute([':id' => (int)$_SESSION['user_id']]);
        $authUser = $authCheck->fetch();
        $validSession = $authUser
            && $authUser['Statut'] === 'actif'
            && ($authUser['Role'] ?? '') === ($_SESSION['role'] ?? '')
            && isset($_SESSION['auth_password_hash'])
            && is_string($_SESSION['auth_password_hash'])
            && is_string($authUser['Mot_de_passe'] ?? null)
            && hash_equals((string)$_SESSION['auth_password_hash'], $authUser['Mot_de_passe']);
        if (!$validSession) {
            $_SESSION = [];
            session_destroy();
            http_response_code(401);
            header('Cache-Control: no-store');
            if (stripos((string)($_SERVER['REQUEST_URI'] ?? ''), '/api/') !== false) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['error' => 'Session expirée. Veuillez vous reconnecter.']);
                exit;
            }
            header('Location: ' . BASE_URL . 'connexion.php?session=expiree');
            exit;
        }
    } catch (PDOException $e) {
        error_log('[PharmaGeo] Vérification de session impossible (code ' . $e->getCode() . ').');
        http_response_code(503);
        exit('Service temporairement indisponible.');
    }
}
