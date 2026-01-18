<?php
/**
 * Test de l'API AdminController avec session simulée
 */

// Démarrer la session
session_start();

// Simuler une session admin pour les tests
$_SESSION['user_id'] = 1;
$_SESSION['user_role'] = 'admin';
$_SESSION['user_nom'] = 'Administrateur';

// Changer le répertoire de travail
chdir(__DIR__);

// Inclure le contrôleur admin
require_once 'controllers/AdminController.php';
?>
