<?php
require 'config.php';

$messages = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['fichier_etudiants'])) {
    $fichier = $_FILES['fichier_etudiants']['tmp_name'];

    if (($handle = fopen($fichier, "r")) !== false) {
        $firstLine = true;
        $count = 0;

        while (($data = fgetcsv($handle, 1000, ";")) !== false) {
            if ($firstLine) { $firstLine = false; continue; }

            // Format CSV supposé :
            // nom ; prenom ; ville_principale ; date_debut_p ; date_fin_p ; ville_secondaire ; date_debut_s ; date_fin_s
            $nom              = isset($data[0]) ? trim($data[0]) : null;
            $prenom           = isset($data[1]) ? trim($data[1]) : null;
            $ville_principale = isset($data[2]) ? trim($data[2]) : null;
            $date_debut_p     = isset($data[3]) ? trim($data[3]) : null;
            $date_fin_p       = isset($data[4]) ? trim($data[4]) : null;
            $ville_secondaire = isset($data[5]) ? trim($data[5]) : null;
            $date_debut_s     = isset($data[6]) ? trim($data[6]) : null;
            $date_fin_s       = isset($data[7]) ? trim($data[7]) : null;

            if (!$nom || !$prenom || !$ville_principale) continue;

            try {
                // Insérer l'étudiant
                $stmt = $pdo->prepare("INSERT INTO etudiants (nom, prenom) VALUES (?, ?)");
                $stmt->execute([$nom, $prenom]);
                $id_etudiant = $pdo->lastInsertId();

                // Chercher la ville principale
                $villeStmt = $pdo->prepare("SELECT id FROM villes WHERE nom = ?");
                $villeStmt->execute([$ville_principale]);
                $ville = $villeStmt->fetch();

                if ($ville) {
                    $res = $pdo->prepare("
                        INSERT INTO residences (id_etudiant, id_ville, type, date_debut, date_fin)
                        VALUES (?, ?, 'principale', ?, ?)
                    ");
                    $res->execute([$id_etudiant, $ville['id'], $date_debut_p, $date_fin_p]);
                } else {
                    $errors[] = "Ville '$ville_principale' introuvable en BDD pour $prenom $nom.";
                }

                // Résidence secondaire (optionnelle)
                if ($ville_secondaire) {
                    $villeStmt->execute([$ville_secondaire]);
                    $villeS = $villeStmt->fetch();

                    if ($villeS) {
                        $res2 = $pdo->prepare("
                            INSERT INTO residences (id_etudiant, id_ville, type, date_debut, date_fin)
                            VALUES (?, ?, 'secondaire', ?, ?)
                        ");
                        $res2->execute([$id_etudiant, $villeS['id'], $date_debut_s, $date_fin_s]);
                    } else {
                        $errors[] = "Ville secondaire '$ville_secondaire' introuvable pour $prenom $nom.";
                    }
                }

                $count++;
            } catch (PDOException $e) {
                $errors[] = "Erreur pour $prenom $nom : " . $e->getMessage();
            }
        }
        fclose($handle);
        $messages[] = "$count étudiants importés avec succès.";
    } else {
        $errors[] = "Impossible de lire le fichier.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Import Étudiants</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: 40px auto; padding: 20px; }
        .success { color: green; background: #eaffea; padding: 10px; border-radius: 5px; margin: 5px 0; }
        .error   { color: red;   background: #ffeaea; padding: 10px; border-radius: 5px; margin: 5px 0; }
        button { background: #2c7be5; color: white; border: none; padding: 10px 20px; cursor: pointer; border-radius: 5px; }
        .format { background: #f5f5f5; padding: 10px; border-radius: 5px; font-size: 13px; margin: 10px 0; }
    </style>
</head>
<body>
    <h2>Import du fichier étudiants (CSV)</h2>

    <div class="format">
        <strong>Format CSV attendu (séparateur ; ) :</strong><br>
        nom ; prenom ; ville_principale ; date_debut ; date_fin ; ville_secondaire ; date_debut_s ; date_fin_s
    </div>

    <?php foreach ($messages as $m): ?>
        <p class="success"><?= htmlspecialchars($m) ?></p>
    <?php endforeach; ?>
    <?php foreach ($errors as $e): ?>
        <p class="error"><?= htmlspecialchars($e) ?></p>
    <?php endforeach; ?>

    <form method="POST" enctype="multipart/form-data">
        <label>Sélectionner le fichier CSV étudiants :</label><br>
        <input type="file" name="fichier_etudiants" accept=".csv" required><br><br>
        <button type="submit">Importer les étudiants</button>
    </form>

    <br>
    <a href="import_villes.php">← Importer les villes d'abord</a> |
    <a href="affichage.php">Voir le domicilomètre →</a>
</body>
</html>
