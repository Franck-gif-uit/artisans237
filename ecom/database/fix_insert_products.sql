-- Vérifier et insérer des produits de test SANS erreurs
-- IMPORTANT: Utiliser ce fichier APRÈS avoir importé schema.sql

USE artisans237;

-- Vérifier si la table products existe
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendeur_id INT NOT NULL,
    nom VARCHAR(255) NOT NULL,
    description TEXT,
    prix DECIMAL(10, 2) NOT NULL,
    reduction INT DEFAULT 0,
    image VARCHAR(500),
    categorie VARCHAR(100) NOT NULL,
    materiau VARCHAR(100),
    dimensions VARCHAR(100),
    poids DECIMAL(8, 2),
    couleur VARCHAR(50),
    statut ENUM('actif', 'inactif', 'en_attente') NOT NULL DEFAULT 'actif',
    date_ajout TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insérer seulement si les utilisateurs existent
INSERT INTO products (vendeur_id, nom, description, prix, reduction, categorie, materiau, dimensions, poids, couleur, statut) 
SELECT 2, 'Table à manger en acajou', 'Table à manger traditionnelle en acajou massif, sculptée à la main avec motifs camerounais', 180000, 15, 'menuiserie', 'Acajou', '200x100x75 cm', 35.0, 'Brun foncé', 'actif'
WHERE EXISTS (SELECT 1 FROM users WHERE id = 2 AND role = 'vendeur')
ON DUPLICATE KEY UPDATE prix = prix;

INSERT INTO products (vendeur_id, nom, description, prix, reduction, categorie, materiau, dimensions, poids, couleur, statut) 
SELECT 2, 'Chaise sculptée traditionnelle', 'Chaise en bois de teck avec motifs traditionnels, siège en rotin', 55000, 10, 'menuiserie', 'Bois de teck', '45x45x90 cm', 12.5, 'Brun clair', 'actif'
WHERE EXISTS (SELECT 1 FROM users WHERE id = 2 AND role = 'vendeur')
ON DUPLICATE KEY UPDATE prix = prix;

INSERT INTO products (vendeur_id, nom, description, prix, reduction, categorie, materiau, dimensions, poids, couleur, statut) 
SELECT 3, 'Robe de mariée traditionnelle', 'Robe de mariée en pagne avec broderies traditionnelles', 45000, 20, 'couture', 'Pagne + broderies', 'Taille unique', 1.2, 'Multicolore', 'actif'
WHERE EXISTS (SELECT 1 FROM users WHERE id = 3 AND role = 'vendeur')
ON DUPLICATE KEY UPDATE prix = prix;

INSERT INTO products (vendeur_id, nom, description, prix, reduction, categorie, materiau, dimensions, poids, couleur, statut) 
SELECT 3, 'Costume 3 pièces homme', 'Costume complet en tissu wax', 35000, 15, 'couture', 'Tissu wax', 'Taille sur mesure', 0.8, 'Bleu et blanc', 'actif'
WHERE EXISTS (SELECT 1 FROM users WHERE id = 3 AND role = 'vendeur')
ON DUPLICATE KEY UPDATE prix = prix;

SELECT COUNT(*) as total_produits FROM products WHERE statut = 'actif';

