<?php
// Point d'entrée sécurisé de la réinitialisation réservée à l'administration.
require_once __DIR__ . '/../includes/reinitialiser.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function reinitialiser_reponse($status, $data) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    reinitialiser_reponse(405, ['error' => 'Méthode non autorisée.']);
}
if (($_SESSION['role'] ?? '') !== 'administrateur' || empty($_SESSION['user_id'])) {
    reinitialiser_reponse(403, ['error' => 'Accès réservé à l’administration.']);
}
if (!csrf_token_valide()) reinitialiser_reponse(403, ['error' => 'Jeton de sécurité invalide. Rechargez la page.']);

$payload = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($payload)) $payload = $_POST;
$niveau = (string)($payload['niveau'] ?? '');
$password = (string)($payload['password'] ?? '');
if (!in_array($niveau, ['donnees', 'total'], true) || $password === '' || strlen($password) > 1024) {
    reinitialiser_reponse(400, ['error' => 'Confirmation invalide.']);
}

try {
    $stmt = $pdo->prepare('SELECT Mot_de_passe FROM utilisateur WHERE Id_utilisateur = :id AND Role = :role LIMIT 1');
    $stmt->execute([':id' => (int)$_SESSION['user_id'], ':role' => 'administrateur']);
    $hash = $stmt->fetchColumn();
    if (!is_string($hash) || !password_verify($password, $hash)) {
        reinitialiser_reponse(403, ['error' => 'Mot de passe incorrect.']);
    }
    reinitialiser_executer($niveau);
} catch (Throwable $e) {
    error_log('[PharmaGeo] Échec de réinitialisation (code ' . $e->getCode() . ').');
    reinitialiser_reponse(500, ['error' => 'La réinitialisation a échoué.']);
}

if ($niveau === 'total') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $p['path'], 'domain' => $p['domain'], 'secure' => $p['secure'], 'httponly' => $p['httponly'], 'samesite' => $p['samesite'] ?? 'Lax']);
    }
    session_destroy();
}
reinitialiser_reponse(200, ['success' => true, 'niveau' => $niveau]);
