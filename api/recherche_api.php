<?php
// ============================================================
// API : Recherche de médicaments (autocomplétion)
// GET /api/recherche_api.php?q=terme
// Retourne un tableau JSON de médicaments disponibles
// ============================================================

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (mb_strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

try {
    // Recherche par nom commercial, DCI ou synonyme ;
    // "disponible" compte les pharmacies actives avec du stock
    $sql = "SELECT DISTINCT
                m.Id_medicament,
                m.Nom_commercial,
                m.DCI,
                m.Forme,
                m.Dosage,
                (SELECT COUNT(*) FROM stock s
                 WHERE s.Id_medicament = m.Id_medicament
                   AND s.Quantite > 0
                   AND s.Statut = 'disponible'
                   AND EXISTS (SELECT 1 FROM pharmacie p WHERE p.Id_pharmacie = s.Id_pharmacie AND p.Statut = 'active')
                ) as disponible
            FROM medicament m
            WHERE (m.Nom_commercial LIKE :nom
               OR m.DCI LIKE :dci
               OR m.Id_medicament IN (
                   SELECT Id_medicament FROM medicament_synonyme WHERE Libelle LIKE :synonyme
               ))
            ORDER BY CASE WHEN m.Nom_commercial LIKE :nom_prioritaire THEN 0 ELSE 1 END,
                     m.Nom_commercial ASC
            LIMIT 10";

    $stmt = $pdo->prepare($sql);
    $debut = $query . '%';
    $stmt->execute([
        ':nom' => $debut,
        ':dci' => $debut,
        ':synonyme' => $debut,
        ':nom_prioritaire' => $debut
    ]);
    $resultats = $stmt->fetchAll();

    echo json_encode($resultats);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur lors de la recherche.']);
}
