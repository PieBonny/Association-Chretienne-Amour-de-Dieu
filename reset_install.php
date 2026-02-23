<?php
// reset_install.php - RÉINITIALISATION COMPLÈTE DU SYSTÈME

require_once __DIR__ . '/config.php';
// display_errors géré par config.php selon APP_ENV

// Inclure security_helper si disponible
if (file_exists(__DIR__ . '/includes/security_helper.php')) {
    require_once __DIR__ . '/includes/security_helper.php';
}

echo '<!DOCTYPE html>
<html>
<head>
    <title>RÉINITIALISATION ACAD</title>
    <style>
        body { font-family: Arial; padding: 30px; background: #f5f7fa; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        h2 { color: #2c3e50; border-bottom: 3px solid #3498db; padding-bottom: 10px; }
        .success { color: #27ae60; background: #d4f8e8; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 5px solid #27ae60; }
        .error { color: #e74c3c; background: #fee; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 5px solid #e74c3c; }
        .warning { color: #f39c12; background: #fff3cd; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 5px solid #f39c12; }
        .info { color: #3498db; background: #e8f4fc; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 5px solid #3498db; }
        pre { background: #2c3e50; color: white; padding: 15px; border-radius: 5px; overflow-x: auto; }
        .btn { display: inline-block; background: #3498db; color: white; padding: 12px 25px; border-radius: 5px; text-decoration: none; font-weight: bold; margin: 10px 5px; }
        .btn:hover { background: #2980b9; }
        .btn-danger { background: #e74c3c; }
        .btn-danger:hover { background: #c0392b; }
        .btn-success { background: #27ae60; }
        .btn-success:hover { background: #219653; }
        .step { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #3498db; }
    </style>
</head>
<body>
<div class="container">
    <h2><i class="fas fa-redo-alt"></i> RÉINITIALISATION COMPLÈTE ACAD</h2>';

// Connexion MySQL : utiliser la config (.env / config.php) - base acad_association
$host = defined('DB_HOST') ? DB_HOST : 'localhost';
$username = defined('DB_USER') ? DB_USER : 'root';
$password = defined('DB_PASS') ? DB_PASS : '';
$database = defined('DB_NAME') ? DB_NAME : 'acad_association';

try {
    // Étape 1: Connexion directe
    echo '<div class="step"><strong>Étape 1:</strong> Connexion MySQL</div>';
    
    $conn = new mysqli($host, $username, $password);
    
    if ($conn->connect_error) {
        throw new Exception('Échec de connexion MySQL: ' . $conn->connect_error);
    }
    
    echo '<div class="success">✓ Connexion MySQL réussie</div>';
    
    // Étape 2: Créer la base si elle n'existe pas
    echo '<div class="step"><strong>Étape 2:</strong> Base de données</div>';
    
    if ($conn->query("CREATE DATABASE IF NOT EXISTS $database CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
        echo '<div class="success">✓ Base de données créée/réinitialisée</div>';
    }
    
    $conn->select_db($database);
    
    // Étape 3: Supprimer toutes les tables existantes
    echo '<div class="step"><strong>Étape 3:</strong> Nettoyage des tables</div>';
    
    $conn->query("SET FOREIGN_KEY_CHECKS = 0");
    
    $tables = ['users', 'activites', 'finances', 'rib_association', 'inscriptions_activites'];
    
    foreach ($tables as $table) {
        $conn->query("DROP TABLE IF EXISTS $table");
        echo '<div class="info">✓ Table ' . $table . ' supprimée</div>';
    }
    
    $conn->query("SET FOREIGN_KEY_CHECKS = 1");
    
    // Étape 4: Recréer toutes les tables
    echo '<div class="step"><strong>Étape 4:</strong> Création des tables</div>';
    
    // 4.1 Table users
    $sql_users = "CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('super-admin', 'admin', 'fidele', 'adherent') DEFAULT 'adherent',
        status ENUM('actif', 'inactif', 'suspendu') DEFAULT 'actif',
        telephone VARCHAR(20),
        adresse TEXT,
        date_naissance DATE,
        remember_token VARCHAR(100),
        preferences TEXT,
        last_login DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if ($conn->query($sql_users)) {
        echo '<div class="success">✓ Table users créée</div>';
    }
    
    // 4.2 Insérer les utilisateurs avec VRAIS mots de passe
    $users = [
        ['Super Admin', 'superadmin@acad.org', 'SuperAdmin2024!', 'super-admin'],
        ['Administrateur', 'admin@acad.org', 'Admin123!', 'admin'],
        ['Fidèle ACAD', 'fidele@acad.org', 'Fidele123!', 'fidele'],
        ['Adhérent ACAD', 'adherent@acad.org', 'Adherent123!', 'adherent']
    ];
    
    $stmt = $conn->prepare("INSERT INTO users (nom, email, password, role) VALUES (?, ?, ?, ?)");
    
    foreach ($users as $user) {
        $hashed_password = password_hash($user[2], PASSWORD_DEFAULT);
        $stmt->bind_param("ssss", $user[0], $user[1], $hashed_password, $user[3]);
        $stmt->execute();
        echo '<div class="success">✓ Utilisateur ' . $user[1] . ' créé (mdp: ' . $user[2] . ')</div>';
    }
    
    // 4.3 Table activites
    $sql_activites = "CREATE TABLE activites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        titre VARCHAR(200) NOT NULL,
        description TEXT,
        type VARCHAR(50),
        date_debut DATETIME NOT NULL,
        date_fin DATETIME,
        lieu VARCHAR(200),
        statut ENUM('planifie', 'termine', 'annule') DEFAULT 'planifie',
        max_participants INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $conn->query($sql_activites);
    echo '<div class="success">✓ Table activites créée</div>';
    
    // 4.4 Table finances
    $sql_finances = "CREATE TABLE finances (
        id INT AUTO_INCREMENT PRIMARY KEY,
        type_transaction ENUM('entree', 'sortie') NOT NULL,
        categorie VARCHAR(50),
        montant DECIMAL(10,2) NOT NULL,
        description TEXT,
        date_transaction DATE NOT NULL,
        user_id INT,
        statut ENUM('confirme', 'en_attente') DEFAULT 'confirme',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $conn->query($sql_finances);
    echo '<div class="success">✓ Table finances créée</div>';
    
    // 4.5 Table rib_association
    $sql_rib = "CREATE TABLE rib_association (
        id INT PRIMARY KEY DEFAULT 1,
        banque VARCHAR(100),
        iban VARCHAR(34),
        bic VARCHAR(11),
        titulaire VARCHAR(100),
        adresse TEXT,
        commentaire TEXT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $conn->query($sql_rib);
    echo '<div class="success">✓ Table rib_association créée</div>';
    
    // 4.6 Table inscriptions_activites
    $sql_inscriptions = "CREATE TABLE inscriptions_activites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        activite_id INT NOT NULL,
        statut ENUM('confirme', 'annule') DEFAULT 'confirme',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (activite_id) REFERENCES activites(id) ON DELETE CASCADE,
        UNIQUE KEY unique_inscription (user_id, activite_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $conn->query($sql_inscriptions);
    echo '<div class="success">✓ Table inscriptions_activites créée</div>';
    
    // 4.7 Insérer des données de test
    $conn->query("INSERT INTO rib_association (banque, iban, bic, titulaire, adresse) 
                  VALUES ('Banque de Luxembourg', 'LU12 3456 7890 1234 5678', 'BGLLLULL', 'ACAD Association', 'Luxembourg')");
    
    $conn->query("INSERT INTO activites (titre, description, type, date_debut, lieu) 
                  VALUES ('Culte du dimanche', 'Culte dominical avec célébration', 'culte', DATE_ADD(NOW(), INTERVAL 2 DAY), 'Église ACAD'),
                         ('Étude biblique', 'Étude de l\'Évangile de Jean', 'etude', DATE_ADD(NOW(), INTERVAL 3 DAY), 'Salle de réunion'),
                         ('Prière collective', 'Temps de prière communautaire', 'priere', DATE_ADD(NOW(), INTERVAL 1 DAY), 'Chapelle')");
    
    echo '<div class="success">✓ Données de test insérées</div>';
    
    // Étape 5: Vérification finale
    echo '<div class="step"><strong>Étape 5:</strong> Vérification</div>';
    
    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    $row = $result->fetch_assoc();
    echo '<div class="success">✓ ' . $row['count'] . ' utilisateurs créés</div>';
    
    $result = $conn->query("SELECT email, password FROM users");
    echo '<div class="info"><strong>Liste des utilisateurs :</strong><br>';
    while ($row = $result->fetch_assoc()) {
        echo '- ' . $row['email'] . '<br>';
    }
    echo '</div>';
    
    $conn->close();
    
    // Étape 6: Création du fichier database.php
    echo '<div class="step"><strong>Étape 6:</strong> Fichier de configuration</div>';
    
    $db_config = '<?php
// database.php - VERSION MINIMALE (générée par reset_install) - Racine du projet
if (!defined(\'DB_HOST\')) require_once __DIR__ . \'/config.php\';
function connectDatabase() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        die("Erreur de connexion : " . $e->getMessage());
    }
}
?>';

    if (file_put_contents(__DIR__ . '/database.php', $db_config)) {
        echo '<div class="success">✓ Fichier database.php créé</div>';
    } else {
        echo '<div class="warning">⚠ Impossible d\'écrire database.php - Créez-le manuellement</div>';
        // Inclure security_helper si disponible
        if (file_exists(__DIR__ . '/includes/security_helper.php')) {
            require_once __DIR__ . '/includes/security_helper.php';
        }
        $escapedConfig = function_exists('escapeHtml') ? escapeHtml($db_config ?? '') : htmlspecialchars($db_config ?? '', ENT_QUOTES, 'UTF-8');
        echo '<pre>' . $escapedConfig . '</pre>';
    }
    
    // FIN
    echo '<div class="step"><strong>RÉINITIALISATION TERMINÉE !</strong></div>';
    echo '<div class="success" style="font-size: 1.2em;">
            <strong>✅ SYSTÈME RÉINITIALISÉ AVEC SUCCÈS</strong><br><br>
            <strong>COMPTES DISPONIBLES :</strong><br>
            1. superadmin@acad.org / SuperAdmin2024!<br>
            2. admin@acad.org / Admin123!<br>
            3. fidele@acad.org / Fidele123!<br>
            4. adherent@acad.org / Adherent123!<br><br>
            <a href="login.php" class="btn btn-success">→ ALLER À LA PAGE DE CONNEXION</a>
          </div>';
    
} catch (Exception $e) {
    echo '<div class="error">ERREUR : ' . $e->getMessage() . '</div>';
}

echo '</div>
<script>
// Vérifier les mots de passe en JavaScript
function verifyPasswords() {
    fetch(\'api/verify_passwords.php\')
        .then(response => response.json())
        .then(data => {
            if (data.status === "success") {
                alert("✅ Mots de passe vérifiés avec succès !");
            } else {
                alert("⚠ Problème : " + data.message);
            }
        });
}
</script>
</body>
</html>';
?>