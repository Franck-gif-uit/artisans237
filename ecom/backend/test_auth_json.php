<?php
/**
 * Test de l'authentification avec données JSON
 */

session_start();

// Inclure la configuration
require_once 'config/database.php';

echo "<h1>Test d'Authentification - Artisans237</h1>";

try {
    $conn = getDBConnection();
    echo "<p style='color: green;'>✅ Connexion à la base de données réussie</p>";
    
    // 1. Tester la connexion admin avec JSON
    echo "<h2>1. Test de connexion admin (JSON)</h2>";
    
    // Simuler une requête POST avec JSON
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['CONTENT_TYPE'] = 'application/json';
    
    // Créer un flux de données JSON
    $json_data = json_encode([
        'email' => 'admin@artisans237.com',
        'password' => 'password',
        'user_type' => 'admin'
    ]);
    
    // Simuler php://input
    $temp_file = tmpfile();
    fwrite($temp_file, $json_data);
    rewind($temp_file);
    
    // Rediriger php://input vers notre fichier temporaire
    $original_input = 'php://input';
    
    ob_start();
    require_once 'controllers/AuthController.php';
    $login_output = ob_get_clean();
    
    fclose($temp_file);
    
    echo "<p>Réponse de connexion :</p>";
    echo "<pre>$login_output</pre>";
    
    $login_data = json_decode($login_output, true);
    if ($login_data && $login_data['success']) {
        echo "<p style='color: green;'>✅ Connexion admin réussie</p>";
        echo "<p>Utilisateur connecté : {$login_data['user']['nom']} ({$login_data['user']['email']})</p>";
        
        // 2. Tester l'API admin
        echo "<h2>2. Test de l'API admin</h2>";
        
        $_GET['action'] = 'getStats';
        ob_start();
        require_once 'controllers/AdminController.php';
        $admin_output = ob_get_clean();
        
        echo "<p>Réponse de l'API admin :</p>";
        echo "<pre>$admin_output</pre>";
        
        $admin_data = json_decode($admin_output, true);
        if ($admin_data && $admin_data['success']) {
            echo "<p style='color: green;'>✅ API admin fonctionne</p>";
            echo "<h3>Statistiques :</h3>";
            echo "<ul>";
            echo "<li>Utilisateurs: {$admin_data['stats']['total_users']}</li>";
            echo "<li>Artisans: {$admin_data['stats']['total_vendors']}</li>";
            echo "<li>Clients: {$admin_data['stats']['total_clients']}</li>";
            echo "<li>Produits: {$admin_data['stats']['total_products']}</li>";
            echo "<li>Produits actifs: {$admin_data['stats']['active_products']}</li>";
            echo "<li>Commandes: {$admin_data['stats']['total_orders']}</li>";
            echo "<li>Revenus: {$admin_data['stats']['total_revenue']} XAF</li>";
            echo "</ul>";
        } else {
            echo "<p style='color: red;'>❌ Erreur API admin</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Erreur de connexion admin</p>";
        if ($login_data) {
            echo "<p>Message d'erreur : {$login_data['message']}</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur : " . $e->getMessage() . "</p>";
}
?>



