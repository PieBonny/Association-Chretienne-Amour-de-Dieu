<?php
// register.php - Page d'inscription complète

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/security_helper.php';
// Session et display_errors gérés par config.php

// Rediriger si déjà connecté
if (isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';
$form_data = [];

// Inclure la configuration de la base de données
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/includes/permissions_helper.php';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitizer les entrées
    $form_data = [
        'nom' => sanitizeInput($_POST['nom'] ?? '', 'string'),
        'email' => sanitizeInput($_POST['email'] ?? '', 'email'),
        'password' => $_POST['password'] ?? '', // Ne pas sanitizer le mot de passe
        'confirm_password' => $_POST['confirm_password'] ?? '',
        'telephone' => sanitizeInput($_POST['telephone'] ?? '', 'string'),
        'role' => 'membre' // Par défaut
    ];
    
    // Validation avec validateInput
    $errors = [];
    
    // Validation du nom
    $nomValidation = validateInputWithRules($form_data['nom'], [
        'required' => true,
        'min_length' => 2,
        'max_length' => 100
    ]);
    if (!$nomValidation['valid']) {
        $errors = array_merge($errors, $nomValidation['errors']);
    }
    
    // Validation de l'email
    $emailValidation = validateInputWithRules($form_data['email'], [
        'required' => true,
        'email' => true,
        'max_length' => 255
    ]);
    if (!$emailValidation['valid']) {
        $errors = array_merge($errors, $emailValidation['errors']);
    }
    
    // Validation du mot de passe
    $passwordValidation = validateInputWithRules($form_data['password'], [
        'required' => true,
        'min_length' => 6,
        'max_length' => 128
    ]);
    if (!$passwordValidation['valid']) {
        $errors = array_merge($errors, $passwordValidation['errors']);
    }
    
    // Vérifier que les mots de passe correspondent
    if ($form_data['password'] !== $form_data['confirm_password']) {
        $errors[] = 'Les mots de passe ne correspondent pas.';
    }
    
    // Validation du téléphone (optionnel)
    if (!empty($form_data['telephone'])) {
        $phoneValidation = validateInputWithRules($form_data['telephone'], [
            'required' => false,
            'min_length' => 8,
            'max_length' => 20,
            'pattern' => '/^[0-9+\s\-()]+$/',
            'pattern_error' => 'Format de téléphone invalide'
        ]);
        if (!$phoneValidation['valid']) {
            $errors = array_merge($errors, $phoneValidation['errors']);
        }
    }
    
    if (empty($errors)) {
        try {
            $db = connectDatabase();
            
            // Vérifier si l'email existe déjà
            $check_sql = "SELECT id FROM users WHERE email = ?";
            $check_stmt = $db->prepare($check_sql);
            $check_stmt->execute([$form_data['email']]);
            
            if ($check_stmt->fetch()) {
                $error = 'Cet email est déjà utilisé.';
            } else {
                // Hasher le mot de passe
                $hashed_password = password_hash($form_data['password'], PASSWORD_DEFAULT);
                $default_role_id = getDefaultCustomRoleId($db);
                
                // Insérer le nouvel utilisateur (custom_role_id si rôle par défaut défini)
                if ($default_role_id) {
                    $insert_sql = "INSERT INTO users 
                                  (nom, email, password, role, status, telephone, created_at, custom_role_id) 
                                  VALUES (?, ?, ?, ?, 'actif', ?, NOW(), ?)";
                    $insert_stmt = $db->prepare($insert_sql);
                    $result = $insert_stmt->execute([
                        $form_data['nom'],
                        $form_data['email'],
                        $hashed_password,
                        $form_data['role'],
                        $form_data['telephone'],
                        $default_role_id
                    ]);
                } else {
                    $insert_sql = "INSERT INTO users 
                                  (nom, email, password, role, status, telephone, created_at) 
                                  VALUES (?, ?, ?, ?, 'actif', ?, NOW())";
                    $insert_stmt = $db->prepare($insert_sql);
                    $result = $insert_stmt->execute([
                        $form_data['nom'],
                        $form_data['email'],
                        $hashed_password,
                        $form_data['role'],
                        $form_data['telephone']
                    ]);
                }
                
                if ($result) {
                    // Log de sécurité pour l'inscription
                    if (function_exists('logSecurityEvent')) {
                        logSecurityEvent('user_registration', [
                            'user_id' => $db->lastInsertId(),
                            'email' => $form_data['email'],
                            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
                        ]);
                    }
                    
                    $user_id = $db->lastInsertId();
                    
                    // Créer la session automatiquement
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['user_nom'] = $form_data['nom'];
                    $_SESSION['user_email'] = $form_data['email'];
                    $_SESSION['user_role'] = $form_data['role'];
                    $_SESSION['logged_in'] = true;
                    $_SESSION['login_time'] = time();
                    
                    $success = 'Inscription réussie ! Redirection vers votre espace personnel...';
                    
                    // Redirection après 2 secondes
                    header('refresh:2;url=dashboard.php');
                } else {
                    $error = 'Erreur lors de l\'inscription. Veuillez réessayer.';
                }
            }
        } catch (Exception $e) {
            $error = 'Une erreur technique est survenue : ' . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - ACAD Association</title>
    <meta name="description" content="Inscrivez-vous à l'association ACAD Luxembourg. Créez votre compte pour accéder à l'espace membre, aux activités et à la messagerie.">
    <meta property="og:title" content="Inscription - ACAD Association">
    <meta property="og:description" content="Inscrivez-vous à l'association ACAD Luxembourg et accédez à votre espace membre.">
    <meta property="og:url" content="<?php echo defined('APP_URL') ? htmlspecialchars(APP_URL . '/register.php', ENT_QUOTES, 'UTF-8') : ''; ?>">
    <meta property="og:type" content="website">
    <?php if (defined('APP_URL') && APP_URL !== ''): ?><link rel="canonical" href="<?php echo htmlspecialchars(APP_URL . '/register.php', ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/acad-style.css">
    <style>
        /* Styles spécifiques pour register.php avec couleurs ACAD/Luxembourg */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #2a2a2a 0%, #C5323A 50%, #5BA3C7 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            display: flex;
            flex-direction: column;
            gap: 30px;
        }
        
        /* Header */
        .header {
            text-align: center;
            color: white;
        }
        
        .back-home {
            position: absolute;
            top: 30px;
            left: 30px;
            color: white;
            text-decoration: none;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.1);
            padding: 10px 20px;
            border-radius: 50px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            z-index: 1000;
        }
        
        .back-home:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }
        
        .skip-to-content { position: absolute; top: -100px; left: 10px; padding: 10px 16px; background: #2C5F7C; color: #fff; text-decoration: none; font-weight: 600; border-radius: 6px; z-index: 10000; transition: top 0.2s; }
        .skip-to-content:focus { top: 10px; outline: 2px solid #00a1de; outline-offset: 2px; }
        
        .logo {
            font-size: 3rem;
            margin-bottom: 10px;
        }
        
        .title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .subtitle {
            font-size: 1.2rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }
        
        /* Carte d'inscription */
        .register-wrapper {
            display: flex;
            justify-content: center;
        }
        
        .register-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.5s ease;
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
            color: #2c3e50;
            font-size: 1.8rem;
            margin-bottom: 30px;
            text-align: center;
        }
        
        /* Messages */
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .alert-danger {
            background: #fee;
            color: #c33;
            border-left: 4px solid #c33;
        }
        
        .alert-success {
            background: #d4f8e8;
            color: #0a7c4d;
            border-left: 4px solid #0a7c4d;
        }
        
        /* Form */
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
            font-size: 1rem;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .password-strength {
            margin-top: 5px;
            font-size: 0.9rem;
        }
        
        .strength-bar {
            height: 5px;
            background: #eee;
            border-radius: 3px;
            margin-top: 5px;
            overflow: hidden;
        }
        
        .strength-fill {
            height: 100%;
            width: 0%;
            background: #e74c3c;
            transition: all 0.3s ease;
        }
        
        .strength-fill.weak { background: #e74c3c; width: 25%; }
        .strength-fill.fair { background: #f39c12; width: 50%; }
        .strength-fill.good { background: #3498db; width: 75%; }
        .strength-fill.strong { background: #2ecc71; width: 100%; }
        
        /* Checkbox */
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            cursor: pointer;
        }
        
        .checkbox-label input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        /* Boutons */
        .btn {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #C5323A 0%, #5BA3C7 100%);
            color: white;
            margin-bottom: 15px;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(239, 51, 64, 0.4);
        }
        
        .btn-secondary {
            background: #f8f9fa;
            color: #2c3e50;
            border: 2px solid #e0e0e0;
        }
        
        .btn-secondary:hover {
            background: #e9ecef;
            border-color: #3498db;
            color: #3498db;
        }
        
        /* Avantages */
        .benefits {
            margin-top: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 12px;
        }
        
        .benefits h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 1.2rem;
        }
        
        .benefits ul {
            list-style: none;
            padding-left: 0;
        }
        
        .benefits li {
            padding: 8px 0;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #555;
        }
        
        .benefits li i {
            color: #2ecc71;
        }
        
        /* Footer */
        .card-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            color: #7f8c8d;
        }
        
        .card-footer a {
            color: #3498db;
            text-decoration: none;
            font-weight: 600;
            margin-left: 5px;
        }
        
        .card-footer a:hover {
            text-decoration: underline;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .back-home {
                top: 20px;
                left: 20px;
                padding: 8px 16px;
                font-size: 1rem;
            }
            
            .title {
                font-size: 2rem;
            }
            
            .subtitle {
                font-size: 1rem;
            }
            
            .register-card {
                padding: 30px 25px;
            }
        }
        
        @media (max-width: 480px) {
            body {
                padding: 15px;
            }
            
            .back-home {
                top: 15px;
                left: 15px;
                padding: 6px 12px;
                font-size: 0.9rem;
            }
            
            .title {
                font-size: 1.8rem;
                margin-top: 40px;
            }
        }
    </style>
</head>
<body>
    <a href="#main-register" class="skip-to-content">Aller au formulaire d'inscription</a>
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
            <p class="subtitle">Rejoignez notre communauté de fidèles</p>
        </div>
        
        <main id="main-register" class="register-wrapper" role="main">
            <div class="register-card">
                <h2 class="card-title" id="register-heading">
                    <i class="fas fa-user-plus" aria-hidden="true"></i> Créer un compte
                </h2>
                
                <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="registerForm" aria-labelledby="register-heading">
                    <div class="form-group">
                        <label class="form-label">Nom complet *</label>
                        <input type="text" name="nom" class="form-control" 
                               value="<?php echo escapeHtmlAttr($form_data['nom'] ?? ''); ?>" 
                               placeholder="Votre nom et prénom" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Adresse Email *</label>
                        <input type="email" name="email" class="form-control" 
                               value="<?php echo escapeHtmlAttr($form_data['email'] ?? ''); ?>" 
                               placeholder="votre.email@exemple.com" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Téléphone (optionnel)</label>
                        <input type="tel" name="telephone" class="form-control" 
                               value="<?php echo escapeHtmlAttr($form_data['telephone'] ?? ''); ?>" 
                               placeholder="Votre numéro de téléphone">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Mot de passe *</label>
                        <input type="password" name="password" id="password" class="form-control" 
                               placeholder="Au moins 6 caractères" required minlength="6">
                        <div class="password-strength">
                            <div id="strengthText" style="color: #7f8c8d;"></div>
                            <div class="strength-bar">
                                <div class="strength-fill" id="strengthBar"></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Confirmer le mot de passe *</label>
                        <input type="password" name="confirm_password" id="confirmPassword" 
                               class="form-control" placeholder="Retapez votre mot de passe" required>
                        <div id="passwordMatch" style="margin-top: 5px; font-size: 0.9rem;"></div>
                    </div>
                    
                    <label class="checkbox-label" style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer; margin-bottom: 20px;">
                        <input type="checkbox" name="accept_terms" required style="margin-top: 4px; flex-shrink: 0;">
                        <span style="font-size: 0.95rem; line-height: 1.5; color: #374151;">
                            J'accepte les <a href="conditions-utilisation.php" target="_blank" rel="noopener noreferrer" style="color: #2c5f7c; font-weight: 600; text-decoration: underline;">conditions d'utilisation</a> et la <a href="politique-confidentialite.php" target="_blank" rel="noopener noreferrer" style="color: #2c5f7c; font-weight: 600; text-decoration: underline;">politique de confidentialité</a> de l'association ACAD.
                        </span>
                    </label>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> S'inscrire
                    </button>
                    
                    <a href="login.php" class="btn btn-secondary">
                        <i class="fas fa-sign-in-alt"></i> J'ai déjà un compte
                    </a>
                </form>
                
                <!-- Avantages -->
                <div class="benefits">
                    <h3><i class="fas fa-star"></i> Avantages de l'inscription</h3>
                    <ul>
                        <li><i class="fas fa-check"></i> Accès à votre espace personnel</li>
                        <li><i class="fas fa-check"></i> Gestion de vos contributions</li>
                        <li><i class="fas fa-check"></i> Inscription aux activités</li>
                        <li><i class="fas fa-check"></i> Historique de vos participations</li>
                        <li><i class="fas fa-check"></i> Reçus de dons numériques</li>
                    </ul>
                </div>
                
                <div class="card-footer">
                    <p>Déjà membre ? <a href="login.php">Connectez-vous ici</a></p>
                    <p style="margin-top: 10px;">
                        © <?php echo date('Y'); ?> Association ACAD
                    </p>
                </div>
            </div>
        </main>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirmPassword');
        const strengthBar = document.getElementById('strengthBar');
        const strengthText = document.getElementById('strengthText');
        const passwordMatch = document.getElementById('passwordMatch');
        
        // Force du mot de passe
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            
            if (password.length >= 6) strength++;
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            // Mettre à jour la barre de force
            strengthBar.className = 'strength-fill';
            
            switch(strength) {
                case 0:
                case 1:
                    strengthBar.classList.add('weak');
                    strengthText.textContent = 'Faible';
                    strengthText.style.color = '#e74c3c';
                    break;
                case 2:
                    strengthBar.classList.add('fair');
                    strengthText.textContent = 'Moyen';
                    strengthText.style.color = '#f39c12';
                    break;
                case 3:
                    strengthBar.classList.add('good');
                    strengthText.textContent = 'Bon';
                    strengthText.style.color = '#3498db';
                    break;
                case 4:
                case 5:
                    strengthBar.classList.add('strong');
                    strengthText.textContent = 'Fort';
                    strengthText.style.color = '#2ecc71';
                    break;
            }
        });
        
        // Vérification des mots de passe
        confirmPasswordInput.addEventListener('input', function() {
            if (passwordInput.value === this.value) {
                passwordMatch.innerHTML = '<i class="fas fa-check" style="color:#2ecc71;"></i> Les mots de passe correspondent';
            } else {
                passwordMatch.innerHTML = '<i class="fas fa-times" style="color:#e74c3c;"></i> Les mots de passe ne correspondent pas';
            }
        });
        
        // Validation du formulaire
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = passwordInput.value;
            const confirmPassword = confirmPasswordInput.value;
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Le mot de passe doit contenir au moins 6 caractères.');
                return false;
            }
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Les mots de passe ne correspondent pas.');
                return false;
            }
            
            return true;
        });
        
        // Focus sur le premier champ
        document.querySelector('input[name="nom"]').focus();
    });
    </script>
    <?php require_once __DIR__ . '/includes/cookie_consent_banner.php'; ?>
</body>
</html>