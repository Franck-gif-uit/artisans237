<?php
/**
 * Point d'entrée principal de l'API
 * Artisans237 - Site e-commerce pour artisans camerounais
 */

// Configuration des erreurs
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Configuration des sessions
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Configuration CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json; charset=utf-8');

// Gérer les requêtes OPTIONS (preflight)
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Fonction pour envoyer une réponse JSON
function sendJSONResponse($data, $status_code = 200) {
    http_response_code($status_code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// Fonction pour logger les erreurs
function logError($message, $context = []) {
    $log_message = date('Y-m-d H:i:s') . " - " . $message;
    if (!empty($context)) {
        $log_message .= " - Context: " . json_encode($context);
    }
    error_log($log_message);
}

try {
    // Récupérer l'URL demandée
    $request_uri = $_SERVER['REQUEST_URI'];
    $script_name = $_SERVER['SCRIPT_NAME'];
    $path = str_replace(dirname($script_name), '', $request_uri);
    $path = trim($path, '/');
    
    // Diviser le chemin
    $path_parts = explode('/', $path);
    
    // Routeur simple
    if (count($path_parts) >= 2 && $path_parts[0] === 'controllers') {
        $controller_name = $path_parts[1];
        
        // Vérifier que le contrôleur existe
        $controller_file = __DIR__ . '/controllers/' . $controller_name . '.php';
        
        if (file_exists($controller_file)) {
            require_once $controller_file;
        } else {
            sendJSONResponse([
                'success' => false,
                'message' => 'Contrôleur non trouvé'
            ], 404);
        }
    } else {
        // Route par défaut - informations sur l'API
        sendJSONResponse([
            'success' => true,
            'message' => 'API Artisans237',
            'version' => '1.0.0',
            'description' => 'API pour la plateforme e-commerce des artisans camerounais',
            'endpoints' => [
                'auth' => [
                    'login' => 'POST /controllers/AuthController.php?action=login',
                    'register' => 'POST /controllers/AuthController.php?action=register',
                    'registerVendor' => 'POST /controllers/AuthController.php?action=registerVendor',
                    'logout' => 'POST /controllers/AuthController.php?action=logout',
                    'checkAuth' => 'GET /controllers/AuthController.php?action=checkAuth'
                ],
                'products' => [
                    'getAll' => 'GET /controllers/ProductController.php?action=getAll',
                    'getById' => 'GET /controllers/ProductController.php?action=getById&id={id}',
                    'getByCategory' => 'GET /controllers/ProductController.php?action=getByCategory&category={category}',
                    'getByVendor' => 'GET /controllers/ProductController.php?action=getByVendor&vendor_id={id}',
                    'create' => 'POST /controllers/ProductController.php?action=create',
                    'update' => 'POST /controllers/ProductController.php?action=update&id={id}',
                    'delete' => 'DELETE /controllers/ProductController.php?action=delete&id={id}',
                    'search' => 'GET /controllers/ProductController.php?action=search&q={query}'
                ],
                'vendor' => [
                    'getStats' => 'GET /controllers/VendorController.php?action=getStats',
                    'getOrders' => 'GET /controllers/VendorController.php?action=getOrders',
                    'getProducts' => 'GET /controllers/VendorController.php?action=getProducts',
                    'updateOrderStatus' => 'POST /controllers/VendorController.php?action=updateOrderStatus&id={id}&status={status}',
                    'getRevenue' => 'GET /controllers/VendorController.php?action=getRevenue',
                    'updateProfile' => 'POST /controllers/VendorController.php?action=updateProfile'
                ],
                'admin' => [
                    'getStats' => 'GET /controllers/AdminController.php?action=getStats',
                    'getUsers' => 'GET /controllers/AdminController.php?action=getUsers',
                    'getVendors' => 'GET /controllers/AdminController.php?action=getVendors',
                    'getProducts' => 'GET /controllers/AdminController.php?action=getProducts',
                    'getOrders' => 'GET /controllers/AdminController.php?action=getOrders',
                    'toggleUserStatus' => 'POST /controllers/AdminController.php?action=toggleUserStatus',
                    'toggleVendorStatus' => 'POST /controllers/AdminController.php?action=toggleVendorStatus',
                    'toggleProductStatus' => 'POST /controllers/AdminController.php?action=toggleProductStatus',
                    'deleteUser' => 'DELETE /controllers/AdminController.php?action=deleteUser&id={id}',
                    'deleteVendor' => 'DELETE /controllers/AdminController.php?action=deleteVendor&id={id}',
                    'deleteProduct' => 'DELETE /controllers/AdminController.php?action=deleteProduct&id={id}',
                    'updateOrderStatus' => 'POST /controllers/AdminController.php?action=updateOrderStatus',
                    'getRevenue' => 'GET /controllers/AdminController.php?action=getRevenue'
                ]
            ],
            'documentation' => 'Consultez le README.md pour plus d\'informations'
        ]);
    }
    
} catch (Exception $e) {
    logError("Erreur fatale: " . $e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ]);
    
    sendJSONResponse([
        'success' => false,
        'message' => 'Erreur interne du serveur',
        'error' => 'Une erreur inattendue s\'est produite'
    ], 500);
}
?>
