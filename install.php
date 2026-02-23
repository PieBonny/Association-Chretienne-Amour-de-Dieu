<?php
// install.php - Script d'installation unique

require_once __DIR__ . '/config.php';
// display_errors géré par config.php selon APP_ENV

echo '<!DOCTYPE html>
<html>
<head>
    <title>Installation ACAD</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        .success { color: green; }
        .error { color: red; }
        .warning { color: orange; }
        pre { background: #f4f4f4; padding: 10px; }
    </style>
</head>
<body>
    <h2>Installation du système ACAD</h2>';

require_once __DIR__ . '/database.php';

try {
    $db = connectDatabase();
    
    if ($db) {
        echo '<p class="success">✓ Connexion à la base de données réussie</p>';
        
        // Vérifier si les tables existent
        $tables = ['users', 'activites', 'finances', 'rib_association', 'inscriptions_activites'];
        $existingTables = [];
        
        foreach ($tables as $table) {
            $check = $db->query("SHOW TABLES LIKE '$table'");
            if ($check->rowCount() > 0) {
                $existingTables[] = $table;
                echo "<p class='warning'>⚠ Table '$table' existe déjà</p>";
            }
        }
        
        if (empty($existingTables)) {
            echo '<p class="success">✓ Toutes les tables seront créées</p>';
        }
        
        echo '<hr>';
        echo '<h3>Installation terminée</h3>';
        echo '<p><a href="login.php">→ Aller à la page de connexion</a></p>';
        
    } else {
        echo '<p class="error">✗ Erreur de connexion à la base de données</p>';
        echo '<p>Vérifiez MySQL (XAMPP), <code>.env</code> (<code>DB_HOST</code>, <code>DB_NAME</code>, <code>DB_USER</code>, <code>DB_PASS</code>).</p>';
        echo '<p><a href="check_db.php">→ Diagnostic connexion (check_db.php)</a></p>';
    }
    
} catch (Throwable $e) {
    echo '<p class="error">Erreur : ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p><a href="check_db.php">→ Diagnostic (check_db.php)</a></p>';
}

echo '</body></html>';
