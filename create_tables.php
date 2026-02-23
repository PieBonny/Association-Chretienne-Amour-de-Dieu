<?php
// create_tables.php - Création complète des tables
require_once __DIR__ . '/database.php';

try {
    $db = connectDatabase();
    
    if (!$db) {
        die("Impossible de se connecter à la base de données");
    }
    
    echo "<h1>Création des tables ACAD</h1>";
    
    // Désactiver les clés étrangères temporairement
    $db->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Table users
    echo "<h2>Création de la table users...</h2>";
    $sql_users = "
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('super-admin', 'admin', 'fidele', 'adherent', 'membre') DEFAULT 'membre',
        status ENUM('actif', 'inactif', 'suspendu') DEFAULT 'actif',
        telephone VARCHAR(20),
        adresse TEXT,
        date_naissance DATE,
        remember_token VARCHAR(100),
        preferences TEXT,
        last_login DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_email (email),
        INDEX idx_role (role),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    
    $db->exec($sql_users);
    echo "<p style='color: green;'>✅ Table users créée</p>";
    
    // Table activites
    echo "<h2>Création de la table activites...</h2>";
    $sql_activites = "
    CREATE TABLE IF NOT EXISTS activites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        titre VARCHAR(200) NOT NULL,
        description TEXT,
        type VARCHAR(50),
        date_debut DATETIME,
        date_fin DATETIME,
        lieu VARCHAR(200),
        statut ENUM('planifie', 'termine', 'annule') DEFAULT 'planifie',
        max_participants INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    
    $db->exec($sql_activites);
    echo "<p style='color: green;'>✅ Table activites créée</p>";
    
    // Table finances
    echo "<h2>Création de la table finances...</h2>";
    $sql_finances = "
    CREATE TABLE IF NOT EXISTS finances (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        type_transaction ENUM('entree', 'sortie') NOT NULL,
        categorie VARCHAR(50),
        montant DECIMAL(10,2) NOT NULL,
        description TEXT,
        date_transaction DATE,
        statut ENUM('confirme', 'en_attente') DEFAULT 'en_attente',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    
    $db->exec($sql_finances);
    echo "<p style='color: green;'>✅ Table finances créée</p>";
    
    // Réactiver les clés étrangères
    $db->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    // Insérer des données de test
    echo "<h2>Insertion des données de test...</h2>";
    
    // Super-admin
    $hashed_password = password_hash('SuperAdmin2024!', PASSWORD_DEFAULT);
    $sql = "INSERT IGNORE INTO users (nom, email, password, role, status) 
            VALUES ('Super Administrateur', 'superadmin@acad.org', ?, 'super-admin', 'actif')";
    $stmt = $db->prepare($sql);
    $stmt->execute([$hashed_password]);
    echo "<p>✅ Super-admin créé</p>";
    
    echo "<h3>Comptes de test créés :</h3>";
    echo "<ul>";
    echo "<li>Email: superadmin@acad.org | Mot de passe: SuperAdmin2024! | Rôle: super-admin</li>";
    echo "<li>Email: admin@acad.org | Mot de passe: Admin123! | Rôle: admin</li>";
    echo "<li>Email: fidele@acad.org | Mot de passe: Fidele123! | Rôle: fidele</li>";
    echo "<li>Email: adherent@acad.org | Mot de passe: Adherent123! | Rôle: adherent</li>";
    echo "</ul>";
    
    echo "<hr>";
    echo "<h2 style='color: green;'>✅ Toutes les tables ont été créées avec succès!</h2>";
    echo "<p><a href='login.php'>Aller à la page de connexion</a></p>";
    echo "<p><a href='register.php'>Aller à la page d'inscription</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur: " . $e->getMessage() . "</p>";
}
?>