<?php
require 'config.php';

// Récupérer tous les étudiants avec leurs résidences
$stmt = $pdo->query("
    SELECT 
        e.id AS etudiant_id,
        e.nom,
        e.prenom,
        r.type AS type_residence,
        r.date_debut,
        r.date_fin,
        v.nom AS ville,
        v.superficie,
        v.population,
        v.densite,
        v.type_densite
    FROM etudiants e
    LEFT JOIN residences r ON r.id_etudiant = e.id
    LEFT JOIN villes v ON v.id = r.id_ville
    ORDER BY e.nom, e.prenom, r.type DESC
");

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Regrouper par étudiant
$etudiants = [];
foreach ($rows as $row) {
    $id = $row['etudiant_id'];
    if (!isset($etudiants[$id])) {
        $etudiants[$id] = [
            'nom'    => $row['nom'],
            'prenom' => $row['prenom'],
            'residences' => []
        ];
    }
    if ($row['ville']) {
        $etudiants[$id]['residences'][] = $row;
    }
}

// Calcul de la densité médiane du groupe
$toutes_densites = [];
foreach ($etudiants as $e) {
    foreach ($e['residences'] as $r) {
        if ($r['densite']) $toutes_densites[] = $r['densite'];
    }
}
$mediane = null;
if (!empty($toutes_densites)) {
    sort($toutes_densites);
    $n = count($toutes_densites);
    $mediane = $n % 2 === 0
        ? ($toutes_densites[$n/2 - 1] + $toutes_densites[$n/2]) / 2
        : $toutes_densites[floor($n/2)];
}

function getTypeDensite($densite) {
    if ($densite < 40) return "Peu dense";
    elseif ($densite < 150) return "Moyennement dense";
    elseif ($densite < 1000) return "Dense";
    else return "Très densément peuplé";
}

function getBadgeColor($type) {
    switch($type) {
        case "Peu dense":            return "#6dbf67";
        case "Moyennement dense":    return "#f0a500";
        case "Dense":                return "#e07b39";
        case "Très densément peuplé":return "#d63031";
        default: return "#aaa";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Domicilomètre-Densité — BUT1 R&T</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f0f4f8;
            color: #2d3748;
            min-height: 100vh;
        }

        header {
            background: linear-gradient(135deg, #1a365d, #2c7be5);
            color: white;
            padding: 30px 40px;
            text-align: center;
        }

        header h1 {
            font-size: 2rem;
            letter-spacing: 1px;
        }

        header p {
            margin-top: 8px;
            opacity: 0.85;
            font-size: 1rem;
        }

        .container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
        }

        /* Carte médiane */
        .mediane-card {
            background: white;
            border-left: 6px solid #2c7be5;
            border-radius: 8px;
            padding: 20px 25px;
            margin-bottom: 35px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .mediane-card .icon { font-size: 2.5rem; }

        .mediane-card h2 { font-size: 1.1rem; color: #666; margin-bottom: 5px; }
        .mediane-card .valeur { font-size: 2rem; font-weight: bold; color: #1a365d; }
        .mediane-card .type {
            display: inline-block;
            margin-top: 5px;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            color: white;
            font-weight: 600;
        }

        /* Grille étudiants */
        .grille {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
        }

        .carte-etudiant {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            overflow: hidden;
            transition: transform 0.2s;
        }

        .carte-etudiant:hover { transform: translateY(-3px); }

        .carte-header {
            background: linear-gradient(135deg, #2d3748, #4a5568);
            color: white;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .avatar {
            width: 42px; height: 42px;
            background: #2c7be5;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem;
            font-weight: bold;
            flex-shrink: 0;
        }

        .carte-header h3 { font-size: 1.1rem; }
        .carte-header span { font-size: 0.85rem; opacity: 0.75; }

        .residences { padding: 15px 20px; }

        .residence-block {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 14px;
            margin-bottom: 12px;
        }

        .residence-block:last-child { margin-bottom: 0; }

        .type-label {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #888;
            margin-bottom: 8px;
        }

        .ville-nom {
            font-size: 1.15rem;
            font-weight: 700;
            color: #1a365d;
            margin-bottom: 8px;
        }

        .stats {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 8px;
            margin-bottom: 10px;
        }

        .stat {
            background: #f7fafc;
            border-radius: 6px;
            padding: 7px 10px;
            text-align: center;
        }

        .stat .label { font-size: 0.7rem; color: #999; }
        .stat .val   { font-size: 0.95rem; font-weight: 600; color: #2d3748; }

        .badge-densite {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            color: white;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .dates {
            font-size: 0.78rem;
            color: #aaa;
            margin-top: 8px;
        }

        .aucune { color: #bbb; font-style: italic; font-size: 0.9rem; padding: 10px; }

        footer {
            text-align: center;
            padding: 30px;
            color: #aaa;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>

<header>
    <h1>🏘️ Domicilomètre-Densité</h1>
    <p>BUT1 Réseaux & Télécommunications — Résidences des étudiants</p>
</header>

<div class="container">

    <!-- Carte médiane collective -->
    <?php if ($mediane !== null): ?>
    <div class="mediane-card">
        <div class="icon">📊</div>
        <div>
            <h2>Densité médiane collective du groupe</h2>
            <div class="valeur"><?= number_format($mediane, 2) ?> hab/km²</div>
            <span class="type" style="background: <?= getBadgeColor(getTypeDensite($mediane)) ?>">
                <?= getTypeDensite($mediane) ?>
            </span>
        </div>
    </div>
    <?php endif; ?>

    <!-- Grille des étudiants -->
    <div class="grille">
        <?php foreach ($etudiants as $e): ?>
        <div class="carte-etudiant">
            <div class="carte-header">
                <div class="avatar">
                    <?= strtoupper(substr($e['prenom'], 0, 1) . substr($e['nom'], 0, 1)) ?>
                </div>
                <div>
                    <h3><?= htmlspecialchars($e['prenom'] . ' ' . $e['nom']) ?></h3>
                    <span><?= count($e['residences']) ?> résidence(s)</span>
                </div>
            </div>

            <div class="residences">
                <?php if (empty($e['residences'])): ?>
                    <p class="aucune">Aucune résidence enregistrée</p>
                <?php else: ?>
                    <?php foreach ($e['residences'] as $r): ?>
                    <div class="residence-block">
                        <div class="type-label">
                            <?= $r['type_residence'] === 'principale' ? '🏠 Résidence principale' : '🏡 Résidence secondaire' ?>
                        </div>
                        <div class="ville-nom"><?= htmlspecialchars($r['ville']) ?></div>

                        <div class="stats">
                            <div class="stat">
                                <div class="label">Superficie</div>
                                <div class="val"><?= number_format($r['superficie'], 1) ?> km²</div>
                            </div>
                            <div class="stat">
                                <div class="label">Population</div>
                                <div class="val"><?= number_format($r['population'], 0, ',', ' ') ?></div>
                            </div>
                            <div class="stat">
                                <div class="label">Densité</div>
                                <div class="val"><?= number_format($r['densite'], 1) ?> /km²</div>
                            </div>
                        </div>

                        <span class="badge-densite" style="background: <?= getBadgeColor($r['type_densite']) ?>">
                            <?= htmlspecialchars($r['type_densite']) ?>
                        </span>

                        <?php if ($r['date_debut'] || $r['date_fin']): ?>
                        <div class="dates">
                            📅 <?= $r['date_debut'] ?? '?' ?> → <?= $r['date_fin'] ?? 'en cours' ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($etudiants)): ?>
        <p style="text-align:center; color:#aaa; margin-top:40px;">
            Aucun étudiant en base de données. <a href="import.php">Importer des données</a>
        </p>
    <?php endif; ?>

</div>

<footer>
    Domicilomètre-Densité — BUT1 R&T ALT
</footer>

</body>
</html>
