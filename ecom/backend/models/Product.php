<?php
require_once '../config/database.php';

/**
 * Modèle Product
 * Gère les opérations liées aux produits
 */
class Product {
    private $conn;
    
    public function __construct() {
        $this->conn = getDBConnection();
    }
    
    /**
     * Créer un nouveau produit
     */
    public function create($data) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO products (vendeur_id, nom, description, prix, reduction, categorie, 
                                   materiau, dimensions, poids, couleur, statut)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $data['vendeur_id'],
                $data['nom'],
                $data['description'] ?? null,
                $data['prix'],
                $data['reduction'] ?? 0,
                $data['categorie'],
                $data['materiau'] ?? null,
                $data['dimensions'] ?? null,
                $data['poids'] ?? null,
                $data['couleur'] ?? null,
                $data['statut'] ?? 'actif'
            ]);
            
            if ($result) {
                return $this->conn->lastInsertId();
            }
            return false;
            
        } catch (Exception $e) {
            logError("Erreur lors de la création du produit: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer un produit par ID
     */
    public function getById($id) {
        try {
            $stmt = $this->conn->prepare("
                SELECT 
                    p.*, u.nom as artisan_nom, u.telephone as artisan_telephone,
                    AVG(r.note) as note_moyenne, COUNT(r.id) as nombre_avis
                FROM products p
                LEFT JOIN users u ON p.vendeur_id = u.id
                LEFT JOIN reviews r ON p.id = r.produit_id AND r.statut = 'approuve'
                WHERE p.id = ?
                GROUP BY p.id
            ");
            $stmt->execute([$id]);
            return $stmt->fetch();
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération du produit: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer tous les produits avec pagination
     */
    public function getAll($page = 1, $limit = 20, $filters = []) {
        try {
            $offset = ($page - 1) * $limit;
            $sql = "
                SELECT 
                    p.id, p.nom, p.description, p.prix, p.reduction, p.image, p.categorie, 
                    p.statut, p.date_ajout,
                    u.nom as artisan_nom, u.id as artisan_id,
                    AVG(r.note) as note_moyenne, COUNT(r.id) as nombre_avis
                FROM products p
                LEFT JOIN users u ON p.vendeur_id = u.id
                LEFT JOIN reviews r ON p.id = r.produit_id AND r.statut = 'approuve'
                WHERE 1=1
            ";
            $params = [];
            
            // Appliquer les filtres
            if (!empty($filters['categorie'])) {
                $sql .= " AND p.categorie = ?";
                $params[] = $filters['categorie'];
            }
            
            if (!empty($filters['statut'])) {
                $sql .= " AND p.statut = ?";
                $params[] = $filters['statut'];
            }
            
            if (!empty($filters['vendeur_id'])) {
                $sql .= " AND p.vendeur_id = ?";
                $params[] = $filters['vendeur_id'];
            }
            
            if (!empty($filters['search'])) {
                $sql .= " AND (p.nom LIKE ? OR p.description LIKE ? OR u.nom LIKE ?)";
                $searchTerm = "%{$filters['search']}%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            if (!empty($filters['min_price'])) {
                $sql .= " AND p.prix >= ?";
                $params[] = $filters['min_price'];
            }
            
            if (!empty($filters['max_price'])) {
                $sql .= " AND p.prix <= ?";
                $params[] = $filters['max_price'];
            }
            
            $sql .= " GROUP BY p.id ORDER BY p.date_ajout DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $products = $stmt->fetchAll();
            
            // Compter le total
            $countSql = "SELECT COUNT(*) as total FROM products p WHERE 1=1";
            $countParams = [];
            
            if (!empty($filters['categorie'])) {
                $countSql .= " AND p.categorie = ?";
                $countParams[] = $filters['categorie'];
            }
            
            if (!empty($filters['statut'])) {
                $countSql .= " AND p.statut = ?";
                $countParams[] = $filters['statut'];
            }
            
            if (!empty($filters['vendeur_id'])) {
                $countSql .= " AND p.vendeur_id = ?";
                $countParams[] = $filters['vendeur_id'];
            }
            
            if (!empty($filters['search'])) {
                $countSql .= " AND (p.nom LIKE ? OR p.description LIKE ?)";
                $searchTerm = "%{$filters['search']}%";
                $countParams[] = $searchTerm;
                $countParams[] = $searchTerm;
            }
            
            if (!empty($filters['min_price'])) {
                $countSql .= " AND p.prix >= ?";
                $countParams[] = $filters['min_price'];
            }
            
            if (!empty($filters['max_price'])) {
                $countSql .= " AND p.prix <= ?";
                $countParams[] = $filters['max_price'];
            }
            
            $countStmt = $this->conn->prepare($countSql);
            $countStmt->execute($countParams);
            $total = $countStmt->fetch()['total'];
            
            return [
                'products' => $products,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit)
            ];
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des produits: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer les produits par catégorie
     */
    public function getByCategory($category, $limit = 10, $excludeId = null) {
        try {
            $sql = "
                SELECT 
                    p.id, p.nom, p.description, p.prix, p.reduction, p.image, p.categorie, 
                    p.statut, p.date_ajout,
                    u.nom as artisan_nom, u.id as artisan_id,
                    AVG(r.note) as note_moyenne, COUNT(r.id) as nombre_avis
                FROM products p
                LEFT JOIN users u ON p.vendeur_id = u.id
                LEFT JOIN reviews r ON p.id = r.produit_id AND r.statut = 'approuve'
                WHERE p.categorie = ? AND p.statut = 'actif'
            ";
            $params = [$category];
            
            if ($excludeId) {
                $sql .= " AND p.id != ?";
                $params[] = $excludeId;
            }
            
            $sql .= " GROUP BY p.id ORDER BY p.date_ajout DESC LIMIT ?";
            $params[] = $limit;
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des produits par catégorie: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer les produits d'un vendeur
     */
    public function getByVendor($vendorId, $page = 1, $limit = 20) {
        try {
            $offset = ($page - 1) * $limit;
            
            $sql = "
                SELECT 
                    p.id, p.nom, p.description, p.prix, p.reduction, p.image, p.categorie, 
                    p.statut, p.date_ajout,
                    COUNT(o.id) as total_orders,
                    SUM(o.quantite) as total_sold,
                    SUM(o.total) as total_revenue,
                    AVG(r.note) as note_moyenne
                FROM products p
                LEFT JOIN orders o ON p.id = o.produit_id AND o.statut != 'annule'
                LEFT JOIN reviews r ON p.id = r.produit_id AND r.statut = 'approuve'
                WHERE p.vendeur_id = ?
                GROUP BY p.id
                ORDER BY p.date_ajout DESC
                LIMIT ? OFFSET ?
            ";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$vendorId, $limit, $offset]);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des produits du vendeur: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Mettre à jour un produit
     */
    public function update($id, $data) {
        try {
            $updateFields = [];
            $params = [];
            
            if (isset($data['nom'])) {
                $updateFields[] = "nom = ?";
                $params[] = $data['nom'];
            }
            
            if (isset($data['description'])) {
                $updateFields[] = "description = ?";
                $params[] = $data['description'];
            }
            
            if (isset($data['prix'])) {
                $updateFields[] = "prix = ?";
                $params[] = $data['prix'];
            }
            
            if (isset($data['reduction'])) {
                $updateFields[] = "reduction = ?";
                $params[] = $data['reduction'];
            }
            
            if (isset($data['categorie'])) {
                $updateFields[] = "categorie = ?";
                $params[] = $data['categorie'];
            }
            
            if (isset($data['materiau'])) {
                $updateFields[] = "materiau = ?";
                $params[] = $data['materiau'];
            }
            
            if (isset($data['dimensions'])) {
                $updateFields[] = "dimensions = ?";
                $params[] = $data['dimensions'];
            }
            
            if (isset($data['poids'])) {
                $updateFields[] = "poids = ?";
                $params[] = $data['poids'];
            }
            
            if (isset($data['couleur'])) {
                $updateFields[] = "couleur = ?";
                $params[] = $data['couleur'];
            }
            
            if (isset($data['statut'])) {
                $updateFields[] = "statut = ?";
                $params[] = $data['statut'];
            }
            
            if (isset($data['image'])) {
                $updateFields[] = "image = ?";
                $params[] = $data['image'];
            }
            
            if (empty($updateFields)) {
                return false;
            }
            
            $params[] = $id;
            
            $sql = "UPDATE products SET " . implode(', ', $updateFields) . " WHERE id = ?";
            $stmt = $this->conn->prepare($sql);
            
            return $stmt->execute($params);
            
        } catch (Exception $e) {
            logError("Erreur lors de la mise à jour du produit: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Supprimer un produit
     */
    public function delete($id) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM products WHERE id = ?");
            return $stmt->execute([$id]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la suppression du produit: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Rechercher des produits
     */
    public function search($query, $filters = [], $page = 1, $limit = 20) {
        try {
            $offset = ($page - 1) * $limit;
            
            $sql = "
                SELECT 
                    p.id, p.nom, p.description, p.prix, p.reduction, p.image, p.categorie, 
                    p.statut, p.date_ajout,
                    u.nom as artisan_nom, u.id as artisan_id,
                    AVG(r.note) as note_moyenne, COUNT(r.id) as nombre_avis
                FROM products p
                LEFT JOIN users u ON p.vendeur_id = u.id
                LEFT JOIN reviews r ON p.id = r.produit_id AND r.statut = 'approuve'
                WHERE p.statut = 'actif' AND (p.nom LIKE ? OR p.description LIKE ? OR u.nom LIKE ?)
            ";
            $params = ["%{$query}%", "%{$query}%", "%{$query}%"];
            
            // Appliquer les filtres supplémentaires
            if (!empty($filters['categorie'])) {
                $sql .= " AND p.categorie = ?";
                $params[] = $filters['categorie'];
            }
            
            if (!empty($filters['min_price'])) {
                $sql .= " AND p.prix >= ?";
                $params[] = $filters['min_price'];
            }
            
            if (!empty($filters['max_price'])) {
                $sql .= " AND p.prix <= ?";
                $params[] = $filters['max_price'];
            }
            
            $sql .= " GROUP BY p.id ORDER BY p.date_ajout DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            logError("Erreur lors de la recherche de produits: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer les produits populaires
     */
    public function getPopular($limit = 10) {
        try {
            $sql = "
                SELECT 
                    p.id, p.nom, p.description, p.prix, p.reduction, p.image, p.categorie,
                    u.nom as artisan_nom, u.id as artisan_id,
                    COUNT(o.id) as total_orders,
                    AVG(r.note) as note_moyenne
                FROM products p
                LEFT JOIN users u ON p.vendeur_id = u.id
                LEFT JOIN orders o ON p.id = o.produit_id AND o.statut != 'annule'
                LEFT JOIN reviews r ON p.id = r.produit_id AND r.statut = 'approuve'
                WHERE p.statut = 'actif'
                GROUP BY p.id
                ORDER BY total_orders DESC, note_moyenne DESC
                LIMIT ?
            ";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$limit]);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des produits populaires: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer les produits récents
     */
    public function getRecent($limit = 10) {
        try {
            $sql = "
                SELECT 
                    p.id, p.nom, p.description, p.prix, p.reduction, p.image, p.categorie,
                    u.nom as artisan_nom, u.id as artisan_id,
                    AVG(r.note) as note_moyenne
                FROM products p
                LEFT JOIN users u ON p.vendeur_id = u.id
                LEFT JOIN reviews r ON p.id = r.produit_id AND r.statut = 'approuve'
                WHERE p.statut = 'actif'
                GROUP BY p.id
                ORDER BY p.date_ajout DESC
                LIMIT ?
            ";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$limit]);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des produits récents: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer les statistiques des produits
     */
    public function getStats() {
        try {
            $stats = [];
            
            // Total des produits
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM products");
            $stmt->execute();
            $stats['total_products'] = (int)$stmt->fetch()['total'];
            
            // Produits actifs
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM products WHERE statut = 'actif'");
            $stmt->execute();
            $stats['active_products'] = (int)$stmt->fetch()['total'];
            
            // Produits par catégorie
            $stmt = $this->conn->prepare("
                SELECT categorie, COUNT(*) as count 
                FROM products 
                WHERE statut = 'actif' 
                GROUP BY categorie 
                ORDER BY count DESC
            ");
            $stmt->execute();
            $stats['by_category'] = $stmt->fetchAll();
            
            // Produits ajoutés ce mois
            $stmt = $this->conn->prepare("
                SELECT COUNT(*) as total 
                FROM products 
                WHERE MONTH(date_ajout) = MONTH(NOW()) 
                AND YEAR(date_ajout) = YEAR(NOW())
            ");
            $stmt->execute();
            $stats['new_this_month'] = (int)$stmt->fetch()['total'];
            
            return $stats;
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des statistiques des produits: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Calculer le prix final avec réduction
     */
    public function calculateFinalPrice($price, $discount) {
        if ($discount > 0) {
            return $price * (1 - $discount / 100);
        }
        return $price;
    }
    
    /**
     * Vérifier si un produit appartient à un vendeur
     */
    public function belongsToVendor($productId, $vendorId) {
        try {
            $stmt = $this->conn->prepare("SELECT id FROM products WHERE id = ? AND vendeur_id = ?");
            $stmt->execute([$productId, $vendorId]);
            return $stmt->fetch() !== false;
            
        } catch (Exception $e) {
            logError("Erreur lors de la vérification de propriété: " . $e->getMessage());
            return false;
        }
    }
}
?>
