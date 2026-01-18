-- Table pour les images de produits (support multiple images)
-- ATTENTION: Ce fichier doit être importé APRÈS avoir importé schema.sql

-- Vérifier si la table existe déjà, sinon la créer
CREATE TABLE IF NOT EXISTS product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produit_id INT NOT NULL,
    image_url VARCHAR(500) NOT NULL,
    image_order INT DEFAULT 0, -- Ordre d'affichage
    is_primary BOOLEAN DEFAULT FALSE, -- Image principale
    date_ajout TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_produit (produit_id),
    INDEX idx_order (image_order),
    INDEX idx_primary (is_primary)
);

-- Vérifier si la clé étrangère existe déjà avant de l'ajouter
SET @dbname = DATABASE();
SET @tablename = 'product_images';
SET @constraintname = 'fk_product_images_produit';

-- Supprimer la contrainte si elle existe
SET @query = CONCAT('ALTER TABLE ', @tablename, ' DROP FOREIGN KEY IF EXISTS ', @constraintname);
SET @query = IF((SELECT COUNT(*) FROM information_schema.table_constraints 
                  WHERE constraint_schema = @dbname 
                  AND table_name = @tablename 
                  AND constraint_name = @constraintname) > 0,
                  @query, 'SELECT ''Constraint does not exist''');

PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Ajouter la clé étrangère
ALTER TABLE product_images 
ADD CONSTRAINT fk_product_images_produit 
FOREIGN KEY (produit_id) REFERENCES products(id) ON DELETE CASCADE;

-- Mettre à jour la table products pour améliorer le champ image
ALTER TABLE products MODIFY COLUMN image VARCHAR(500);

