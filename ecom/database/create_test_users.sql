-- Créer des comptes de test pour se connecter
-- IMPORTANT: Ce fichier peut être importé après schema.sql

USE artisans237;

-- Créer un compte admin pour tester
INSERT INTO users (nom, email, telephone, mot_de_passe, role, statut) 
VALUES ('Administrateur', 'admin@artisans237.com', '+237 6XX XXX XXX', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'actif')
ON DUPLICATE KEY UPDATE mot_de_passe = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

-- Créer un compte artisan pour tester
INSERT INTO users (nom, email, telephone, mot_de_passe, role, statut, categorie, description) 
VALUES ('Jean Mballa', 'jean@artisan.com', '+237 677123456', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vendeur', 'actif', 'menuiserie', 'Artisan menuisier spécialisé dans la fabrication de meubles traditionnels')
ON DUPLICATE KEY UPDATE mot_de_passe = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

-- Créer un autre compte artisan
INSERT INTO users (nom, email, telephone, mot_de_passe, role, statut, categorie, description) 
VALUES ('Marie Nguema', 'marie@artisan.com', '+237 677654321', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vendeur', 'actif', 'couture', 'Couturière créatrice de vêtements modernes et traditionnels')
ON DUPLICATE KEY UPDATE mot_de_passe = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

-- Créer un compte client pour tester
INSERT INTO users (nom, email, telephone, mot_de_passe, role, statut) 
VALUES ('Pierre Essomba', 'client@test.com', '+237 677789012', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client', 'actif')
ON DUPLICATE KEY UPDATE mot_de_passe = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

-- Activer tous les comptes artisans (enlever en_attente pour les tests)
UPDATE users SET statut = 'actif' WHERE role = 'vendeur' AND statut = 'en_attente';

-- Note: Le mot de passe pour tous ces comptes est 'password'
-- Changer les mots de passe en production !

SELECT 'Comptes de test créés avec succès!' as message;
SELECT id, nom, email, role, statut FROM users WHERE role IN ('admin', 'vendeur', 'client');

