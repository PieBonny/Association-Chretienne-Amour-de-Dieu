<?php
/**
 * Politique de confidentialité – Association ACAD Luxembourg
 */
require_once __DIR__ . '/config.php';
$page_title = 'Politique de confidentialité';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> – ACAD</title>
    <meta name="description" content="Politique de confidentialité et protection des données personnelles - Association ACAD Luxembourg.">
    <meta property="og:title" content="<?php echo htmlspecialchars($page_title); ?> – ACAD">
    <meta property="og:description" content="Politique de confidentialité et RGPD - Association ACAD Luxembourg.">
    <meta property="og:url" content="<?php echo defined('APP_URL') ? htmlspecialchars(APP_URL . '/politique-confidentialite.php', ENT_QUOTES, 'UTF-8') : ''; ?>">
    <meta property="og:type" content="website">
    <?php if (defined('APP_URL') && APP_URL !== ''): ?><link rel="canonical" href="<?php echo htmlspecialchars(APP_URL . '/politique-confidentialite.php', ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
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
    <a href="#privacy-main" class="skip-to-content">Aller au contenu principal</a>
    <a href="register.php" class="back-link"><i class="fas fa-arrow-left"></i> Retour à l'inscription</a>

    <h1><i class="fas fa-shield-alt"></i> Politique de confidentialité</h1>
    <p class="meta">Association ACAD Luxembourg – Dernière mise à jour : <?php echo date('d/m/Y'); ?></p>

    <p>L'Association ACAD Luxembourg (ci-après « l'Association ») s'engage à protéger la vie privée des utilisateurs de son site et de ses services. Cette politique décrit quelles données nous collectons, comment nous les utilisons et quels sont vos droits.</p>

    <h2>1. Responsable du traitement</h2>
    <p>Le responsable du traitement des données à caractère personnel est l'Association ACAD Luxembourg. Pour toute question relative à vos données personnelles, vous pouvez nous contacter à l'adresse indiquée en fin de document.</p>

    <h2>2. Données collectées</h2>
    <p>Nous pouvons collecter les données suivantes, dans le cadre de l'inscription et de l'utilisation de l'espace membre :</p>
    <ul>
        <li>Identité : nom, prénom</li>
        <li>Coordonnées : adresse e-mail, numéro de téléphone, adresse postale</li>
        <li>Données de connexion : date de création du compte, dernière connexion, adresse IP (pour la sécurité et la prévention des abus)</li>
        <li>Données liées aux activités : inscriptions aux événements, participation aux activités</li>
        <li>Données liées aux contributions : historique des dons ou contributions, dans le respect de la réglementation en vigueur</li>
    </ul>

    <h2>3. Finalités du traitement</h2>
    <p>Vos données sont utilisées pour :</p>
    <ul>
        <li>Gérer votre compte membre et vous permettre d'accéder aux services en ligne</li>
        <li>Vous inscrire aux activités et vous envoyer les informations utiles (confirmations, rappels)</li>
        <li>Gérer les contributions et établir les reçus ou attestations lorsque cela s'applique</li>
        <li>Vous contacter dans le cadre de la vie de l'Association (informations, actualités) si vous y avez consenti</li>
        <li>Assurer la sécurité du site et prévenir les usages abusifs</li>
        <li>Respecter nos obligations légales et réglementaires</li>
    </ul>

    <h2>4. Base légale</h2>
    <p>Le traitement de vos données repose sur : l'exécution des mesures précontractuelles et du contrat (gestion du compte et des services), votre consentement lorsque la loi l'exige (ex. envoi de communications), et le respect des obligations légales.</p>

    <h2>5. Durée de conservation</h2>
    <p>Vos données sont conservées pendant la durée de votre adhésion et, le cas échéant, pendant les délais légaux de conservation (comptabilité, preuves). Au-delà, elles sont supprimées ou anonymisées, sauf obligation de conservation.</p>

    <h2>6. Destinataires et transferts</h2>
    <p>Vos données sont traitées par les personnes habilitées au sein de l'Association et, le cas échéant, par des prestataires techniques (hébergement, envoi d'e-mails) dans le cadre de contrats garantissant la confidentialité et la sécurité. Aucun transfert hors Union européenne n'est effectué sans garanties appropriées.</p>

    <h2>7. Vos droits</h2>
    <p>Conformément au Règlement général sur la protection des données (RGPD), vous disposez des droits suivants :</p>
    <ul>
        <li><strong>Droit d'accès</strong> : obtenir une copie de vos données personnelles</li>
        <li><strong>Droit de rectification</strong> : faire corriger des données inexactes ou incomplètes</li>
        <li><strong>Droit à l'effacement</strong> : demander la suppression de vos données dans les limites prévues par la loi</li>
        <li><strong>Droit à la limitation du traitement</strong> : demander la limitation du traitement dans certains cas</li>
        <li><strong>Droit à la portabilité</strong> : recevoir vos données dans un format structuré et couramment utilisé</li>
        <li><strong>Droit d'opposition</strong> : vous opposer à un traitement fondé sur l'intérêt légitime ou à des prospections</li>
    </ul>
    <p>Pour exercer ces droits, contactez-nous à l'adresse indiquée ci-dessous. Vous avez également le droit d'introduire une réclamation auprès de la Commission nationale pour la protection des données (CNPD) du Luxembourg.</p>

    <h2>8. Sécurité</h2>
    <p>Nous mettons en œuvre des mesures techniques et organisationnelles appropriées (accès restreint, mots de passe hashés, connexions sécurisées) pour protéger vos données contre l'accès non autorisé, la perte ou l'altération.</p>

    <h2 id="cookies">9. Cookies</h2>
    <p>Nous utilisons des cookies et technologies similaires pour le bon fonctionnement du site :</p>
    <ul>
        <li><strong>Cookies strictement nécessaires</strong> : session de connexion, préférences d’affichage (ex. thème), consentement cookies. Ils ne nécessitent pas votre consentement préalable.</li>
        <li><strong>Cookies optionnels</strong> : statistiques de visite ou personnalisation, si nous en utilisons à l’avenir. Ils ne seront déposés qu’avec votre consentement (bandeau cookies).</li>
    </ul>
    <p>Vous pouvez accepter ou refuser les cookies non essentiels via le bandeau affiché sur le site. Vous pouvez aussi configurer votre navigateur pour refuser certains cookies (certaines fonctionnalités du site pourraient alors être limitées).</p>

    <h2>10. Modifications</h2>
    <p>Cette politique peut être mise à jour pour refléter des changements de pratiques ou de réglementation. La date de dernière mise à jour est indiquée en tête de document. Nous vous invitons à la consulter régulièrement.</p>

    </main>
    <p class="footer-page">
        Contact : <a href="mailto:contact@acad.org">contact@acad.org</a> ou <a href="mailto:privacy@acad.org">privacy@acad.org</a><br>
        © <?php echo date('Y'); ?> Association ACAD Luxembourg
    </p>
    <?php require_once __DIR__ . '/includes/cookie_consent_banner.php'; ?>
</body>
</html>
