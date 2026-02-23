<?php
/**
 * Point d'entrée unique pour le téléchargement du rapport financier.
 * Aucun HTML : uniquement en-têtes + contenu du fichier puis exit.
 * Utilisé par : formulaire rapport → JS construit l'URL → window.location.href = cet script?paramètres
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/includes/security_helper.php';

// Auth : doivent être connectés et avoir un rôle autorisé
$ok = isset($_SESSION['user_id'], $_SESSION['logged_in'])
    && $_SESSION['logged_in'] === true
    && in_array($_SESSION['user_role'] ?? '', ['super-admin', 'admin', 'fidele'], true);

if (!$ok) {
    header('HTTP/1.1 403 Forbidden');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Accès refusé.';
    exit;
}

$db = connectDatabase();
if (!$db) {
    header('HTTP/1.1 500 Internal Server Error');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Erreur base de données.';
    exit;
}

// Paramètres GET uniquement (pas de POST)
$year   = isset($_GET['year'])   ? (int) $_GET['year']   : (int) date('Y');
$format = isset($_GET['format']) ? preg_replace('/[^a-z]/', '', (string) $_GET['format']) : 'txt';
$report_type = isset($_GET['report_type']) ? preg_replace('/[^a-z_-]/', '', (string) $_GET['report_type']) : 'annual';

if (!in_array($format, ['txt', 'csv', 'pdf'], true)) {
    $format = 'txt';
}

$periodOptions = [];
if (!empty($_GET['quarter'])) {
    $periodOptions['quarter'] = (int) $_GET['quarter'];
}
if (!empty($_GET['month'])) {
    $periodOptions['month'] = (int) $_GET['month'];
}
if (!empty($_GET['start_date'])) {
    $periodOptions['startDate'] = (string) $_GET['start_date'];
}
if (!empty($_GET['end_date'])) {
    $periodOptions['endDate'] = (string) $_GET['end_date'];
}

$user_id  = (int) $_SESSION['user_id'];
$user_role = (string) ($_SESSION['user_role'] ?? 'adherent');

$reportFile = __DIR__ . '/modules/reports/report_financial_functions.php';
if (!is_file($reportFile)) {
    header('HTTP/1.1 500 Internal Server Error');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Module rapport introuvable.';
    exit;
}

require_once $reportFile;

$text_content = reportFinancialGenerateLocal($db, $year, $report_type, $periodOptions, $user_id, $user_role);
$filename     = 'rapport_financier_' . $year . '.' . ($format === 'csv' ? 'csv' : ($format === 'pdf' ? 'pdf' : 'txt'));
$content_type = 'text/plain; charset=utf-8';
$out          = $text_content;

if ($format === 'csv') {
    $structured = function_exists('reportFinancialGetStructuredData')
        ? reportFinancialGetStructuredData($db, $year, $report_type, $periodOptions, $user_id, $user_role)
        : null;
    if ($structured && function_exists('reportFinancialToCSVStructured')) {
        $out = reportFinancialToCSVStructured($structured);
    } else {
        $out = reportFinancialToCSV($text_content);
    }
    $out = "\xEF\xBB\xBF" . $out;
    $content_type = 'text/csv; charset=utf-8';
} elseif ($format === 'pdf') {
    $structured = function_exists('reportFinancialGetStructuredData')
        ? reportFinancialGetStructuredData($db, $year, $report_type, $periodOptions, $user_id, $user_role)
        : null;
    $pdf_result = $structured
        ? reportFinancialToPDF($structured, $year, $report_type, $periodOptions, $text_content)
        : reportFinancialToPDF($text_content, $year, $report_type, $periodOptions);
    if (!empty($pdf_result['format']) && $pdf_result['format'] === 'pdf' && !empty($pdf_result['content'])) {
        $out          = base64_decode($pdf_result['content'], true);
        $content_type = 'application/pdf';
        $filename     = $pdf_result['filename'] ?? $filename;
    }
}

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: ' . $content_type);
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
echo $out;
exit;
