<?php
// finances_export.php - Export des données financières

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';

// Vérifier les permissions
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    die('Accès non autorisé');
}

if ($_SESSION['user_role'] !== 'super-admin' && $_SESSION['user_role'] !== 'admin') {
    die('Permissions insuffisantes');
}

try {
    $db = connectDatabase();
    
    // Récupérer toutes les transactions
    $sql = "SELECT f.*, u.nom as user_nom 
            FROM finances f 
            LEFT JOIN users u ON f.user_id = u.id 
            ORDER BY f.date_transaction DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Générer CSV
    $output = fopen('php://output', 'w');
    
    // Entêtes
    fputcsv($output, [
        'ID', 'Date', 'Type', 'Catégorie', 'Montant', 'Description', 
        'Membre', 'Statut', 'Date création'
    ], ';');
    
    // Données
    foreach ($transactions as $transaction) {
        fputcsv($output, [
            $transaction['id'],
            $transaction['date_transaction'],
            $transaction['type_transaction'] === 'entree' ? 'Entrée' : 'Sortie',
            ucfirst($transaction['categorie']),
            number_format($transaction['montant'], 2, ',', ''),
            $transaction['description'],
            $transaction['user_nom'] ?? 'Association',
            $transaction['statut'] === 'confirme' ? 'Confirmé' : 'En attente',
            $transaction['created_at']
        ], ';');
    }
    
    // En-têtes HTTP pour téléchargement
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=acad_finances_' . date('Y-m-d') . '.csv');
    
    fclose($output);
    
} catch (Exception $e) {
    die('Erreur: ' . $e->getMessage());
}
?>