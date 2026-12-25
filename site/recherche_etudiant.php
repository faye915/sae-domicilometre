<?php
require '../config.php';

$etudiant  = null;
$erreur    = null;
$groupe_etudiants = [];
$groupe_selectionne = isset($_GET['groupe']) ? $_GET['groupe'] : null;

// Requête par groupe
if ($groupe_selectionne) {

    if ($groupe_selectionne === 'Groupe14') {
        $stmt_groupe = $pdo->prepare("
            SELECT 
                e.nom, e.prenom, e.groupe, e.email, e.formation,
                e.adresse_principal, e.adresse_secondaire,
                vp.nom_ville AS ville_principale, vp.cp AS cp_principal,
                vp.population AS pop_principale, vp.superficie AS surf_principale,
                dp.val_densite AS densite_principale, dp.type AS type_principale,
                vs.nom_ville AS ville_secondaire,
                ds.val_densite AS densite_secondaire, ds.type AS type_secondaire
            FROM etudiant e
            JOIN ville vp        ON vp.id_ville = e.idDP
            LEFT JOIN ville vs   ON vs.id_ville = e.idDS
            JOIN densite dp      ON dp.id_ville = e.idDP AND dp.annee = 2010
            LEFT JOIN densite ds ON ds.id_ville = e.idDS AND ds.annee = 2010
            WHERE (e.nom = 'ALPHA'   AND e.prenom = 'Alice')
               OR (e.nom = 'BRAVO'   AND e.prenom = 'Bruno')
               OR (e.nom = 'CHARLIE' AND e.prenom = 'Chloe')
            ORDER BY e.nom
        ");
        $stmt_groupe->execute([]);
    } else {
        $stmt_groupe = $pdo->prepare("
            SELECT 
                e.nom, e.prenom, e.groupe, e.email, e.formation,
                e.adresse_principal, e.adresse_secondaire,
                vp.nom_ville AS ville_principale, vp.cp AS cp_principal,
                vp.population AS pop_principale, vp.superficie AS surf_principale,
                dp.val_densite AS densite_principale, dp.type AS type_principale,
                vs.nom_ville AS ville_secondaire,
                ds.val_densite AS densite_secondaire, ds.type AS type_secondaire
            FROM etudiant e
            JOIN ville vp        ON vp.id_ville = e.idDP
            LEFT JOIN ville vs   ON vs.id_ville = e.idDS
            JOIN densite dp      ON dp.id_ville = e.idDP AND dp.annee = 2010
            LEFT JOIN densite ds ON ds.id_ville = e.idDS AND ds.annee = 2010
            WHERE e.groupe = ?
            ORDER BY e.nom
        ");
        $stmt_groupe->execute([$groupe_selectionne]);
    }

    $groupe_etudiants = $stmt_groupe->fetchAll(PDO::FETCH_ASSOC);

    $moyenne_densite = null;
    $densites = array_filter(
        array_column($groupe_etudiants, 'densite_principale'),
        fn($d) => $d !== null && $d > 0
    );
    if (!empty($densites)) {
        $moyenne_densite = round(array_sum($densites) / count($densites), 2);
    }
}

// Requête par nom/prénom
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom    = strtoupper(trim($_POST['nom']));
    $prenom = ucfirst(strtolower(trim($_POST['prenom'])));

    $stmt = $pdo->prepare("
        SELECT 
            e.nom, e.prenom, e.groupe, e.email, e.formation,
            e.adresse_principal, e.adresse_secondaire,
            vp.nom_ville AS ville_principale, vp.cp AS cp_principal,
            vp.population AS pop_principale, vp.superficie AS surf_principale,
            vp.alt_min AS alt_min_p, vp.alt_max AS alt_max_p,
            dp.val_densite AS densite_principale, dp.type AS type_principale,
            vs.nom_ville AS ville_secondaire, vs.cp AS cp_secondaire,
            vs.population AS pop_secondaire, vs.superficie AS surf_secondaire,
            ds.val_densite AS densite_secondaire, ds.type AS type_secondaire
        FROM etudiant e
        JOIN ville vp        ON vp.id_ville = e.idDP
        LEFT JOIN ville vs   ON vs.id_ville = e.idDS
        JOIN densite dp      ON dp.id_ville = e.idDP AND dp.annee = 2010
        LEFT JOIN densite ds ON ds.id_ville = e.idDS AND ds.annee = 2010
        WHERE e.nom = ? AND e.prenom = ?
        LIMIT 1
    ");
    $stmt->execute([$nom, $prenom]);
    $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$etudiant) {
        $erreur = "Aucun étudiant trouvé pour $prenom $nom.";
    }
}

function getBadgeColor($type) {
    switch($type) {
        case 'Peu dense':             return '#6dbf67';
        case 'Moyennement dense':     return '#f0a500';
        case 'Dense':                 return '#e07b39';
        case 'Très densément peuplé': return '#d63031';
        default: return '#aaa';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recherche étudiant</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        /* ── Bouton Ajouter dans le header ── */
        header {
            position: relative;
        }
        .btn-ajouter {
            position: absolute;
            top: 50%;
            right: 24px;
            transform: translateY(-50%);
            background: #fff;
            color: #1a365d;
            font-weight: 700;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.95rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.18);
            transition: background 0.2s, color 0.2s;
            white-space: nowrap;
        }
        .btn-ajouter:hover {
            background: #1a365d;
            color: #fff;
        }

        /* ── Tableau scrollable horizontalement ── */
        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border-radius: 8px;
        }
        .groupe-table {
            width: 100%;
            min-width: 900px; /* force le scroll si écran étroit */
            border-collapse: collapse;
        }
        .groupe-table th,
        .groupe-table td {
            white-space: nowrap;
            padding: 10px 12px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            font-size: 0.88rem;
        }
        .groupe-table thead tr {
            background: #1a365d;
            color: #fff;
        }
        .groupe-table tbody tr:nth-child(even) {
            background: #f7fafc;
        }
        .groupe-table tbody tr:hover {
            background: #ebf4ff;
        }
    </style>
</head>
<body>

<header>
    <h1>🔍 Domicilomètre — Recherche étudiants</h1>
    <p>BUT1 R&T ALT — Densité des résidences</p>
    <!-- ✅ Bouton déplacé ici, dans le body, positionné dans le header -->
    <a href="formulaire.php" class="btn-ajouter">+ Ajouter un étudiant</a>
</header>

<div class="container">

    <!-- ══ SECTION 1 : Recherche individuelle ══ -->
    <div class="card">
        <h2>👤 Recherche individuelle</h2>
        <form method="POST">
            <div class="form-row">
                <input type="text" name="nom" placeholder="Nom (ex: ALPHA)"
                       value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" required>
                <input type="text" name="prenom" placeholder="Prénom (ex: Alice)"
                       value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>" required>
                <button type="submit" class="btn">🔍 Rechercher</button>
            </div>
        </form>
    </div>

    <?php if ($erreur): ?>
        <div class="erreur">❌ <?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <?php if ($etudiant): ?>
    <div class="etudiant-card">
        <div class="etudiant-header">
            <div class="avatar">
                <?= strtoupper(substr($etudiant['prenom'],0,1) . substr($etudiant['nom'],0,1)) ?>
            </div>
            <div>
                <h3><?= htmlspecialchars($etudiant['prenom'] . ' ' . $etudiant['nom']) ?></h3>
                <div style="margin-top:5px;">
                    <span class="groupe-badge">Groupe <?= htmlspecialchars($etudiant['groupe']) ?></span>
                    <?php if ($etudiant['email']): ?>
                    <span class="email-badge">
                        ✉ <a href="mailto:<?= htmlspecialchars($etudiant['email']) ?>">
                            <?= htmlspecialchars($etudiant['email']) ?>
                        </a>
                    </span>
                    <?php endif; ?>
                    <?php if ($etudiant['formation']): ?>
                    <span class="formation-badge">
                        🎓 <?= htmlspecialchars($etudiant['formation']) ?>
                    </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="residences">
            <?php if ($etudiant['ville_principale']): ?>
            <div class="residence-block">
                <div class="res-titre">🏠 Résidence principale</div>
                <div class="ville-nom"><?= htmlspecialchars($etudiant['ville_principale']) ?></div>
                <div class="stats">
                    <div class="stat"><div class="label">Code postal</div><div class="val"><?= $etudiant['cp_principal'] ?></div></div>
                    <div class="stat"><div class="label">Population</div><div class="val"><?= number_format($etudiant['pop_principale'],0,',',' ') ?></div></div>
                    <div class="stat"><div class="label">Superficie</div><div class="val"><?= $etudiant['surf_principale'] ?> km²</div></div>
                    <div class="stat"><div class="label">Densité</div><div class="val"><?= $etudiant['densite_principale'] ?> /km²</div></div>
                    <div class="stat"><div class="label">Alt. min</div><div class="val"><?= $etudiant['alt_min_p'] ?> m</div></div>
                    <div class="stat"><div class="label">Alt. max</div><div class="val"><?= $etudiant['alt_max_p'] ?> m</div></div>
                </div>
                <span class="badge" style="background:<?= getBadgeColor($etudiant['type_principale']) ?>">
                    <?= htmlspecialchars($etudiant['type_principale']) ?>
                </span>
                <div class="adresse">📍 <?= htmlspecialchars($etudiant['adresse_principal']) ?></div>
            </div>
            <?php endif; ?>
            <?php if ($etudiant['ville_secondaire']): ?>
            <div class="residence-block">
                <div class="res-titre">🏡 Résidence secondaire</div>
                <div class="ville-nom"><?= htmlspecialchars($etudiant['ville_secondaire']) ?></div>
                <div class="stats">
                    <div class="stat"><div class="label">Code postal</div><div class="val"><?= $etudiant['cp_secondaire'] ?></div></div>
                    <div class="stat"><div class="label">Population</div><div class="val"><?= number_format($etudiant['pop_secondaire'],0,',',' ') ?></div></div>
                    <div class="stat"><div class="label">Superficie</div><div class="val"><?= $etudiant['surf_secondaire'] ?> km²</div></div>
                    <div class="stat"><div class="label">Densité</div><div class="val"><?= $etudiant['densite_secondaire'] ?> /km²</div></div>
                </div>
                <span class="badge" style="background:<?= getBadgeColor($etudiant['type_secondaire']) ?>">
                    <?= htmlspecialchars($etudiant['type_secondaire']) ?>
                </span>
                <div class="adresse">📍 <?= htmlspecialchars($etudiant['adresse_secondaire']) ?></div>
            </div>
            <?php else: ?>
                <p class="aucune">Pas de résidence secondaire enregistrée.</p>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ══ SECTION 2 : Recherche par groupe ══ -->
    <div class="card">
        <h2>👥 Recherche par groupe</h2>
        <form method="GET">
            <div class="form-row">
                <select name="groupe">
                    <option value="">-- Choisir un groupe --</option>
                    <?php foreach (['LK1','LK2','GB1','GB2','Groupe14'] as $g): ?>
                        <option value="<?= $g ?>" <?= $groupe_selectionne === $g ? 'selected' : '' ?>>
                            <?= $g === 'Groupe14' ? '⭐ Groupe 14 (Groupe SAÉ)' : $g ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-green">📋 Afficher le groupe</button>
            </div>
        </form>

        <?php if ($groupe_selectionne && !empty($groupe_etudiants)): ?>
        <h3 style="margin-top:20px; color:#1a365d;">
            <?= $groupe_selectionne === 'Groupe14' ? 'Groupe 14' : 'Groupe ' . htmlspecialchars($groupe_selectionne) ?>
            <?php if ($groupe_selectionne === 'Groupe14'): ?>
                <span class="sae-badge">⭐ Groupe SAÉ</span>
            <?php endif; ?>
            <span class="nb-etudiants"><?= count($groupe_etudiants) ?> étudiants</span>
        </h3>

        <?php
        $type_moy = $moyenne_densite < 40 ? 'Peu dense' :
                   ($moyenne_densite < 150 ? 'Moyennement dense' :
                   ($moyenne_densite < 1000 ? 'Dense' : 'Très densément peuplé'));
        ?>
        <?php if ($moyenne_densite !== null): ?>
        <div style="margin: 12px 0 18px; padding: 14px 20px; background: #e8f0fe; border-radius: 10px; display: flex; align-items: center; gap: 16px; flex-wrap: wrap;">
            <div>
                <div style="font-size:0.8rem; color:#555; margin-bottom:3px;">Densité moyenne du groupe</div>
                <strong style="font-size:1.4rem; color:#1a365d;"><?= $moyenne_densite ?> hab/km²</strong>
            </div>
            <span class="badge" style="background:<?= getBadgeColor($type_moy) ?>; font-size:0.85rem; padding: 6px 16px;">
                <?= $type_moy ?>
            </span>
        </div>
        <?php endif; ?>

        <!-- ✅ Tableau enveloppé dans un div scrollable -->
        <div class="table-wrapper">
            <table class="groupe-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Prénom</th>
                        <th>Formation</th>
                        <th>Email</th>
                        <th>Ville principale</th>
                        <th>Densité</th>
                        <th>Type</th>
                        <th>Ville secondaire</th>
                        <th>Densité 2</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($groupe_etudiants as $e): ?>
                    <tr>
                        <td><?= htmlspecialchars($e['nom']) ?></td>
                        <td><?= htmlspecialchars($e['prenom']) ?></td>
                        <td><?= htmlspecialchars($e['formation'] ?? '-') ?></td>
                        <td>
                            <?php if ($e['email']): ?>
                                <a href="mailto:<?= htmlspecialchars($e['email']) ?>">
                                    <?= htmlspecialchars($e['email']) ?>
                                </a>
                            <?php else: echo '-'; endif; ?>
                        </td>
                        <td><?= htmlspecialchars($e['ville_principale'] ?? '-') ?></td>
                        <td><?= $e['densite_principale'] ? $e['densite_principale'] . ' /km²' : '-' ?></td>
                        <td>
                            <?php if ($e['type_principale']): ?>
                            <span class="badge" style="background:<?= getBadgeColor($e['type_principale']) ?>; font-size:0.72rem;">
                                <?= htmlspecialchars($e['type_principale']) ?>
                            </span>
                            <?php else: echo '-'; endif; ?>
                        </td>
                        <td><?= htmlspecialchars($e['ville_secondaire'] ?? '-') ?></td>
                        <td><?= $e['densite_secondaire'] ? $e['densite_secondaire'] . ' /km²' : '-' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php elseif ($groupe_selectionne && empty($groupe_etudiants)): ?>
            <p class="aucune" style="margin-top:15px;">Aucun étudiant trouvé dans ce groupe.</p>
        <?php endif; ?>
    </div>

</div>
</body>
</html>
