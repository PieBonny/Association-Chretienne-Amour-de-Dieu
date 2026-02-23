<?php
// login.php - VERSION COMPLÈTE ET FONCTIONNELLE
// display_errors / error_reporting gérés par config.php (APP_ENV)

// Inclure config puis base (config charge .env et définit display_errors)
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/includes/security.php'; // Pour checkLoginAttempts, recordFailedLogin, resetLoginAttempts
require_once __DIR__ . '/includes/security_helper.php';

// Démarrer la session si pas déjà fait (config peut l'avoir fait)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Rediriger si déjà connecté
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header('Location: dashboard.php');
    exit();
}

// Variables pour les messages
$error = '';
$success = '';

if (isset($_SESSION['error_message'])) {
    $error = (string) $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Traitement des messages GET
if (isset($_GET['logout']) && $_GET['logout'] == 'true') {
    $success = 'Déconnexion réussie.';
}

if (isset($_GET['session_expired']) && $_GET['session_expired'] == 'true') {
    $error = 'Votre session a expiré. Veuillez vous reconnecter.';
}

if (isset($_GET['timeout']) && $_GET['timeout'] == '1') {
    $error = $error ?: 'Votre session a expiré. Veuillez vous reconnecter.';
}

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitizer les entrées
    $email = sanitizeInput($_POST['email'] ?? '', 'email');
    $password = $_POST['password'] ?? ''; // Ne pas sanitizer le mot de passe
    $remember = isset($_POST['remember']);
    
    // Validation avec validateInputWithRules
    $emailValidation = validateInputWithRules($email, [
        'required' => true,
        'email' => true,
        'max_length' => 255
    ]);
    
    $passwordValidation = validateInputWithRules($password, [
        'required' => true,
        'min_length' => 1
    ]);
    
    // Vérifier les tentatives de connexion (protection brute force)
    if ($email && function_exists('checkLoginAttempts')) {
        $loginCheck = checkLoginAttempts($email);
        if (!$loginCheck['allowed']) {
            $error = $loginCheck['message'] ?? 'Trop de tentatives de connexion. Veuillez réessayer plus tard.';
        }
    }
    
    // Validation
    if (!$emailValidation['valid']) {
        $error = implode(', ', $emailValidation['errors']);
    } elseif (!$passwordValidation['valid']) {
        $error = implode(', ', $passwordValidation['errors']);
    } elseif (empty($email) || empty($password)) {
        $error = 'Veuillez remplir tous les champs.';
    } elseif (function_exists('checkRateLimit') && !checkRateLimit('login', 30, 3600)) {
        $error = 'Trop de tentatives de connexion. Réessayez dans une heure.';
    } else {
        try {
            // Connexion à la base
            $db = connectDatabase();
            
            if (!$db) {
                throw new Exception('Erreur de connexion à la base de données.');
            }
            
            // Rechercher l'utilisateur (photo_profil pour la session / dashboard)
            $sql = "SELECT id, nom, email, password, role, status, telephone, adresse, photo_profil 
                    FROM users 
                    WHERE email = ? 
                    LIMIT 1";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Vérifier le statut du compte
                if ($user['status'] !== 'actif') {
                    $error = 'Votre compte est désactivé. Contactez l\'administrateur.';
                } 
                // Vérifier le mot de passe
                elseif (password_verify($password, $user['password'])) {
                    // Connexion réussie
                    
                    // Régénérer l'ID de session pour éviter la fixation de session
                    // Important : doit être fait AVANT de définir les variables de session
                    if (session_status() === PHP_SESSION_ACTIVE) {
                        session_regenerate_id(true);
                    }
                    
                    // Mettre à jour la session (toutes les clés attendues par le dashboard)
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_nom'] = $user['nom'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['user_telephone'] = $user['telephone'] ?? '';
                    $_SESSION['user_adresse'] = $user['adresse'] ?? '';
                    $_SESSION['user_photo'] = $user['photo_profil'] ?? '';
                    $_SESSION['logged_in'] = true;
                    $_SESSION['login_time'] = time();
                    $_SESSION['login_ip'] = $_SERVER['REMOTE_ADDR'];
                    
                    // Réinitialiser les tentatives de connexion en cas de succès
                    if (function_exists('resetLoginAttempts')) {
                        resetLoginAttempts($email);
                    }
                    
                    // Mettre à jour la dernière connexion
                    $update_sql = "UPDATE users SET last_login = NOW() WHERE id = ?";
                    $update_stmt = $db->prepare($update_sql);
                    $update_stmt->execute([$user['id']]);
                    
                    // Gestion du "Se souvenir de moi"
                    if ($remember) {
                        $token = bin2hex(random_bytes(32));
                        $expire = time() + (30 * 24 * 60 * 60); // 30 jours
                        
                        $token_sql = "UPDATE users SET remember_token = ? WHERE id = ?";
                        $token_stmt = $db->prepare($token_sql);
                        $token_stmt->execute([$token, $user['id']]);
                        
                        // Définir le cookie
                        setcookie('acad_token', $token, $expire, '/', '', false, true);
                    }
                    
                    // Redirection vers le dashboard
                    header('Location: dashboard.php');
                    exit();
                    
                } else {
                    // Enregistrer la tentative échouée
                    if ($email && function_exists('recordFailedLogin')) {
                        recordFailedLogin($email);
                    }
                    $error = 'Email ou mot de passe incorrect.';
                }
            } else {
                // Enregistrer la tentative échouée même si l'utilisateur n'existe pas
                // (pour ne pas révéler qu'un email existe ou non)
                if ($email && function_exists('recordFailedLogin')) {
                    recordFailedLogin($email);
                }
                $error = 'Email ou mot de passe incorrect.';
            }
            
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            error_log("Login error: " . $msg . " [" . $e->getFile() . ":" . $e->getLine() . "]");
            if ($msg === 'Erreur de connexion à la base de données.') {
                $error = $msg;
                if (function_exists('getLastDbError')) {
                    $extra = getLastDbError();
                    if ($extra !== '' && defined('APP_ENV') && APP_ENV === 'development') {
                        $error .= ' Détail : ' . $extra;
                    }
                }
            } elseif (defined('APP_ENV') && APP_ENV === 'development') {
                $error = 'Erreur : ' . $msg;
            } else {
                $error = 'Une erreur est survenue. Veuillez réessayer.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - ACAD Association</title>
    <meta name="description" content="Connectez-vous à votre espace membre ACAD Association. Accédez au tableau de bord, à la messagerie et aux activités.">
    <meta property="og:title" content="Connexion - ACAD Association">
    <meta property="og:description" content="Connectez-vous à votre espace membre ACAD Association.">
    <meta property="og:url" content="<?php echo escapeHtmlAttr(defined('APP_URL') ? APP_URL . '/login.php' : ''); ?>">
    <meta property="og:type" content="website">
    <?php if (defined('APP_URL') && APP_URL !== ''): ?><link rel="canonical" href="<?php echo escapeHtmlAttr(APP_URL . '/login.php'); ?>"><?php endif; ?>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/acad-base.css">
    <link rel="stylesheet" href="assets/css/acad-style.css">
    <link rel="stylesheet" href="assets/css/acad-login.css">
    <style>
        /* ============================================
           LOGIN.PHP - DESIGN MODERNE LUXEMBOURG
           Couleurs: Rouge #ED2939, Blanc, Bleu Ciel #87CEEB/#00A1DE, Or #D4AF37
           ============================================ */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', sans-serif;
            background: linear-gradient(135deg, #F8F9FA 0%, #FFFFFF 50%, #F0F4F8 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }
        
        /* Arrière-plan animé avec couleurs du Luxembourg */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 20%, rgba(237, 41, 57, 0.06) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(135, 206, 235, 0.08) 0%, transparent 50%),
                radial-gradient(circle at 50% 50%, rgba(212, 175, 55, 0.04) 0%, transparent 60%),
                linear-gradient(135deg, rgba(255, 255, 255, 0.9) 0%, rgba(240, 248, 255, 0.9) 100%);
            pointer-events: none;
            z-index: 0;
            animation: backgroundPulse 15s ease-in-out infinite;
        }
        
        @keyframes backgroundPulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.95; }
        }
        
        body::after {
            content: '';
            position: fixed;
            top: -30%;
            right: -10%;
            width: 800px;
            height: 800px;
            background: radial-gradient(circle, rgba(135, 206, 235, 0.1) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            animation: floatCircle 20s ease-in-out infinite;
        }
        
        @keyframes floatCircle {
            0%, 100% { transform: translate(0, 0) scale(1) rotate(0deg); }
            50% { transform: translate(-30px, 30px) scale(1.1) rotate(180deg); }
        }
        
        /* Bouton retour – texte lisible sur fond clair */
        .back-home {
            position: fixed;
            top: 30px;
            left: 30px;
            color: #1a1a1a;
            text-decoration: none;
            font-size: 1rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: #FFFFFF;
            padding: 12px 20px;
            border-radius: 12px;
            border: 2px solid #D4AF37;
            box-shadow: 
                0 4px 12px rgba(0, 0, 0, 0.08),
                0 2px 4px rgba(212, 175, 55, 0.2);
            z-index: 1000;
            backdrop-filter: blur(10px);
        }
        
        .back-home i {
            color: #87CEEB;
            transition: transform 0.3s ease;
        }
        
        .back-home:hover {
            background: linear-gradient(135deg, #FFFFFF 0%, #F8F9FA 100%);
            transform: translateY(-2px);
            box-shadow: 
                0 8px 24px rgba(0, 0, 0, 0.12),
                0 4px 8px rgba(212, 175, 55, 0.3);
            border-color: #87CEEB;
        }
        
        .back-home:hover i {
            transform: translateX(-3px);
            color: #00A1DE;
        }
        
        /* Container principal */
        .container {
            width: 100%;
            max-width: 1200px;
            display: flex;
            flex-direction: column;
            gap: 40px;
            position: relative;
            z-index: 1;
        }
        
        /* En-tête */
        .header {
            text-align: center;
            color: #1A1A1A;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }
        
        .logo {
            font-size: 4rem;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #ED2939 0%, #87CEEB 50%, #00A1DE 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            filter: drop-shadow(0 4px 12px rgba(135, 206, 235, 0.3));
            animation: logoFloat 4s ease-in-out infinite;
            display: inline-block;
        }
        
        @keyframes logoFloat {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-8px) scale(1.02); }
        }
        
        .title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: #1A1A1A;
            letter-spacing: -0.5px;
            line-height: 1.2;
        }
        
        .title::after {
            content: '';
            display: block;
            width: 80px;
            height: 4px;
            background: linear-gradient(90deg, #ED2939, #87CEEB, #D4AF37);
            margin: 15px auto 0;
            border-radius: 2px;
        }
        
        .subtitle {
            font-size: 1.1rem;
            color: #374151;
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.7;
            font-weight: 500;
        }
        
        .skip-to-content { position: absolute; top: -100px; left: 10px; padding: 10px 16px; background: #2C5F7C; color: #fff; text-decoration: none; font-weight: 600; border-radius: 6px; z-index: 10000; transition: top 0.2s; }
        .skip-to-content:focus { top: 10px; outline: 2px solid #00a1de; outline-offset: 2px; }
        
        .login-wrapper {
            display: flex;
            justify-content: center;
            gap: 30px;
            align-items: flex-start;
        }
        
        .login-card {
            background: #FFFFFF;
            border-radius: 24px;
            padding: 40px 35px;
            width: 100%;
            max-width: 420px;
            box-shadow: 
                0 25px 70px rgba(0, 0, 0, 0.08),
                0 10px 30px rgba(0, 0, 0, 0.05),
                0 0 0 1px rgba(212, 175, 55, 0.15),
                inset 0 1px 0 rgba(255, 255, 255, 0.9);
            animation: slideUp 0.6s cubic-bezier(0.4, 0, 0.2, 1);
            border: 2px solid #D4AF37;
            position: relative;
            overflow: hidden;
            flex-shrink: 0;
        }
        
        /* Sidebar d'informations */
        .info-sidebar {
            width: 100%;
            max-width: 480px;
            display: flex;
            flex-direction: column;
            gap: 30px;
        }
        
        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(90deg, 
                #ED2939 0%, 
                #ED2939 33.33%, 
                #FFFFFF 33.33%, 
                #FFFFFF 66.66%, 
                #87CEEB 66.66%, 
                #87CEEB 100%);
            border-radius: 24px 24px 0 0;
        }
        
        .login-card::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(135, 206, 235, 0.05) 0%, transparent 70%);
            pointer-events: none;
            animation: cardGlow 8s ease-in-out infinite;
        }
        
        @keyframes cardGlow {
            0%, 100% {
                opacity: 0.5;
                transform: rotate(0deg);
            }
            50% {
                opacity: 0.8;
                transform: rotate(180deg);
            }
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .card-title {
            color: #1A1A1A;
            font-size: 1.75rem;
            margin-bottom: 28px;
            text-align: center;
            font-weight: 700;
            font-family: 'Playfair Display', 'Georgia', serif;
            position: relative;
            padding-bottom: 18px;
        }
        
        .card-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 50px;
            height: 3px;
            background: linear-gradient(90deg, transparent, #D4AF37, transparent);
            border-radius: 2px;
        }
        
        .card-title i {
            color: #87CEEB;
            margin-right: 10px;
            font-size: 1.6rem;
        }
        
        /* Alertes */
        .alert {
            padding: 16px 18px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.95rem;
            border: 2px solid;
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #FFF5F5 0%, #FFEBEB 100%);
            color: #b91c1c;
            font-weight: 600;
            border-color: rgba(237, 41, 57, 0.3);
            box-shadow: 0 2px 8px rgba(237, 41, 57, 0.1);
        }
        
        .alert-danger i {
            color: #ED2939;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #F0FFF4 0%, #E6FFED 100%);
            color: #166534;
            font-weight: 600;
            border-color: rgba(34, 197, 94, 0.3);
            box-shadow: 0 2px 8px rgba(34, 197, 94, 0.1);
        }
        
        .alert-success i {
            color: #22C55E;
        }
        
        /* Formulaire */
        .form-group {
            margin-bottom: 24px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 10px;
            font-weight: 700;
            color: #1a1a1a;
            font-size: 0.95rem;
            letter-spacing: 0.3px;
        }
        
        .input-group {
            position: relative;
        }
        
        .form-control {
            width: 100%;
            padding: 14px 16px 14px 48px;
            border: 2px solid #E2E8F0;
            border-radius: 12px;
            font-size: 0.95rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: #F8F9FA;
            color: #1A1A1A;
            font-weight: 400;
        }
        
        .form-control::placeholder {
            color: #4b5563;
            opacity: 0.9;
        }
        
        .form-control:focus {
            border-color: #87CEEB;
            background: #FFFFFF;
            outline: none;
            box-shadow: 
                0 0 0 4px rgba(135, 206, 235, 0.15),
                0 0 0 1px #D4AF37,
                0 4px 12px rgba(135, 206, 235, 0.2);
            transform: translateY(-2px);
        }
        
        .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #87CEEB;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 1;
        }
        
        .form-control:focus + .input-icon,
        .input-group:focus-within .input-icon {
            color: #00A1DE;
            transform: translateY(-50%) scale(1.1);
        }
        
        /* Groupe remember/forgot */
        .remember-group {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 28px 0;
        }
        
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            color: #374151;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .checkbox-label input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #87CEEB;
        }
        
        .forgot-password {
            color: #87CEEB;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .forgot-password:hover {
            color: #00A1DE;
            text-decoration: underline;
        }
        
        /* Boutons */
        .btn {
            width: 100%;
            padding: 15px 20px;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            position: relative;
            overflow: hidden;
            letter-spacing: 0.3px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #87CEEB 0%, #00A1DE 100%);
            color: #FFFFFF;
            margin-bottom: 16px;
            border: 2px solid #D4AF37;
            box-shadow: 
                0 8px 24px rgba(135, 206, 235, 0.35),
                0 4px 12px rgba(212, 175, 55, 0.25),
                inset 0 1px 0 rgba(255, 255, 255, 0.3);
        }
        
        .btn-primary::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, #00A1DE 0%, #87CEEB 100%);
            opacity: 0;
            transition: opacity 0.4s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 
                0 12px 32px rgba(135, 206, 235, 0.45),
                0 6px 16px rgba(212, 175, 55, 0.35),
                inset 0 1px 0 rgba(255, 255, 255, 0.4);
        }
        
        .btn-primary:hover::before {
            opacity: 1;
        }
        
        .btn-primary:active {
            transform: translateY(-1px);
        }
        
        .btn-primary span,
        .btn-primary i {
            position: relative;
            z-index: 1;
        }
        
        .btn-primary i {
            transition: transform 0.3s ease;
        }
        
        .btn-primary:hover i {
            transform: translateX(4px);
        }
        
        .btn-secondary {
            background: #FFFFFF;
            color: #1A1A1A;
            border: 2px solid #D4AF37;
            box-shadow: 0 2px 8px rgba(212, 175, 55, 0.15);
        }
        
        .btn-secondary:hover {
            background: linear-gradient(135deg, #F8F9FA 0%, #FFFFFF 100%);
            border-color: #87CEEB;
            color: #87CEEB;
            transform: translateY(-2px);
            box-shadow: 
                0 6px 16px rgba(135, 206, 235, 0.25),
                0 2px 8px rgba(212, 175, 55, 0.2);
        }
        
        /* Section À propos de l'Association ACAD – fond clair, texte lisible */
        .association-info {
            padding: 32px;
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
            position: relative;
            overflow: hidden;
        }
        
        .association-info::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #2c5f7c 0%, #00A1DE 100%);
            pointer-events: none;
        }
        
        .association-info h3 {
            color: #1a1a2e;
            margin-bottom: 20px;
            font-size: 1.25rem;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 700;
            position: relative;
            z-index: 1;
            letter-spacing: -0.02em;
        }
        
        .association-info h3 i {
            color: #2c5f7c;
            font-size: 1.35rem;
        }
        
        .info-content {
            position: relative;
            z-index: 1;
        }
        
        .info-content p {
            color: #374151;
            line-height: 1.7;
            margin-bottom: 24px;
            font-size: 0.95rem;
            font-weight: 500;
        }
        
        .info-content p strong {
            color: #1a1a2e;
            font-weight: 700;
        }
        
        .info-features {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
            margin-top: 24px;
        }
        
        .feature-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 16px;
            background: #f8fafc;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            transition: all 0.25s ease;
        }
        
        .feature-item:hover {
            background: #f1f5f9;
            border-color: #2c5f7c;
            box-shadow: 0 2px 12px rgba(44, 95, 124, 0.08);
        }
        
        .feature-item i {
            color: #2c5f7c;
            font-size: 1.2rem;
            width: 28px;
            text-align: center;
        }
        
        .feature-item span {
            color: #1e293b;
            font-size: 0.95rem;
            font-weight: 600;
        }
        
        .card-footer {
            text-align: center;
            margin-top: 32px;
            padding-top: 24px;
            border-top: 2px solid rgba(212, 175, 55, 0.3);
            color: #718096;
            font-size: 0.9rem;
        }
        
        .card-footer p {
            margin-bottom: 8px;
        }
        
        .card-footer a {
            color: #87CEEB;
            text-decoration: none;
            font-weight: 600;
            margin-left: 5px;
            transition: all 0.3s ease;
        }
        
        .card-footer a:hover {
            color: #00A1DE;
            text-decoration: underline;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .login-wrapper {
                flex-direction: column;
                align-items: center;
                gap: 30px;
            }
            
            .info-sidebar {
                max-width: 100%;
            }
        }
        
        @media (max-width: 768px) {
            .back-home {
                top: 20px;
                left: 20px;
                padding: 10px 16px;
                font-size: 0.9rem;
            }
            
            .logo {
                font-size: 3rem;
            }
            
            .title {
                font-size: 2rem;
            }
            
            .title::after {
                width: 60px;
                height: 3px;
            }
            
            .subtitle {
                font-size: 1rem;
                padding: 0 20px;
            }
            
            .login-card {
                padding: 35px 28px;
            }
            
            .card-title {
                font-size: 1.6rem;
            }
            
            .remember-group {
                flex-direction: column;
                align-items: flex-start;
                gap: 16px;
            }
            
            .btn {
                padding: 14px 18px;
                font-size: 0.95rem;
            }
            
            .association-info {
                padding: 24px;
            }
            
            .association-info h3 {
                font-size: 1.2rem;
            }
        }
        
        @media (max-width: 480px) {
            body {
                padding: 15px;
            }
            
            .back-home {
                top: 15px;
                left: 15px;
                padding: 8px 14px;
                font-size: 0.85rem;
            }
            
            .login-card {
                padding: 28px 22px;
            }
            
            .association-info {
                padding: 20px;
            }
        }
    </style>
</head>
<body class="acad-site">
    <a href="#main-login" class="skip-to-content">Aller au formulaire de connexion</a>
    <a href="index.php" class="back-home">
        <i class="fas fa-arrow-left"></i>
        Retour à l'accueil
    </a>
    
    <div class="container">
        <div class="header">
            <div class="logo">
                <i class="fas fa-church"></i>
            </div>
            <h1 class="title">Association ACAD</h1>
            <p class="subtitle">Connectez-vous pour accéder à votre espace membre</p>
        </div>
        
        <main id="main-login" class="login-wrapper" role="main">
            <div class="login-card">
                <h2 class="card-title" id="login-heading">
                    <i class="fas fa-sign-in-alt"></i> Connexion
                </h2>
                
                <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo escapeHtml($error ?? ''); ?>
                </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo escapeHtml($success ?? ''); ?>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="" aria-labelledby="login-heading">
                    <div class="form-group">
                        <label class="form-label" for="login-email">Adresse Email</label>
                        <div class="input-group">
                            <i class="fas fa-envelope input-icon"></i>
                            <input type="email" name="email" id="login-email" class="form-control" 
                                   value="superadmin@acad.org" 
                                   placeholder="votre.email@exemple.com" required autocomplete="email">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Mot de passe</label>
                        <div class="input-group">
                            <i class="fas fa-lock input-icon" id="passwordToggle"></i>
                            <input type="password" name="password" id="password" 
                                   class="form-control" value="SuperAdmin2024!" placeholder="Votre mot de passe" required autocomplete="current-password">
                        </div>
                    </div>
                    
                    <div class="remember-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="remember" id="remember">
                            <span>Se souvenir de moi</span>
                        </label>
                        <a href="reset_mon_mot_de_passe.php" class="forgot-password">Mot de passe oublié ?</a>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" aria-label="Se connecter">
                        <span><i class="fas fa-sign-in-alt" aria-hidden="true"></i> Se connecter</span>
                    </button>
                    
                    <a href="register.php" class="btn btn-secondary" aria-label="Créer un compte">
                        <i class="fas fa-user-plus" aria-hidden="true"></i> Créer un compte
                    </a>
                </form>
                
                <div class="card-footer">
                    <p>© <?php echo date('Y'); ?> Association ACAD. Tous droits réservés.</p>
                    <p style="margin-top: 10px;">
                        Besoin d'aide ? <a href="mailto:support@acad.org">Contactez le support</a>
                    </p>
                </div>
            </div>
            
            <div class="info-sidebar">
                <div class="association-info">
                    <h3><i class="fas fa-church"></i> À propos de l'Association ACAD</h3>
                    <div class="info-content">
                        <p>
                            <strong>ACAD Luxembourg</strong> est une association religieuse dédiée à la communauté 
                            chrétienne du Luxembourg. Nous œuvrons pour rassembler les fidèles, organiser des activités 
                            spirituelles et créer un environnement bienveillant pour tous.
                        </p>
                        <div class="info-features">
                            <div class="feature-item">
                                <i class="fas fa-praying-hands"></i>
                                <span>Cérémonies religieuses</span>
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-users"></i>
                                <span>Communauté active</span>
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-calendar-alt"></i>
                                <span>Événements réguliers</span>
                            </div>
                            <div class="feature-item">
                                <i class="fas fa-heart"></i>
                                <span>Entraide et solidarité</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Afficher/masquer le mot de passe
        const passwordToggle = document.getElementById('passwordToggle');
        const passwordInput = document.getElementById('password');
        
        passwordToggle.addEventListener('click', function() {
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                passwordToggle.classList.remove('fa-lock');
                passwordToggle.classList.add('fa-unlock');
            } else {
                passwordInput.type = 'password';
                passwordToggle.classList.remove('fa-unlock');
                passwordToggle.classList.add('fa-lock');
            }
        });
        
        // Focus sur le premier champ
        document.querySelector('input[name="email"]').focus();
    });
    </script>
    
    <!-- Script pour forcer l'application du thème Luxembourg -->
    <script src="assets/js/theme-luxembourg-apply.js"></script>
    <?php require_once __DIR__ . '/includes/cookie_consent_banner.php'; ?>
</body>
</html>