<?php
require_once __DIR__ . '/database.php';

echo "<pre>";
echo "<h2>Vérification/Création de la table users</h2>";

try {
    $db = connectDatabase();
    
    // Vérifier si la table existe
    $tableExists = $db->query("SHOW TABLES LIKE 'users'")->rowCount() > 0;
    
    if (!$tableExists) {
        echo "Table 'users' n'existe pas. Création...\n";
        
        $sql = "CREATE TABLE users (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(50) DEFAULT 'membre',
            status VARCHAR(50) DEFAULT 'actif',
            remember_token VARCHAR(255) NULL,
            last_login TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        
        $db->exec($sql);
        echo "✓ Table 'users' créée avec succès.\n";
        
        // Ajouter des utilisateurs de test
        $users = [
            ['nom' => 'Super Admin', 'email' => 'superadmin@acad.org', 'password' => password_hash('admin123', PASSWORD_DEFAULT), 'role' => 'super_admin'],
            ['nom' => 'Admin', 'email' => 'admin@acad.org', 'password' => password_hash('admin123', PASSWORD_DEFAULT), 'role' => 'admin'],
            ['nom' => 'Fidèle', 'email' => 'fidele@acad.org', 'password' => password_hash('user123', PASSWORD_DEFAULT), 'role' => 'membre']
        ];
        
        foreach ($users as $user) {
            $stmt = $db->prepare("INSERT INTO users (nom, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user['nom'], $user['email'], $user['password'], $user['role']]);
            echo "✓ Utilisateur créé: {$user['email']}\n";
        }
    } else {
        echo "✓ Table 'users' existe déjà.\n";
        
        // Vérifier la structure
        $result = $db->query("DESCRIBE users");
        $columns = $result->fetchAll(PDO::FETCH_ASSOC);
        
        echo "\n<h3>Structure de la table:</h3>";
        foreach ($columns as $col) {
            echo "{$col['Field']} - {$col['Type']}\n";
        }
        
        // Vérifier les utilisateurs
        echo "\n<h3>Utilisateurs existants:</h3>";
        $stmt = $db->query("SELECT id, nom, email, role, status FROM users");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($users) > 0) {
            foreach ($users as $user) {
                echo "ID: {$user['id']} | Nom: {$user['nom']} | Email: {$user['email']} | Role: {$user['role']} | Status: {$user['status']}\n";
            }
        } else {
            echo "Aucun utilisateur trouvé.\n";
            
            // Créer des utilisateurs par défaut
            $defaultUsers = [
                ['nom' => 'Super Admin', 'email' => 'superadmin@acad.org', 'password' => 'admin123', 'role' => 'super_admin'],
                ['nom' => 'Admin', 'email' => 'admin@acad.org', 'password' => 'admin123', 'role' => 'admin'],
                ['nom' => 'Fidèle', 'email' => 'fidele@acad.org', 'password' => 'user123', 'role' => 'membre']
            ];
            
            foreach ($defaultUsers as $user) {
                $hashedPassword = password_hash($user['password'], PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (nom, email, password, role) VALUES (?, ?, ?, ?)");
                $stmt->execute([$user['nom'], $user['email'], $hashedPassword, $user['role']]);
                echo "✓ Utilisateur créé: {$user['email']}\n";
            }
        }
    }
    
} catch (PDOException $e) {
    echo "Erreur: " . $e->getMessage();
}

echo "</pre>";
?>