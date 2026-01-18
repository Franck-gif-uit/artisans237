<?php
// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/database.php';

/**
 * Contrôleur des vendeurs/artisans
 * Gère les fonctionnalités spécifiques aux artisans
 */
class VendorController {
    private $conn;
    
    public function __construct() {
        $this->conn = getDBConnection();
    }
    
    /**
     * Point d'entrée principal du contrôleur
     */
    public function handleRequest() {
        $action = $_GET['action'] ?? '';
        
        switch ($action) {
            case 'getStats':
                $this->getVendorStats();
                break;
            case 'getOrders':
                $this->getVendorOrders();
                break;
            case 'updateOrderStatus':
                $this->updateOrderStatus();
                break;
            case 'getRevenue':
                $this->getVendorRevenue();
                break;
            case 'getProducts':
                $this->getVendorProducts();
                break;
            case 'updateProfile':
                $this->updateVendorProfile();
                break;
            default:
                sendJSONResponse(['success' => false, 'message' => 'Action non trouvée'], 404);
        }
    }
    
    /**
     * Récupérer les statistiques du vendeur
     */
    private function getVendorStats() {
        try {
            // Vérifier l'authentification
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'vendeur') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $vendor_id = $_SESSION['user_id'];
            
            // Statistiques des produits
            $stmt = $this->conn->prepare("
                SELECT 
                    COUNT(*) as total_products,
                    COUNT(CASE WHEN statut = 'actif' THEN 1 END) as active_products
                FROM products 
                WHERE vendeur_id = ?
            ");
            $stmt->execute([$vendor_id]);
            $productStats = $stmt->fetch();
            
            // Statistiques des commandes
            $stmt = $this->conn->prepare("
                SELECT 
                    COUNT(*) as total_orders,
                    SUM(total) as total_revenue,
                    AVG(total) as average_order_value
                FROM orders o
                JOIN products p ON o.produit_id = p.id
                WHERE p.vendeur_id = ? AND o.statut != 'annule'
            ");
            $stmt->execute([$vendor_id]);
            $orderStats = $stmt->fetch();
            
            // Commandes récentes
            $stmt = $this->conn->prepare("
                SELECT COUNT(*) as recent_orders
                FROM orders o
                JOIN products p ON o.produit_id = p.id
                WHERE p.vendeur_id = ? AND o.date_commande >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            ");
            $stmt->execute([$vendor_id]);
            $recentStats = $stmt->fetch();
            
            // Note moyenne (simulation)
            $average_rating = 4.8;
            
            sendJSONResponse([
                'success' => true,
                'stats' => [
                    'total_products' => (int)$productStats['total_products'],
                    'active_products' => (int)$productStats['active_products'],
                    'total_orders' => (int)$orderStats['total_orders'],
                    'total_revenue' => (float)$orderStats['total_revenue'],
                    'average_order_value' => (float)$orderStats['average_order_value'],
                    'recent_orders' => (int)$recentStats['recent_orders'],
                    'average_rating' => $average_rating
                ]
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des statistiques: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la récupération des statistiques'], 500);
        }
    }
    
    /**
     * Récupérer les commandes du vendeur
     */
    private function getVendorOrders() {
        try {
            // Vérifier l'authentification
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'vendeur') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $vendor_id = $_SESSION['user_id'];
            $status = $_GET['status'] ?? '';
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 20);
            $offset = ($page - 1) * $limit;
            
            $sql = "
                SELECT 
                    o.id, o.quantite, o.total, o.statut, o.date_commande,
                    p.nom as produit_nom, p.image as produit_image,
                    u.nom as client_nom, u.email as client_email, u.telephone as client_telephone
                FROM orders o
                JOIN products p ON o.produit_id = p.id
                JOIN users u ON o.client_id = u.id
                WHERE p.vendeur_id = ?
            ";
            
            $params = [$vendor_id];
            
            if (!empty($status)) {
                $sql .= " AND o.statut = ?";
                $params[] = $status;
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
                WHERE p.vendeur_id = ?
            ";
            $countParams = [$vendor_id];
            
            if (!empty($status)) {
                $countSql .= " AND o.statut = ?";
                $countParams[] = $status;
            }
            
            $countStmt = $this->conn->prepare($countSql);
            $countStmt->execute($countParams);
            $total = $countStmt->fetch()['total'];
            
            sendJSONResponse([
                'success' => true,
                'orders' => $orders,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => ceil($total / $limit),
                    'total_items' => $total,
                    'items_per_page' => $limit
                ]
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des commandes: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la récupération des commandes'], 500);
        }
    }
    
    /**
     * Mettre à jour le statut d'une commande
     */
    private function updateOrderStatus() {
        try {
            // Vérifier l'authentification
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'vendeur') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $vendor_id = $_SESSION['user_id'];
            $order_id = (int)($_GET['id'] ?? 0);
            $new_status = $_GET['status'] ?? '';
            
            if (!$order_id || empty($new_status)) {
                sendJSONResponse(['success' => false, 'message' => 'ID commande et statut requis'], 400);
            }
            
            // Vérifier que la commande appartient au vendeur
            $stmt = $this->conn->prepare("
                SELECT o.id 
                FROM orders o
                JOIN products p ON o.produit_id = p.id
                WHERE o.id = ? AND p.vendeur_id = ?
            ");
            $stmt->execute([$order_id, $vendor_id]);
            $order = $stmt->fetch();
            
            if (!$order) {
                sendJSONResponse(['success' => false, 'message' => 'Commande non trouvée ou accès non autorisé'], 404);
            }
            
            // Mettre à jour le statut
            $stmt = $this->conn->prepare("UPDATE orders SET statut = ? WHERE id = ?");
            
            if ($stmt->execute([$new_status, $order_id])) {
                // Enregistrer dans la table des revenus si la commande est livrée
                if ($new_status === 'livre') {
                    $this->recordRevenue($order_id);
                }
                
                sendJSONResponse([
                    'success' => true,
                    'message' => 'Statut de la commande mis à jour'
                ]);
            } else {
                sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la mise à jour'], 500);
            }
            
        } catch (Exception $e) {
            logError("Erreur lors de la mise à jour du statut: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la mise à jour'], 500);
        }
    }
    
    /**
     * Enregistrer un revenu
     */
    private function recordRevenue($order_id) {
        try {
            // Récupérer les informations de la commande
            $stmt = $this->conn->prepare("
                SELECT o.total, p.vendeur_id
                FROM orders o
                JOIN products p ON o.produit_id = p.id
                WHERE o.id = ?
            ");
            $stmt->execute([$order_id]);
            $order = $stmt->fetch();
            
            if ($order) {
                // Vérifier si le revenu n'est pas déjà enregistré
                $checkStmt = $this->conn->prepare("
                    SELECT id FROM revenus 
                    WHERE vendeur_id = ? AND order_id = ?
                ");
                $checkStmt->execute([$order['vendeur_id'], $order_id]);
                
                if (!$checkStmt->fetch()) {
                    // Enregistrer le revenu
                    $revenueStmt = $this->conn->prepare("
                        INSERT INTO revenus (vendeur_id, montant, order_id, date_vente)
                        VALUES (?, ?, ?, NOW())
                    ");
                    $revenueStmt->execute([$order['vendeur_id'], $order['total'], $order_id]);
                }
            }
        } catch (Exception $e) {
            logError("Erreur lors de l'enregistrement du revenu: " . $e->getMessage());
        }
    }
    
    /**
     * Récupérer les revenus du vendeur
     */
    private function getVendorRevenue() {
        try {
            // Vérifier l'authentification
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'vendeur') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $vendor_id = $_SESSION['user_id'];
            $period = $_GET['period'] ?? 'month'; // day, week, month, year
            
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
            
            $stmt = $this->conn->prepare("
                SELECT 
                    SUM(montant) as total_revenue,
                    COUNT(*) as total_sales,
                    AVG(montant) as average_sale
                FROM revenus 
                WHERE vendeur_id = ? AND {$dateCondition}
            ");
            $stmt->execute([$vendor_id]);
            $revenue = $stmt->fetch();
            
            // Revenus par mois (derniers 12 mois)
            $stmt = $this->conn->prepare("
                SELECT 
                    DATE_FORMAT(date_vente, '%Y-%m') as month,
                    SUM(montant) as revenue
                FROM revenus 
                WHERE vendeur_id = ? AND date_vente >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                GROUP BY DATE_FORMAT(date_vente, '%Y-%m')
                ORDER BY month
            ");
            $stmt->execute([$vendor_id]);
            $monthlyRevenue = $stmt->fetchAll();
            
            sendJSONResponse([
                'success' => true,
                'revenue' => [
                    'total_revenue' => (float)$revenue['total_revenue'],
                    'total_sales' => (int)$revenue['total_sales'],
                    'average_sale' => (float)$revenue['average_sale'],
                    'monthly_breakdown' => $monthlyRevenue
                ]
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des revenus: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la récupération des revenus'], 500);
        }
    }
    
    /**
     * Récupérer les produits du vendeur
     */
    private function getVendorProducts() {
        try {
            // Vérifier l'authentification
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'vendeur') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $vendor_id = $_SESSION['user_id'];
            $status = $_GET['status'] ?? '';
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 20);
            $offset = ($page - 1) * $limit;
            
            $sql = "
                SELECT 
                    p.id, p.nom, p.description, p.prix, p.reduction, p.image, p.categorie, p.statut, p.date_ajout,
                    COUNT(o.id) as total_orders,
                    SUM(o.quantite) as total_sold,
                    SUM(o.total) as total_revenue
                FROM products p
                LEFT JOIN orders o ON p.id = o.produit_id AND o.statut != 'annule'
                WHERE p.vendeur_id = ?
            ";
            
            $params = [$vendor_id];
            
            if (!empty($status)) {
                $sql .= " AND p.statut = ?";
                $params[] = $status;
            }
            
            $sql .= " GROUP BY p.id ORDER BY p.date_ajout DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $products = $stmt->fetchAll();
            
            sendJSONResponse([
                'success' => true,
                'products' => $products
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des produits: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la récupération des produits'], 500);
        }
    }
    
    /**
     * Mettre à jour le profil du vendeur
     */
    private function updateVendorProfile() {
        try {
            // Vérifier l'authentification
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'vendeur') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $vendor_id = $_SESSION['user_id'];
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                sendJSONResponse(['success' => false, 'message' => 'Données invalides'], 400);
            }
            
            // Construire la requête de mise à jour
            $updateFields = [];
            $params = [];
            
            if (isset($input['nom'])) {
                $updateFields[] = "nom = ?";
                $params[] = sanitizeInput($input['nom']);
            }
            
            if (isset($input['telephone'])) {
                $updateFields[] = "telephone = ?";
                $params[] = sanitizeInput($input['telephone']);
            }
            
            if (isset($input['categorie'])) {
                $updateFields[] = "categorie = ?";
                $params[] = sanitizeInput($input['categorie']);
            }
            
            if (isset($input['description'])) {
                $updateFields[] = "description = ?";
                $params[] = sanitizeInput($input['description']);
            }
            
            if (empty($updateFields)) {
                sendJSONResponse(['success' => false, 'message' => 'Aucune donnée à mettre à jour'], 400);
            }
            
            $params[] = $vendor_id;
            
            $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";
            $stmt = $this->conn->prepare($sql);
            
            if ($stmt->execute($params)) {
                sendJSONResponse([
                    'success' => true,
                    'message' => 'Profil mis à jour avec succès'
                ]);
            } else {
                sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la mise à jour'], 500);
            }
            
        } catch (Exception $e) {
            logError("Erreur lors de la mise à jour du profil: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la mise à jour'], 500);
        }
    }
}

// Instancier et exécuter le contrôleur
$vendorController = new VendorController();
$vendorController->handleRequest();
?>
