<?php
/**
 * Export d'une activité au format iCalendar (.ics) pour Google Calendar / Outlook.
 * GET: id= (activite_id)
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/includes/security_helper.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header('HTTP/1.0 400 Bad Request');
    exit('Paramètre id requis.');
}

$db = connectDatabase();
if (!$db) {
    header('HTTP/1.0 500 Internal Server Error');
    exit;
}

$stmt = $db->prepare("SELECT id, titre, description, type, date_debut, date_fin, lieu FROM activites WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    header('HTTP/1.0 404 Not Found');
    exit('Activité introuvable.');
}

$title = $row['titre'];
$desc = trim($row['description'] ?? '');
$location = trim($row['lieu'] ?? '');
$start = $row['date_debut'];
$end = $row['date_fin'];

$formatIcsDate = function($dt) {
    return date('Ymd\THis', strtotime($dt));
};
$startIcs = $formatIcsDate($start);
$endIcs = $end ? $formatIcsDate($end) : $startIcs;

$uid = 'acad-activite-' . $id . '@' . (parse_url(defined('APP_URL') ? APP_URL : 'localhost', PHP_URL_HOST) ?: 'acad');
$summary = str_replace(["\r", "\n"], ['', ' '], $title);
$description = str_replace(["\r", "\n"], ["", "\\n"], $desc);
$locationEsc = str_replace(["\r", "\n"], ['', ' '], $location);

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="acad-activite-' . $id . '.ics"');

echo "BEGIN:VCALENDAR\r\n";
echo "VERSION:2.0\r\n";
echo "PRODID:-//ACAD Association//FR\r\n";
echo "CALSCALE:GREGORIAN\r\n";
echo "BEGIN:VEVENT\r\n";
echo "UID:" . $uid . "\r\n";
echo "DTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\n";
echo "DTSTART:" . $startIcs . "\r\n";
echo "DTEND:" . $endIcs . "\r\n";
echo "SUMMARY:" . $summary . "\r\n";
if ($description !== '') echo "DESCRIPTION:" . $description . "\r\n";
if ($locationEsc !== '') echo "LOCATION:" . $locationEsc . "\r\n";
echo "END:VEVENT\r\n";
echo "END:VCALENDAR\r\n";
