<?php
// contact.php - Formulaire de contact public
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/includes/security_helper.php';
require_once __DIR__ . '/includes/contact_social_settings.php';

$success = '';
$error = '';
$db = null;
try {
    $db = connectDatabase();
} catch (Throwable $e) {
    $db = null;
}
$contact_social = getContactSocialSettings($db);
$whatsapp_url = whatsappUrl($contact_social['social_whatsapp'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($name) || empty($email) || empty($message)) {
        $error = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse email invalide.';
    } elseif (strlen($message) < 10) {
        $error = 'Votre message doit contenir au moins 10 caractères.';
    } else {
        try {
            $db = connectDatabase();
            if (!$db) {
                throw new Exception('Erreur de connexion.');
            }

            // Vérifier si l'utilisateur existe déjà par email
            $stmt = $db->prepare("SELECT id, nom, email, role, status FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $visitor = $stmt->fetch(PDO::FETCH_ASSOC);

            $isNewUser = false;
            if (!$visitor) {
                // Créer un compte fidèle pour le visiteur
                $plainPassword = bin2hex(random_bytes(8));
                $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

                $insertSql = "INSERT INTO users (nom, email, password, role, status, created_at) VALUES (?, ?, ?, 'fidele', 'actif', NOW())";
                $stmt = $db->prepare($insertSql);
                $stmt->execute([$name, $email, $hashedPassword]);
                $senderId = (int) $db->lastInsertId();
                $isNewUser = true;
            } else {
                if ($visitor['status'] !== 'actif') {
                    throw new Exception('Votre compte est désactivé. Contactez l\'administrateur.');
                }
                $senderId = (int) $visitor['id'];
            }

            // Premier admin ou super-admin comme destinataire
            $stmt = $db->prepare("SELECT id FROM users WHERE role IN ('super-admin', 'admin') AND (status = 'actif' OR status IS NULL) ORDER BY FIELD(role, 'super-admin', 'admin') LIMIT 1");
            $stmt->execute();
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$admin) {
                throw new Exception('Aucun administrateur configuré pour recevoir les messages.');
            }
            $receiverId = (int) $admin['id'];

            $msgSubject = $subject ?: 'Message depuis le formulaire de contact';
            $msgContent = $message;

            $cols = $db->query("DESCRIBE messages")->fetchAll(PDO::FETCH_COLUMN);
            $hasStatus = in_array('status', $cols);

            $sql = "INSERT INTO messages (sender_id, receiver_id, subject, content, created_at";
            if ($hasStatus) $sql .= ", status";
            $sql .= ") VALUES (?, ?, ?, ?, NOW()";
            $params = [$senderId, $receiverId, $msgSubject, $msgContent];
            if ($hasStatus) { $sql .= ", 'sent'"; }
            $sql .= ")";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);

            // Notification pour l'admin (avec lien vers la messagerie)
            if (file_exists(__DIR__ . '/includes/NotificationService.php')) {
                require_once __DIR__ . '/includes/NotificationService.php';
                NotificationService::create($receiverId, 'Nouveau message de contact', $name . ' vous a envoyé un message via le formulaire de contact.', 'info', 'dashboard.php#messaging');
            }

            // Connexion automatique et redirection vers la messagerie
            $stmt = $db->prepare("SELECT id, nom, email, role, telephone, adresse FROM users WHERE id = ?");
            $stmt->execute([$senderId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_nom'] = $user['nom'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_telephone'] = $user['telephone'] ?? '';
                $_SESSION['user_adresse'] = $user['adresse'] ?? '';
                $_SESSION['logged_in'] = true;
                $_SESSION['login_time'] = time();

                $redirectUrl = 'dashboard.php#messaging';
                if ($isNewUser) {
                    $_SESSION['contact_new_account'] = true;
                }
                header('Location: ' . $redirectUrl);
                exit;
            }

            $success = 'Votre message a été envoyé avec succès. Connectez-vous pour accéder à la messagerie.';
            $_POST = [];
        } catch (Exception $e) {
            error_log("Contact form: " . $e->getMessage());
            $error = 'Une erreur est survenue. Veuillez réessayer ou nous contacter par email.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - ACAD Association</title>
    <meta name="description" content="Contactez l'association ACAD Luxembourg. Formulaire de contact, adresse, téléphone et réseaux sociaux.">
    <meta property="og:title" content="Contact - ACAD Association">
    <meta property="og:description" content="Contactez l'association ACAD Luxembourg. Formulaire de contact et coordonnées.">
    <meta property="og:url" content="<?php echo escapeHtmlAttr(defined('APP_URL') ? APP_URL . '/contact.php' : ''); ?>">
    <meta property="og:type" content="website">
    <?php if (defined('APP_URL') && APP_URL !== ''): ?><link rel="canonical" href="<?php echo escapeHtmlAttr(APP_URL . '/contact.php'); ?>"><?php endif; ?>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="sitemap" type="application/xml" title="Sitemap" href="<?php echo defined('APP_URL') ? escapeHtmlAttr(APP_URL . '/sitemap.php') : 'sitemap.php'; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/acad-base.css">
    <link rel="stylesheet" href="assets/css/acad-unified-premium.css">
    <style>
        .contact-page { max-width: 1100px; margin: 120px auto 60px; padding: 0 20px; }
        .contact-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; align-items: start; }
        @media (max-width: 768px) { .contact-grid { grid-template-columns: 1fr; } }
        .contact-card { background: white; padding: 2.5rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        .contact-card h1 { color: #2C5F7C; margin-bottom: 1.5rem; font-size: 1.8rem; }
        .contact-card h2 { color: #2C5F7C; font-size: 1.2rem; margin: 1.5rem 0 1rem; }
        .form-group { margin-bottom: 1.25rem; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 0.5rem; color: #333; }
        .form-group label .required { color: #e74c3c; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px 14px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem; }
        .form-group textarea { min-height: 150px; resize: vertical; }
        .form-group input:focus, .form-group textarea:focus { outline: none; border-color: #2C5F7C; box-shadow: 0 0 0 3px rgba(44,95,124,0.15); }
        .btn-submit { background: linear-gradient(135deg, #2C5F7C, #1A3F54); color: white; padding: 14px 28px; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; }
        .btn-submit:hover { opacity: 0.95; }
        .alert { padding: 14px 18px; border-radius: 8px; margin-bottom: 1.5rem; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
        .back-link { display: inline-block; margin-top: 1.5rem; color: #2C5F7C; text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
        .contact-map { border: 0; border-radius: 12px; width: 100%; height: 280px; margin-top: 0.5rem; }
        .contact-info p { margin: 0.5rem 0; color: #444; display: flex; align-items: center; gap: 0.5rem; }
        .contact-info i { color: #2C5F7C; width: 1.2rem; }
        .social-links-contact { display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 1rem; }
        .social-links-contact a { width: 44px; height: 44px; border-radius: 50%; background: linear-gradient(135deg, #2C5F7C, #1A3F54); color: white; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: transform 0.2s, box-shadow 0.2s; }
        .social-links-contact a:hover { transform: translateY(-3px); box-shadow: 0 6px 16px rgba(44,95,124,0.4); color: white; }
        .social-links-contact a.whatsapp { background: linear-gradient(135deg, #25D366, #128C7E); }
        .social-links-contact a.youtube { background: linear-gradient(135deg, #FF0000, #CC0000); }
        .social-links-contact a.facebook { background: linear-gradient(135deg, #1877F2, #0d65d9); }
        .social-links-contact a.instagram { background: linear-gradient(135deg, #E4405F, #C13584); }
        .social-links-contact a.twitter { background: linear-gradient(135deg, #1DA1F2, #0c85d0); }
        .social-links-contact a.linkedin { background: linear-gradient(135deg, #0A66C2, #004182); }
        .skip-to-content { position: absolute; top: -100px; left: 10px; padding: 10px 16px; background: #2C5F7C; color: #fff; text-decoration: none; font-weight: 600; border-radius: 6px; z-index: 10000; transition: top 0.2s; }
        .skip-to-content:focus { top: 10px; outline: 2px solid #00a1de; outline-offset: 2px; }
    </style>
</head>
<body class="acad-site">
    <a href="#contact-main" class="skip-to-content">Aller au contenu principal</a>
    <nav class="navbar" style="position: fixed; top: 0; left: 0; right: 0; z-index: 1000;">
        <div class="navbar-container">
            <a href="index.php" class="logo"><i class="fas fa-church"></i><span>ACAD Luxembourg</span></a>
            <div class="nav-links">
                <a href="index.php">Accueil</a>
                <a href="contact.php" class="active">Contact</a>
                <a href="login.php" class="btn-login"><i class="fas fa-sign-in-alt"></i> Connexion</a>
            </div>
        </div>
    </nav>

    <main id="contact-main" class="contact-page" role="main">
        <div class="contact-grid">
            <div class="contact-card">
                <h1><i class="fas fa-envelope"></i> Nous contacter</h1>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo escapeHtml($success); ?></div>
                    <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Retour à l'accueil</a>
                <?php else: ?>
                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo escapeHtml($error); ?></div>
                    <?php endif; ?>

                    <form method="post" action="contact.php">
                        <div class="form-group">
                            <label>Nom <span class="required">*</span></label>
                            <input type="text" name="name" required maxlength="100" value="<?php echo escapeHtmlAttr($_POST['name'] ?? ''); ?>" placeholder="Votre nom">
                        </div>
                        <div class="form-group">
                            <label>Email <span class="required">*</span></label>
                            <input type="email" name="email" required maxlength="255" value="<?php echo escapeHtmlAttr($_POST['email'] ?? ''); ?>" placeholder="votre@email.com">
                        </div>
                        <div class="form-group">
                            <label>Sujet</label>
                            <input type="text" name="subject" maxlength="200" value="<?php echo escapeHtmlAttr($_POST['subject'] ?? ''); ?>" placeholder="Sujet de votre message">
                        </div>
                        <div class="form-group">
                            <label>Message <span class="required">*</span></label>
                            <textarea name="message" required minlength="10" placeholder="Votre message..."><?php echo escapeHtml($_POST['message'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" class="btn-submit"><i class="fas fa-paper-plane"></i> Envoyer</button>
                    </form>

                    <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Retour à l'accueil</a>
                <?php endif; ?>
            </div>

            <div class="contact-card">
                <h2><i class="fas fa-map-marker-alt"></i> Où nous trouver</h2>
                <?php
                $addr = trim($contact_social['contact_address'] ?? '');
                $map_embed = trim($contact_social['contact_map_embed'] ?? '');
                if ($map_embed !== ''):
                    $src = $map_embed;
                    if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/', $map_embed, $m)) {
                        $src = $m[1];
                    }
                ?>
                <iframe class="contact-map" src="<?php echo escapeHtmlAttr($src); ?>" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Carte Google Maps"></iframe>
                <?php endif; ?>
                <?php if ($addr !== ''): ?>
                <p class="contact-info"><i class="fas fa-map-marker-alt"></i> <?php echo escapeHtml($addr); ?></p>
                <?php endif;
                $phone = trim($contact_social['contact_phone'] ?? '');
                $email_c = trim($contact_social['contact_email'] ?? '');
                $hours = trim($contact_social['contact_hours'] ?? '');
                ?>
                <?php if ($phone !== ''): ?>
                <p class="contact-info"><i class="fas fa-phone"></i> <a href="tel:<?php echo escapeHtmlAttr(preg_replace('/\s+/', '', $phone)); ?>"><?php echo escapeHtml($phone); ?></a></p>
                <?php endif; ?>
                <?php if ($email_c !== ''): ?>
                <p class="contact-info"><i class="fas fa-envelope"></i> <a href="mailto:<?php echo escapeHtmlAttr($email_c); ?>"><?php echo escapeHtml($email_c); ?></a></p>
                <?php endif; ?>
                <?php if ($hours !== ''): ?>
                <p class="contact-info"><i class="fas fa-clock"></i> <?php echo escapeHtml($hours); ?></p>
                <?php endif; ?>

                <?php
                $has_social = ($contact_social['social_facebook'] ?? '') !== '' || ($contact_social['social_youtube'] ?? '') !== '' || $whatsapp_url !== ''
                    || ($contact_social['social_instagram'] ?? '') !== '' || ($contact_social['social_twitter'] ?? '') !== '' || ($contact_social['social_linkedin'] ?? '') !== '';
                if ($has_social):
                ?>
                <h2><i class="fas fa-share-alt"></i> Suivez-nous</h2>
                <div class="social-links-contact">
                    <?php if (($contact_social['social_facebook'] ?? '') !== ''): ?>
                    <a href="<?php echo escapeHtmlAttr($contact_social['social_facebook']); ?>" target="_blank" rel="noopener noreferrer" class="facebook" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <?php endif; ?>
                    <?php if (($contact_social['social_youtube'] ?? '') !== ''): ?>
                    <a href="<?php echo escapeHtmlAttr($contact_social['social_youtube']); ?>" target="_blank" rel="noopener noreferrer" class="youtube" title="YouTube"><i class="fab fa-youtube"></i></a>
                    <?php endif; ?>
                    <?php if ($whatsapp_url !== ''): ?>
                    <a href="<?php echo escapeHtmlAttr($whatsapp_url); ?>" target="_blank" rel="noopener noreferrer" class="whatsapp" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                    <?php endif; ?>
                    <?php if (($contact_social['social_instagram'] ?? '') !== ''): ?>
                    <a href="<?php echo escapeHtmlAttr($contact_social['social_instagram']); ?>" target="_blank" rel="noopener noreferrer" class="instagram" title="Instagram"><i class="fab fa-instagram"></i></a>
                    <?php endif; ?>
                    <?php if (($contact_social['social_twitter'] ?? '') !== ''): ?>
                    <a href="<?php echo escapeHtmlAttr($contact_social['social_twitter']); ?>" target="_blank" rel="noopener noreferrer" class="twitter" title="Twitter / X"><i class="fab fa-twitter"></i></a>
                    <?php endif; ?>
                    <?php if (($contact_social['social_linkedin'] ?? '') !== ''): ?>
                    <a href="<?php echo escapeHtmlAttr($contact_social['social_linkedin']); ?>" target="_blank" rel="noopener noreferrer" class="linkedin" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    <?php require_once __DIR__ . '/includes/cookie_consent_banner.php'; ?>
</body>
</html>
