-- Script d'importation des données de test pour Artisans237
-- À exécuter après avoir créé la base de données avec schema.sql

USE artisans237;

-- Vérifier et créer les utilisateurs de test s'ils n'existent pas
INSERT IGNORE INTO users (nom, email, telephone, mot_de_passe, role, statut) 
VALUES ('Administrateur', 'admin@artisans237.com', '+237 6XX XXX XXX', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'actif');

INSERT IGNORE INTO users (nom, email, telephone, mot_de_passe, role, statut, categorie, description) 
VALUES ('Jean Mballa', 'jean@artisan.com', '+237 677123456', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vendeur', 'actif', 'menuiserie', 'Artisan menuisier spécialisé dans la fabrication de meubles traditionnels');

INSERT IGNORE INTO users (nom, email, telephone, mot_de_passe, role, statut, categorie, description) 
VALUES ('Marie Nguema', 'marie@artisan.com', '+237 677654321', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vendeur', 'actif', 'couture', 'Couturière créatrice de vêtements modernes et traditionnels');

INSERT IGNORE INTO users (nom, email, telephone, mot_de_passe, role, statut) 
VALUES ('Pierre Essomba', 'client@test.com', '+237 677789012', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client', 'actif');

-- Activer tous les comptes artisans
UPDATE users SET statut = 'actif' WHERE role = 'vendeur' AND statut = 'en_attente';

-- Insérer quelques produits de test si aucun n'existe
INSERT IGNORE INTO products (vendeur_id, nom, description, prix, reduction, categorie, materiau, dimensions, poids, couleur, statut, image) VALUES
(2, 'Table en bois d\'ébène', 'Table à manger traditionnelle en bois d\'ébène massif, sculptée à la main', 150000, 10, 'menuiserie', 'Bois d\'ébène', '180x90x75 cm', 25.5, 'Brun foncé', 'actif', 'assets/images/placeholder.svg'),
(2, 'Chaise sculptée', 'Chaise en bois sculptée avec motifs traditionnels camerounais', 45000, 0, 'menuiserie', 'Bois de teck', '45x45x85 cm', 8.2, 'Brun clair', 'actif', 'assets/images/placeholder.svg'),
(3, 'Robe traditionnelle', 'Robe en pagne traditionnel avec motifs colorés', 25000, 5, 'couture', 'Pagne', 'Taille unique', 0.8, 'Multicolore', 'actif', 'assets/images/placeholder.svg'),
(3, 'Sac à main en cuir', 'Sac à main en cuir véritable avec fermeture éclair', 35000, 0, 'couture', 'Cuir', '30x20x10 cm', 0.5, 'Noir', 'actif', 'assets/images/placeholder.svg'),
(2, 'Masque traditionnel', 'Masque en bois sculpté selon la tradition camerounaise', 35000, 10, 'sculpture', 'Bois de fromager', '25x20x15 cm', 1.5, 'Brun naturel', 'actif', 'assets/images/placeholder.svg'),
(2, 'Vase en terre cuite', 'Vase traditionnel en terre cuite avec motifs authentiques', 15000, 5, 'poterie', 'Terre cuite', '25x15x30 cm', 2.0, 'Rouge terre', 'actif', 'assets/images/placeholder.svg');

-- Insérer quelques commandes de test
INSERT IGNORE INTO orders (client_id, produit_id, quantite, total, statut, adresse_livraison, telephone_livraison) VALUES
(4, 1, 1, 135000, 'livre', 'Quartier Mfoundi, Yaoundé', '+237 6XX XXX XXX'),
(4, 3, 2, 47500, 'expedie', 'Quartier Mfoundi, Yaoundé', '+237 6XX XXX XXX');

-- Insérer quelques revenus de test
INSERT IGNORE INTO revenus (vendeur_id, montant, order_id, commission, montant_net) VALUES
(2, 135000, 1, 6750, 128250),
(3, 47500, 2, 2375, 45125);

-- Afficher le résumé
SELECT 'Données de test importées avec succès!' as message;
SELECT 
    (SELECT COUNT(*) FROM users WHERE role IN ('client', 'vendeur')) as total_users,
    (SELECT COUNT(*) FROM users WHERE role = 'vendeur') as total_vendors,
    (SELECT COUNT(*) FROM users WHERE role = 'client') as total_clients,
    (SELECT COUNT(*) FROM products WHERE statut = 'actif') as active_products,
    (SELECT COUNT(*) FROM orders) as total_orders,
    (SELECT COALESCE(SUM(montant), 0) FROM revenus) as total_revenue;



