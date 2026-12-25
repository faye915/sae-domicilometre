<?php
require 'config.php';

// Fonction pour calculer le type de densité
function getTypeDensite($densite) {
    if ($densite < 40) return "Peu dense";
    elseif ($densite < 150) return "Moyennement dense";
    elseif ($densite < 1000) return "Dense";
    else return "Très densément peuplé";
}

$messages = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['fichier_villes'])) {
    $fichier = $_FILES['fichier_villes']['tmp_name'];

    if (($handle = fopen($fichier, "r")) !== false) {
        $firstLine = true;
        $count = 0;

        while (($data = fgetcsv($handle, 1000, ";")) !== false) {
            // Ignorer la première ligne (en-têtes)
            if ($firstLine) { $firstLine = false; continue; }

            // Adapter les index selon votre fichier villes.csv
            // Supposé : [0]=nom, [1]=population, [2]=superficie
            $nom       = isset($data[0]) ? trim($data[0]) : null;
            $population = isset($data[1]) ? intval($data[1]) : 0;
            $superficie = isset($data[2]) ? floatval($data[2]) : 0;

            if (!$nom || $superficie == 0) continue;

            $densite = round($population / $superficie, 2);
            $type_densite = getTypeDensite($densite);

            try {
                // Éviter les doublons
                $check = $pdo->prepare("SELECT id FROM villes WHERE nom = ?");
                $check->execute([$nom]);

                if ($check->rowCount() == 0) {
                    $stmt = $pdo->prepare("
                        INSERT INTO villes (nom, superficie, population, densite, type_densite)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$nom, $superficie, $population, $densite, $type_densite]);
                    $count++;
                }
            } catch (PDOException $e) {
                $errors[] = "Erreur pour $nom : " . $e->getMessage();
            }
        }
        fclose($handle);
        $messages[] = "$count villes importées avec succès.";
    } else {
        $errors[] = "Impossible de lire le fichier.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Import Villes</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: 40px auto; padding: 20px; }
        .success { color: green; background: #eaffea; padding: 10px; border-radius: 5px; }
        .error   { color: red;   background: #ffeaea; padding: 10px; border-radius: 5px; }
        input[type=file] { margin: 10px 0; }
        button { background: #2c7be5; color: white; border: none; padding: 10px 20px; cursor: pointer; border-radius: 5px; }
    </style>
</head>
<body>
    <h2>Import du fichier villes.csv</h2>

    <?php foreach ($messages as $m): ?>
        <p class="success"><?= htmlspecialchars($m) ?></p>
    <?php endforeach; ?>
    <?php foreach ($errors as $e): ?>
        <p class="error"><?= htmlspecialchars($e) ?></p>
    <?php endforeach; ?>

    <form method="POST" enctype="multipart/form-data">
        <label>Sélectionner le fichier villes.csv :</label><br>
        <input type="file" name="fichier_villes" accept=".csv" required><br><br>
        <button type="submit">Importer les villes</button>
    </form>

    <br><a href="affichage.php">Voir le domicilomètre</a>
</body>
</html>
