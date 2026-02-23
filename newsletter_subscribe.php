<?php
/**
 * Inscription à la newsletter (formulaire public).
 * POST: email
 * Réponse: JSON ou redirection selon Accept / demande.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/includes/security_helper.php';

header('Content-Type: application/json; charset=utf-8');

$out = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $out['message'] = 'Méthode non autorisée';
    echo json_encode($out, JSON_UNESCAPED_UNICODE);
    exit;
}

$email = trim($_POST['email'] ?? '');
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $out['message'] = 'Adresse email invalide.';
    echo json_encode($out, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $db = connectDatabase();
    if (!$db) {
        $out['message'] = 'Service temporairement indisponible.';
        echo json_encode($out, JSON_UNESCAPED_UNICODE);
        exit;
    }
    $db->exec("CREATE TABLE IF NOT EXISTS newsletter_subscribers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status VARCHAR(20) DEFAULT 'active',
        UNIQUE KEY uniq_email (email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $stmt = $db->prepare("INSERT INTO newsletter_subscribers (email, status) VALUES (?, 'active') ON DUPLICATE KEY UPDATE status = 'active'");
    $stmt->execute([$email]);
    $out['success'] = true;
    $out['message'] = 'Merci, vous êtes inscrit à notre newsletter.';
} catch (Throwable $e) {
    error_log("Newsletter subscribe: " . $e->getMessage());
    $out['message'] = 'Une erreur est survenue. Réessayez plus tard.';
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
