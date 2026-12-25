-- Étudiants fictifs, pour essayer le projet sans données personnelles.
-- Les villes sont reliées ensuite par python/script.py.
USE sae;

INSERT INTO etudiant (nom, prenom, groupe, formation, adresse_principal, adresse_secondaire) VALUES
('ALPHA',   'Alice', 'LK1', 'BUT1 Réseaux et Télécommunications', '1 rue de l''Exemple 25200 Montbéliard', '2 avenue Fictive'),
('BRAVO',   'Bruno', 'LK1', 'BUT1 Réseaux et Télécommunications', '3 rue de l''Exemple 90000 Belfort', ''),
('CHARLIE', 'Chloe', 'LK1', 'BUT1 Réseaux et Télécommunications', '4 rue de l''Exemple 25600 Nommay', '5 avenue Fictive'),
('DELTA',   'David', 'LK2', 'BUT1 Réseaux et Télécommunications', '6 rue de l''Exemple 25400 Exincourt', ''),
('ECHO',    'Emma',  'GB1', 'BUT1 Réseaux et Télécommunications', '7 rue de l''Exemple 90000 Belfort', '8 avenue Fictive'),
('FOXTROT', 'Farid', 'GB2', 'BUT1 Réseaux et Télécommunications', '9 rue de l''Exemple 25200 Montbéliard', '');
