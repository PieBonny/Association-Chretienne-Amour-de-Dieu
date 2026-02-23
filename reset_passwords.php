<?php
// reset_passwords.php - ⚠️ FICHIER DE DÉVELOPPEMENT - À SUPPRIMER EN PRODUCTION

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

echo "<pre>";
echo "<h2>Réinitialisation des mots de passe</h2>";

try {
    $db = connectDatabase();
    
    // Liste des utilisateurs par défaut (mêmes mots de passe que reset_install.php)
    $users = [
        ['email' => 'superadmin@acad.org', 'password' => 'SuperAdmin2024!'],
        ['email' => 'admin@acad.org', 'password' => 'Admin123!'],
        ['email' => 'fidele@acad.org', 'password' => 'Fidele123!'],
        ['email' => 'adherent@acad.org', 'password' => 'Adherent123!']
    ];
    
    foreach ($users as $user) {
        $hashedPassword = password_hash($user['password'], PASSWORD_DEFAULT);
        
        // Mettre à jour le mot de passe
        $stmt = $db->prepare("UPDATE users SET password = ? WHERE email = ?");
        $result = $stmt->execute([$hashedPassword, $user['email']]);
        
        if ($result) {
            echo "✓ Mot de passe mis à jour pour: {$user['email']}\n";
        } else {
            echo "✗ Erreur pour: {$user['email']}\n";
        }
    }
    
    echo "\n<h3>Vérification:</h3>";
    $stmt = $db->query("SELECT email, password FROM users");
    $allUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($allUsers as $u) {
        echo "Email: {$u['email']}\n";
        echo "Hash: " . substr($u['password'], 0, 20) . "...\n";
        echo "----------------------------------\n";
    }
    
} catch (PDOException $e) {
    echo "Erreur: " . $e->getMessage();
}

echo "</pre>";
?>