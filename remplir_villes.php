<?php
require 'config.php';

$messages = [];
$errors = [];
$count = 0;

$villes_utiles = [
    '25490','92160','25400','60000','90000','25200','90100','90850',
    '34770','70400','25310','70200','69001','69003','28300','13001',
    '39570','25500','93160','25600','25700','68800','39350','25420','81000',
];

function getTypeDensite($densite) {
    if ($densite < 40)        return 'Peu dense';
    elseif ($densite < 150)   return 'Moyennement dense';
    elseif ($densite < 1000)  return 'Dense';
    else                      return 'Très densément peuplé';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $chemin = __DIR__ . '/ville.csv';

    if (!file_exists($chemin)) {
        $errors[] = "Fichier ville.csv introuvable.";
    } else {
        $handle = fopen($chemin, 'r');
        $firstLine = true;

        while (($data = fgetcsv($handle, 2000, ',')) !== false) {
            if ($firstLine) { $firstLine = false; continue; }

            // dep,nom,cp,nb_hab_2010,nb_hab_1999,nb_hab_2012,dens,surf,long,lat,alt_min,alt_max
            $nom         = isset($data[1])  ? trim($data[1])     : null;
            $cp          = isset($data[2])  ? trim($data[2])     : null;
            $nb_hab_2010 = isset($data[3])  ? intval($data[3])   : 0;
            $nb_hab_1999 = isset($data[4])  ? intval($data[4])   : 0;
            $nb_hab_2012 = isset($data[5])  ? intval($data[5])   : 0;
            $surf        = isset($data[7])  ? floatval($data[7]) : 0;
            $lat         = isset($data[9])  ? floatval($data[9]) : 0;
            $alt_min     = isset($data[10]) ? intval($data[10])  : 0;
            $alt_max     = isset($data[11]) ? intval($data[11])  : 0;

            if (!$nom || !$cp || $surf == 0) continue;

            $cp_court = substr(preg_replace('/[^0-9]/', '', explode('-', $cp)[0]), 0, 5);
            if (!in_array($cp_court, $villes_utiles)) continue;

            try {
                // Vérifier si ville existe déjà
                $check = $pdo->prepare("SELECT id_ville FROM ville WHERE cp = ? AND nom_ville = ?");
                $check->execute([$cp_court, $nom]);

                if ($check->rowCount() == 0) {
                    // Insérer la ville
                    $stmt = $pdo->prepare("
                        INSERT INTO ville (nom_ville, cp, superficie, population, nb_hab_1999, nb_hab_2012, lat, alt_min, alt_max)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$nom, $cp_court, $surf, $nb_hab_2010, $nb_hab_1999, $nb_hab_2012, $lat, $alt_min, $alt_max]);
                    $id_ville = $pdo->lastInsertId();
                    $count++;
                } else {
                    $row = $check->fetch();
                    $id_ville = $row['id_ville'];
                    // Mettre à jour nb_hab_1999 et nb_hab_2012
                    $upd = $pdo->prepare("UPDATE ville SET nb_hab_1999=?, nb_hab_2012=? WHERE id_ville=?");
                    $upd->execute([$nb_hab_1999, $nb_hab_2012, $id_ville]);
                }

                // Insérer densité pour chaque année
                $annees = [
                    1999 => $nb_hab_1999,
                    2010 => $nb_hab_2010,
                    2012 => $nb_hab_2012,
                ];

                foreach ($annees as $annee => $pop) {
                    if ($pop == 0) continue;
                    $dens = round($pop / $surf, 2);
                    $type = getTypeDensite($dens);

                    // Éviter les doublons
                    $checkD = $pdo->prepare("SELECT id_densite FROM densite WHERE id_ville = ? AND annee = ?");
                    $checkD->execute([$id_ville, $annee]);

                    if ($checkD->rowCount() == 0) {
                        $stmtD = $pdo->prepare("
                            INSERT INTO densite (superficie, val_densite, type, id_ville, annee)
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $stmtD->execute([$surf, $dens, $type, $id_ville, $annee]);
                    }
                }

            } catch (PDOException $e) {
                $errors[] = "Erreur pour $nom : " . $e->getMessage();
            }
        }
        fclose($handle);
        $messages[] = "$count nouvelles villes insérées avec densités pour 1999, 2010 et 2012 !";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Remplir table ville</title>
    <style>
        body    { font-family: Arial, sans-serif; max-width: 650px; margin: 50px auto; padding: 20px; }
        h2      { color: #1a365d; }
        .success{ background:#eaffea; color:#1a5c1a; padding:12px; border-radius:6px; margin:8px 0; }
        .error  { background:#ffeaea; color:#7a1a1a; padding:12px; border-radius:6px; margin:8px 0; }
        .info   { background:#e8f0fe; color:#1a3c7a; padding:12px; border-radius:6px; margin:12px 0; font-size:14px; }
        button  { background:#2c7be5; color:white; border:none; padding:12px 28px; border-radius:6px; font-size:15px; cursor:pointer; }
        button:hover { background:#1a5cb8; }
    </style>
</head>
<body>

<h2>🏙️ Remplissage — Table ville + densite (1999 / 2010 / 2012)</h2>

<div class="info">
    <strong>Ce script va :</strong><br>
    1. Lire <code>ville.csv</code> dans le même dossier<br>
    2. Mettre à jour les colonnes <code>nb_hab_1999</code> et <code>nb_hab_2012</code> dans ville<br>
    3. Insérer 3 lignes dans <code>densite</code> par ville (une par année)
</div>

<?php foreach ($messages as $m): ?>
    <p class="success">✅ <?= htmlspecialchars($m) ?></p>
<?php endforeach; ?>
<?php foreach ($errors as $e): ?>
    <p class="error">❌ <?= htmlspecialchars($e) ?></p>
<?php endforeach; ?>

<form method="POST">
    <button type="submit">▶ Lancer le remplissage</button>
</form>

<br><a href="site/recherche_etudiant.php">→ Voir le domicilomètre</a>

</body>
</html>