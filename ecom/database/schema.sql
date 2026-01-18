-- Base de données Artisans237
-- Site e-commerce pour artisans camerounais

-- Créer la base de données
CREATE DATABASE IF NOT EXISTS artisans237 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE artisans237;

-- Table des utilisateurs (clients, artisans, admin)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    telephone VARCHAR(20),
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('client', 'vendeur', 'admin') NOT NULL DEFAULT 'client',
    statut ENUM('actif', 'suspendu', 'en_attente') NOT NULL DEFAULT 'actif',
    categorie VARCHAR(100), -- Pour les artisans
    description TEXT, -- Description de l'activité artisanale
    photo VARCHAR(500), -- Chemin vers la photo de profil
    reset_token VARCHAR(255), -- Token pour réinitialisation mot de passe
    reset_token_expires DATETIME, -- Expiration du token
    derniere_connexion DATETIME, -- Dernière connexion
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_statut (statut),
    INDEX idx_categorie (categorie)
);

-- Table des produits
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendeur_id INT NOT NULL,
    nom VARCHAR(255) NOT NULL,
    description TEXT,
    prix DECIMAL(10, 2) NOT NULL,
    reduction INT DEFAULT 0, -- Pourcentage de réduction (0-100)
    image VARCHAR(500), -- Chemin vers l'image du produit
    categorie VARCHAR(100) NOT NULL,
    materiau VARCHAR(100), -- Matériau utilisé
    dimensions VARCHAR(100), -- Dimensions du produit
    poids DECIMAL(8, 2), -- Poids en kg
    couleur VARCHAR(50), -- Couleur du produit
    statut ENUM('actif', 'inactif', 'en_attente') NOT NULL DEFAULT 'actif',
    date_ajout TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (vendeur_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_vendeur (vendeur_id),
    INDEX idx_categorie (categorie),
    INDEX idx_statut (statut),
    INDEX idx_prix (prix),
    INDEX idx_date_ajout (date_ajout)
);

-- Table des commandes
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    produit_id INT NOT NULL,
    quantite INT NOT NULL DEFAULT 1,
    total DECIMAL(10, 2) NOT NULL,
    statut ENUM('en_attente', 'confirme', 'expedie', 'livre', 'annule') NOT NULL DEFAULT 'en_attente',
    adresse_livraison TEXT, -- Adresse de livraison
    telephone_livraison VARCHAR(20), -- Téléphone pour la livraison
    notes TEXT, -- Notes spéciales du client
    date_commande TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_confirmation DATETIME,
    date_expedition DATETIME,
    date_livraison DATETIME,
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_client (client_id),
    INDEX idx_produit (produit_id),
    INDEX idx_statut (statut),
    INDEX idx_date_commande (date_commande)
);

-- Table des revenus
CREATE TABLE revenus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendeur_id INT NOT NULL,
    montant DECIMAL(10, 2) NOT NULL,
    order_id INT, -- Référence à la commande
    commission DECIMAL(5, 2) DEFAULT 5.00, -- Commission de la plateforme (5%)
    montant_net DECIMAL(10, 2), -- Montant net pour l'artisan
    date_vente TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (vendeur_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
    INDEX idx_vendeur (vendeur_id),
    INDEX idx_date_vente (date_vente),
    INDEX idx_order (order_id)
);

-- Table des avis et notes
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    produit_id INT NOT NULL,
    note INT NOT NULL CHECK (note >= 1 AND note <= 5),
    commentaire TEXT,
    statut ENUM('en_attente', 'approuve', 'rejete') NOT NULL DEFAULT 'en_attente',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_client_produit (client_id, produit_id),
    INDEX idx_produit (produit_id),
    INDEX idx_note (note),
    INDEX idx_statut (statut)
);

-- Table des catégories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    icone VARCHAR(100), -- Nom de l'icône FontAwesome
    couleur VARCHAR(7), -- Code couleur hexadécimal
    statut ENUM('actif', 'inactif') NOT NULL DEFAULT 'actif',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_statut (statut)
);

-- Table des messages/notifications
CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expediteur_id INT,
    destinataire_id INT NOT NULL,
    sujet VARCHAR(255) NOT NULL,
    contenu TEXT NOT NULL,
    type ENUM('info', 'warning', 'success', 'error') NOT NULL DEFAULT 'info',
    lu BOOLEAN DEFAULT FALSE,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (expediteur_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (destinataire_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_destinataire (destinataire_id),
    INDEX idx_lu (lu),
    INDEX idx_date_creation (date_creation)
);

-- Table des paramètres système
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cle VARCHAR(100) NOT NULL UNIQUE,
    valeur TEXT,
    description TEXT,
    type ENUM('string', 'number', 'boolean', 'json') NOT NULL DEFAULT 'string',
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insérer les catégories par défaut
INSERT INTO categories (nom, description, icone, couleur) VALUES
('Menuiserie', 'Meubles et objets en bois', 'fas fa-hammer', '#8B4513'),
('Couture', 'Vêtements et accessoires', 'fas fa-cut', '#FF69B4'),
('Sculpture', 'Œuvres d\'art sculptées', 'fas fa-mountain', '#DAA520'),
('Verrerie', 'Objets en verre soufflé', 'fas fa-wine-glass', '#87CEEB'),
('Chaudronnerie', 'Travail du métal', 'fas fa-fire', '#B22222'),
('Poterie', 'Objets en terre cuite', 'fas fa-bowl-food', '#CD853F');

-- Insérer les paramètres système par défaut
INSERT INTO settings (cle, valeur, description, type) VALUES
('site_name', 'Artisans237', 'Nom du site', 'string'),
('site_description', 'Plateforme e-commerce pour artisans camerounais', 'Description du site', 'string'),
('commission_rate', '5.0', 'Taux de commission de la plateforme (%)', 'number'),
('max_products_per_vendor', '100', 'Nombre maximum de produits par artisan', 'number'),
('min_order_amount', '1000', 'Montant minimum de commande (XAF)', 'number'),
('free_shipping_threshold', '50000', 'Seuil de livraison gratuite (XAF)', 'number'),
('currency', 'XAF', 'Devise utilisée', 'string'),
('timezone', 'Africa/Douala', 'Fuseau horaire', 'string');

-- Créer un utilisateur administrateur par défaut
INSERT INTO users (nom, email, telephone, mot_de_passe, role, statut) VALUES
('Administrateur', 'admin@artisans237.com', '+237 6XX XXX XXX', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'actif');
-- Mot de passe par défaut: password (à changer en production)

-- Créer des utilisateurs de test
INSERT INTO users (nom, email, telephone, mot_de_passe, role, statut, categorie, description) VALUES
('Jean Mballa', 'jean.mballa@example.com', '+237 6XX XXX XXX', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vendeur', 'actif', 'menuiserie', 'Artisan menuisier spécialisé dans la fabrication de meubles traditionnels'),
('Marie Nguema', 'marie.nguema@example.com', '+237 6XX XXX XXX', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vendeur', 'actif', 'couture', 'Couturière créatrice de vêtements modernes et traditionnels'),
('Pierre Essomba', 'pierre.essomba@example.com', '+237 6XX XXX XXX', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client', 'actif', NULL, NULL);

-- Créer des produits de test
INSERT INTO products (vendeur_id, nom, description, prix, reduction, categorie, materiau, dimensions, poids, couleur, statut) VALUES
(2, 'Table en bois d\'ébène', 'Table à manger traditionnelle en bois d\'ébène massif, sculptée à la main', 150000, 10, 'menuiserie', 'Bois d\'ébène', '180x90x75 cm', 25.5, 'Brun foncé', 'actif'),
(2, 'Chaise sculptée', 'Chaise en bois sculptée avec motifs traditionnels camerounais', 45000, 0, 'menuiserie', 'Bois de teck', '45x45x85 cm', 8.2, 'Brun clair', 'actif'),
(3, 'Robe traditionnelle', 'Robe en pagne traditionnel avec motifs colorés', 25000, 5, 'couture', 'Pagne', 'Taille unique', 0.8, 'Multicolore', 'actif'),
(3, 'Sac à main en cuir', 'Sac à main en cuir véritable avec fermeture éclair', 35000, 0, 'couture', 'Cuir', '30x20x10 cm', 0.5, 'Noir', 'actif');

-- Créer des commandes de test
INSERT INTO orders (client_id, produit_id, quantite, total, statut, adresse_livraison, telephone_livraison) VALUES
(4, 1, 1, 135000, 'livre', 'Quartier Mfoundi, Yaoundé', '+237 6XX XXX XXX'),
(4, 3, 2, 47500, 'expedie', 'Quartier Mfoundi, Yaoundé', '+237 6XX XXX XXX');

-- Créer des revenus de test
INSERT INTO revenus (vendeur_id, montant, order_id, commission, montant_net) VALUES
(2, 135000, 1, 6750, 128250),
(3, 47500, 2, 2375, 45125);

-- Créer des avis de test
INSERT INTO reviews (client_id, produit_id, note, commentaire, statut) VALUES
(4, 1, 5, 'Excellent travail, très satisfait de la qualité', 'approuve'),
(4, 3, 4, 'Très belle robe, parfait pour les occasions spéciales', 'approuve');

-- Créer des messages de test
INSERT INTO messages (expediteur_id, destinataire_id, sujet, contenu, type) VALUES
(NULL, 2, 'Bienvenue sur Artisans237', 'Félicitations ! Votre compte artisan a été approuvé. Vous pouvez maintenant commencer à vendre vos créations.', 'success'),
(NULL, 3, 'Bienvenue sur Artisans237', 'Félicitations ! Votre compte artisan a été approuvé. Vous pouvez maintenant commencer à vendre vos créations.', 'success'),
(NULL, 4, 'Bienvenue sur Artisans237', 'Bienvenue sur notre plateforme ! Découvrez les créations uniques de nos artisans camerounais.', 'info');

-- Créer des vues utiles
CREATE VIEW v_products_with_vendor AS
SELECT 
    p.*,
    u.nom as artisan_nom,
    u.telephone as artisan_telephone,
    u.categorie as artisan_categorie,
    AVG(r.note) as note_moyenne,
    COUNT(r.id) as nombre_avis
FROM products p
LEFT JOIN users u ON p.vendeur_id = u.id
LEFT JOIN reviews r ON p.id = r.produit_id AND r.statut = 'approuve'
GROUP BY p.id;

CREATE VIEW v_orders_with_details AS
SELECT 
    o.*,
    p.nom as produit_nom,
    p.image as produit_image,
    u_client.nom as client_nom,
    u_client.email as client_email,
    u_vendor.nom as artisan_nom,
    u_vendor.telephone as artisan_telephone
FROM orders o
JOIN products p ON o.produit_id = p.id
JOIN users u_client ON o.client_id = u_client.id
JOIN users u_vendor ON p.vendeur_id = u_vendor.id;

CREATE VIEW v_vendor_stats AS
SELECT 
    u.id as vendeur_id,
    u.nom as artisan_nom,
    COUNT(p.id) as total_produits,
    COUNT(CASE WHEN p.statut = 'actif' THEN 1 END) as produits_actifs,
    COUNT(o.id) as total_commandes,
    SUM(o.total) as chiffre_affaires,
    AVG(r.note) as note_moyenne
FROM users u
LEFT JOIN products p ON u.id = p.vendeur_id
LEFT JOIN orders o ON p.id = o.produit_id AND o.statut != 'annule'
LEFT JOIN reviews r ON p.id = r.produit_id AND r.statut = 'approuve'
WHERE u.role = 'vendeur'
GROUP BY u.id;

-- Créer des index supplémentaires pour les performances
CREATE INDEX idx_products_search ON products(nom(100), description(100));
CREATE INDEX idx_orders_date_status ON orders(date_commande, statut);
CREATE INDEX idx_revenus_vendeur_date ON revenus(vendeur_id, date_vente);

-- Procédures stockées utiles
DELIMITER //

-- Procédure pour calculer les revenus d'un artisan
CREATE PROCEDURE CalculateVendorRevenue(IN vendor_id INT, IN start_date DATE, IN end_date DATE)
BEGIN
    SELECT 
        SUM(montant) as total_revenue,
        COUNT(*) as total_sales,
        AVG(montant) as average_sale
    FROM revenus 
    WHERE vendeur_id = vendor_id 
    AND DATE(date_vente) BETWEEN start_date AND end_date;
END //

-- Procédure pour obtenir les statistiques du site
CREATE PROCEDURE GetSiteStats()
BEGIN
    SELECT 
        (SELECT COUNT(*) FROM users WHERE role = 'client') as total_clients,
        (SELECT COUNT(*) FROM users WHERE role = 'vendeur') as total_vendors,
        (SELECT COUNT(*) FROM products WHERE statut = 'actif') as active_products,
        (SELECT COUNT(*) FROM orders) as total_orders,
        (SELECT SUM(montant) FROM revenus) as total_revenue;
END //

DELIMITER ;

-- Triggers pour maintenir la cohérence des données
DELIMITER //

-- Trigger pour calculer automatiquement le montant net des revenus
CREATE TRIGGER tr_calculate_net_revenue
BEFORE INSERT ON revenus
FOR EACH ROW
BEGIN
    SET NEW.montant_net = NEW.montant - (NEW.montant * NEW.commission / 100);
END //

-- Trigger pour mettre à jour la date de modification des commandes
CREATE TRIGGER tr_update_order_modified
BEFORE UPDATE ON orders
FOR EACH ROW
BEGIN
    SET NEW.date_modification = CURRENT_TIMESTAMP;
END //

DELIMITER ;

-- Fin du script
SELECT 'Base de données Artisans237 créée avec succès !' as message;
