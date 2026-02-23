<?php
// VERSION FINALE : Désactiver TOUT gestionnaire AVANT TOUT
@restore_exception_handler();
@restore_error_handler();
@ini_set('display_errors', '0');
@error_reporting(0);

// Inclure le helper de sécurité
require_once __DIR__ . '/includes/security_helper.php';

// Code
$c = isset($_GET['code']) && is_numeric($_GET['code']) ? (int)$_GET['code'] : 500;
if ($c < 400 || $c > 599) $c = 500;

// Data
$d = [
    400 => ['t'=>'Requête invalide','m'=>'La requête est invalide.','i'=>'fa-exclamation-triangle'],
    401 => ['t'=>'Accès non autorisé','m'=>'Vous devez être connecté.','i'=>'fa-lock'],
    403 => ['t'=>'Accès interdit','m'=>'Accès interdit.','i'=>'fa-ban'],
    404 => ['t'=>'Page introuvable','m'=>'Page introuvable.','i'=>'fa-search'],
    500 => ['t'=>'Erreur serveur','m'=>'Une erreur est survenue.','i'=>'fa-server'],
    503 => ['t'=>'Service indisponible','m'=>'Service indisponible.','i'=>'fa-tools']
];
$i = isset($d[$c]) ? $d[$c] : $d[500];

// HTTP
if (function_exists('http_response_code')) @http_response_code($c);

// Escape (utilise escapeHtml du security_helper)
function e($s) { return escapeHtml($s ?? ''); }
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title><?php echo e($i['t']); ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box}body{font-family:Arial,sans-serif;background:#F8F9FA;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}.c{max-width:600px;width:100%;background:#FFF;padding:40px;border-radius:20px;border:2px solid #D4AF37;box-shadow:0 10px 30px rgba(0,0,0,0.1);text-align:center}.i{font-size:4rem;color:#87CEEB;margin-bottom:20px}.n{font-size:5rem;font-weight:bold;color:#1A1A1A;margin:20px 0}.h{font-size:2rem;color:#1A1A1A;margin:20px 0}.p{font-size:1.1rem;color:#666;margin:20px 0;line-height:1.6}.a{margin-top:30px}.b{display:inline-block;padding:12px 24px;margin:10px;text-decoration:none;border-radius:8px;border:2px solid #D4AF37;transition:all 0.3s}.b1{background:linear-gradient(135deg,#87CEEB,#00A1DE);color:#FFF}.b1:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(135,206,235,0.3)}.b2{background:#FFF;color:#1A1A1A}.b2:hover{background:#F8F9FA}
</style>
</head><body>
<div class="c">
<div class="i"><i class="fas <?php echo e($i['i']); ?>"></i></div>
<div class="n"><?php echo $c; ?></div>
<h1 class="h"><?php echo e($i['t']); ?></h1>
<p class="p"><?php echo e($i['m']); ?></p>
<div class="a">
<a href="index.php" class="b b1"><i class="fas fa-home"></i> Accueil</a>
<a href="login.php" class="b b2"><i class="fas fa-sign-in-alt"></i> Connexion</a>
</div>
</div>
</body></html>
