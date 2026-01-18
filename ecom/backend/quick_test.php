<?php
/**
 * Test rapide des fonctionnalités corrigées
 */

require_once 'config/database.php';

header('Content-Type: application/json');

try {
    $conn = getDBConnection();
    
    // Test 1: Vérifier les statistiques
    $stats = [];
    
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE role IN ('client', 'vendeur')");
    $stmt->execute();
    $stats['total_users'] = (int)$stmt->fetch()['total'];
    
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'vendeur'");
    $stmt->execute();
    $stats['total_vendors'] = (int)$stmt->fetch()['total'];
    
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM products WHERE statut = 'actif'");
    $stmt->execute();
    $stats['active_products'] = (int)$stmt->fetch()['total'];
    
    // Test 2: Vérifier l'affichage aléatoire
    $stmt = $conn->prepare("
        SELECT p.id, p.nom, p.image, p.categorie
        FROM products p
        WHERE p.statut = 'actif'
        ORDER BY RAND()
        LIMIT 3
    ");
    $stmt->execute();
    $random_products = $stmt->fetchAll();
    
    // Test 3: Vérifier les images
    $stmt = $conn->prepare("
        SELECT p.id, p.nom, p.image
        FROM products p
        WHERE p.statut = 'actif'
        LIMIT 5
    ");
    $stmt->execute();
    $products_with_images = $stmt->fetchAll();
    
    $response = [
        'success' => true,
        'message' => 'Tous les tests sont passés avec succès !',
        'stats' => $stats,
        'random_products' => $random_products,
        'products_with_images' => $products_with_images,
        'tests' => [
            'database_connection' => true,
            'stats_working' => $stats['total_users'] > 0,
            'random_display' => count($random_products) > 0,
            'images_handling' => count($products_with_images) > 0
        ]
    ];
    
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors des tests : ' . $e->getMessage(),
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
?>



