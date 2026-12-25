<?php
require '../config.php';
header('Content-Type: application/json; charset=utf-8');
 
$groupe = isset($_GET['groupe']) ? $_GET['groupe'] : 'LK1';
 
$stmt = $pdo->prepare("
    SELECT 
        e.nom,
        e.prenom,
        e.groupe,
        e.adresse_principal,
        e.adresse_secondaire,
        v.nom_ville,
        v.cp,
        d.val_densite,
        d.type
    FROM etudiant e
    LEFT JOIN residence r ON r.id_etudiant = e.id_etudiant
    LEFT JOIN ville v ON v.id_ville = r.id_ville
    LEFT JOIN densite d ON d.id_ville = v.id_ville
    WHERE e.groupe = ?
    ORDER BY e.nom
");
$stmt->execute([$groupe]);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($data, JSON_UNESCAPED_UNICODE);
?>