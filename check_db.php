<?php
/**
 * check_db.php – Diagnostic connexion MySQL (ACAD)
 * À ouvrir dans le navigateur : http://localhost/ACAD-FINAL/check_db.php
 * Supprimer ou protéger en production.
 */

header('Content-Type: text/html; charset=utf-8');

$envFile = __DIR__ . DIRECTORY_SEPARATOR . '.env';
$envExample = __DIR__ . DIRECTORY_SEPARATOR . 'env.example';
if (!is_file($envFile) && is_file($envExample) && !empty($_GET['create_env'])) {
    @copy($envExample, $envFile);
    header('Location: check_db.php');
    exit;
}

if (!empty($_GET['fix_users'])) {
    require_once __DIR__ . '/config.php';
    try {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
        if (defined('PDO::MYSQL_ATTR_CONNECT_TIMEOUT')) {
            $opts[PDO::MYSQL_ATTR_CONNECT_TIMEOUT] = 5;
        }
        $pdoFix = new PDO($dsn, DB_USER, DB_PASS, $opts);
        $pdoFix->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            telephone VARCHAR(20),
            adresse TEXT,
            date_naissance DATE,
            role ENUM('super-admin', 'admin', 'fidele', 'adherent', 'membre') DEFAULT 'membre',
            status ENUM('actif', 'inactif', 'suspendu') DEFAULT 'actif',
            statut ENUM('actif', 'inactif', 'suspendu') DEFAULT 'actif',
            photo_profil VARCHAR(255),
            remember_token VARCHAR(100),
            last_login DATETIME,
            preferences TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $n = (int) $pdoFix->query("SELECT COUNT(*) FROM users")->fetchColumn();
        if ($n === 0) {
            $stmt = $pdoFix->prepare("INSERT INTO users (nom, email, password, role, status, statut) VALUES (?,?,?,?,?,?)");
            $stmt->execute(['Super Admin', 'superadmin@acad.org', password_hash('SuperAdmin2024!', PASSWORD_DEFAULT), 'super-admin', 'actif', 'actif']);
            $stmt->execute(['Administrateur', 'admin@acad.org', password_hash('Admin123!', PASSWORD_DEFAULT), 'admin', 'actif', 'actif']);
            $stmt->execute(['Fidèle Test', 'fidele@acad.org', password_hash('Fidele123!', PASSWORD_DEFAULT), 'fidele', 'actif', 'actif']);
            $stmt->execute(['Adhérent Test', 'adherent@acad.org', password_hash('Adherent123!', PASSWORD_DEFAULT), 'adherent', 'actif', 'actif']);
        }
        $pdoFix = null;
        header('Location: check_db.php?fix_ok=1');
        exit;
    } catch (Throwable $e) {
        header('Location: check_db.php?fix_err=' . rawurlencode($e->getMessage()));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnostic DB – ACAD</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 640px; margin: 2rem auto; padding: 0 1rem; }
        h1 { font-size: 1.25rem; }
        .step { margin: 1rem 0; padding: 1rem; border: 1px solid #ddd; border-radius: 8px; }
        .ok { background: #e8f5e9; border-color: #4caf50; }
        .err { background: #ffebee; border-color: #f44336; }
        .warn { background: #fff8e1; border-color: #ff9800; }
        pre { background: #f5f5f5; padding: 0.75rem; overflow-x: auto; font-size: 0.9rem; }
        code { background: #eee; padding: 0.2em 0.4em; border-radius: 4px; }
        a { color: #1976d2; }
    </style>
</head>
<body>
    <h1>Diagnostic connexion base de données ACAD</h1>
    <p>Ce script vérifie MySQL puis la base <code><?php
        require_once __DIR__ . '/load_env.php';
        if (!function_exists('_env')) {
            function _env($k, $d = '') {
                $v = $_ENV[$k] ?? getenv($k);
                return ($v !== false && $v !== '') ? $v : $d;
            }
        }
        $host = _env('DB_HOST', 'localhost');
        $name = _env('DB_NAME', 'acad_association');
        $user = _env('DB_USER', 'root');
        echo htmlspecialchars($name);
    ?></code>.</p>

<?php
$hasEnv = is_file($envFile);
$fixOk = isset($_GET['fix_ok']);
$fixErr = isset($_GET['fix_err']) ? (string) $_GET['fix_err'] : '';
?>
    <?php if ($fixOk): ?>
    <div class="step ok">
        <strong>Réparation</strong><br>
        ✓ Table <code>users</code> et comptes par défaut créés. <a href="check_db.php">Recharger le diagnostic</a> puis <a href="login.php">connectez-vous</a>.
    </div>
    <?php endif; ?>
    <?php if ($fixErr !== ''): ?>
    <div class="step err">
        <strong>Réparation échouée</strong><br>
        <small><?php echo htmlspecialchars($fixErr); ?></small>
    </div>
    <?php endif; ?>
    <div class="step <?php echo $hasEnv ? 'ok' : 'warn'; ?>">
        <strong>1. Fichier .env</strong><br>
        <?php if ($hasEnv): ?>
            ✓ <code>.env</code> présent.
        <?php else: ?>
            ⚠ <code>.env</code> absent. Les valeurs par défaut sont utilisées.<br>
            <small>Copiez <code>env.example</code> en <code>.env</code> puis adaptez <code>DB_HOST</code>, <code>DB_NAME</code>, <code>DB_USER</code>, <code>DB_PASS</code>.</small><br>
            <a href="check_db.php?create_env=1">Créer <code>.env</code> depuis <code>env.example</code></a>
        <?php endif; ?>
    </div>

<?php
require_once __DIR__ . '/config.php';
$steps = [];

// Étape 2 : Connexion MySQL sans base
try {
    $dsn = 'mysql:host=' . DB_HOST . ';charset=utf8mb4';
    $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
    if (defined('PDO::MYSQL_ATTR_CONNECT_TIMEOUT')) {
        $opts[PDO::MYSQL_ATTR_CONNECT_TIMEOUT] = 5;
    }
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $opts);
    $steps[] = ['ok' => true, 'msg' => 'Connexion MySQL (sans base) : OK', 'detail' => 'Hôte: ' . DB_HOST . ', utilisateur: ' . DB_USER];
} catch (Throwable $e) {
    $steps[] = ['ok' => false, 'msg' => 'Connexion MySQL (sans base) : échec', 'detail' => $e->getMessage()];
    $pdo = null;
}
?>
    <div class="step <?php echo $steps[0]['ok'] ? 'ok' : 'err'; ?>">
        <strong>2. Connexion MySQL (sans base)</strong><br>
        <?php echo $steps[0]['ok'] ? '✓ ' . $steps[0]['msg'] : '✗ ' . $steps[0]['msg']; ?><br>
        <small><?php echo htmlspecialchars($steps[0]['detail']); ?></small>
        <?php if (!$steps[0]['ok']): ?>
            <p><strong>À vérifier :</strong> MySQL est-il démarré dans XAMPP ? <code>DB_HOST</code>, <code>DB_USER</code>, <code>DB_PASS</code> dans <code>.env</code> sont-ils corrects ?</p>
        <?php endif; ?>
    </div>

<?php
if ($pdo) {
    // Étape 3 : Créer la base si besoin
    try {
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $steps[] = ['ok' => true, 'msg' => 'Base &laquo;' . DB_NAME . '&raquo; : OK (créée ou existante)', 'detail' => ''];
    } catch (Throwable $e) {
        $steps[] = ['ok' => false, 'msg' => 'Création / accès base : échec', 'detail' => $e->getMessage()];
    }
}
?>

<?php if (!empty($steps[1])): ?>
    <div class="step <?php echo $steps[1]['ok'] ? 'ok' : 'err'; ?>">
        <strong>3. Base <?php echo htmlspecialchars(DB_NAME); ?></strong><br>
        <?php echo $steps[1]['ok'] ? '✓ ' . $steps[1]['msg'] : '✗ ' . $steps[1]['msg']; ?>
        <?php if (!empty($steps[1]['detail'])): ?><br><small><?php echo htmlspecialchars($steps[1]['detail']); ?></small><?php endif; ?>
    </div>
<?php endif; ?>

<?php
$fullOk = false;
$lastError = '';
$directOk = false;
if ($pdo && !empty($steps[1]) && $steps[1]['ok']) {
    try {
        $pdo = null;
        require_once __DIR__ . '/database.php';
        $db = connectDatabase();
        if ($db) {
            $st = $db->query("SELECT 1");
            $fullOk = (bool) $st->fetchColumn();
        } else {
            $lastError = function_exists('getLastDbError') ? getLastDbError() : '';
            if ($lastError === '') {
                $lastError = 'connectDatabase() a renvoyé null. Consultez les logs PHP (php_error_log, error.log).';
            }
            $lastError = trim($lastError);
            if ($lastError !== '') {
                $lastError = 'Erreur : ' . $lastError . '. ';
            }
            try {
                $dsnFull = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
                $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
                if (defined('PDO::MYSQL_ATTR_CONNECT_TIMEOUT')) {
                    $opts[PDO::MYSQL_ATTR_CONNECT_TIMEOUT] = 5;
                }
                $pdoDirect = new PDO($dsnFull, DB_USER, DB_PASS, $opts);
                $pdoDirect->query("SELECT 1");
                $directOk = true;
                $lastError .= 'La base est joignable en direct ; l\'échec vient de ensureACADSchema (création des tables).';
            } catch (Throwable $e2) {
                $lastError .= 'Connexion directe à la base échouée aussi : ' . $e2->getMessage();
            }
        }
    } catch (Throwable $e) {
        $fullOk = false;
        $lastError = 'Exception : ' . $e->getMessage();
    }
} elseif (!$pdo || empty($steps[1]) || !$steps[1]['ok']) {
    $lastError = 'Corrigez d\'abord l\'étape 2 (MySQL) ou 3 (base).';
}
?>
    <div class="step <?php echo $fullOk ? 'ok' : 'err'; ?>">
        <strong>4. connectDatabase() + requête test</strong><br>
        <?php if ($fullOk): ?>
            ✓ Connexion via <code>connectDatabase()</code> OK. Vous pouvez vous <a href="login.php">connecter</a>.<br>
            <small>Comptes par défaut (si base créée par l’app) : <code>superadmin@acad.org</code> / <code>SuperAdmin2024!</code> ou <code>admin@acad.org</code> / <code>Admin123!</code></small>
        <?php else: ?>
            ✗ Échec <code>connectDatabase()</code> ou requête test.
            <?php if (!empty($lastError)): ?><br><small><?php echo htmlspecialchars($lastError); ?></small><?php endif; ?>
            <?php if (!empty($directOk)): ?>
                <p><a href="check_db.php?fix_users=1">→ Réparer les tables (créer <code>users</code> + comptes par défaut)</a></p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <p><a href="login.php">→ Page de connexion</a> &nbsp;|&nbsp; <a href="install.php">Installation</a> &nbsp;|&nbsp; <a href="index.php">Accueil</a></p>
</body>
</html>
