<?php
// logout.php - Déconnexion propre

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Supprimer le cookie "remember me"
if (isset($_COOKIE['acad_token'])) {
    setcookie('acad_token', '', time() - 3600, '/');
}

// Détruire toutes les données de session
$_SESSION = array();

// Si vous voulez détruire complètement la session, effacez également
// le cookie de session.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finalement, détruire la session.
session_destroy();

// Rediriger vers la page de connexion
header('Location: login.php?logout=true');
exit();
?>