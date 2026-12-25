-- Domicilomètre : création de la base "sae"
-- L'export d'origine n'a pas été conservé. Ce fichier a été reconstitué
-- à partir des requêtes du code et d'une capture de phpMyAdmin.

CREATE DATABASE IF NOT EXISTS sae CHARACTER SET utf8mb4;
USE sae;

CREATE TABLE ville (
    id_ville     INT AUTO_INCREMENT PRIMARY KEY,
    nom_ville    VARCHAR(100) NOT NULL,
    cp           VARCHAR(5)   NOT NULL,
    superficie   FLOAT,
    population   INT,               -- habitants en 2010
    nb_hab_1999  INT,
    nb_hab_2012  INT,
    lat          DECIMAL(11,8),
    alt_min      INT,
    alt_max      INT
);

-- Une ligne par ville et par année (1999, 2010, 2012)
CREATE TABLE densite (
    id_densite   INT AUTO_INCREMENT PRIMARY KEY,
    superficie   FLOAT,
    val_densite  DECIMAL(10,2),
    type         VARCHAR(50),
    id_ville     INT NOT NULL,
    annee        INT NOT NULL,
    FOREIGN KEY (id_ville) REFERENCES ville(id_ville)
);

-- idDP : ville de la résidence principale, idDS : ville de la résidence secondaire
CREATE TABLE etudiant (
    id_etudiant         INT AUTO_INCREMENT PRIMARY KEY,
    nom                 VARCHAR(100) NOT NULL,
    prenom              VARCHAR(100) NOT NULL,
    groupe              VARCHAR(10),
    email               VARCHAR(150),
    formation           VARCHAR(100),
    adresse_principal   VARCHAR(255),
    adresse_secondaire  VARCHAR(255),
    idDP                INT NULL,
    idDS                INT NULL,
    FOREIGN KEY (idDP) REFERENCES ville(id_ville),
    FOREIGN KEY (idDS) REFERENCES ville(id_ville)
);
