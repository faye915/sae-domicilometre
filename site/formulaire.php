<?php
require '../config.php';

$success = null;
$erreur  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Récupération des données
    $nom             = strtoupper(trim($_POST['nom']));
    $prenom          = ucfirst(strtolower(trim($_POST['prenom'])));
    $groupe          = trim($_POST['groupe']);
    $adresse_p       = trim($_POST['adresse_principale']);
    $cp_p            = trim($_POST['cp_principale']);
    $ville_p         = trim($_POST['ville_principale']);

    $a_secondaire    = isset($_POST['a_secondaire']);
    $adresse_s       = $a_secondaire ? trim($_POST['adresse_secondaire']) : '';
    $cp_s            = $a_secondaire ? trim($_POST['cp_secondaire']) : null;

    if (!$nom || !$prenom || !$groupe || !$adresse_p || !$cp_p) {
        $erreur = "Veuillez remplir tous les champs obligatoires.";
    } else {
        try {
            // Trouver id_ville principale
            $stmtV = $pdo->prepare("SELECT id_ville FROM ville WHERE cp = ? LIMIT 1");
            $stmtV->execute([$cp_p]);
            $villeP = $stmtV->fetch();
            $idDP = $villeP ? $villeP['id_ville'] : null;

            // Trouver id_ville secondaire
            $idDS = null;
            if ($a_secondaire && $cp_s) {
                $stmtV->execute([$cp_s]);
                $villeS = $stmtV->fetch();
                $idDS = $villeS ? $villeS['id_ville'] : null;
            }

            // Générer l'email
            $prenom_mail = strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $prenom));
            $nom_mail    = strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $nom));
            $prenom_mail = preg_replace('/\s+/', '_', $prenom_mail);
            $nom_mail    = preg_replace('/\s+/', '-', $nom_mail);
            $email       = "$prenom_mail.$nom_mail@univ-fcomte.fr";

            // Insérer l'étudiant (Colonnes de dates supprimées ici)
            $stmt = $pdo->prepare("
                INSERT INTO etudiant 
                    (nom, prenom, groupe, email, formation,
                     adresse_principal, adresse_secondaire,
                     idDP, idDS)
                VALUES (?, ?, ?, ?, 'BUT1 Réseaux et Télécommunications',
                        ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $nom, $prenom, $groupe, $email,
                $adresse_p . ' ' . $cp_p . ' ' . $ville_p,
                $adresse_s,
                $idDP, $idDS
            ]);

            $success = "✅ Étudiant $prenom $nom ajouté avec succès ! Email : $email";

        } catch (PDOException $e) {
            $erreur = "Erreur : " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Formulaire d'inscription</title>
    <style>
        .success { background:#eaffea; color:#1a5c1a; padding:14px; border-radius:8px; margin-bottom:20px; font-weight:600; }
        .erreur  { background:#ffeaea; color:#7a1a1a; padding:14px; border-radius:8px; margin-bottom:20px; }
        .caché   { display: none; }
        body     { font-family: 'Segoe UI', sans-serif; background: #f0f4f8; padding: 30px 20px; }
        .container { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,0.08); }
        h1 { color: #1a365d; margin-bottom: 20px; }
        h2 { border-bottom: 1px solid #ddd; padding-bottom: 8px; margin: 20px 0 10px; color: #2d3748; }
        .infos { display: flex; gap: 15px; margin-top: 15px; flex-wrap: wrap; }
        .données { flex: 1; display: flex; flex-direction: column; min-width: 150px; }
        label { margin-bottom: 5px; font-size: 0.9rem; color: #555; }
        input, select { padding: 10px; border: 1px solid #ccc; border-radius: 5px; font-size: 14px; }
        .group { width: 100%; margin-top: 15px; }
        .full  { width: 100%; margin-top: 15px; }
        .btn {
            margin-top: 25px; width: 100%; padding: 13px;
            background: #2563eb; border: none; border-radius: 6px;
            font-size: 15px; color: white; cursor: pointer; font-weight: 600;
        }
        .btn:hover { background: #1d4ed8; }
        .email-preview {
            background: #e8f0fe; color: #1a365d; padding: 8px 14px;
            border-radius: 6px; font-size: 0.85rem; margin-top: 10px;
            display: none;
        }
    </style>
</head>
<body>

<div class="container" style="max-width:800px; margin:auto;">
    <h1>Formulaire d'inscription</h1>

    <?php if ($success): ?>
        <div class="success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($erreur): ?>
        <div class="erreur">❌ <?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <form method="POST">
        <h2>Informations personnelles</h2>
        <div class="infos">
            <div class="données">
                <label>Nom *</label>
                <input type="text" name="nom" required value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
            </div>
            <div class="données">
                <label>Prénom *</label>
                <input type="text" name="prenom" required value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>">
            </div>
        </div>

        <div id="email-preview" class="email-preview"></div>

        <h2>Résidence principale</h2>
        <div class="données group">
            <label>Adresse *</label>
            <input type="text" name="adresse_principale" required value="<?= htmlspecialchars($_POST['adresse_principale'] ?? '') ?>">
        </div>
        <div class="infos">
            <div class="données">
                <label>Code postal *</label>
                <input type="text" name="cp_principale" required value="<?= htmlspecialchars($_POST['cp_principale'] ?? '') ?>">
            </div>
            <div class="données">
                <label>Ville *</label>
                <input type="text" name="ville_principale" required value="<?= htmlspecialchars($_POST['ville_principale'] ?? '') ?>">
            </div>
        </div>

        <h2>Résidence secondaire</h2>
        <div class="données group">
            <label>
                <input type="checkbox" id="secondaryCheck" name="a_secondaire"
                    <?= isset($_POST['a_secondaire']) ? 'checked' : '' ?>>
                J'ai une résidence secondaire
            </label>
        </div>

        <div id="secondaryFields" class="<?= isset($_POST['a_secondaire']) ? '' : 'caché' ?>">
            <div class="données full">
                <label>Adresse secondaire</label>
                <input type="text" name="adresse_secondaire" value="<?= htmlspecialchars($_POST['adresse_secondaire'] ?? '') ?>">
            </div>
            <div class="données full" style="margin-top:15px;">
                <label>Code postal secondaire</label>
                <input type="text" name="cp_secondaire" value="<?= htmlspecialchars($_POST['cp_secondaire'] ?? '') ?>">
            </div>
        </div>

        <h2>Informations académiques</h2>
        <div class="données group">
            <label>Groupe étudiant *</label>
            <select name="groupe" required>
                <option value="">Sélectionnez un groupe</option>
                <?php foreach (['LK1','LK2','GB1','GB2'] as $g): ?>
                    <option value="<?= $g ?>" <?= (($_POST['groupe'] ?? '') === $g) ? 'selected' : '' ?>><?= $g ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn">Soumettre le formulaire</button>
    </form>
</div>

<script>
    const checkbox = document.getElementById('secondaryCheck');
    const secondaryFields = document.getElementById('secondaryFields');

    checkbox.addEventListener('change', () => {
        secondaryFields.classList.toggle('caché', !checkbox.checked);
    });

    const nomInput    = document.querySelector('input[name="nom"]');
    const prenomInput = document.querySelector('input[name="prenom"]');
    const preview     = document.getElementById('email-preview');

    function updateEmail() {
        const nom    = nomInput.value.trim().toLowerCase().replace(/\s+/g, '-');
        const prenom = prenomInput.value.trim().toLowerCase().replace(/\s+/g, '_');
        if (nom && prenom) {
            preview.style.display = 'block';
            preview.textContent = '✉ Email généré : ' + prenom + '.' + nom + '@univ-fcomte.fr';
        } else {
            preview.style.display = 'none';
        }
    }

    nomInput.addEventListener('input', updateEmail);
    prenomInput.addEventListener('input', updateEmail);
</script>

</body>
</html>