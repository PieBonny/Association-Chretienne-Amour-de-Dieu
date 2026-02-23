<?php
/**
 * Téléchargement sécurisé des pièces jointes des messages
 * Vérifie que l'utilisateur est authentifié et a accès au message.
 */
session_start();

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('HTTP/1.1 403 Forbidden');
    exit('Accès non autorisé.');
}

$message_id = intval($_GET['message_id'] ?? $_POST['message_id'] ?? 0);
if ($message_id <= 0) {
    header('HTTP/1.1 400 Bad Request');
    exit('ID message invalide.');
}

$user_id = $_SESSION['user_id'];
$db = connectDatabase();

if (!$db) {
    header('HTTP/1.1 500 Internal Server Error');
    exit('Erreur de connexion.');
}

$stmt = $db->prepare("SELECT attachment_path FROM messages WHERE id = ? AND (receiver_id = ? OR sender_id = ?)");
$stmt->execute([$message_id, $user_id, $user_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row || empty($row['attachment_path'])) {
    header('HTTP/1.1 404 Not Found');
    exit('Pièce jointe introuvable.');
}

$attachment_path = $row['attachment_path'];

// Sécurité : rejeter path traversal
if (strpos($attachment_path, '..') !== false || preg_match('#^uploads/message_attachments/[a-zA-Z0-9_\-\.]+$#', $attachment_path) !== 1) {
    header('HTTP/1.1 403 Forbidden');
    exit('Chemin invalide.');
}

$full_path = __DIR__ . '/' . $attachment_path;
if (!is_file($full_path)) {
    header('HTTP/1.1 404 Not Found');
    exit('Fichier introuvable.');
}

$filename = basename($full_path);

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
header('Content-Length: ' . filesize($full_path));
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');

readfile($full_path);
exit;
