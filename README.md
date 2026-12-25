# Domicilomètre : base de données et programmation

Projet (SAE) de première année de BUT Réseaux et Télécommunications, à l'IUT de Montbéliard, réalisé en groupe.

**Ma partie :** j'ai géré la base de données.

## Le but

Le Domicilomètre répond à une question simple : **les étudiants de la promotion habitent-ils dans des villes très peuplées ou plutôt à la campagne ?**

Pour chaque étudiant, l'application retrouve la ville de sa résidence principale et, s'il en a une, de sa résidence secondaire. Elle affiche ensuite la densité de population de ces villes et la moyenne du groupe.

| Densité (habitants par km²) | Type affiché |
|---|---|
| moins de 40 | Peu dense |
| de 40 à 150 | Moyennement dense |
| de 150 à 1000 | Dense |
| 1000 et plus | Très densément peuplé |

## Comment ça marche

```mermaid
flowchart LR
    CSV[ville.csv] -->|remplir_villes.php| BDD[(Base MySQL sae)]
    ELEVES[adresses_eleves.csv] -->|script.py| BDD
    NAV[Navigateur] <-->|pages PHP| BDD
```

- **MySQL** garde les données.
- **PHP** affiche les pages et interroge la base.
- **Python** relie les étudiants à leurs villes et crée leurs adresses mail.
- **XAMPP** fait tourner le serveur web et MySQL sur l'ordinateur.

## La base de données

```mermaid
erDiagram
    ville ||--o{ densite : "a une densité par année"
    ville ||--o{ etudiant : "résidence principale (idDP)"
    ville |o--o{ etudiant : "résidence secondaire (idDS)"
```

- `ville` : nom, code postal, superficie, population, altitude.
- `densite` : la densité de chaque ville en 1999, 2010 et 2012.
- `etudiant` : nom, prénom, groupe, adresses, et les liens vers ses villes.

![La table ville dans phpMyAdmin](docs/phpmyadmin.png)

## Les fichiers

| Fichier | Rôle |
|---|---|
| `config.php` | Connexion à la base |
| `remplir_villes.php` | Remplit `ville` et `densite` à partir de `ville.csv` |
| `site/recherche_etudiant.php` | Page principale : recherche par étudiant ou par groupe |
| `site/formulaire.php` | Ajoute un étudiant |
| `python/script.py` | Relie chaque étudiant à ses villes |
| `python/script_email.py` | Crée les adresses mail |
| `sql/schema.sql` | Crée la base |
| `sql/etudiants_exemple.sql` | Ajoute des étudiants fictifs |

**Première version :** `affichage.php`, `import.php`, `import_villes.php`, `site/site_domicilometre.php` et `site/get_etudiants.php` utilisent des tables d'une version précédente de la base (`etudiants`, `villes`, `residences`, `residence`). Ils sont gardés pour montrer l'évolution du projet, mais ne fonctionnent pas avec `sql/schema.sql`.

## L'essayer

1. Installer XAMPP, puis démarrer **Apache** et **MySQL**.
2. Copier ce dossier dans `C:\xampp\htdocs\sae-domicilometre`.
3. Dans phpMyAdmin (`http://localhost/phpmyadmin`), importer `sql/schema.sql`, puis `sql/etudiants_exemple.sql`.
4. Ouvrir `http://localhost/sae-domicilometre/remplir_villes.php` et lancer le remplissage.
5. Dans le dossier `python`, lancer :
   ```
   pip install pandas mysql-connector-python
   python script.py
   python script_email.py
   ```
6. Ouvrir `http://localhost/sae-domicilometre/site/recherche_etudiant.php` et chercher `ALPHA` `Alice`, ou afficher le groupe `LK1`.

## Données personnelles

Les vraies données de la promotion ne sont pas dans ce dépôt. Tous les étudiants présents ici sont **fictifs**.

## Limites

- Il n'y a pas de page de connexion : le projet est fait pour tourner en local, pas sur Internet.
- La base utilise le compte `root` sans mot de passe, le réglage par défaut de XAMPP.
- Seules les villes utiles à la promotion sont importées. Leurs codes postaux sont listés dans `remplir_villes.php`.
