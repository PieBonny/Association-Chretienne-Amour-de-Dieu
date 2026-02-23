<?php
// repair_database.php - Script simplifié pour réparer la DB

echo "<h2>Diagnostic et réparation de la base de données ACAD</h2>";
echo "<pre>";

try {
    // Inclure le fichier database
    require_once __DIR__ . '/database.php';
    
    echo "1. Tentative de connexion à la base de données...\n";
    $db = connectDatabase();
    echo "✓ Connexion réussie\n\n";
    
    echo "2. Vérification de la table 'users'...\n";
    $stmt = $db->query("SHOW TABLES LIKE 'users'");
    
    if ($stmt->rowCount() > 0) {
        echo "✓ Table 'users' existe\n\n";
        
        echo "3. Structure de la table 'users':\n";
        $stmt = $db->query("DESCRIBE users");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($columns as $col) {
            echo "  - {$col['Field']} : {$col['Type']}\n";
        }
        echo "\n";
        
        echo "4. Nombre d'utilisateurs dans la table:\n";
        $stmt = $db->query("SELECT COUNT(*) as count FROM users");
        $result = $stmt->fetch();
        echo "   Total: {$result['count']} utilisateurs\n\n";
        
        echo "5. Liste des utilisateurs:\n";
        $stmt = $db->query("SELECT id, nom, email, role, status, statut FROM users LIMIT 10");
        $users = $stmt->fetchAll();
        
        foreach ($users as $user) {
            echo "   ID: {$user['id']}, Nom: {$user['nom']}, Email: {$user['email']}, Rôle: {$user['role']}\n";
        }
        echo "\n";
        
        echo "6. Vérification et réparation de la structure...\n";
        
        // Vérifier la colonne 'status'
        $hasStatus = false;
        foreach ($columns as $col) {
            if ($col['Field'] == 'status') {
                $hasStatus = true;
                break;
            }
        }
        
        if (!$hasStatus) {
            echo "   - Ajout de la colonne 'status'...\n";
            try {
                $db->exec("ALTER TABLE users ADD COLUMN status ENUM('actif','inactif','suspendu') DEFAULT 'actif'");
                echo "   ✓ Colonne 'status' ajoutée\n";
            } catch (Exception $e) {
                echo "   ✗ Erreur: " . $e->getMessage() . "\n";
            }
        } else {
            echo "   ✓ Colonne 'status' existe déjà\n";
        }
        
        // Mettre à jour les valeurs NULL
        $db->exec("UPDATE users SET status = 'actif' WHERE status IS NULL");
        echo "   ✓ Valeurs NULL mises à jour\n\n";
        
    } else {
        echo "✗ Table 'users' n'existe pas\n";
        echo "Création de la table...\n";
        
        // Créer la table
        $sql = "CREATE TABLE users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('super-admin', 'admin', 'fidele', 'adherent', 'membre') DEFAULT 'membre',
            status ENUM('actif', 'inactif', 'suspendu') DEFAULT 'actif',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        $db->exec($sql);
        echo "✓ Table 'users' créée\n\n";
        
        // Ajouter des utilisateurs de test
        echo "Ajout des utilisateurs de test...\n";
        
        $users = [
            ['Super Admin', 'superadmin@acad.org', 'SuperAdmin2024!', 'super-admin'],
            ['Administrateur', 'admin@acad.org', 'Admin123!', 'admin'],
            ['Fidèle Test', 'fidele@acad.org', 'Fidele123!', 'fidele'],
            ['Adhérent Test', 'adherent@acad.org', 'Adherent123!', 'adherent']
        ];
        
        foreach ($users as $user) {
            $hashedPassword = password_hash($user[2], PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (nom, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user[0], $user[1], $hashedPassword, $user[3]]);
            echo "   ✓ {$user[0]} ({$user[1]}) créé\n";
        }
        echo "\n";
    }
    
    echo "7. Test de connexion avec les comptes:\n";
    
    // Tester avec superadmin
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute(['superadmin@acad.org']);
    $user = $stmt->fetch();
    
    if ($user) {
        if (password_verify('SuperAdmin2024!', $user['password'])) {
            echo "   ✓ Compte superadmin valide\n";
        } else {
            echo "   ✗ Mot de passe incorrect pour superadmin\n";
            echo "   Réinitialisation du mot de passe...\n";
            $newHash = password_hash('SuperAdmin2024!', PASSWORD_DEFAULT);
            $update = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update->execute([$newHash, $user['id']]);
            echo "   ✓ Mot de passe réinitialisé\n";
        }
    } else {
        echo "   ✗ Compte superadmin non trouvé\n";
    }
    
    echo "\n8. Diagnostic terminé.\n";
    echo "\n===========================================\n";
    echo "COMPTES DE TEST DISPONIBLES:\n";
    echo "1. superadmin@acad.org / SuperAdmin2024!\n";
    echo "2. admin@acad.org / Admin123!\n";
    echo "3. fidele@acad.org / Fidele123!\n";
    echo "4. adherent@acad.org / Adherent123!\n";
    echo "===========================================\n";
    
} catch (Exception $e) {
    echo "\n✗ ERREUR: " . $e->getMessage() . "\n";
    echo "\nProblèmes possibles:\n";
    echo "1. Base de données n'existe pas\n";
    echo "2. Identifiants MySQL incorrects\n";
    echo "3. Serveur MySQL non démarré\n";
}

echo "</pre>";
echo "<p><a href='login.php'>Tester la connexion maintenant</a></p>";
?>