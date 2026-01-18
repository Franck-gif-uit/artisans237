<?php
// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/database.php';

/**
 * Contrôleur administrateur
 * Gère toutes les fonctionnalités d'administration
 */
class AdminController {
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
                $this->getAdminStats();
                break;
            case 'getUsers':
                $this->getUsers();
                break;
            case 'getVendors':
                $this->getVendors();
                break;
            case 'getProducts':
                $this->getProducts();
                break;
            case 'getOrders':
                $this->getOrders();
                break;
            case 'toggleUserStatus':
                $this->toggleUserStatus();
                break;
            case 'toggleVendorStatus':
                $this->toggleVendorStatus();
                break;
            case 'toggleProductStatus':
                $this->toggleProductStatus();
                break;
            case 'deleteUser':
                $this->deleteUser();
                break;
            case 'deleteVendor':
                $this->deleteVendor();
                break;
            case 'deleteProduct':
                $this->deleteProduct();
                break;
            case 'updateOrderStatus':
                $this->updateOrderStatus();
                break;
            case 'getRevenue':
                $this->getRevenue();
                break;
            default:
                sendJSONResponse(['success' => false, 'message' => 'Action non trouvée'], 404);
        }
    }
    
    /**
     * Récupérer les statistiques administrateur
     */
    private function getAdminStats() {
        try {
            // Vérifier l'authentification admin
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            // Vérifier la connexion à la base de données
            if (!$this->conn) {
                throw new Exception("Pas de connexion à la base de données");
            }
            
            // Statistiques générales
            $stats = [];
            
            // Référence à la connexion pour les closures
            $conn = $this->conn;
            
            // Fonction helper pour exécuter une requête COUNT
            $executeCountQuery = function($sql, $default = 0) use (&$conn) {
                try {
                    $stmt = $conn->prepare($sql);
                    if ($stmt === false) {
                        logError("Erreur de préparation SQL: " . implode(" - ", $conn->errorInfo()));
                        return $default;
                    }
                    $stmt->execute();
                    $result = $stmt->fetch();
                    if ($result === false || !isset($result['total'])) {
                        return $default;
                    }
                    return (int)$result['total'];
                } catch (PDOException $e) {
                    logError("Erreur SQL dans executeCountQuery: " . $e->getMessage() . " - SQL: " . $sql);
                    return $default;
                }
            };
            
            // Fonction helper pour exécuter une requête SUM
            $executeSumQuery = function($sql, $default = 0) use (&$conn) {
                try {
                    $stmt = $conn->prepare($sql);
                    if ($stmt === false) {
                        logError("Erreur de préparation SQL: " . implode(" - ", $conn->errorInfo()));
                        return $default;
                    }
                    $stmt->execute();
                    $result = $stmt->fetch();
                    if ($result === false || !isset($result['total'])) {
                        return $default;
                    }
                    return (float)$result['total'];
                } catch (PDOException $e) {
                    logError("Erreur SQL dans executeSumQuery: " . $e->getMessage() . " - SQL: " . $sql);
                    return $default;
                }
            };
            
            // Nombre total d'utilisateurs
            $stats['total_users'] = $executeCountQuery("SELECT COUNT(*) as total FROM users WHERE role != 'admin'");
            
            // Nombre d'artisans
            $stats['total_vendors'] = $executeCountQuery("SELECT COUNT(*) as total FROM users WHERE role = 'vendeur'");
            
            // Artisans en attente
            $stats['pending_vendors'] = $executeCountQuery("SELECT COUNT(*) as total FROM users WHERE role = 'vendeur' AND statut = 'en_attente'");
            
            // Nombre de clients
            $stats['total_clients'] = $executeCountQuery("SELECT COUNT(*) as total FROM users WHERE role = 'client'");
            
            // Nombre total de produits
            $stats['total_products'] = $executeCountQuery("SELECT COUNT(*) as total FROM products");
            
            // Produits actifs
            $stats['active_products'] = $executeCountQuery("SELECT COUNT(*) as total FROM products WHERE statut = 'actif'");
            
            // Nombre total de commandes
            $stats['total_orders'] = $executeCountQuery("SELECT COUNT(*) as total FROM orders");
            
            // Commandes en attente
            $stats['pending_orders'] = $executeCountQuery("SELECT COUNT(*) as total FROM orders WHERE statut = 'en_attente'");
            
            // Revenus totaux (depuis la table revenus ou calculés depuis orders)
            $previousMonthRevenue = 0;
            try {
                // Vérifier si la table revenus existe et a des données
                $checkRevenusStmt = $conn->query("SELECT COUNT(*) as cnt FROM revenus");
                $hasRevenus = false;
                if ($checkRevenusStmt !== false) {
                    $checkResult = $checkRevenusStmt->fetch();
                    if ($checkResult && isset($checkResult['cnt']) && $checkResult['cnt'] > 0) {
                        $hasRevenus = true;
                    }
                }
                
                if ($hasRevenus) {
                    // Utiliser la table revenus si elle existe et contient des données
                    $stats['total_revenue'] = $executeSumQuery("SELECT COALESCE(SUM(montant), 0) as total FROM revenus");
                    
                    // Revenus du mois
                    $stats['monthly_revenue'] = $executeSumQuery("
                        SELECT COALESCE(SUM(montant), 0) as total 
                        FROM revenus 
                        WHERE MONTH(date_vente) = MONTH(NOW()) AND YEAR(date_vente) = YEAR(NOW())
                    ");
                    
                    // Revenus du mois précédent
                    $previousMonthRevenue = $executeSumQuery("
                        SELECT COALESCE(SUM(montant), 0) as total 
                        FROM revenus 
                        WHERE MONTH(date_vente) = MONTH(DATE_SUB(NOW(), INTERVAL 1 MONTH)) 
                        AND YEAR(date_vente) = YEAR(DATE_SUB(NOW(), INTERVAL 1 MONTH))
                    ");
                } else {
                    // Calculer depuis la table orders si revenus n'a pas de données
                    $stats['total_revenue'] = $executeSumQuery("SELECT COALESCE(SUM(total), 0) as total FROM orders WHERE statut != 'annule'");
                    
                    // Revenus du mois
                    $stats['monthly_revenue'] = $executeSumQuery("
                        SELECT COALESCE(SUM(total), 0) as total 
                        FROM orders 
                        WHERE MONTH(date_commande) = MONTH(NOW()) 
                        AND YEAR(date_commande) = YEAR(NOW())
                        AND statut != 'annule'
                    ");
                    
                    // Revenus du mois précédent
                    $previousMonthRevenue = $executeSumQuery("
                        SELECT COALESCE(SUM(total), 0) as total 
                        FROM orders 
                        WHERE MONTH(date_commande) = MONTH(DATE_SUB(NOW(), INTERVAL 1 MONTH)) 
                        AND YEAR(date_commande) = YEAR(DATE_SUB(NOW(), INTERVAL 1 MONTH))
                        AND statut != 'annule'
                    ");
                }
            } catch (PDOException $e) {
                // Si la table revenus n'existe pas, utiliser orders
                logError("Table revenus non accessible, utilisation de orders: " . $e->getMessage());
                $stats['total_revenue'] = $executeSumQuery("SELECT COALESCE(SUM(total), 0) as total FROM orders WHERE statut != 'annule'");
                $stats['monthly_revenue'] = $executeSumQuery("
                    SELECT COALESCE(SUM(total), 0) as total 
                    FROM orders 
                    WHERE MONTH(date_commande) = MONTH(NOW()) 
                    AND YEAR(date_commande) = YEAR(NOW())
                    AND statut != 'annule'
                ");
                $previousMonthRevenue = $executeSumQuery("
                    SELECT COALESCE(SUM(total), 0) as total 
                    FROM orders 
                    WHERE MONTH(date_commande) = MONTH(DATE_SUB(NOW(), INTERVAL 1 MONTH)) 
                    AND YEAR(date_commande) = YEAR(DATE_SUB(NOW(), INTERVAL 1 MONTH))
                    AND statut != 'annule'
                ");
            }
            
            // Calculer le taux de croissance
            if (isset($previousMonthRevenue) && $previousMonthRevenue > 0) {
                $stats['growth_rate'] = round((($stats['monthly_revenue'] - $previousMonthRevenue) / $previousMonthRevenue) * 100, 2);
            } else {
                $stats['growth_rate'] = 0;
            }
            
            // Commandes du mois
            $stats['monthly_orders'] = $executeCountQuery("
                SELECT COUNT(*) as total 
                FROM orders 
                WHERE MONTH(date_commande) = MONTH(NOW()) AND YEAR(date_commande) = YEAR(NOW())
            ");
            
            // Nouveaux utilisateurs du mois
            $stats['monthly_new_users'] = $executeCountQuery("
                SELECT COUNT(*) as total 
                FROM users 
                WHERE MONTH(date_inscription) = MONTH(NOW()) AND YEAR(date_inscription) = YEAR(NOW())
                AND role != 'admin'
            ");
            
            sendJSONResponse([
                'success' => true,
                'stats' => $stats
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des statistiques admin: " . $e->getMessage());
            sendJSONResponse([
                'success' => false, 
                'message' => 'Erreur lors de la récupération des statistiques: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Récupérer tous les utilisateurs
     */
    private function getUsers() {
        try {
            // Vérifier l'authentification admin
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 20);
            $offset = ($page - 1) * $limit;
            
            $sql = "
                SELECT 
                    id, nom, email, telephone, role, statut, categorie, date_inscription, derniere_connexion
                FROM users 
                WHERE role != 'admin'
                ORDER BY date_inscription DESC
                LIMIT ? OFFSET ?
            ";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$limit, $offset]);
            $users = $stmt->fetchAll();
            
            // Compter le total
            $countStmt = $this->conn->prepare("SELECT COUNT(*) as total FROM users WHERE role != 'admin'");
            $countStmt->execute();
            $total = $countStmt->fetch()['total'];
            
            sendJSONResponse([
                'success' => true,
                'users' => $users,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => ceil($total / $limit),
                    'total_items' => $total,
                    'items_per_page' => $limit
                ]
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des utilisateurs: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la récupération des utilisateurs'], 500);
        }
    }
    
    /**
     * Récupérer tous les artisans
     */
    private function getVendors() {
        try {
            // Vérifier l'authentification admin
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 20);
            $offset = ($page - 1) * $limit;
            
            $sql = "
                SELECT 
                    u.id, u.nom, u.email, u.telephone, u.statut, u.categorie, u.date_inscription,
                    COUNT(p.id) as total_products,
                    COUNT(o.id) as total_orders,
                    SUM(o.total) as total_revenue
                FROM users u
                LEFT JOIN products p ON u.id = p.vendeur_id
                LEFT JOIN orders o ON p.id = o.produit_id AND o.statut != 'annule'
                WHERE u.role = 'vendeur'
                GROUP BY u.id
                ORDER BY u.date_inscription DESC
                LIMIT ? OFFSET ?
            ";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$limit, $offset]);
            $vendors = $stmt->fetchAll();
            
            sendJSONResponse([
                'success' => true,
                'vendors' => $vendors
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des artisans: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la récupération des artisans'], 500);
        }
    }
    
    /**
     * Récupérer tous les produits
     */
    private function getProducts() {
        try {
            // Vérifier l'authentification admin
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 20);
            $offset = ($page - 1) * $limit;
            
            $sql = "
                SELECT 
                    p.id, p.nom, p.description, p.prix, p.reduction, p.image, p.categorie, p.statut, p.date_ajout,
                    u.nom as artisan_nom, u.id as artisan_id,
                    COUNT(o.id) as total_orders,
                    SUM(o.quantite) as total_sold,
                    SUM(o.total) as total_revenue
                FROM products p
                LEFT JOIN users u ON p.vendeur_id = u.id
                LEFT JOIN orders o ON p.id = o.produit_id AND o.statut != 'annule'
                GROUP BY p.id
                ORDER BY p.date_ajout DESC
                LIMIT ? OFFSET ?
            ";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$limit, $offset]);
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
     * Récupérer toutes les commandes
     */
    private function getOrders() {
        try {
            // Vérifier l'authentification admin
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 20);
            $offset = ($page - 1) * $limit;
            
            $sql = "
                SELECT 
                    o.id, o.quantite, o.total, o.statut, o.date_commande,
                    p.nom as produit_nom,
                    u.nom as client_nom, u.email as client_email,
                    v.nom as artisan_nom
                FROM orders o
                JOIN products p ON o.produit_id = p.id
                JOIN users u ON o.client_id = u.id
                JOIN users v ON p.vendeur_id = v.id
                ORDER BY o.date_commande DESC
                LIMIT ? OFFSET ?
            ";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$limit, $offset]);
            $orders = $stmt->fetchAll();
            
            sendJSONResponse([
                'success' => true,
                'orders' => $orders
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des commandes: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la récupération des commandes'], 500);
        }
    }
    
    /**
     * Basculer le statut d'un utilisateur
     */
    private function toggleUserStatus() {
        try {
            // Vérifier l'authentification admin
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['user_id']) || !isset($input['status'])) {
                sendJSONResponse(['success' => false, 'message' => 'Données invalides'], 400);
            }
            
            $user_id = (int)$input['user_id'];
            $new_status = sanitizeInput($input['status']);
            
            // Vérifier que l'utilisateur existe et n'est pas admin
            $stmt = $this->conn->prepare("SELECT id, role FROM users WHERE id = ? AND role != 'admin'");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            if (!$user) {
                sendJSONResponse(['success' => false, 'message' => 'Utilisateur non trouvé'], 404);
            }
            
            // Mettre à jour le statut
            $stmt = $this->conn->prepare("UPDATE users SET statut = ? WHERE id = ?");
            
            if ($stmt->execute([$new_status, $user_id])) {
                sendJSONResponse([
                    'success' => true,
                    'message' => 'Statut utilisateur mis à jour'
                ]);
            } else {
                sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la mise à jour'], 500);
            }
            
        } catch (Exception $e) {
            logError("Erreur lors de la mise à jour du statut utilisateur: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la mise à jour'], 500);
        }
    }
    
    /**
     * Basculer le statut d'un artisan
     */
    private function toggleVendorStatus() {
        try {
            // Vérifier l'authentification admin
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['vendor_id']) || !isset($input['status'])) {
                sendJSONResponse(['success' => false, 'message' => 'Données invalides'], 400);
            }
            
            $vendor_id = (int)$input['vendor_id'];
            $new_status = sanitizeInput($input['status']);
            
            // Vérifier que l'artisan existe
            $stmt = $this->conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'vendeur'");
            $stmt->execute([$vendor_id]);
            $vendor = $stmt->fetch();
            
            if (!$vendor) {
                sendJSONResponse(['success' => false, 'message' => 'Artisan non trouvé'], 404);
            }
            
            // Mettre à jour le statut
            $stmt = $this->conn->prepare("UPDATE users SET statut = ? WHERE id = ?");
            
            if ($stmt->execute([$new_status, $vendor_id])) {
                sendJSONResponse([
                    'success' => true,
                    'message' => 'Statut artisan mis à jour'
                ]);
            } else {
                sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la mise à jour'], 500);
            }
            
        } catch (Exception $e) {
            logError("Erreur lors de la mise à jour du statut artisan: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la mise à jour'], 500);
        }
    }
    
    /**
     * Basculer le statut d'un produit
     */
    private function toggleProductStatus() {
        try {
            // Vérifier l'authentification admin
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['product_id']) || !isset($input['status'])) {
                sendJSONResponse(['success' => false, 'message' => 'Données invalides'], 400);
            }
            
            $product_id = (int)$input['product_id'];
            $new_status = sanitizeInput($input['status']);
            
            // Vérifier que le produit existe
            $stmt = $this->conn->prepare("SELECT id FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();
            
            if (!$product) {
                sendJSONResponse(['success' => false, 'message' => 'Produit non trouvé'], 404);
            }
            
            // Mettre à jour le statut
            $stmt = $this->conn->prepare("UPDATE products SET statut = ? WHERE id = ?");
            
            if ($stmt->execute([$new_status, $product_id])) {
                sendJSONResponse([
                    'success' => true,
                    'message' => 'Statut produit mis à jour'
                ]);
            } else {
                sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la mise à jour'], 500);
            }
            
        } catch (Exception $e) {
            logError("Erreur lors de la mise à jour du statut produit: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la mise à jour'], 500);
        }
    }
    
    /**
     * Supprimer un utilisateur
     */
    private function deleteUser() {
        try {
            // Vérifier l'authentification admin
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $user_id = (int)($_GET['id'] ?? 0);
            
            if (!$user_id) {
                sendJSONResponse(['success' => false, 'message' => 'ID utilisateur requis'], 400);
            }
            
            // Vérifier que l'utilisateur existe et n'est pas admin
            $stmt = $this->conn->prepare("SELECT id, role FROM users WHERE id = ? AND role != 'admin'");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            if (!$user) {
                sendJSONResponse(['success' => false, 'message' => 'Utilisateur non trouvé'], 404);
            }
            
            // Supprimer l'utilisateur (cascade)
            $stmt = $this->conn->prepare("DELETE FROM users WHERE id = ?");
            
            if ($stmt->execute([$user_id])) {
                sendJSONResponse([
                    'success' => true,
                    'message' => 'Utilisateur supprimé'
                ]);
            } else {
                sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la suppression'], 500);
            }
            
        } catch (Exception $e) {
            logError("Erreur lors de la suppression de l'utilisateur: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la suppression'], 500);
        }
    }
    
    /**
     * Supprimer un artisan
     */
    private function deleteVendor() {
        try {
            // Vérifier l'authentification admin
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $vendor_id = (int)($_GET['id'] ?? 0);
            
            if (!$vendor_id) {
                sendJSONResponse(['success' => false, 'message' => 'ID artisan requis'], 400);
            }
            
            // Vérifier que l'artisan existe
            $stmt = $this->conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'vendeur'");
            $stmt->execute([$vendor_id]);
            $vendor = $stmt->fetch();
            
            if (!$vendor) {
                sendJSONResponse(['success' => false, 'message' => 'Artisan non trouvé'], 404);
            }
            
            // Supprimer l'artisan (cascade)
            $stmt = $this->conn->prepare("DELETE FROM users WHERE id = ?");
            
            if ($stmt->execute([$vendor_id])) {
                sendJSONResponse([
                    'success' => true,
                    'message' => 'Artisan supprimé'
                ]);
            } else {
                sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la suppression'], 500);
            }
            
        } catch (Exception $e) {
            logError("Erreur lors de la suppression de l'artisan: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la suppression'], 500);
        }
    }
    
    /**
     * Supprimer un produit
     */
    private function deleteProduct() {
        try {
            // Vérifier l'authentification admin
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $product_id = (int)($_GET['id'] ?? 0);
            
            if (!$product_id) {
                sendJSONResponse(['success' => false, 'message' => 'ID produit requis'], 400);
            }
            
            // Vérifier que le produit existe
            $stmt = $this->conn->prepare("SELECT id FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();
            
            if (!$product) {
                sendJSONResponse(['success' => false, 'message' => 'Produit non trouvé'], 404);
            }
            
            // Supprimer le produit (cascade)
            $stmt = $this->conn->prepare("DELETE FROM products WHERE id = ?");
            
            if ($stmt->execute([$product_id])) {
                sendJSONResponse([
                    'success' => true,
                    'message' => 'Produit supprimé'
                ]);
            } else {
                sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la suppression'], 500);
            }
            
        } catch (Exception $e) {
            logError("Erreur lors de la suppression du produit: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la suppression'], 500);
        }
    }
    
    /**
     * Mettre à jour le statut d'une commande
     */
    private function updateOrderStatus() {
        try {
            // Vérifier l'authentification admin
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['order_id']) || !isset($input['status'])) {
                sendJSONResponse(['success' => false, 'message' => 'Données invalides'], 400);
            }
            
            $order_id = (int)$input['order_id'];
            $new_status = sanitizeInput($input['status']);
            
            // Vérifier que la commande existe
            $stmt = $this->conn->prepare("SELECT id FROM orders WHERE id = ?");
            $stmt->execute([$order_id]);
            $order = $stmt->fetch();
            
            if (!$order) {
                sendJSONResponse(['success' => false, 'message' => 'Commande non trouvée'], 404);
            }
            
            // Mettre à jour le statut
            $stmt = $this->conn->prepare("UPDATE orders SET statut = ? WHERE id = ?");
            
            if ($stmt->execute([$new_status, $order_id])) {
                sendJSONResponse([
                    'success' => true,
                    'message' => 'Statut commande mis à jour'
                ]);
            } else {
                sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la mise à jour'], 500);
            }
            
        } catch (Exception $e) {
            logError("Erreur lors de la mise à jour du statut commande: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la mise à jour'], 500);
        }
    }
    
    /**
     * Récupérer les revenus
     */
    private function getRevenue() {
        try {
            // Vérifier l'authentification admin
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $period = $_GET['period'] ?? 'month';
            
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
            
            // Revenus totaux pour la période
            $stmt = $this->conn->prepare("
                SELECT 
                    SUM(montant) as total_revenue,
                    COUNT(*) as total_sales
                FROM revenus 
                WHERE {$dateCondition}
            ");
            $stmt->execute();
            $revenue = $stmt->fetch();
            
            // Revenus par mois (derniers 12 mois)
            $stmt = $this->conn->prepare("
                SELECT 
                    DATE_FORMAT(date_vente, '%Y-%m') as month,
                    SUM(montant) as revenue
                FROM revenus 
                WHERE date_vente >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                GROUP BY DATE_FORMAT(date_vente, '%Y-%m')
                ORDER BY month
            ");
            $stmt->execute();
            $monthlyRevenue = $stmt->fetchAll();
            
            // Revenus par artisan
            $stmt = $this->conn->prepare("
                SELECT 
                    u.nom as artisan_nom,
                    SUM(r.montant) as revenue,
                    COUNT(r.id) as sales_count
                FROM revenus r
                JOIN users u ON r.vendeur_id = u.id
                WHERE {$dateCondition}
                GROUP BY r.vendeur_id, u.nom
                ORDER BY revenue DESC
                LIMIT 10
            ");
            $stmt->execute();
            $topVendors = $stmt->fetchAll();
            
            sendJSONResponse([
                'success' => true,
                'revenue' => [
                    'total_revenue' => (float)$revenue['total_revenue'],
                    'total_sales' => (int)$revenue['total_sales'],
                    'monthly_breakdown' => $monthlyRevenue,
                    'top_vendors' => $topVendors
                ]
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des revenus: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la récupération des revenus'], 500);
        }
    }
}

// Instancier et exécuter le contrôleur
$adminController = new AdminController();
$adminController->handleRequest();
?>
