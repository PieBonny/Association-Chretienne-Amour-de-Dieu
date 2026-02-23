<?php
/**
 * Conditions d'utilisation – Association ACAD Luxembourg
 */
require_once __DIR__ . '/config.php';
$page_title = 'Conditions d\'utilisation';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> – ACAD</title>
    <meta name="description" content="Conditions d'utilisation du site et des services de l'Association ACAD Luxembourg.">
    <meta property="og:title" content="<?php echo htmlspecialchars($page_title); ?> – ACAD">
    <meta property="og:description" content="Conditions d'utilisation du site ACAD Luxembourg.">
    <meta property="og:url" content="<?php echo defined('APP_URL') ? htmlspecialchars(APP_URL . '/conditions-utilisation.php', ENT_QUOTES, 'UTF-8') : ''; ?>">
    <meta property="og:type" content="website">
    <?php if (defined('APP_URL') && APP_URL !== ''): ?><link rel="canonical" href="<?php echo htmlspecialchars(APP_URL . '/conditions-utilisation.php', ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="stylesheet" href="assets/css/acad-base.css">
    <link rel="stylesheet" href="assets/css/acad-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { padding: 20px; max-width: 800px; margin: 0 auto; font-size: 1rem; line-height: 1.7; color: #374151; }
        .back-link { display: inline-flex; align-items: center; gap: 8px; color: #2c5f7c; text-decoration: none; margin-bottom: 24px; font-weight: 600; }
        .back-link:hover { text-decoration: underline; }
        h1 { color: #1a1a2e; font-size: 1.75rem; margin-bottom: 8px; border-bottom: 2px solid #2c5f7c; padding-bottom: 12px; }
        .meta { color: #6b7280; font-size: 0.9rem; margin-bottom: 28px; }
        h2 { color: #1a1a2e; font-size: 1.2rem; margin-top: 28px; margin-bottom: 12px; }
        p { margin-bottom: 14px; }
        ul { margin: 12px 0 20px 24px; }
        li { margin-bottom: 6px; }
        .footer-page { margin-top: 40px; padding-top: 20px; border-top: 1px solid #e5e7eb; font-size: 0.9rem; color: #6b7280; }
    </style>
    <style>.skip-to-content { position: absolute; left: -9999px; z-index: 999; padding: 8px 16px; background: #2C5F7C; color: #fff; text-decoration: none; border-radius: 8px; }.skip-to-content:focus { left: 10px; top: 10px; outline: 2px solid #00a1de; outline-offset: 2px; }</style>
</head>
<body>
    <a href="#conditions-main" class="skip-to-content">Aller au contenu principal</a>
    <a href="register.php" class="back-link"><i class="fas fa-arrow-left"></i> Retour à l'inscription</a>

    <main id="conditions-main">
    <h1><i class="fas fa-file-contract"></i> Conditions d'utilisation</h1>
    <p class="meta">Association ACAD Luxembourg – Dernière mise à jour : <?php echo date('d/m/Y'); ?></p>

    <p>En créant un compte sur le site de l'Association ACAD (Association Communautaire d'Accueil et de Dialogue), vous acceptez les présentes conditions d'utilisation. Nous vous invitons à les lire attentivement.</p>

    <h2>1. Objet et champ d'application</h2>
    <p>Les présentes conditions régissent l'accès et l'utilisation des services en ligne proposés par l'Association ACAD Luxembourg (ci-après « l'Association »), notamment l'espace membre, l'inscription aux activités, la gestion des contributions et toute fonctionnalité associée.</p>

    <h2>2. Inscription et compte membre</h2>
    <ul>
        <li>L'inscription est réservée aux personnes majeures ou aux mineurs disposant de l'accord d'un représentant légal.</li>
        <li>Vous vous engagez à fournir des informations exactes et à maintenir à jour vos coordonnées.</li>
        <li>Vous êtes responsable de la confidentialité de votre mot de passe et de toutes les actions effectuées depuis votre compte.</li>
        <li>L'Association se réserve le droit de suspendre ou de clôturer un compte en cas de manquement aux présentes conditions ou à l'éthique de l'Association.</li>
    </ul>

    <h2>3. Utilisation des services</h2>
    <p>Vous vous engagez à utiliser les services de manière conforme aux lois en vigueur, au respect des autres membres et aux valeurs de l'Association. Sont notamment interdits : les propos discriminatoires, diffamatoires, la diffusion de contenus illicites, ainsi que toute utilisation du site à des fins commerciales non autorisées.</p>

    <h2>4. Activités et inscriptions</h2>
    <p>Les inscriptions aux activités (cérémonies, événements, ateliers) peuvent être soumises à des places limitées ou à des conditions particulières communiquées au moment de l'inscription. L'Association s'efforce d'assurer le bon déroulement des activités et se réserve le droit d'en modifier la date, le lieu ou le format en cas de nécessité.</p>

    <h2>5. Contributions et dons</h2>
    <p>Les contributions volontaires et dons sont régis par les dispositions en vigueur et par les informations fournies au moment du don. Les reçus ou attestations éventuels sont délivrés conformément à la réglementation applicable.</p>

    <h2>6. Propriété intellectuelle</h2>
    <p>Les contenus du site (textes, visuels, logos, structure) sont protégés par le droit d'auteur et appartiennent à l'Association ou à ses ayants droit. Toute reproduction ou utilisation non autorisée est interdite.</p>

    <h2>7. Limitation de responsabilité</h2>
    <p>L'Association met en œuvre des moyens raisonnables pour assurer la disponibilité et la sécurité du site. Elle ne peut toutefois être tenue responsable des dommages indirects, des interruptions de service ou des problèmes techniques indépendants de sa volonté.</p>

    <h2>8. Modifications</h2>
    <p>L'Association peut modifier les présentes conditions. Les utilisateurs en seront informés par une mise à jour sur le site ou par tout moyen approprié. La poursuite de l'utilisation du compte après modification vaut acceptation des nouvelles conditions.</p>

    <h2>9. Droit applicable et litiges</h2>
    <p>Les présentes conditions sont régies par le droit luxembourgeois. En cas de litige, les tribunaux du Luxembourg sont compétents.</p>

    </main>
    <p class="footer-page">
        Pour toute question : <a href="mailto:contact@acad.org">contact@acad.org</a><br>
        © <?php echo date('Y'); ?> Association ACAD Luxembourg
    </p>
    <?php require_once __DIR__ . '/includes/cookie_consent_banner.php'; ?>
</body>
</html>
