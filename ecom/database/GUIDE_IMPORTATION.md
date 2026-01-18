# Guide d'Importation SQL - Artisans237

## 📋 Ordre d'Importation Recommandé

### Étape 1: Importer le schéma de base
```sql
File: database/schema.sql
```
Créé la structure de base de données avec les tables principales.

### Étape 2: Créer les comptes de test
```sql
File: database/create_test_users.sql
```
Crée les comptes de test pour se connecter :
- Admin: `admin@artisans237.com` / `password`
- Artisan 1: `jean@artisan.com` / `password`
- Artisan 2: `marie@artisan.com` / `password`
- Client: `client@test.com` / `password`

### Étape 3: Ajouter 40 produits
```sql
File: database/insert_40_products.sql
```
Ajoute 40 produits variés dans toutes les catégories :
- 10 produits menuiserie
- 10 produits couture
- 8 produits sculpture
- 6 produits poterie
- 6 produits chaudronnerie

### Étape 4 (Optionnel): Support images multiples
```sql
File: database/add_product_images_fixed.sql
```
Ajoute le support pour plusieurs images par produit (1-3 images).

## 🔐 Comptes de Test

| Type | Email | Password | Statut |
|------|-------|---------|--------|
| Admin | admin@artisans237.com | password | ✅ Actif |
| Artisan | jean@artisan.com | password | ✅ Actif |
| Artisan | marie@artisan.com | password | ✅ Actif |
| Client | client@test.com | password | ✅ Actif |

## ⚠️ Problème de Connexion Artisan ?

Si vous ne pouvez pas vous connecter en tant qu'artisan :

### Solution 1: Utiliser les comptes de test déjà créés
1. Importer `create_test_users.sql`
2. Se connecter avec `jean@artisan.com` / `password`

### Solution 2: Activer un compte artisan en attente
Si vous avez créé un nouveau compte artisan via l'inscription :

```sql
-- Se connecter à phpMyAdmin et exécuter:
UPDATE users SET statut = 'actif' WHERE email = 'votre@email.com';
```

### Solution 3: Créer un artisan manuellement
```sql
INSERT INTO users (nom, email, telephone, mot_de_passe, role, statut, categorie) 
VALUES ('Votre Nom', 'votre@email.com', '+237 677123456', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vendeur', 'actif', 'menuiserie');
-- Mot de passe: password
```

## 🚀 Vérification Rapide

Après avoir importé tous les fichiers, vérifiez:

```sql
-- Nombre d'utilisateurs
SELECT role, COUNT(*) as nombre, GROUP_CONCAT(DISTINCT statut) as statuts 
FROM users 
GROUP BY role;

-- Nombre de produits
SELECT categorie, COUNT(*) as nombre 
FROM products 
WHERE statut = 'actif' 
GROUP BY categorie;

-- Total
SELECT COUNT(*) as total_produits FROM products WHERE statut = 'actif';
```

## 📝 Notes Importantes

1. **Tous les mots de passe par défaut sont: `password`**
2. **Les nouveaux artisans** créés via inscription ont le statut 'en_attente' par défaut
3. **Un admin doit activer** les artisans en attente depuis le dashboard admin
4. **Les comptes de test** sont automatiquement activés

## 🎯 Résultat Attendu

Après importation complète :
- ✅ 1 Admin
- ✅ 2 Artisans actifs
- ✅ 1 Client  
- ✅ 40 Produits actifs
- ✅ Toutes les catégories ont des produits

