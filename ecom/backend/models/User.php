<?php
require_once '../config/database.php';

/**
 * Modèle User
 * Gère les opérations liées aux utilisateurs
 */
class User {
    private $conn;
    
    public function __construct() {
        $this->conn = getDBConnection();
    }
    
    /**
     * Créer un nouvel utilisateur
     */
    public function create($data) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO users (nom, email, telephone, mot_de_passe, role, statut, categorie, description, photo)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $data['nom'],
                $data['email'],
                $data['telephone'],
                $data['mot_de_passe'],
                $data['role'] ?? 'client',
                $data['statut'] ?? 'actif',
                $data['categorie'] ?? null,
                $data['description'] ?? null,
                $data['photo'] ?? null
            ]);
            
            if ($result) {
                return $this->conn->lastInsertId();
            }
            return false;
            
        } catch (Exception $e) {
            logError("Erreur lors de la création de l'utilisateur: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer un utilisateur par ID
     */
    public function getById($id) {
        try {
            $stmt = $this->conn->prepare("
                SELECT id, nom, email, telephone, role, statut, categorie, description, photo, 
                       date_inscription, derniere_connexion
                FROM users 
                WHERE id = ?
            ");
            $stmt->execute([$id]);
            return $stmt->fetch();
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération de l'utilisateur: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer un utilisateur par email
     */
    public function getByEmail($email) {
        try {
            $stmt = $this->conn->prepare("
                SELECT id, nom, email, telephone, mot_de_passe, role, statut, categorie, description, photo,
                       date_inscription, derniere_connexion
                FROM users 
                WHERE email = ?
            ");
            $stmt->execute([$email]);
            return $stmt->fetch();
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération de l'utilisateur par email: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer tous les utilisateurs avec pagination
     */
    public function getAll($page = 1, $limit = 20, $filters = []) {
        try {
            $offset = ($page - 1) * $limit;
            $sql = "
                SELECT id, nom, email, telephone, role, statut, categorie, date_inscription, derniere_connexion
                FROM users 
                WHERE 1=1
            ";
            $params = [];
            
            // Appliquer les filtres
            if (!empty($filters['role'])) {
                $sql .= " AND role = ?";
                $params[] = $filters['role'];
            }
            
            if (!empty($filters['statut'])) {
                $sql .= " AND statut = ?";
                $params[] = $filters['statut'];
            }
            
            if (!empty($filters['search'])) {
                $sql .= " AND (nom LIKE ? OR email LIKE ?)";
                $searchTerm = "%{$filters['search']}%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            $sql .= " ORDER BY date_inscription DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $users = $stmt->fetchAll();
            
            // Compter le total
            $countSql = "SELECT COUNT(*) as total FROM users WHERE 1=1";
            $countParams = [];
            
            if (!empty($filters['role'])) {
                $countSql .= " AND role = ?";
                $countParams[] = $filters['role'];
            }
            
            if (!empty($filters['statut'])) {
                $countSql .= " AND statut = ?";
                $countParams[] = $filters['statut'];
            }
            
            if (!empty($filters['search'])) {
                $countSql .= " AND (nom LIKE ? OR email LIKE ?)";
                $searchTerm = "%{$filters['search']}%";
                $countParams[] = $searchTerm;
                $countParams[] = $searchTerm;
            }
            
            $countStmt = $this->conn->prepare($countSql);
            $countStmt->execute($countParams);
            $total = $countStmt->fetch()['total'];
            
            return [
                'users' => $users,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit)
            ];
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des utilisateurs: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Mettre à jour un utilisateur
     */
    public function update($id, $data) {
        try {
            $updateFields = [];
            $params = [];
            
            if (isset($data['nom'])) {
                $updateFields[] = "nom = ?";
                $params[] = $data['nom'];
            }
            
            if (isset($data['email'])) {
                $updateFields[] = "email = ?";
                $params[] = $data['email'];
            }
            
            if (isset($data['telephone'])) {
                $updateFields[] = "telephone = ?";
                $params[] = $data['telephone'];
            }
            
            if (isset($data['mot_de_passe'])) {
                $updateFields[] = "mot_de_passe = ?";
                $params[] = $data['mot_de_passe'];
            }
            
            if (isset($data['statut'])) {
                $updateFields[] = "statut = ?";
                $params[] = $data['statut'];
            }
            
            if (isset($data['categorie'])) {
                $updateFields[] = "categorie = ?";
                $params[] = $data['categorie'];
            }
            
            if (isset($data['description'])) {
                $updateFields[] = "description = ?";
                $params[] = $data['description'];
            }
            
            if (isset($data['photo'])) {
                $updateFields[] = "photo = ?";
                $params[] = $data['photo'];
            }
            
            if (empty($updateFields)) {
                return false;
            }
            
            $params[] = $id;
            
            $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";
            $stmt = $this->conn->prepare($sql);
            
            return $stmt->execute($params);
            
        } catch (Exception $e) {
            logError("Erreur lors de la mise à jour de l'utilisateur: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Supprimer un utilisateur
     */
    public function delete($id) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM users WHERE id = ?");
            return $stmt->execute([$id]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la suppression de l'utilisateur: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Vérifier si un email existe déjà
     */
    public function emailExists($email, $excludeId = null) {
        try {
            $sql = "SELECT id FROM users WHERE email = ?";
            $params = [$email];
            
            if ($excludeId) {
                $sql .= " AND id != ?";
                $params[] = $excludeId;
            }
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetch() !== false;
            
        } catch (Exception $e) {
            logError("Erreur lors de la vérification de l'email: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Mettre à jour la dernière connexion
     */
    public function updateLastLogin($id) {
        try {
            $stmt = $this->conn->prepare("UPDATE users SET derniere_connexion = NOW() WHERE id = ?");
            return $stmt->execute([$id]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la mise à jour de la dernière connexion: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer les statistiques des utilisateurs
     */
    public function getStats() {
        try {
            $stats = [];
            
            // Total des utilisateurs
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM users WHERE role != 'admin'");
            $stmt->execute();
            $stats['total_users'] = (int)$stmt->fetch()['total'];
            
            // Total des clients
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'client'");
            $stmt->execute();
            $stats['total_clients'] = (int)$stmt->fetch()['total'];
            
            // Total des artisans
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'vendeur'");
            $stmt->execute();
            $stats['total_vendors'] = (int)$stmt->fetch()['total'];
            
            // Nouveaux utilisateurs ce mois
            $stmt = $this->conn->prepare("
                SELECT COUNT(*) as total 
                FROM users 
                WHERE MONTH(date_inscription) = MONTH(NOW()) 
                AND YEAR(date_inscription) = YEAR(NOW())
                AND role != 'admin'
            ");
            $stmt->execute();
            $stats['new_users_this_month'] = (int)$stmt->fetch()['total'];
            
            // Utilisateurs actifs (connectés dans les 30 derniers jours)
            $stmt = $this->conn->prepare("
                SELECT COUNT(*) as total 
                FROM users 
                WHERE derniere_connexion >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                AND role != 'admin'
            ");
            $stmt->execute();
            $stats['active_users'] = (int)$stmt->fetch()['total'];
            
            return $stats;
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des statistiques: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Rechercher des utilisateurs
     */
    public function search($query, $role = null, $limit = 20) {
        try {
            $sql = "
                SELECT id, nom, email, telephone, role, statut, categorie, date_inscription
                FROM users 
                WHERE (nom LIKE ? OR email LIKE ?)
            ";
            $params = ["%{$query}%", "%{$query}%"];
            
            if ($role) {
                $sql .= " AND role = ?";
                $params[] = $role;
            }
            
            $sql .= " ORDER BY nom LIMIT ?";
            $params[] = $limit;
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            logError("Erreur lors de la recherche d'utilisateurs: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer les artisans avec leurs statistiques
     */
    public function getVendorsWithStats($page = 1, $limit = 20) {
        try {
            $offset = ($page - 1) * $limit;
            
            $sql = "
                SELECT 
                    u.id, u.nom, u.email, u.telephone, u.statut, u.categorie, u.date_inscription,
                    COUNT(p.id) as total_products,
                    COUNT(CASE WHEN p.statut = 'actif' THEN 1 END) as active_products,
                    COUNT(o.id) as total_orders,
                    SUM(o.total) as total_revenue,
                    AVG(r.note) as average_rating
                FROM users u
                LEFT JOIN products p ON u.id = p.vendeur_id
                LEFT JOIN orders o ON p.id = o.produit_id AND o.statut != 'annule'
                LEFT JOIN reviews r ON p.id = r.produit_id AND r.statut = 'approuve'
                WHERE u.role = 'vendeur'
                GROUP BY u.id
                ORDER BY u.date_inscription DESC
                LIMIT ? OFFSET ?
            ";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$limit, $offset]);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des artisans: " . $e->getMessage());
            return false;
        }
    }
}
?>
