-- Ajouter 40 produits de test
-- IMPORTANT: Importer d'abord create_test_users.sql pour créer les artisans

USE artisans237;

-- Insérer 40 produits variés

-- PRODUITS DE MENUISERIE (10 produits)
INSERT INTO products (vendeur_id, nom, description, prix, reduction, categorie, materiau, dimensions, poids, couleur, statut, image) VALUES
(2, 'Table à manger traditionnelle', 'Table à manger en acajou massif, sculptée à la main avec motifs camerounais traditionnels. Parfaite pour 6 personnes.', 180000, 15, 'menuiserie', 'Acajou massif', '200x100x75 cm', 35.0, 'Brun foncé', 'actif', 'assets/images/products/received_1590749518638430.jpeg'),
(2, 'Chaise sculptée artisanale', 'Chaise en bois de teck sculptée avec siège en rotin naturel. Motifs traditionnels authentiques.', 55000, 10, 'menuiserie', 'Bois de teck', '45x45x90 cm', 12.5, 'Brun clair', 'actif', 'assets/images/products/received_25528921766763307.jpeg'),
(2, 'Armoire trois portes', 'Grande armoire en bois d\'ébène avec 3 portes sculptées et étagères intérieures.', 320000, 20, 'menuiserie', 'Bois d\'ébène', '180x60x200 cm', 85.0, 'Brun très foncé', 'actif', 'assets/images/products/received_1355920639606569.jpeg'),
(2, 'Lit double traditionnel', 'Lit en bois massif avec tête de lit sculptée et motifs africains.', 250000, 12, 'menuiserie', 'Bois de moabi', '160x200x40 cm', 45.0, 'Brun rouge', 'actif', 'assets/images/products/received_2381723158912826.jpeg'),
(2, 'Bureau professionnel', 'Bureau de travail avec tiroirs et tablette escamotable en bois naturel.', 120000, 8, 'menuiserie', 'Bois de sapelli', '120x60x75 cm', 25.0, 'Brun doré', 'actif', 'assets/images/products/received_2746456232358152.jpeg'),
(2, 'Étagère murale élégante', 'Étagère murale avec 4 niveaux pour rangement et décoration.', 75000, 5, 'menuiserie', 'Bois de padouk', '100x30x150 cm', 18.0, 'Rouge brun', 'actif', 'assets/images/products/received_863206836623866.jpeg'),
(2, 'Tabouret moderne', 'Tabouret moderne en bois sculpté avec finition laquée.', 35000, 0, 'menuiserie', 'Bois de fromager', '35x35x45 cm', 8.0, 'Brun clair', 'actif', 'assets/images/products/received_733463572810845.jpeg'),
(2, 'Coffre traditionnel', 'Coffre de mariage en bois sculpté avec serrure traditionnelle.', 95000, 15, 'menuiserie', 'Bois d\'iroko', '80x50x40 cm', 22.0, 'Brun foncé', 'actif', 'assets/images/products/received_882224617620738.jpeg'),
(2, 'Porte-manteau mural', 'Porte-manteau mural avec 6 crochets sculptés.', 45000, 10, 'menuiserie', 'Bois de sipo', '60x15x20 cm', 5.5, 'Brun moyen', 'actif', 'assets/images/products/received_1249767740548698.jpeg'),
(2, 'Table basse ronde', 'Table basse en bois massif avec plateau rond sculpté.', 65000, 7, 'menuiserie', 'Bois de limba', '80x80x45 cm', 15.0, 'Brun clair', 'actif', 'assets/images/products/received_1888373855111073.jpeg'),

-- PRODUITS DE COUTURE (10 produits)
(3, 'Robe de mariée traditionnelle', 'Robe de mariée en pagne avec broderies traditionnelles camerounaises.', 45000, 20, 'couture', 'Pagne + broderies', 'Taille unique', 1.2, 'Multicolore', 'actif', 'assets/images/products/received_25794275436848057.jpeg'),
(3, 'Costume trois pièces homme', 'Costume complet en tissu wax authentique, sur mesure.', 35000, 15, 'couture', 'Tissu wax', 'Taille sur mesure', 0.8, 'Bleu et blanc', 'actif', 'assets/images/products/received_816436958068506.jpeg'),
(3, 'Sac à main en cuir', 'Sac à main en cuir véritable avec fermeture éclair et poches intérieures.', 28000, 10, 'couture', 'Cuir véritable', '35x25x12 cm', 0.6, 'Noir', 'actif', 'assets/images/products/lol.jpg'),
(3, 'Chemise africaine stylée', 'Chemise en tissu africain avec col mao et motifs colorés.', 18000, 5, 'couture', 'Tissu africain', 'Taille L', 0.4, 'Vert et jaune', 'actif', 'assets/images/products/received_1194473642865882.jpeg'),
(3, 'Pagne traditionnel premium', 'Pagne en tissu traditionnel de qualité avec motifs authentiques.', 12000, 0, 'couture', 'Tissu traditionnel', '2m x 1.2m', 0.3, 'Rouge et noir', 'actif', 'assets/images/products/received_902102632430471.jpeg'),
(3, 'Chaussures en cuir artisanales', 'Chaussures en cuir faites à la main, toutes pointures disponibles.', 25000, 12, 'couture', 'Cuir + semelle', 'Pointures 38-45', 0.8, 'Brun', 'actif', 'assets/images/products/received_1210183877960299.jpeg'),
(3, 'Cravate en pagne élégante', 'Cravate en tissu pagne traditionnel de haute qualité.', 8000, 0, 'couture', 'Tissu pagne', 'Standard', 0.1, 'Multicolore', 'actif', 'assets/images/products/received_2154549375289722.jpeg'),
(3, 'Robe de soirée moderne', 'Robe de soirée élégante en tissu de qualité avec finitions soignées.', 22000, 8, 'couture', 'Tissu de soirée', 'Taille M', 0.5, 'Noir', 'actif', 'assets/images/products/received_25284931547868693.jpeg'),
(3, 'Pantalon jean brodé', 'Pantalon en jean avec broderies traditionnelles sur poches et jambes.', 15000, 5, 'couture', 'Denim', 'Taille 30-40', 0.6, 'Bleu', 'actif', 'assets/images/products/received_1614036369779117.jpeg'),
(3, 'Sac à dos cuir premium', 'Sac à dos en cuir épais pour voyage, résistant et élégant.', 40000, 18, 'couture', 'Cuir épais', '40x30x15 cm', 1.2, 'Brun foncé', 'actif', 'assets/images/products/received_1331275589020143.jpeg'),

-- PRODUITS DE SCULPTURE (8 produits)
(2, 'Masque traditionnel authentique', 'Masque en bois sculpté selon la tradition camerounaise.', 35000, 10, 'sculpture', 'Bois de fromager', '25x20x15 cm', 1.5, 'Brun naturel', 'actif', 'assets/images/products/received_2361880637558830.jpeg'),
(2, 'Statue de chef traditionnel', 'Statue représentant un chef traditionnel, sculptée à la main.', 85000, 15, 'sculpture', 'Bois d\'ébène', '40x15x60 cm', 8.5, 'Brun foncé', 'actif', 'assets/images/products/received_1441197287421860.png'),
(2, 'Éléphant en bois massif', 'Sculpture d\'éléphant en bois massif, très détaillée.', 65000, 12, 'sculpture', 'Bois de teck', '30x20x25 cm', 4.2, 'Brun clair', 'actif', 'assets/images/products/received_888188790281014.jpeg'),
(2, 'Buste de femme africaine', 'Buste sculpté représentant une femme africaine.', 45000, 8, 'sculpture', 'Bois de padouk', '20x15x35 cm', 2.8, 'Rouge brun', 'actif', 'assets/images/products/received_769809336146917.jpeg'),
(2, 'Collection animaux forêt', 'Set de 3 animaux sculptés: lion, éléphant et girafe.', 75000, 20, 'sculpture', 'Bois de moabi', 'Variable', 6.0, 'Brun rouge', 'actif', 'assets/images/products/received_899793205897355.jpeg'),
(2, 'Masque tribal coloré', 'Masque tribal avec pigments naturels authentiques.', 42000, 12, 'sculpture', 'Bois + pigments', '30x22x18 cm', 2.0, 'Multicolore', 'actif', 'assets/images/products/received_3006652549722285.png'),
(2, 'Statue maternité', 'Statue représentant une mère avec son enfant, très émouvante.', 58000, 10, 'sculpture', 'Bois d\'iroko', '25x15x50 cm', 5.5, 'Brun foncé', 'actif', 'assets/images/products/received_1794424914510508.webp'),
(2, 'Masque danse traditionnelle', 'Masque pour danse traditionnelle avec ornements.', 38000, 0, 'sculpture', 'Bois sculpté', '28x20x16 cm', 1.8, 'Brun naturel', 'actif', 'assets/images/products/received_25339021792435645.jpeg'),

-- PRODUITS DE POTERIE (6 produits)
(2, 'Vase traditionnel en terre', 'Vase en terre cuite avec motifs traditionnels authentiques.', 15000, 5, 'poterie', 'Terre cuite', '25x15x30 cm', 2.0, 'Rouge terre', 'actif', 'assets/images/products/received_3818002468493985.jpeg'),
(2, 'Set de bols en terre', 'Set de 6 bols en terre cuite, artisanaux et uniques.', 12000, 0, 'poterie', 'Terre cuite', '12x12x8 cm', 1.5, 'Brun terre', 'actif', 'assets/images/products/received_1152065403456280.jpeg'),
(2, 'Cruche traditionnelle', 'Cruche en terre cuite pour eau, très rustique.', 18000, 10, 'poterie', 'Terre cuite', '20x20x25 cm', 3.0, 'Rouge brun', 'actif', 'assets/images/products/received_2210928823047633.jpeg'),
(2, 'Plat à servir en terre', 'Grand plat à servir en terre cuite, émaillé.', 22000, 8, 'poterie', 'Terre cuite émaillée', '45x45x5 cm', 2.5, 'Brun émaillé', 'actif', 'assets/images/products/received_2742638996082568.jpeg'),
(2, 'Casserole en terre', 'Casserole traditionnelle en terre cuite pour cuisson.', 16000, 0, 'poterie', 'Terre cuite', '20x20x12 cm', 2.2, 'Terre naturelle', 'actif', 'assets/images/products/received_1205820391521386.jpeg'),
(2, 'Décoration murale terre', 'Plaque murale décorative en terre cuite sculptée.', 14000, 12, 'poterie', 'Terre cuite', '30x30x3 cm', 1.8, 'Beige terre', 'actif', 'assets/images/products/received_863206836623866.jpeg'),

-- PRODUITS DE CHAUDRONNERIE (6 produits)
(3, 'Couteau forgé traditionnel', 'Couteau forgé à la main avec manche en bois, très aiguisé.', 25000, 0, 'chaudronnerie', 'Acier + bois', '30 cm', 0.8, 'Gris + brun', 'actif', 'assets/images/products/received_1869122123773020.jpeg'),
(3, 'Grille barbecue métal', 'Grille en métal inoxydable pour barbecue, très robuste.', 35000, 15, 'chaudronnerie', 'Acier inoxydable', '50x30x5 cm', 2.5, 'Gris métallique', 'actif', 'assets/images/products/received_1309964967840960.jpeg'),
(3, 'Casseroles complètes', 'Set de 3 casseroles en métal avec couvercles.', 45000, 20, 'chaudronnerie', 'Acier inoxydable', 'Diverses', 5.0, 'Argenté', 'actif', 'assets/images/products/received_1205820391521386.jpeg'),
(3, 'Lanterne métal forgé', 'Lanterne en métal forgé avec découpe traditionnelle.', 28000, 10, 'chaudronnerie', 'Métal forgé', '20x20x35 cm', 2.2, 'Brun métallique', 'actif', 'assets/images/products/received_2076605813091099.jpeg'),
(3, 'Pelle et bêche artisanales', 'Pelle et bêche forgées à la main, solides et durables.', 32000, 0, 'chaudronnerie', 'Acier forgé', 'Variable', 4.5, 'Gris métallique', 'actif', 'assets/images/products/received_25284931547868693.jpeg'),
(3, 'Chandelier métal ouvragé', 'Chandelier en métal ouvragé avec motifs traditionnels.', 38000, 18, 'chaudronnerie', 'Métal forgé', '30x30x50 cm', 3.2, 'Brun foncé', 'actif', 'assets/images/products/received_1835693137833380.jpeg');

-- Afficher le résumé
SELECT '40 produits insérés avec succès!' as message;
SELECT COUNT(*) as total_produits FROM products WHERE statut = 'actif';
SELECT categorie, COUNT(*) as nombre FROM products GROUP BY categorie ORDER BY nombre DESC;

