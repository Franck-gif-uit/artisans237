<?php
// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

/**
 * Contrôleur des produits
 * Gère l'affichage, création, modification et suppression des produits
 */
class ProductController {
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
            case 'getAll':
                $this->getAllProducts();
                break;
            case 'getById':
                $this->getProductById();
                break;
            case 'getByCategory':
                $this->getProductsByCategory();
                break;
            case 'getByVendor':
                $this->getProductsByVendor();
                break;
            case 'create':
                $this->createProduct();
                break;
            case 'update':
                $this->updateProduct();
                break;
            case 'delete':
                $this->deleteProduct();
                break;
            case 'addToCart':
                $this->addToCart();
                break;
            case 'search':
                $this->searchProducts();
                break;
            default:
                sendJSONResponse(['success' => false, 'message' => 'Action non trouvée'], 404);
        }
    }
    
    /**
     * Récupérer tous les produits
     */
    private function getAllProducts() {
        try {
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 20);
            $offset = ($page - 1) * $limit;
            
            // Requête principale avec affichage aléatoire
            $sql = "
                SELECT 
                    p.id, p.nom, p.description, p.prix, p.reduction, p.image, p.categorie, p.statut, p.date_ajout,
                    u.nom as artisan_nom, u.id as artisan_id
                FROM products p
                LEFT JOIN users u ON p.vendeur_id = u.id
                WHERE p.statut = 'actif'
                ORDER BY RAND()
                LIMIT ? OFFSET ?
            ";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$limit, $offset]);
            $products = $stmt->fetchAll();
            
            // Compter le total
            $countStmt = $this->conn->prepare("SELECT COUNT(*) as total FROM products WHERE statut = 'actif'");
            $countStmt->execute();
            $total = $countStmt->fetch()['total'];
            
            sendJSONResponse([
                'success' => true,
                'products' => $products,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => ceil($total / $limit),
                    'total_items' => $total,
                    'items_per_page' => $limit
                ]
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des produits: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la récupération des produits'], 500);
        }
    }
    
    /**
     * Récupérer un produit par ID
     */
    private function getProductById() {
        try {
            $product_id = (int)($_GET['id'] ?? 0);
            
            if (!$product_id) {
                sendJSONResponse(['success' => false, 'message' => 'ID produit requis'], 400);
            }
            
            $stmt = $this->conn->prepare("
                SELECT 
                    p.*, u.nom as artisan_nom, u.id as artisan_id, u.telephone as artisan_telephone
                FROM products p
                LEFT JOIN users u ON p.vendeur_id = u.id
                WHERE p.id = ?
            ");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();
            
            if (!$product) {
                sendJSONResponse(['success' => false, 'message' => 'Produit non trouvé'], 404);
            }
            
            sendJSONResponse([
                'success' => true,
                'product' => $product
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération du produit: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la récupération du produit'], 500);
        }
    }
    
    /**
     * Récupérer les produits par catégorie
     */
    private function getProductsByCategory() {
        try {
            $category = $_GET['category'] ?? '';
            $exclude = (int)($_GET['exclude'] ?? 0);
            $limit = (int)($_GET['limit'] ?? 10);
            
            if (empty($category)) {
                sendJSONResponse(['success' => false, 'message' => 'Catégorie requise'], 400);
            }
            
            $sql = "
                SELECT 
                    p.id, p.nom, p.description, p.prix, p.reduction, p.image, p.categorie, p.statut, p.date_ajout,
                    u.nom as artisan_nom, u.id as artisan_id
                FROM products p
                LEFT JOIN users u ON p.vendeur_id = u.id
                WHERE p.categorie = ? AND p.statut = 'actif'
            ";
            
            $params = [$category];
            
            if ($exclude > 0) {
                $sql .= " AND p.id != ?";
                $params[] = $exclude;
            }
            
            $sql .= " ORDER BY p.date_ajout DESC LIMIT ?";
            $params[] = $limit;
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $products = $stmt->fetchAll();
            
            sendJSONResponse([
                'success' => true,
                'products' => $products
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des produits par catégorie: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la récupération des produits'], 500);
        }
    }
    
    /**
     * Récupérer les produits d'un vendeur
     */
    private function getProductsByVendor() {
        try {
            $vendor_id = (int)($_GET['vendor_id'] ?? 0);
            $limit = (int)($_GET['limit'] ?? 20);
            
            if (!$vendor_id) {
                sendJSONResponse(['success' => false, 'message' => 'ID vendeur requis'], 400);
            }
            
            $stmt = $this->conn->prepare("
                SELECT 
                    p.id, p.nom, p.description, p.prix, p.reduction, p.image, p.categorie, p.statut, p.date_ajout,
                    u.nom as artisan_nom, u.id as artisan_id
                FROM products p
                LEFT JOIN users u ON p.vendeur_id = u.id
                WHERE p.vendeur_id = ?
                ORDER BY p.date_ajout DESC
                LIMIT ?
            ");
            $stmt->execute([$vendor_id, $limit]);
            $products = $stmt->fetchAll();
            
            sendJSONResponse([
                'success' => true,
                'products' => $products
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la récupération des produits du vendeur: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la récupération des produits'], 500);
        }
    }
    
    /**
     * Créer un nouveau produit
     */
    private function createProduct() {
        try {
            // Vérifier l'authentification
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'vendeur') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            // Vérifier si c'est FormData (avec fichier) ou JSON
            if (!empty($_FILES)) {
                // Données depuis FormData
                $nom = sanitizeInput($_POST['nom'] ?? '');
                $prix = (float)($_POST['prix'] ?? 0);
                $categorie = sanitizeInput($_POST['categorie'] ?? '');
                $description = sanitizeInput($_POST['description'] ?? '');
                $reduction = (int)($_POST['reduction'] ?? 0);
                $vendeur_id = $_SESSION['user_id'];
            } else {
                // Données depuis JSON
                $input = json_decode(file_get_contents('php://input'), true);
                
                if (!$input) {
                    sendJSONResponse(['success' => false, 'message' => 'Données invalides'], 400);
                }
                
                $nom = sanitizeInput($input['nom']);
                $prix = (float)$input['prix'];
                $categorie = sanitizeInput($input['categorie']);
                $description = sanitizeInput($input['description'] ?? '');
                $reduction = (int)($input['reduction'] ?? 0);
                $vendeur_id = $_SESSION['user_id'];
            }
            
            // Validation basique
            if (empty($nom) || empty($categorie) || $prix <= 0) {
                sendJSONResponse(['success' => false, 'message' => 'Données invalides'], 400);
            }
            
            // Vérifier que le prix est positif
            if ($prix <= 0) {
                sendJSONResponse(['success' => false, 'message' => 'Le prix doit être positif'], 400);
            }
            
            // Vérifier que la réduction est entre 0 et 100
            if ($reduction < 0 || $reduction > 100) {
                sendJSONResponse(['success' => false, 'message' => 'La réduction doit être entre 0 et 100%'], 400);
            }
            
            // Gérer l'upload d'image si fourni
            $image = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../frontend/assets/images/products/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    $image_name = uniqid() . '_' . time() . '.' . $file_extension;
                    $image_path = 'assets/images/products/' . $image_name;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], '../frontend/' . $image_path)) {
                        $image = $image_path;
                    } else {
                        // En cas d'échec d'upload, utiliser une image par défaut
                        $image = 'assets/images/placeholder.svg';
                    }
                } else {
                    // Extension non autorisée, utiliser une image par défaut
                    $image = 'assets/images/placeholder.svg';
                }
            } else {
                // Image par défaut si aucune image fournie
                $image = 'assets/images/placeholder.svg';
            }
            
            $stmt = $this->conn->prepare("
                INSERT INTO products (nom, description, prix, reduction, categorie, vendeur_id, image, statut, date_ajout)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'actif', NOW())
            ");
            
            if ($stmt->execute([$nom, $description, $prix, $reduction, $categorie, $vendeur_id, $image])) {
                $product_id = $this->conn->lastInsertId();
                
                sendJSONResponse([
                    'success' => true,
                    'message' => 'Produit créé avec succès',
                    'product_id' => $product_id
                ]);
            } else {
                sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la création du produit'], 500);
            }
            
        } catch (Exception $e) {
            logError("Erreur lors de la création du produit: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la création du produit'], 500);
        }
    }
    
    /**
     * Mettre à jour un produit
     */
    private function updateProduct() {
        try {
            // Vérifier l'authentification
            if (!isset($_SESSION['user_id'])) {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $product_id = (int)($_GET['id'] ?? 0);
            if (!$product_id) {
                sendJSONResponse(['success' => false, 'message' => 'ID produit requis'], 400);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                sendJSONResponse(['success' => false, 'message' => 'Données invalides'], 400);
            }
            
            // Vérifier que l'utilisateur est le propriétaire du produit ou admin
            $stmt = $this->conn->prepare("SELECT vendeur_id FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();
            
            if (!$product) {
                sendJSONResponse(['success' => false, 'message' => 'Produit non trouvé'], 404);
            }
            
            if ($_SESSION['user_role'] !== 'admin' && $product['vendeur_id'] != $_SESSION['user_id']) {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            // Construire la requête de mise à jour
            $updateFields = [];
            $params = [];
            
            if (isset($input['nom'])) {
                $updateFields[] = "nom = ?";
                $params[] = sanitizeInput($input['nom']);
            }
            
            if (isset($input['description'])) {
                $updateFields[] = "description = ?";
                $params[] = sanitizeInput($input['description']);
            }
            
            if (isset($input['prix'])) {
                $updateFields[] = "prix = ?";
                $params[] = (float)$input['prix'];
            }
            
            if (isset($input['reduction'])) {
                $updateFields[] = "reduction = ?";
                $params[] = (int)$input['reduction'];
            }
            
            if (isset($input['categorie'])) {
                $updateFields[] = "categorie = ?";
                $params[] = sanitizeInput($input['categorie']);
            }
            
            if (isset($input['statut'])) {
                $updateFields[] = "statut = ?";
                $params[] = sanitizeInput($input['statut']);
            }
            
            if (empty($updateFields)) {
                sendJSONResponse(['success' => false, 'message' => 'Aucune donnée à mettre à jour'], 400);
            }
            
            $params[] = $product_id;
            
            $sql = "UPDATE products SET " . implode(', ', $updateFields) . " WHERE id = ?";
            $stmt = $this->conn->prepare($sql);
            
            if ($stmt->execute($params)) {
                sendJSONResponse([
                    'success' => true,
                    'message' => 'Produit mis à jour avec succès'
                ]);
            } else {
                sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la mise à jour'], 500);
            }
            
        } catch (Exception $e) {
            logError("Erreur lors de la mise à jour du produit: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la mise à jour'], 500);
        }
    }
    
    /**
     * Supprimer un produit
     */
    private function deleteProduct() {
        try {
            // Vérifier l'authentification
            if (!isset($_SESSION['user_id'])) {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $product_id = (int)($_GET['id'] ?? 0);
            if (!$product_id) {
                sendJSONResponse(['success' => false, 'message' => 'ID produit requis'], 400);
            }
            
            // Vérifier que l'utilisateur est le propriétaire du produit ou admin
            $stmt = $this->conn->prepare("SELECT vendeur_id FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();
            
            if (!$product) {
                sendJSONResponse(['success' => false, 'message' => 'Produit non trouvé'], 404);
            }
            
            if ($_SESSION['user_role'] !== 'admin' && $product['vendeur_id'] != $_SESSION['user_id']) {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $stmt = $this->conn->prepare("DELETE FROM products WHERE id = ?");
            
            if ($stmt->execute([$product_id])) {
                sendJSONResponse([
                    'success' => true,
                    'message' => 'Produit supprimé avec succès'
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
     * Ajouter au panier
     */
    private function addToCart() {
        try {
            // Vérifier l'authentification
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
                sendJSONResponse(['success' => false, 'message' => 'Accès non autorisé'], 403);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['product_id']) || !isset($input['quantity'])) {
                sendJSONResponse(['success' => false, 'message' => 'Données invalides'], 400);
            }
            
            $product_id = (int)$input['product_id'];
            $quantity = (int)$input['quantity'];
            $client_id = $_SESSION['user_id'];
            
            if ($quantity <= 0) {
                sendJSONResponse(['success' => false, 'message' => 'Quantité invalide'], 400);
            }
            
            // Vérifier que le produit existe et est actif
            $stmt = $this->conn->prepare("SELECT prix FROM products WHERE id = ? AND statut = 'actif'");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();
            
            if (!$product) {
                sendJSONResponse(['success' => false, 'message' => 'Produit non trouvé ou inactif'], 404);
            }
            
            // Calculer le total
            $total = $product['prix'] * $quantity;
            
            // Créer la commande
            $stmt = $this->conn->prepare("
                INSERT INTO orders (client_id, produit_id, quantite, total, statut, date_commande)
                VALUES (?, ?, ?, ?, 'en_attente', NOW())
            ");
            
            if ($stmt->execute([$client_id, $product_id, $quantity, $total])) {
                sendJSONResponse([
                    'success' => true,
                    'message' => 'Produit ajouté au panier'
                ]);
            } else {
                sendJSONResponse(['success' => false, 'message' => 'Erreur lors de l\'ajout au panier'], 500);
            }
            
        } catch (Exception $e) {
            logError("Erreur lors de l'ajout au panier: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de l\'ajout au panier'], 500);
        }
    }
    
    /**
     * Rechercher des produits
     */
    private function searchProducts() {
        try {
            $query = $_GET['q'] ?? '';
            $category = $_GET['category'] ?? '';
            $min_price = (float)($_GET['min_price'] ?? 0);
            $max_price = (float)($_GET['max_price'] ?? 0);
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 20);
            $offset = ($page - 1) * $limit;
            
            $sql = "
                SELECT 
                    p.id, p.nom, p.description, p.prix, p.reduction, p.image, p.categorie, p.statut, p.date_ajout,
                    u.nom as artisan_nom, u.id as artisan_id
                FROM products p
                LEFT JOIN users u ON p.vendeur_id = u.id
                WHERE p.statut = 'actif'
            ";
            
            $params = [];
            
            if (!empty($query)) {
                $sql .= " AND (p.nom LIKE ? OR p.description LIKE ? OR u.nom LIKE ?)";
                $searchTerm = "%{$query}%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            if (!empty($category)) {
                $sql .= " AND p.categorie = ?";
                $params[] = $category;
            }
            
            if ($min_price > 0) {
                $sql .= " AND p.prix >= ?";
                $params[] = $min_price;
            }
            
            if ($max_price > 0) {
                $sql .= " AND p.prix <= ?";
                $params[] = $max_price;
            }
            
            $sql .= " ORDER BY p.date_ajout DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $products = $stmt->fetchAll();
            
            sendJSONResponse([
                'success' => true,
                'products' => $products,
                'query' => $query
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la recherche: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la recherche'], 500);
        }
    }
}

// Instancier et exécuter le contrôleur
$productController = new ProductController();
$productController->handleRequest();
?>
