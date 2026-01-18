<?php
require_once '../config/database.php';

/**
 * Modèle Revenue
 * Gère les opérations liées aux revenus
 */
class Revenue {
    private $conn;
    
    public function __construct() {
        $this->conn = getDBConnection();
    }
    
    /**
     * Créer un nouveau revenu
     */
    public function create($data) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO revenus (vendeur_id, montant, order_id, commission, montant_net)
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $data['vendeur_id'],
                $data['montant'],
                $data['order_id'] ?? null,
                $data['commission'] ?? 5.0,
                $data['montant_net'] ?? $data['montant']
            ]);
            
            if ($result) {
                return $this->conn->lastInsertId();
            }
            return false;
            
        } catch (Exception $e) {
            logError("Erreur lors de la création du revenu: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer les revenus d'un vendeur
     */
    public function getByVendor($vendorId, $page = 1, $limit = 20, $filters = []) {
        try {
            $offset = ($page - 1) * $limit;
            $sql = "
                SELECT 
                    r.id, r.montant, r.commission, r.montant_net, r.date_vente,
                    o.id as order_id, o.quantite, o.total as order_total,
                    p.nom as produit_nom,
                    u_client.nom as client_nom
                FROM revenus r
                LEFT JOIN orders o ON r.order_id = o.id
                LEFT JOIN products p ON o.produit_id = p.id
                LEFT JOIN users u_client ON o.client_id = u_client.id
                WHERE r.vendeur_id = ?
            ";
            $params = [$vendorId];
            
            // Appliquer les filtres
            if (!empty($filters['date_debut'])) {
                $sql .= " AND DATE(r.date_vente) >= ?";
                $params[] = $filters['date_debut'];
            }
            
            if (!empty($filters['date_fin'])) {
                $sql .= " AND DATE(r.date_vente) <= ?";
                $params[] = $filters['date_fin'];
            }
            
            $sql .= " ORDER BY r.date_vente DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $revenues = $stmt->fetchAll();
            
            // Compter le total
            $countSql = "SELECT COUNT(*) as total FROM revenus WHERE vendeur_id = ?";
            $countParams = [$vendorId];
            
            if (!empty($filters['date_debut'])) {
                $countSql .= " AND DATE(date_vente) >= ?";
                $countParams[] = $filters['date_debut'];
            }
            
            if (!empty($filters['date_fin'])) {
                $countSql .= " AND DATE(date_vente) <= ?";
                $countParams[] = $filters['date_fin'];
            }
            
            $countStmt = $this->conn->prepare($countSql);
            $countStmt->execute($countParams);
            $total = $countStmt->fetch()['total'];
            
            return [
                'revenues' => $revenues,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit)
            ];
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des revenus: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer tous les revenus avec pagination
     */
    public function getAll($page = 1, $limit = 20, $filters = []) {
        try {
            $offset = ($page - 1) * $limit;
            $sql = "
                SELECT 
                    r.id, r.montant, r.commission, r.montant_net, r.date_vente,
                    o.id as order_id, o.quantite, o.total as order_total,
                    p.nom as produit_nom,
                    u_vendor.nom as artisan_nom,
                    u_client.nom as client_nom
                FROM revenus r
                LEFT JOIN orders o ON r.order_id = o.id
                LEFT JOIN products p ON o.produit_id = p.id
                LEFT JOIN users u_vendor ON r.vendeur_id = u_vendor.id
                LEFT JOIN users u_client ON o.client_id = u_client.id
                WHERE 1=1
            ";
            $params = [];
            
            // Appliquer les filtres
            if (!empty($filters['vendeur_id'])) {
                $sql .= " AND r.vendeur_id = ?";
                $params[] = $filters['vendeur_id'];
            }
            
            if (!empty($filters['date_debut'])) {
                $sql .= " AND DATE(r.date_vente) >= ?";
                $params[] = $filters['date_debut'];
            }
            
            if (!empty($filters['date_fin'])) {
                $sql .= " AND DATE(r.date_vente) <= ?";
                $params[] = $filters['date_fin'];
            }
            
            $sql .= " ORDER BY r.date_vente DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $revenues = $stmt->fetchAll();
            
            // Compter le total
            $countSql = "SELECT COUNT(*) as total FROM revenus WHERE 1=1";
            $countParams = [];
            
            if (!empty($filters['vendeur_id'])) {
                $countSql .= " AND vendeur_id = ?";
                $countParams[] = $filters['vendeur_id'];
            }
            
            if (!empty($filters['date_debut'])) {
                $countSql .= " AND DATE(date_vente) >= ?";
                $countParams[] = $filters['date_debut'];
            }
            
            if (!empty($filters['date_fin'])) {
                $countSql .= " AND DATE(date_vente) <= ?";
                $countParams[] = $filters['date_fin'];
            }
            
            $countStmt = $this->conn->prepare($countSql);
            $countStmt->execute($countParams);
            $total = $countStmt->fetch()['total'];
            
            return [
                'revenues' => $revenues,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit)
            ];
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des revenus: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer les statistiques des revenus
     */
    public function getStats($vendorId = null, $period = 'month') {
        try {
            $stats = [];
            
            // Condition de date selon la période
            $dateCondition = '';
            switch ($period) {
                case 'day':
                    $dateCondition = "DATE(date_vente) = CURDATE()";
                    break;
                case 'week':
                    $dateCondition = "date_vente >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
                    break;
                case 'month':
                    $dateCondition = "MONTH(date_vente) = MONTH(NOW()) AND YEAR(date_vente) = YEAR(NOW())";
                    break;
                case 'year':
                    $dateCondition = "YEAR(date_vente) = YEAR(NOW())";
                    break;
                default:
                    $dateCondition = "MONTH(date_vente) = MONTH(NOW()) AND YEAR(date_vente) = YEAR(NOW())";
            }
            
            $whereClause = "WHERE {$dateCondition}";
            $params = [];
            
            if ($vendorId) {
                $whereClause .= " AND vendeur_id = ?";
                $params[] = $vendorId;
            }
            
            // Revenus totaux
            $sql = "
                SELECT 
                    SUM(montant) as total_revenue,
                    SUM(montant_net) as total_net_revenue,
                    SUM(commission) as total_commission,
                    COUNT(*) as total_sales,
                    AVG(montant) as average_sale
                FROM revenus 
                {$whereClause}
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $result = $stmt->fetch();
            
            $stats['total_revenue'] = (float)$result['total_revenue'];
            $stats['total_net_revenue'] = (float)$result['total_net_revenue'];
            $stats['total_commission'] = (float)$result['total_commission'];
            $stats['total_sales'] = (int)$result['total_sales'];
            $stats['average_sale'] = (float)$result['average_sale'];
            
            // Revenus par mois (derniers 12 mois)
            $sql = "
                SELECT 
                    DATE_FORMAT(date_vente, '%Y-%m') as month,
                    SUM(montant) as revenue,
                    SUM(montant_net) as net_revenue,
                    COUNT(*) as sales_count
                FROM revenus 
                WHERE date_vente >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            ";
            
            if ($vendorId) {
                $sql .= " AND vendeur_id = ?";
                $params[] = $vendorId;
            }
            
            $sql .= " GROUP BY DATE_FORMAT(date_vente, '%Y-%m') ORDER BY month";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($vendorId ? [$vendorId] : []);
            $stats['monthly_breakdown'] = $stmt->fetchAll();
            
            // Top vendeurs
            $sql = "
                SELECT 
                    u.nom as artisan_nom,
                    SUM(r.montant) as revenue,
                    SUM(r.montant_net) as net_revenue,
                    COUNT(r.id) as sales_count
                FROM revenus r
                JOIN users u ON r.vendeur_id = u.id
                WHERE {$dateCondition}
                GROUP BY r.vendeur_id, u.nom
                ORDER BY revenue DESC
                LIMIT 10
            ";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $stats['top_vendors'] = $stmt->fetchAll();
            
            return $stats;
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des statistiques: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer les revenus par période
     */
    public function getByPeriod($vendorId = null, $startDate, $endDate) {
        try {
            $sql = "
                SELECT 
                    r.id, r.montant, r.commission, r.montant_net, r.date_vente,
                    o.id as order_id,
                    p.nom as produit_nom,
                    u_client.nom as client_nom
                FROM revenus r
                LEFT JOIN orders o ON r.order_id = o.id
                LEFT JOIN products p ON o.produit_id = p.id
                LEFT JOIN users u_client ON o.client_id = u_client.id
                WHERE DATE(r.date_vente) BETWEEN ? AND ?
            ";
            $params = [$startDate, $endDate];
            
            if ($vendorId) {
                $sql .= " AND r.vendeur_id = ?";
                $params[] = $vendorId;
            }
            
            $sql .= " ORDER BY r.date_vente DESC";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des revenus par période: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Calculer les revenus d'un vendeur pour une période
     */
    public function calculateVendorRevenue($vendorId, $startDate, $endDate) {
        try {
            $sql = "
                SELECT 
                    SUM(montant) as total_revenue,
                    SUM(montant_net) as total_net_revenue,
                    COUNT(*) as total_sales,
                    AVG(montant) as average_sale
                FROM revenus 
                WHERE vendeur_id = ? 
                AND DATE(date_vente) BETWEEN ? AND ?
            ";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$vendorId, $startDate, $endDate]);
            return $stmt->fetch();
            
        } catch (Exception $e) {
            logError("Erreur lors du calcul des revenus: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer les revenus par jour
     */
    public function getDailyRevenue($vendorId = null, $days = 30) {
        try {
            $sql = "
                SELECT 
                    DATE(date_vente) as date,
                    SUM(montant) as revenue,
                    SUM(montant_net) as net_revenue,
                    COUNT(*) as sales_count
                FROM revenus 
                WHERE date_vente >= DATE_SUB(NOW(), INTERVAL ? DAY)
            ";
            $params = [$days];
            
            if ($vendorId) {
                $sql .= " AND vendeur_id = ?";
                $params[] = $vendorId;
            }
            
            $sql .= " GROUP BY DATE(date_vente) ORDER BY date DESC";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des revenus quotidiens: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Récupérer les revenus par catégorie
     */
    public function getByCategory($vendorId = null, $period = 'month') {
        try {
            $dateCondition = '';
            switch ($period) {
                case 'day':
                    $dateCondition = "DATE(r.date_vente) = CURDATE()";
                    break;
                case 'week':
                    $dateCondition = "r.date_vente >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
                    break;
                case 'month':
                    $dateCondition = "MONTH(r.date_vente) = MONTH(NOW()) AND YEAR(r.date_vente) = YEAR(NOW())";
                    break;
                case 'year':
                    $dateCondition = "YEAR(r.date_vente) = YEAR(NOW())";
                    break;
                default:
                    $dateCondition = "MONTH(r.date_vente) = MONTH(NOW()) AND YEAR(r.date_vente) = YEAR(NOW())";
            }
            
            $sql = "
                SELECT 
                    p.categorie,
                    SUM(r.montant) as revenue,
                    SUM(r.montant_net) as net_revenue,
                    COUNT(r.id) as sales_count
                FROM revenus r
                JOIN orders o ON r.order_id = o.id
                JOIN products p ON o.produit_id = p.id
                WHERE {$dateCondition}
            ";
            $params = [];
            
            if ($vendorId) {
                $sql .= " AND r.vendeur_id = ?";
                $params[] = $vendorId;
            }
            
            $sql .= " GROUP BY p.categorie ORDER BY revenue DESC";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des revenus par catégorie: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Supprimer un revenu
     */
    public function delete($id) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM revenus WHERE id = ?");
            return $stmt->execute([$id]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la suppression du revenu: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Vérifier si un revenu appartient à un vendeur
     */
    public function belongsToVendor($revenueId, $vendorId) {
        try {
            $stmt = $this->conn->prepare("SELECT id FROM revenus WHERE id = ? AND vendeur_id = ?");
            $stmt->execute([$revenueId, $vendorId]);
            return $stmt->fetch() !== false;
            
        } catch (Exception $e) {
            logError("Erreur lors de la vérification de propriété: " . $e->getMessage());
            return false;
        }
    }
}
?>
