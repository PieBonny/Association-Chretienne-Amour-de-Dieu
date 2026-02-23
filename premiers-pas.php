<?php
/**
 * Guide « Premiers pas » – ACAD
 * Rôle : public et membres (après connexion).
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/security_helper.php';
$page_title = 'Premiers pas';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escapeHtml($page_title); ?> – ACAD</title>
    <meta name="description" content="Guide de prise en main du site et de l'espace membre ACAD – Connexion, tableau de bord, messagerie, activités.">
    <meta property="og:title" content="<?php echo escapeHtml($page_title); ?> – ACAD">
    <meta property="og:description" content="Guide de prise en main du site ACAD.">
    <meta property="og:url" content="<?php echo defined('APP_URL') ? escapeHtmlAttr(APP_URL . '/premiers-pas.php') : ''; ?>">
    <meta property="og:type" content="website">
    <?php if (defined('APP_URL') && APP_URL !== ''): ?><link rel="canonical" href="<?php echo escapeHtmlAttr(APP_URL . '/premiers-pas.php'); ?>"><?php endif; ?>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="stylesheet" href="assets/css/acad-base.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { padding: 20px; max-width: 800px; margin: 0 auto; font-size: 1rem; line-height: 1.7; color: #374151; }
        .back-link { display: inline-flex; align-items: center; gap: 8px; color: #2c5f7c; text-decoration: none; margin-bottom: 24px; font-weight: 600; }
        .back-link:hover { text-decoration: underline; }
        h1 { color: #1a1a2e; font-size: 1.75rem; margin-bottom: 8px; border-bottom: 2px solid #2c5f7c; padding-bottom: 12px; }
        h2 { color: #1a1a2e; font-size: 1.2rem; margin-top: 28px; margin-bottom: 12px; }
        p { margin-bottom: 14px; }
        ul { margin: 12px 0 20px 24px; }
        li { margin-bottom: 6px; }
        .step { background: #f0f4f8; padding: 12px 16px; border-radius: 8px; margin: 10px 0; border-left: 4px solid #2C5F7C; }
        .footer-page { margin-top: 40px; padding-top: 20px; border-top: 1px solid #e5e7eb; font-size: 0.9rem; color: #6b7280; }
    </style>
    <style>.skip-to-content { position: absolute; left: -9999px; z-index: 999; padding: 8px 16px; background: #2C5F7C; color: #fff; text-decoration: none; border-radius: 8px; }.skip-to-content:focus { left: 10px; top: 10px; outline: 2px solid #00a1de; outline-offset: 2px; }</style>
</head>
<body>
    <a href="#premiers-pas-main" class="skip-to-content">Aller au contenu principal</a>
    <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Retour à l'accueil</a>
    <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']): ?>
    <a href="dashboard.php" class="back-link" style="margin-left: 15px;"><i class="fas fa-tachometer-alt"></i> Tableau de bord</a>
    <?php endif; ?>

    <main id="premiers-pas-main">
    <h1><i class="fas fa-road"></i> Premiers pas sur ACAD</h1>
    <p>Ce guide vous aide à prendre en main le site et l’espace membre de l’Association ACAD.</p>

    <h2>1. Visiteur</h2>
    <ul>
        <li><strong>Accueil</strong> : découverte des événements, activités, annonces et témoignages.</li>
        <li><strong>Contact</strong> : formulaire de contact, adresse, carte et réseaux sociaux.</li>
        <li><strong>Inscription</strong> : création d’un compte pour accéder à l’espace membre.</li>
    </ul>

    <h2>2. Connexion</h2>
    <div class="step">Allez sur <a href="login.php">Connexion</a>, saisissez votre email et mot de passe. Cochez « Se souvenir de moi » pour rester connecté. En cas d’oubli, utilisez le lien <strong>Mot de passe oublié ?</strong>.</div>

    <h2>3. Tableau de bord (membres)</h2>
    <p>Une fois connecté, vous accédez au tableau de bord selon votre rôle :</p>
    <ul>
        <li><strong>Vue d’ensemble</strong> : résumé de votre activité et accès rapides.</li>
        <li><strong>Profil</strong> : modifier vos informations et votre photo.</li>
        <li><strong>Messagerie</strong> : envoyer et recevoir des messages avec les autres membres et l’équipe.</li>
        <li><strong>Activités</strong> : voir les activités à venir et vous inscrire.</li>
        <li><strong>Finances / Contributions</strong> : consulter vos contributions, télécharger des reçus, voir le RIB pour les virements.</li>
    </ul>

    <h2>4. Admin et Super-admin</h2>
    <p>En plus des sections ci-dessus, l’onglet <strong>Administration</strong> permet de gérer les paramètres du site, les sauvegardes, les modèles d’emails, le contact et les réseaux sociaux, ainsi que les rapports.</p>

    <h2>5. Besoin d’aide ?</h2>
    <p>Contactez l’équipe via la <a href="contact.php">page Contact</a> ou par email (coordonnées en pied de page).</p>

    </main>
    <p class="footer-page">
        © <?php echo date('Y'); ?> Association ACAD Luxembourg
    </p>
    <?php require_once __DIR__ . '/includes/cookie_consent_banner.php'; ?>
</body>
</html>
