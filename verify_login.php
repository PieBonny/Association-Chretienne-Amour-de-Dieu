<?php
// verify_login.php - TEST DIRECT DES IDENTIFIANTS
// ⚠️ FICHIER DE DÉVELOPPEMENT - À SUPPRIMER EN PRODUCTION

// Config (définit APP_ENV, display_errors selon env)
require_once __DIR__ . '/config.php';

// Bloquer l'accès en production
if (APP_ENV === 'production') {
    http_response_code(403);
    die('Accès interdit en production. Ce fichier est réservé au développement.');
}

// Vérifier l'IP (optionnel - décommentez pour restreindre)
// $allowed_ips = ['127.0.0.1', '::1'];
// if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', $allowed_ips)) {
//     http_response_code(403);
//     die('Accès interdit. IP non autorisée.');
// }
// display_errors géré par config.php selon APP_ENV

echo '<!DOCTYPE html>
<html>
<head>
    <title>Vérification Login</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        .success { color: green; background: #dfd; padding: 10px; }
        .error { color: red; background: #fdd; padding: 10px; }
        pre { background: #333; color: white; padding: 10px; }
    </style>
</head>
<body>
<h2>Vérification des identifiants</h2>';

try {
    // Utiliser la config (.env / config.php) pour rester aligné avec acad_association
    $host = defined('DB_HOST') ? DB_HOST : 'localhost';
    $username = defined('DB_USER') ? DB_USER : 'root';
    $password = defined('DB_PASS') ? DB_PASS : '';
    $database = defined('DB_NAME') ? DB_NAME : 'acad_association';

    // Connexion directe
    $conn = new mysqli($host, $username, $password, $database);
    
    if ($conn->connect_error) {
        die('<div class="error">Connexion échouée: ' . $conn->connect_error . '</div>');
    }
    
    echo '<div class="success">✓ Connexion MySQL réussie</div>';
    
    // Tester chaque compte
    $accounts = [
        ['superadmin@acad.org', 'SuperAdmin2024!'],
        ['admin@acad.org', 'Admin123!'],
        ['fidele@acad.org', 'Fidele123!'],
        ['adherent@acad.org', 'Adherent123!']
    ];
    
    foreach ($accounts as $account) {
        $email = $account[0];
        $plain_password = $account[1];
        
        $stmt = $conn->prepare("SELECT email, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $stored_hash = $row['password'];
            
            if (password_verify($plain_password, $stored_hash)) {
                echo "<div class='success'>✅ $email : MOT DE PASSE CORRECT</div>";
            } else {
                echo "<div class='error'>❌ $email : MOT DE PASSE INCORRECT</div>";
                echo "<div>Hash stocké: " . substr($stored_hash, 0, 50) . "...</div>";
                echo "<div>Test avec: " . $plain_password . "</div>";
                
                // Générer un nouveau hash
                $new_hash = password_hash($plain_password, PASSWORD_DEFAULT);
                echo "<div>Nouveau hash: " . substr($new_hash, 0, 50) . "...</div>";
                
                // Mettre à jour
                $update = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
                $update->bind_param("ss", $new_hash, $email);
                if ($update->execute()) {
                    echo "<div class='success'>✅ Hash mis à jour pour $email</div>";
                }
            }
        } else {
            echo "<div class='error'>❌ $email : COMPTE NON TROUVÉ</div>";
        }
    }
    
    // Voir tous les comptes
    echo '<h3>Tous les comptes dans la base :</h3>';
    $result = $conn->query("SELECT id, email, role, LEFT(password, 30) as hash_start FROM users");
    echo '<table border="1" cellpadding="5">';
    echo '<tr><th>ID</th><th>Email</th><th>Rôle</th><th>Hash (début)</th></tr>';
    while ($row = $result->fetch_assoc()) {
        echo '<tr>';
        echo '<td>' . $row['id'] . '</td>';
        echo '<td>' . $row['email'] . '</td>';
        echo '<td>' . $row['role'] . '</td>';
        echo '<td>' . $row['hash_start'] . '...</td>';
        echo '</tr>';
    }
    echo '</table>';
    
    $conn->close();
    
} catch (Exception $e) {
    echo '<div class="error">Erreur: ' . $e->getMessage() . '</div>';
}

echo '<br><br>
<a href="login.php" style="background: #3498db; color: white; padding: 10px 20px; text-decoration: none;">→ Tester la connexion</a>
</body>
</html>';
?>