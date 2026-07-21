USE gestion_stock;

INSERT INTO roles (nom)
VALUES ('admin'), ('gestionnaire'), ('employe')
ON DUPLICATE KEY UPDATE nom = VALUES(nom);

INSERT INTO utilisateurs (role_id, nom, email, mot_de_passe_hash, actif)
SELECT r.id, 'Administrateur', 'admin@stock.local', '$2y$10$YCkK737Rzv5RXh3QBI1yVOBoV4Qap2jCNgx4ZHG4HwwOaYjrUB.mS', 1
FROM roles r
WHERE r.nom = 'admin'
AND NOT EXISTS (
    SELECT 1 FROM utilisateurs WHERE email = 'admin@stock.local'
);

INSERT INTO categories (nom, description)
VALUES ('Informatique', 'Materiel IT'), ('Bureautique', 'Fournitures de bureau')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT INTO fournisseurs (nom, contact, telephone, email, adresse)
VALUES
('Tech Distrib', 'M. Koffi', '+22501020304', 'contact@techdistrib.local', 'Abidjan, Zone 4'),
('Office Plus', 'Mme Ada', '+22505060708', 'info@officeplus.local', 'Abidjan, Cocody')
ON DUPLICATE KEY UPDATE contact = VALUES(contact);
