<?php
require_once '../config/database.php';

/**
 * Modèle Order
 * Gère les opérations liées aux commandes
 */
class Order {
    private $conn;
    
    public function __construct() {
        $this->conn = getDBConnection();
    }
    
    /**
     * Créer une nouvelle commande
     */
    public function create($data) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO orders (client_id, produit_id, quantite, total, statut, 
                                  adresse_livraison, telephone_livraison, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $data['client_id'],
                $data['produit_id'],
                $data['quantite'],
                $data['total'],
                $data['statut'] ?? 'en_attente',
                $data['adresse_livraison'] ?? null,
                $data['telephone_livraison'] ?? null,
                $data['notes'] ?? null
            ]);
            
            if ($result) {
                return $this->conn->lastInsertId();
            }
            return false;
            
        } catch (Exception $e) {
            logError("Erreur lors de la création de la commande: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer une commande par ID
     */
    public function getById($id) {
        try {
            $stmt = $this->conn->prepare("
                SELECT 
                    o.*, p.nom as produit_nom, p.image as produit_image,
                    u_client.nom as client_nom, u_client.email as client_email,
                    u_vendor.nom as artisan_nom, u_vendor.telephone as artisan_telephone
                FROM orders o
                JOIN products p ON o.produit_id = p.id
                JOIN users u_client ON o.client_id = u_client.id
                JOIN users u_vendor ON p.vendeur_id = u_vendor.id
                WHERE o.id = ?
            ");
            $stmt->execute([$id]);
            return $stmt->fetch();
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération de la commande: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer toutes les commandes avec pagination
     */
    public function getAll($page = 1, $limit = 20, $filters = []) {
        try {
            $offset = ($page - 1) * $limit;
            $sql = "
                SELECT 
                    o.id, o.quantite, o.total, o.statut, o.date_commande,
                    p.nom as produit_nom, p.image as produit_image,
                    u_client.nom as client_nom, u_client.email as client_email,
                    u_vendor.nom as artisan_nom
                FROM orders o
                JOIN products p ON o.produit_id = p.id
                JOIN users u_client ON o.client_id = u_client.id
                JOIN users u_vendor ON p.vendeur_id = u_vendor.id
                WHERE 1=1
            ";
            $params = [];
            
            // Appliquer les filtres
            if (!empty($filters['client_id'])) {
                $sql .= " AND o.client_id = ?";
                $params[] = $filters['client_id'];
            }
            
            if (!empty($filters['vendeur_id'])) {
                $sql .= " AND p.vendeur_id = ?";
                $params[] = $filters['vendeur_id'];
            }
            
            if (!empty($filters['statut'])) {
                $sql .= " AND o.statut = ?";
                $params[] = $filters['statut'];
            }
            
            if (!empty($filters['date_debut'])) {
                $sql .= " AND DATE(o.date_commande) >= ?";
                $params[] = $filters['date_debut'];
            }
            
            if (!empty($filters['date_fin'])) {
                $sql .= " AND DATE(o.date_commande) <= ?";
                $params[] = $filters['date_fin'];
            }
            
            $sql .= " ORDER BY o.date_commande DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $orders = $stmt->fetchAll();
            
            // Compter le total
            $countSql = "
                SELECT COUNT(*) as total 
                FROM orders o
                JOIN products p ON o.produit_id = p.id
                WHERE 1=1
            ";
            $countParams = [];
            
            if (!empty($filters['client_id'])) {
                $countSql .= " AND o.client_id = ?";
                $countParams[] = $filters['client_id'];
            }
            
            if (!empty($filters['vendeur_id'])) {
                $countSql .= " AND p.vendeur_id = ?";
                $countParams[] = $filters['vendeur_id'];
            }
            
            if (!empty($filters['statut'])) {
                $countSql .= " AND o.statut = ?";
                $countParams[] = $filters['statut'];
            }
            
            if (!empty($filters['date_debut'])) {
                $countSql .= " AND DATE(o.date_commande) >= ?";
                $countParams[] = $filters['date_debut'];
            }
            
            if (!empty($filters['date_fin'])) {
                $countSql .= " AND DATE(o.date_commande) <= ?";
                $countParams[] = $filters['date_fin'];
            }
            
            $countStmt = $this->conn->prepare($countSql);
            $countStmt->execute($countParams);
            $total = $countStmt->fetch()['total'];
            
            return [
                'orders' => $orders,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit)
            ];
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des commandes: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer les commandes d'un client
     */
    public function getByClient($clientId, $page = 1, $limit = 20) {
        try {
            $filters = ['client_id' => $clientId];
            return $this->getAll($page, $limit, $filters);
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des commandes du client: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer les commandes d'un vendeur
     */
    public function getByVendor($vendorId, $page = 1, $limit = 20) {
        try {
            $filters = ['vendeur_id' => $vendorId];
            return $this->getAll($page, $limit, $filters);
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des commandes du vendeur: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Mettre à jour le statut d'une commande
     */
    public function updateStatus($id, $status, $userId = null) {
        try {
            $sql = "UPDATE orders SET statut = ?";
            $params = [$status];
            
            // Mettre à jour les dates selon le statut
            switch ($status) {
                case 'confirme':
                    $sql .= ", date_confirmation = NOW()";
                    break;
                case 'expedie':
                    $sql .= ", date_expedition = NOW()";
                    break;
                case 'livre':
                    $sql .= ", date_livraison = NOW()";
                    break;
            }
            
            $sql .= " WHERE id = ?";
            $params[] = $id;
            
            $stmt = $this->conn->prepare($sql);
            $result = $stmt->execute($params);
            
            if ($result && $status === 'livre') {
                // Enregistrer le revenu si la commande est livrée
                $this->recordRevenue($id);
            }
            
            return $result;
            
        } catch (Exception $e) {
            logError("Erreur lors de la mise à jour du statut: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Enregistrer un revenu pour une commande livrée
     */
    private function recordRevenue($orderId) {
        try {
            // Récupérer les informations de la commande
            $stmt = $this->conn->prepare("
                SELECT o.total, p.vendeur_id
                FROM orders o
                JOIN products p ON o.produit_id = p.id
                WHERE o.id = ?
            ");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();
            
            if ($order) {
                // Vérifier si le revenu n'est pas déjà enregistré
                $checkStmt = $this->conn->prepare("
                    SELECT id FROM revenus WHERE order_id = ?
                ");
                $checkStmt->execute([$orderId]);
                
                if (!$checkStmt->fetch()) {
                    // Récupérer le taux de commission
                    $settingsStmt = $this->conn->prepare("
                        SELECT valeur FROM settings WHERE cle = 'commission_rate'
                    ");
                    $settingsStmt->execute();
                    $commissionRate = (float)$settingsStmt->fetch()['valeur'];
                    
                    // Calculer le montant net
                    $commission = $order['total'] * $commissionRate / 100;
                    $montantNet = $order['total'] - $commission;
                    
                    // Enregistrer le revenu
                    $revenueStmt = $this->conn->prepare("
                        INSERT INTO revenus (vendeur_id, montant, order_id, commission, montant_net)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $revenueStmt->execute([
                        $order['vendeur_id'],
                        $order['total'],
                        $orderId,
                        $commissionRate,
                        $montantNet
                    ]);
                }
            }
        } catch (Exception $e) {
            logError("Erreur lors de l'enregistrement du revenu: " . $e->getMessage());
        }
    }
    
    /**
     * Supprimer une commande
     */
    public function delete($id) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM orders WHERE id = ?");
            return $stmt->execute([$id]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la suppression de la commande: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer les statistiques des commandes
     */
    public function getStats($vendorId = null, $period = 'month') {
        try {
            $stats = [];
            
            // Condition de date selon la période
            $dateCondition = '';
            switch ($period) {
                case 'day':
                    $dateCondition = "DATE(date_commande) = CURDATE()";
                    break;
                case 'week':
                    $dateCondition = "date_commande >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
                    break;
                case 'month':
                    $dateCondition = "MONTH(date_commande) = MONTH(NOW()) AND YEAR(date_commande) = YEAR(NOW())";
                    break;
                case 'year':
                    $dateCondition = "YEAR(date_commande) = YEAR(NOW())";
                    break;
                default:
                    $dateCondition = "MONTH(date_commande) = MONTH(NOW()) AND YEAR(date_commande) = YEAR(NOW())";
            }
            
            $whereClause = "WHERE {$dateCondition}";
            $params = [];
            
            if ($vendorId) {
                $whereClause .= " AND p.vendeur_id = ?";
                $params[] = $vendorId;
            }
            
            // Total des commandes
            $sql = "
                SELECT COUNT(*) as total_orders, SUM(total) as total_revenue
                FROM orders o
                JOIN products p ON o.produit_id = p.id
                {$whereClause}
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $result = $stmt->fetch();
            
            $stats['total_orders'] = (int)$result['total_orders'];
            $stats['total_revenue'] = (float)$result['total_revenue'];
            
            // Commandes par statut
            $sql = "
                SELECT statut, COUNT(*) as count
                FROM orders o
                JOIN products p ON o.produit_id = p.id
                {$whereClause}
                GROUP BY statut
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $stats['by_status'] = $stmt->fetchAll();
            
            // Évolution des commandes (derniers 12 mois)
            $sql = "
                SELECT 
                    DATE_FORMAT(date_commande, '%Y-%m') as month,
                    COUNT(*) as orders_count,
                    SUM(total) as revenue
                FROM orders o
                JOIN products p ON o.produit_id = p.id
                WHERE date_commande >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            ";
            
            if ($vendorId) {
                $sql .= " AND p.vendeur_id = ?";
                $params[] = $vendorId;
            }
            
            $sql .= " GROUP BY DATE_FORMAT(date_commande, '%Y-%m') ORDER BY month";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($vendorId ? [$vendorId] : []);
            $stats['monthly_evolution'] = $stmt->fetchAll();
            
            return $stats;
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des statistiques: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer les commandes en attente
     */
    public function getPending($vendorId = null) {
        try {
            $sql = "
                SELECT 
                    o.id, o.quantite, o.total, o.date_commande,
                    p.nom as produit_nom,
                    u_client.nom as client_nom, u_client.email as client_email
                FROM orders o
                JOIN products p ON o.produit_id = p.id
                JOIN users u_client ON o.client_id = u_client.id
                WHERE o.statut = 'en_attente'
            ";
            $params = [];
            
            if ($vendorId) {
                $sql .= " AND p.vendeur_id = ?";
                $params[] = $vendorId;
            }
            
            $sql .= " ORDER BY o.date_commande ASC";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des commandes en attente: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Vérifier si une commande appartient à un client
     */
    public function belongsToClient($orderId, $clientId) {
        try {
            $stmt = $this->conn->prepare("SELECT id FROM orders WHERE id = ? AND client_id = ?");
            $stmt->execute([$orderId, $clientId]);
            return $stmt->fetch() !== false;
            
        } catch (Exception $e) {
            logError("Erreur lors de la vérification de propriété: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Vérifier si une commande appartient à un vendeur
     */
    public function belongsToVendor($orderId, $vendorId) {
        try {
            $stmt = $this->conn->prepare("
                SELECT o.id 
                FROM orders o
                JOIN products p ON o.produit_id = p.id
                WHERE o.id = ? AND p.vendeur_id = ?
            ");
            $stmt->execute([$orderId, $vendorId]);
            return $stmt->fetch() !== false;
            
        } catch (Exception $e) {
            logError("Erreur lors de la vérification de propriété: " . $e->getMessage());
            return false;
        }
    }
}
?>
