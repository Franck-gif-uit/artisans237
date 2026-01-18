<?php
// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/database.php';

/**
 * Contrôleur du panier
 * Gère les opérations du panier d'achat
 */
class CartController {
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
            case 'add':
                $this->addToCart();
                break;
            case 'remove':
                $this->removeFromCart();
                break;
            case 'update':
                $this->updateCart();
                break;
            case 'get':
                $this->getCart();
                break;
            case 'clear':
                $this->clearCart();
                break;
            case 'checkout':
                $this->checkout();
                break;
            default:
                sendJSONResponse(['success' => false, 'message' => 'Action non trouvée'], 404);
        }
    }
    
    /**
     * Ajouter un produit au panier
     */
    private function addToCart() {
        try {
            if (!isset($_SESSION['user_id'])) {
                sendJSONResponse(['success' => false, 'message' => 'Non authentifié'], 401);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['product_id']) || !isset($input['quantity'])) {
                sendJSONResponse(['success' => false, 'message' => 'Données manquantes'], 400);
            }
            
            $product_id = (int)$input['product_id'];
            $quantity = (int)$input['quantity'];
            
            if ($quantity <= 0) {
                sendJSONResponse(['success' => false, 'message' => 'Quantité invalide'], 400);
            }
            
            // Vérifier que le produit existe et est actif
            $stmt = $this->conn->prepare("
                SELECT id, nom, prix, reduction, image, statut 
                FROM products 
                WHERE id = ? AND statut = 'actif'
            ");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();
            
            if (!$product) {
                sendJSONResponse(['success' => false, 'message' => 'Produit non trouvé ou inactif'], 404);
            }
            
            // Initialiser le panier s'il n'existe pas
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }
            
            // Vérifier si le produit est déjà dans le panier
            if (isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id]['quantity'] += $quantity;
            } else {
                $_SESSION['cart'][$product_id] = [
                    'product_id' => $product_id,
                    'quantity' => $quantity,
                    'product_name' => $product['nom'],
                    'price' => $product['prix'],
                    'reduction' => $product['reduction'],
                    'image' => $product['image']
                ];
            }
            
            sendJSONResponse([
                'success' => true,
                'message' => 'Produit ajouté au panier',
                'cart_count' => $this->getCartItemCount()
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de l'ajout au panier: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur interne du serveur'], 500);
        }
    }
    
    /**
     * Retirer un produit du panier
     */
    private function removeFromCart() {
        try {
            if (!isset($_SESSION['user_id'])) {
                sendJSONResponse(['success' => false, 'message' => 'Non authentifié'], 401);
            }
            
            $product_id = (int)($_GET['product_id'] ?? 0);
            
            if ($product_id <= 0) {
                sendJSONResponse(['success' => false, 'message' => 'ID produit invalide'], 400);
            }
            
            if (isset($_SESSION['cart'][$product_id])) {
                unset($_SESSION['cart'][$product_id]);
            }
            
            sendJSONResponse([
                'success' => true,
                'message' => 'Produit retiré du panier',
                'cart_count' => $this->getCartItemCount()
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la suppression du panier: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur interne du serveur'], 500);
        }
    }
    
    /**
     * Mettre à jour la quantité d'un produit
     */
    private function updateCart() {
        try {
            if (!isset($_SESSION['user_id'])) {
                sendJSONResponse(['success' => false, 'message' => 'Non authentifié'], 401);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['product_id']) || !isset($input['quantity'])) {
                sendJSONResponse(['success' => false, 'message' => 'Données manquantes'], 400);
            }
            
            $product_id = (int)$input['product_id'];
            $quantity = (int)$input['quantity'];
            
            if ($quantity <= 0) {
                // Retirer le produit si quantité = 0
                if (isset($_SESSION['cart'][$product_id])) {
                    unset($_SESSION['cart'][$product_id]);
                }
            } else {
                // Mettre à jour la quantité
                if (isset($_SESSION['cart'][$product_id])) {
                    $_SESSION['cart'][$product_id]['quantity'] = $quantity;
                }
            }
            
            sendJSONResponse([
                'success' => true,
                'message' => 'Panier mis à jour',
                'cart_count' => $this->getCartItemCount()
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la mise à jour du panier: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur interne du serveur'], 500);
        }
    }
    
    /**
     * Récupérer le contenu du panier
     */
    private function getCart() {
        try {
            if (!isset($_SESSION['user_id'])) {
                sendJSONResponse(['success' => false, 'message' => 'Non authentifié'], 401);
            }
            
            $cart = $_SESSION['cart'] ?? [];
            $cart_items = [];
            $total = 0;
            
            foreach ($cart as $item) {
                $price_after_discount = $item['price'] * (1 - $item['reduction'] / 100);
                $item_total = $price_after_discount * $item['quantity'];
                $total += $item_total;
                
                $cart_items[] = [
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'price' => $item['price'],
                    'reduction' => $item['reduction'],
                    'price_after_discount' => $price_after_discount,
                    'quantity' => $item['quantity'],
                    'total' => $item_total,
                    'image' => $item['image']
                ];
            }
            
            sendJSONResponse([
                'success' => true,
                'cart' => $cart_items,
                'total' => $total,
                'item_count' => count($cart_items),
                'total_quantity' => array_sum(array_column($cart_items, 'quantity'))
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération du panier: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur interne du serveur'], 500);
        }
    }
    
    /**
     * Vider le panier
     */
    private function clearCart() {
        try {
            if (!isset($_SESSION['user_id'])) {
                sendJSONResponse(['success' => false, 'message' => 'Non authentifié'], 401);
            }
            
            $_SESSION['cart'] = [];
            
            sendJSONResponse([
                'success' => true,
                'message' => 'Panier vidé'
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors du vidage du panier: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur interne du serveur'], 500);
        }
    }
    
    /**
     * Passer commande
     */
    private function checkout() {
        try {
            if (!isset($_SESSION['user_id'])) {
                sendJSONResponse(['success' => false, 'message' => 'Non authentifié'], 401);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['address']) || !isset($input['phone'])) {
                sendJSONResponse(['success' => false, 'message' => 'Adresse et téléphone requis'], 400);
            }
            
            $cart = $_SESSION['cart'] ?? [];
            
            if (empty($cart)) {
                sendJSONResponse(['success' => false, 'message' => 'Panier vide'], 400);
            }
            
            $this->conn->beginTransaction();
            
            try {
                $total_amount = 0;
                $order_ids = [];
                
                foreach ($cart as $item) {
                    $price_after_discount = $item['price'] * (1 - $item['reduction'] / 100);
                    $item_total = $price_after_discount * $item['quantity'];
                    $total_amount += $item_total;
                    
                    // Créer une commande pour chaque produit
                    $stmt = $this->conn->prepare("
                        INSERT INTO orders (client_id, produit_id, quantite, total, adresse_livraison, telephone_livraison, statut, date_commande)
                        VALUES (?, ?, ?, ?, ?, ?, 'en_attente', NOW())
                    ");
                    
                    $stmt->execute([
                        $_SESSION['user_id'],
                        $item['product_id'],
                        $item['quantity'],
                        $item_total,
                        $input['address'],
                        $input['phone']
                    ]);
                    
                    $order_ids[] = $this->conn->lastInsertId();
                    
                    // Créer un revenu pour l'artisan
                    $stmt = $this->conn->prepare("
                        SELECT vendeur_id FROM products WHERE id = ?
                    ");
                    $stmt->execute([$item['product_id']]);
                    $vendor = $stmt->fetch();
                    
                    if ($vendor) {
                        $commission = $item_total * 0.05; // 5% de commission
                        $net_amount = $item_total - $commission;
                        
                        $stmt = $this->conn->prepare("
                            INSERT INTO revenus (vendeur_id, montant, order_id, commission, montant_net, date_vente)
                            VALUES (?, ?, ?, ?, ?, NOW())
                        ");
                        
                        $stmt->execute([
                            $vendor['vendeur_id'],
                            $item_total,
                            $this->conn->lastInsertId(),
                            5.00,
                            $net_amount
                        ]);
                    }
                }
                
                $this->conn->commit();
                
                // Vider le panier après commande réussie
                $_SESSION['cart'] = [];
                
                sendJSONResponse([
                    'success' => true,
                    'message' => 'Commande passée avec succès',
                    'order_ids' => $order_ids,
                    'total_amount' => $total_amount
                ]);
                
            } catch (Exception $e) {
                $this->conn->rollBack();
                throw $e;
            }
            
        } catch (Exception $e) {
            logError("Erreur lors de la commande: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la commande'], 500);
        }
    }
    
    /**
     * Obtenir le nombre d'articles dans le panier
     */
    private function getCartItemCount() {
        if (!isset($_SESSION['cart'])) {
            return 0;
        }
        
        return array_sum(array_column($_SESSION['cart'], 'quantity'));
    }
}

// Instancier et exécuter le contrôleur
$cartController = new CartController();
$cartController->handleRequest();
?>

