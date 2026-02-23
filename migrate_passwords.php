<?php
// migrate_passwords.php - ⚠️ FICHIER DE DÉVELOPPEMENT - À SUPPRIMER EN PRODUCTION

// Vérifier l'environnement
if (!defined('APP_ENV')) {
    require_once __DIR__ . '/config.php';
}

// Bloquer l'accès en production
if (defined('APP_ENV') && APP_ENV === 'production') {
    http_response_code(403);
    die('Accès interdit en production. Ce fichier est réservé au développement.');
}

require_once __DIR__ . '/database.php';

try {
    $db = connectDatabase();
    
    // Récupérer tous les utilisateurs
    $stmt = $db->query("SELECT id, email, password FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Migration des mots de passe :</h3>";
    
    foreach ($users as $user) {
        // Si le mot de passe n'est pas déjà hashé (ne commence pas par $2y$)
        if (!password_needs_rehash($user['password'], PASSWORD_DEFAULT) && 
            substr($user['password'], 0, 4) !== '$2y$') {
            
            // Hasher le mot de passe
            $hashedPassword = password_hash($user['password'], PASSWORD_DEFAULT);
            
            // Mettre à jour
            $update = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update->execute([$hashedPassword, $user['id']]);
            
            echo "✓ {$user['email']} - Migré<br>";
        } else {
            echo "• {$user['email']} - Déjà hashé<br>";
        }
    }
    
    echo "<h3>Vérification :</h3>";
    $check = $db->query("SELECT email, password FROM users");
    $results = $check->fetchAll();
    
    foreach ($results as $r) {
        echo "{$r['email']} : " . substr($r['password'], 0, 30) . "...<br>";
    }
    
} catch (Exception $e) {
    echo "Erreur : " . $e->getMessage();
}
?>