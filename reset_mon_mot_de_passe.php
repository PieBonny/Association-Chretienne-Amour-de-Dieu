<?php
/**
 * Réinitialisation du mot de passe d'un compte (accès perdu)
 * Lien depuis la page de connexion « Mot de passe oublié ? »
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/includes/security_helper.php';

// En production, décommenter et définir un secret dans .env (RESET_PASSWORD_SECRET=xxx)
// if (defined('APP_ENV') && APP_ENV === 'production' && empty($_GET['secret']) || ($_GET['secret'] ?? '') !== (getenv('RESET_PASSWORD_SECRET') ?: '')) { http_response_code(403); die('Accès interdit'); }

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réinitialiser mon mot de passe - ACAD</title>
    <meta name="description" content="Réinitialisez le mot de passe de votre compte ACAD. Indiquez votre email et choisissez un nouveau mot de passe.">
    <meta property="og:title" content="Réinitialiser mon mot de passe - ACAD">
    <meta property="og:description" content="Réinitialisez le mot de passe de votre compte ACAD.">
    <meta property="og:url" content="<?php echo defined('APP_URL') ? htmlspecialchars(APP_URL . '/reset_mon_mot_de_passe.php', ENT_QUOTES, 'UTF-8') : ''; ?>">
    <meta property="og:type" content="website">
    <?php if (defined('APP_URL') && APP_URL !== ''): ?><link rel="canonical" href="<?php echo htmlspecialchars(APP_URL . '/reset_mon_mot_de_passe.php', ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; max-width: 480px; margin: 60px auto; padding: 20px; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); min-height: 100vh; }
        .box { background: #fff; padding: 28px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border-top: 4px solid #2C5F7C; }
        h2 { margin-top: 0; color: #2C5F7C; font-size: 1.4rem; display: flex; align-items: center; gap: 10px; }
        h2 i { color: #00a1de; }
        label { display: block; margin-bottom: 6px; font-weight: 600; color: #333; }
        input[type=email], input[type=password] { width: 100%; padding: 12px 14px; margin-bottom: 18px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem; }
        input:focus { outline: none; border-color: #2C5F7C; box-shadow: 0 0 0 3px rgba(44,95,124,0.15); }
        button { background: linear-gradient(135deg, #2C5F7C, #1A3F54); color: #fff; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 1rem; font-weight: 600; }
        button:hover { opacity: 0.95; }
        .msg { padding: 14px; border-radius: 8px; margin-bottom: 18px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .info { background: #e7f3ff; color: #004085; }
        .back-link { display: inline-flex; align-items: center; gap: 8px; margin-top: 24px; color: #2C5F7C; text-decoration: none; font-weight: 600; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="box">
    <h2><i class="fas fa-key"></i> Réinitialiser mon mot de passe</h2>
    <?php
    $done = false;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = trim($_POST['email'] ?? '');
        $new_password = $_POST['new_password'] ?? '';
        if (empty($email) || empty($new_password)) {
            echo '<div class="msg error">Veuillez remplir l’email et le nouveau mot de passe.</div>';
        } else {
            require_once __DIR__ . '/includes/security.php';
            $pwdErrors = validatePasswordStrength($new_password);
            if (!empty($pwdErrors)) {
                echo '<div class="msg error">' . htmlspecialchars($pwdErrors[0]) . '</div>';
            } else {
            try {
                $db = connectDatabase();
                if (!$db) {
                    echo '<div class="msg error">Impossible de se connecter à la base.</div>';
                } else {
                    $hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("UPDATE users SET password = ? WHERE email = ?");
                    $stmt->execute([$hash, $email]);
                    if ($stmt->rowCount() > 0) {
                        echo '<div class="msg success">Mot de passe mis à jour pour <strong>' . htmlspecialchars($email) . '</strong>. Vous pouvez vous connecter avec ce nouveau mot de passe.</div>';
                        $done = true;
                    } else {
                        echo '<div class="msg error">Aucun compte avec cet email : ' . htmlspecialchars($email) . '</div>';
                    }
                }
            } catch (Exception $e) {
                echo '<div class="msg error">Erreur : ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
            }
        }
    }
    if (!$done):
    ?>
    <div class="msg info">Indiquez l’email du compte et le nouveau mot de passe. Vous pourrez ensuite vous connecter avec.</div>
    <form method="post">
        <label for="email">Email du compte</label>
        <input type="email" id="email" name="email" required placeholder="ex: admin@acad.org" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
        <label for="new_password">Nouveau mot de passe</label>
        <input type="password" id="new_password" name="new_password" required minlength="8" placeholder="8 caractères min. (maj., min., chiffre, spécial)">
        <button type="submit">Mettre à jour le mot de passe</button>
    </form>
    <?php endif; ?>
    <p><a href="login.php" class="back-link"><i class="fas fa-arrow-left"></i> Retour à la connexion</a></p>
    <p style="margin-top: 12px; font-size: 0.9rem;"><a href="index.php" class="back-link"><i class="fas fa-home"></i> Accueil</a></p>
</div>
<?php require_once __DIR__ . '/includes/cookie_consent_banner.php'; ?>
</body>
</html>
