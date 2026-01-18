<?php
// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

/**
 * Contrôleur d'authentification
 * Gère la connexion, inscription et gestion des sessions
 */
class AuthController {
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
            case 'login':
                $this->login();
                break;
            case 'register':
                $this->register();
                break;
            case 'registerVendor':
                $this->registerVendor();
                break;
            case 'logout':
                $this->logout();
                break;
            case 'checkAuth':
                $this->checkAuth();
                break;
            case 'forgotPassword':
                $this->forgotPassword();
                break;
            case 'resetPassword':
                $this->resetPassword();
                break;
            default:
                sendJSONResponse(['success' => false, 'message' => 'Action non trouvée'], 404);
        }
    }
    
    /**
     * Connexion utilisateur
     */
    private function login() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                sendJSONResponse(['success' => false, 'message' => 'Données invalides'], 400);
            }
            
            // Validation des données
            $rules = [
                'email' => ['required' => true, 'email' => true],
                'password' => ['required' => true, 'min_length' => 1],
                'user_type' => ['required' => true]
            ];
            
            $errors = validateInput($input, $rules);
            if (!empty($errors)) {
                sendJSONResponse(['success' => false, 'message' => 'Données invalides', 'errors' => $errors], 400);
            }
            
            $email = sanitizeInput($input['email']);
            $password = $input['password'];
            $user_type = sanitizeInput($input['user_type']);
            
            // Rechercher l'utilisateur
            $stmt = $this->conn->prepare("
                SELECT id, nom, email, mot_de_passe, role, telephone, photo, categorie, statut, date_inscription
                FROM users 
                WHERE email = ? AND role = ?
            ");
            $stmt->execute([$email, $user_type]);
            $user = $stmt->fetch();
            
            if (!$user) {
                sendJSONResponse(['success' => false, 'message' => 'Email ou mot de passe incorrect'], 401);
            }
            
            // Vérifier le statut du compte
            // Admins doivent toujours être actifs
            // Artisans peuvent se connecter même en attente (ils verront un message)
            // Clients doivent être actifs
            if ($user['role'] === 'admin' && $user['statut'] !== 'actif') {
                sendJSONResponse(['success' => false, 'message' => 'Compte admin suspendu ou inactif'], 403);
            }
            if ($user['role'] === 'client' && $user['statut'] !== 'actif') {
                sendJSONResponse(['success' => false, 'message' => 'Compte suspendu ou inactif'], 403);
            }
            
            // Vérifier le mot de passe
            if (!password_verify($password, $user['mot_de_passe'])) {
                sendJSONResponse(['success' => false, 'message' => 'Email ou mot de passe incorrect'], 401);
            }
            
            // Créer la session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['nom'];
            
            // Mettre à jour la dernière connexion
            $stmt = $this->conn->prepare("UPDATE users SET derniere_connexion = NOW() WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            // Retourner les informations utilisateur (sans le mot de passe)
            unset($user['mot_de_passe']);
            
            sendJSONResponse([
                'success' => true,
                'message' => 'Connexion réussie',
                'user' => $user
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la connexion: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur interne du serveur'], 500);
        }
    }
    
    /**
     * Inscription client
     */
    private function register() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                sendJSONResponse(['success' => false, 'message' => 'Données invalides'], 400);
            }
            
            // Validation des données
            $rules = [
                'nom' => ['required' => true, 'min_length' => 2, 'max_length' => 100],
                'email' => ['required' => true, 'email' => true],
                'telephone' => ['required' => true, 'min_length' => 8, 'max_length' => 20],
                'password' => ['required' => true, 'min_length' => 8],
                'confirm_password' => ['required' => true]
            ];
            
            $errors = validateInput($input, $rules);
            if (!empty($errors)) {
                sendJSONResponse(['success' => false, 'message' => 'Données invalides', 'errors' => $errors], 400);
            }
            
            // Vérifier que les mots de passe correspondent
            if ($input['password'] !== $input['confirm_password']) {
                sendJSONResponse(['success' => false, 'message' => 'Les mots de passe ne correspondent pas'], 400);
            }
            
            // Vérifier la force du mot de passe
            $passwordErrors = validatePasswordStrength($input['password']);
            if (!empty($passwordErrors)) {
                sendJSONResponse(['success' => false, 'message' => 'Mot de passe faible', 'errors' => $passwordErrors], 400);
            }
            
            $nom = sanitizeInput($input['nom']);
            $email = sanitizeInput($input['email']);
            $telephone = sanitizeInput($input['telephone']);
            $password = password_hash($input['password'], PASSWORD_DEFAULT);
            
            // Vérifier si l'email existe déjà
            $stmt = $this->conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                sendJSONResponse(['success' => false, 'message' => 'Cet email est déjà utilisé'], 409);
            }
            
            // Créer l'utilisateur
            $stmt = $this->conn->prepare("
                INSERT INTO users (nom, email, telephone, mot_de_passe, role, statut, date_inscription)
                VALUES (?, ?, ?, ?, 'client', 'actif', NOW())
            ");
            
            if ($stmt->execute([$nom, $email, $telephone, $password])) {
                sendJSONResponse([
                    'success' => true,
                    'message' => 'Inscription réussie'
                ]);
            } else {
                sendJSONResponse(['success' => false, 'message' => 'Erreur lors de l\'inscription'], 500);
            }
            
        } catch (Exception $e) {
            logError("Erreur lors de l'inscription: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur interne du serveur'], 500);
        }
    }
    
    /**
     * Inscription artisan
     */
    private function registerVendor() {
        try {
            // Vérifier si c'est une requête multipart/form-data
            if ($_SERVER['CONTENT_TYPE'] && strpos($_SERVER['CONTENT_TYPE'], 'multipart/form-data') !== false) {
                $nom = sanitizeInput($_POST['nom']);
                $email = sanitizeInput($_POST['email']);
                $telephone = sanitizeInput($_POST['telephone']);
                $password = $_POST['password'];
                $confirm_password = $_POST['confirm_password'];
                $categorie = sanitizeInput($_POST['categorie']);
                $description = sanitizeInput($_POST['description']);
            } else {
                $input = json_decode(file_get_contents('php://input'), true);
                
                if (!$input) {
                    sendJSONResponse(['success' => false, 'message' => 'Données invalides'], 400);
                }
                
                $nom = sanitizeInput($input['nom']);
                $email = sanitizeInput($input['email']);
                $telephone = sanitizeInput($input['telephone']);
                $password = $input['password'];
                $confirm_password = $input['confirm_password'];
                $categorie = sanitizeInput($input['categorie']);
                $description = sanitizeInput($input['description']);
            }
            
            // Validation des données
            if (empty($nom) || empty($email) || empty($telephone) || empty($password) || empty($categorie)) {
                sendJSONResponse(['success' => false, 'message' => 'Tous les champs obligatoires doivent être remplis'], 400);
            }
            
            // Vérifier que les mots de passe correspondent
            if ($password !== $confirm_password) {
                sendJSONResponse(['success' => false, 'message' => 'Les mots de passe ne correspondent pas'], 400);
            }
            
            // Vérifier la force du mot de passe
            $passwordErrors = validatePasswordStrength($password);
            if (!empty($passwordErrors)) {
                sendJSONResponse(['success' => false, 'message' => 'Mot de passe faible', 'errors' => $passwordErrors], 400);
            }
            
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            // Vérifier si l'email existe déjà
            $stmt = $this->conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                sendJSONResponse(['success' => false, 'message' => 'Cet email est déjà utilisé'], 409);
            }
            
            // Gérer l'upload de photo
            $photo_path = null;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../assets/images/profiles/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (in_array(strtolower($file_extension), $allowed_extensions)) {
                    $photo_name = uniqid() . '.' . $file_extension;
                    $photo_path = 'assets/images/profiles/' . $photo_name;
                    
                    if (!move_uploaded_file($_FILES['photo']['tmp_name'], '../' . $photo_path)) {
                        sendJSONResponse(['success' => false, 'message' => 'Erreur lors de l\'upload de la photo'], 500);
                    }
                }
            }
            
            // Créer l'artisan
            $stmt = $this->conn->prepare("
                INSERT INTO users (nom, email, telephone, mot_de_passe, role, categorie, description, photo, statut, date_inscription)
                VALUES (?, ?, ?, ?, 'vendeur', ?, ?, ?, 'en_attente', NOW())
            ");
            
            if ($stmt->execute([$nom, $email, $telephone, $hashedPassword, $categorie, $description, $photo_path])) {
                sendJSONResponse([
                    'success' => true,
                    'message' => 'Inscription artisan réussie. Votre compte est en cours de validation.'
                ]);
            } else {
                sendJSONResponse(['success' => false, 'message' => 'Erreur lors de l\'inscription'], 500);
            }
            
        } catch (Exception $e) {
            logError("Erreur lors de l'inscription artisan: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur interne du serveur'], 500);
        }
    }
    
    /**
     * Déconnexion
     */
    private function logout() {
        try {
            // Détruire la session
            session_destroy();
            
            sendJSONResponse([
                'success' => true,
                'message' => 'Déconnexion réussie'
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la déconnexion: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur lors de la déconnexion'], 500);
        }
    }
    
    /**
     * Vérifier l'authentification
     */
    private function checkAuth() {
        try {
            if (isset($_SESSION['user_id'])) {
                // Récupérer les informations utilisateur
                $stmt = $this->conn->prepare("
                    SELECT id, nom, email, role, telephone, photo, categorie, statut, date_inscription
                    FROM users 
                    WHERE id = ?
                ");
                $stmt->execute([$_SESSION['user_id']]);
                $user = $stmt->fetch();
                
                if ($user) {
                    sendJSONResponse([
                        'success' => true,
                        'user' => $user
                    ]);
                } else {
                    sendJSONResponse(['success' => false, 'message' => 'Utilisateur non trouvé'], 404);
                }
            } else {
                sendJSONResponse(['success' => false, 'message' => 'Non authentifié'], 401);
            }
            
        } catch (Exception $e) {
            logError("Erreur lors de la vérification d'authentification: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur interne du serveur'], 500);
        }
    }
    
    /**
     * Mot de passe oublié
     */
    private function forgotPassword() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || empty($input['email'])) {
                sendJSONResponse(['success' => false, 'message' => 'Email requis'], 400);
            }
            
            $email = sanitizeInput($input['email']);
            
            // Vérifier si l'utilisateur existe
            $stmt = $this->conn->prepare("SELECT id, nom FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if (!$user) {
                sendJSONResponse(['success' => false, 'message' => 'Email non trouvé'], 404);
            }
            
            // Générer un token de réinitialisation
            $reset_token = bin2hex(random_bytes(32));
            $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Sauvegarder le token
            $stmt = $this->conn->prepare("
                UPDATE users 
                SET reset_token = ?, reset_token_expires = ?
                WHERE id = ?
            ");
            $stmt->execute([$reset_token, $expires_at, $user['id']]);
            
            // TODO: Envoyer l'email avec le lien de réinitialisation
            // Pour l'instant, on retourne le token (à supprimer en production)
            
            sendJSONResponse([
                'success' => true,
                'message' => 'Instructions envoyées par email',
                'reset_token' => $reset_token // À supprimer en production
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la demande de réinitialisation: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur interne du serveur'], 500);
        }
    }
    
    /**
     * Réinitialiser le mot de passe
     */
    private function resetPassword() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || empty($input['token']) || empty($input['password'])) {
                sendJSONResponse(['success' => false, 'message' => 'Token et nouveau mot de passe requis'], 400);
            }
            
            $token = sanitizeInput($input['token']);
            $password = $input['password'];
            
            // Vérifier la force du mot de passe
            $passwordErrors = validatePasswordStrength($password);
            if (!empty($passwordErrors)) {
                sendJSONResponse(['success' => false, 'message' => 'Mot de passe faible', 'errors' => $passwordErrors], 400);
            }
            
            // Vérifier le token
            $stmt = $this->conn->prepare("
                SELECT id FROM users 
                WHERE reset_token = ? AND reset_token_expires > NOW()
            ");
            $stmt->execute([$token]);
            $user = $stmt->fetch();
            
            if (!$user) {
                sendJSONResponse(['success' => false, 'message' => 'Token invalide ou expiré'], 400);
            }
            
            // Mettre à jour le mot de passe
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $this->conn->prepare("
                UPDATE users 
                SET mot_de_passe = ?, reset_token = NULL, reset_token_expires = NULL
                WHERE id = ?
            ");
            $stmt->execute([$hashedPassword, $user['id']]);
            
            sendJSONResponse([
                'success' => true,
                'message' => 'Mot de passe réinitialisé avec succès'
            ]);
            
        } catch (Exception $e) {
            logError("Erreur lors de la réinitialisation: " . $e->getMessage());
            sendJSONResponse(['success' => false, 'message' => 'Erreur interne du serveur'], 500);
        }
    }
}

// Instancier et exécuter le contrôleur
$authController = new AuthController();
$authController->handleRequest();
?>
