<?php
/**
 * Configuration centrale ACAD - Tous les fichiers dans le même dossier racine.
 * Charge .env, définit constantes, session, sécurité.
 */
if (isset($_SERVER['PHP_SELF']) && basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    die('Accès direct non autorisé');
}

require_once __DIR__ . '/load_env.php';

if (!function_exists('_env')) {
    function _env($key, $default = '') {
        $v = $_ENV[$key] ?? getenv($key);
        return $v !== false && $v !== '' ? $v : $default;
    }
}

define('APP_NAME', 'ACAD Association');
define('APP_VERSION', '2.0.0');
define('APP_ENV', _env('APP_ENV', 'development'));
define('ENVIRONMENT', APP_ENV);
define('APP_URL', rtrim(_env('APP_URL', 'http://localhost/ACAD-FINAL'), '/'));
define('APP_EMAIL', _env('APP_EMAIL', 'noreply@acad.org'));

if (!defined('DB_HOST')) { define('DB_HOST', _env('DB_HOST', 'localhost')); }
if (!defined('DB_NAME')) { define('DB_NAME', _env('DB_NAME', 'acad_association')); }
if (!defined('DB_USER')) { define('DB_USER', _env('DB_USER', 'root')); }
if (!defined('DB_PASS')) { define('DB_PASS', _env('DB_PASS', '')); }

$isProd = (APP_ENV === 'production');
ini_set('display_errors', $isProd ? '0' : '1');
ini_set('log_errors', '1');
error_reporting($isProd ? E_ALL & ~E_DEPRECATED & ~E_STRICT : E_ALL);
ini_set('memory_limit', '256M');
ini_set('max_execution_time', '300');
ini_set('max_input_time', '300');

// Racine unique : tout le projet dans le même dossier
define('ACAD_ROOT', __DIR__);
define('ROOT_PATH', __DIR__);
define('UPLOAD_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR);

define('SESSION_TIMEOUT', 1800);
define('ROLE_SUPER_ADMIN', 'super-admin');
define('ROLE_ADMIN', 'admin');
define('ROLE_FIDELE', 'fidele');
define('ROLE_ADHERENT', 'adherent');
define('STATUS_ACTIF', 'actif');
define('STATUS_INACTIF', 'inactif');
define('STATUS_SUSPENDU', 'suspendu');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > SESSION_TIMEOUT) {
    session_unset();
    session_destroy();
    $isAjax = !empty($_GET['ajax'])
        || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    if (!$isAjax) {
        header('Location: login.php?timeout=1');
        exit();
    }
}

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    $_SESSION['login_time'] = time();
}

if (!headers_sent()) {
    $securityFile = __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'security.php';
    if (file_exists($securityFile)) {
        require_once $securityFile;
        if (function_exists('setSecurityHeaders')) {
            setSecurityHeaders();
        }
    }
}
