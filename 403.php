<?php
/**
 * 403.php - Page d'erreur d'accès interdit
 * Redirige vers error.php avec le code 403
 */

// Démarrer la session si nécessaire
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Rediriger vers error.php avec le code 403
header('Location: error.php?code=403');
exit();
