<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Administration</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
 
<header class="navbar">
  <div class="nav-item">Accueil</div>
  <div class="nav-item">Cartographie</div>
  <div class="nav-item">Fiche d'utilisation</div>
  <div class="nav-item active">Informations Etudiants</div>
  <div class="nav-item">Présentation</div>
</header>
 
<main class="container">
 
  <section class="card header-card">
    <div>
      <h1>Informations Supplémentaires</h1>
      <p>Entrée les coordonnées des étudiants pour les rajouter dans la base de données</p>
    </div>
    <a href="formulaire.php" class="btn-primary">➕ Ajouter un etudiant</a>
  </section>
 
  <section class="card">
    <h2>Liste des Etudiants</h2>
 
    <div class="search-box">
      <input type="text" id="searchInput" placeholder="🔍 Rechercher nom ou prénom...">
    </div>
 
    <table>
      <thead>
        <tr>
          <td>
            <select class="select-id" id="groupeSelect">
              <option value="LK1">LK1</option>
              <option value="LK2">LK2</option>
              <option value="GB1">GB1</option>
              <option value="GB2">GB2</option>
            </select>
          </td>
        </tr>
        <tr>
          <th>Nom</th>
          <th>Prénom</th>
          <th>Ville</th>
          <th>Code Postal</th>
          <th>Densité</th>
          <th>Résidence principale</th>
          <th>Résidence secondaire</th>
        </tr>
      </thead>
      <tbody id="tableBody">
        <tr><td colspan="7" style="text-align:center; color:#aaa;">Chargement...</td></tr>
      </tbody>
    </table>
 
    <p id="aucunResultat" style="display:none; color:#aaa; text-align:center; padding:20px;">
      Aucun étudiant trouvé.
    </p>
  </section>
 
</main>
 
<script>
  // Charger les étudiants au démarrage
  document.addEventListener('DOMContentLoaded', function() {
    chargerEtudiants('LK1');
  });
 
  // Changer de groupe
  document.getElementById('groupeSelect').addEventListener('change', function() {
    chargerEtudiants(this.value);
    document.getElementById('searchInput').value = '';
  });
 
  // Recherche en temps réel
  document.getElementById('searchInput').addEventListener('input', function() {
    const recherche = this.value.toLowerCase();
    const lignes = document.querySelectorAll('#tableBody tr');
    let nbVisible = 0;
 
    lignes.forEach(function(ligne) {
      const texte = ligne.innerText.toLowerCase();
      if (texte.includes(recherche)) {
        ligne.style.display = '';
        nbVisible++;
      } else {
        ligne.style.display = 'none';
      }
    });
 
    document.getElementById('aucunResultat').style.display = nbVisible === 0 ? 'block' : 'none';
  });
 
  // Fonction principale qui appelle le PHP
  function chargerEtudiants(groupe) {
    const tbody = document.getElementById('tableBody');
    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; color:#aaa;">Chargement...</td></tr>';
 
    fetch('get_etudiants.php?groupe=' + groupe)
      .then(function(response) {
        return response.json();
      })
      .then(function(data) {
        tbody.innerHTML = '';
 
        if (data.length === 0) {
          tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; color:#aaa;">Aucun étudiant dans ce groupe.</td></tr>';
          return;
        }
 
        data.forEach(function(e) {
          const ville      = e.nom_ville    || '-';
          const cp         = e.cp           || '-';
          const densite    = e.val_densite  ? e.val_densite + ' hab/km²' : '-';
          const type       = e.type         || '';
          const adresseP   = e.adresse_principal   || '-';
          const adresseS   = e.adresse_secondaire  || '-';
 
          // Couleur badge densité
          let couleur = '#aaa';
          if (type === 'Peu dense')              couleur = '#6dbf67';
          else if (type === 'Moyennement dense') couleur = '#f0a500';
          else if (type === 'Dense')             couleur = '#e07b39';
          else if (type === 'Très densément peuplé') couleur = '#d63031';
 
          tbody.innerHTML += `
            <tr>
              <td>${e.nom}</td>
              <td>${e.prenom}</td>
              <td>${ville}</td>
              <td>${cp}</td>
              <td>
                ${densite}
                ${type ? `<span style="background:${couleur}; color:white; padding:2px 8px; border-radius:10px; font-size:0.75rem; margin-left:5px;">${type}</span>` : ''}
              </td>
              <td>${adresseP}</td>
              <td>${adresseS}</td>
            </tr>
          `;
        });
      })
      .catch(function(err) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; color:red;">Erreur de connexion au serveur.</td></tr>';
        console.error(err);
      });
  }
</script>
 
</body>
</html>