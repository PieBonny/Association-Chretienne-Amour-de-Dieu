<?php
/**
 * Script pour créer un administrateur
 * À exécuter une seule fois puis supprimer
 */

require_once __DIR__ . '/database.php';

$db = connectDatabase();

// Créer un compte admin par défaut
$nom = "Administrateur ACAD";
$email = "admin@acad.org";
$password = "Admin123!"; // À changer immédiatement après création
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

try {
    // Vérifier si l'admin existe déjà
    $check_sql = "SELECT id FROM users WHERE email = ?";
    $check_stmt = $db->prepare($check_sql);
    $check_stmt->execute([$email]);
    
    if ($check_stmt->fetch()) {
        echo "L'administrateur existe déjà.<br>";
    } else {
        // Créer l'admin
        $sql = "INSERT INTO users (nom, email, password, role, created_at) 
                VALUES (?, ?, ?, 'super-admin', NOW())";
        $stmt = $db->prepare($sql);
        $stmt->execute([$nom, $email, $hashed_password]);
        
        echo "<h1>Administrateur créé avec succès !</h1>";
        echo "<p><strong>Email:</strong> $email</p>";
        echo "<p><strong>Mot de passe:</strong> $password</p>";
        echo "<p style='color: red; font-weight: bold;'>IMPORTANT: Notez ces informations puis supprimez ce fichier !</p>";
    }
    
} catch (PDOException $e) {
    echo "Erreur: " . $e->getMessage();
}
?>