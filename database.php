<?php
/**
 * Configuration de la base de données ACAD - Version corrigée
 * Utilise config.php (.env) pour DB_* si disponible.
 *
 * Fournit : connectDatabase(), getLastDbError(), ensureACADSchema().
 * ensureACADSchema() crée ou adapte tables/colonnes sans supprimer de données.
 * Avant toute modification importante : voir docs/AUDIT.md (§ 9, fichiers sensibles).
 */

if (!defined('DB_HOST')) {
    require_once __DIR__ . '/config.php';
    require_once __DIR__ . '/includes/cache.php';
}

/**
 * Fonction de connexion à la base de données
 */
function connectDatabase() {
    static $db = null;
    
    if ($db === null) {
        try {
            // Chaîne de connexion
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            
            // Options PDO (timeout 5s si dispo, pour éviter blocage → 500 Apache)
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_PERSISTENT         => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ];
            if (defined('PDO::MYSQL_ATTR_CONNECT_TIMEOUT')) {
                $options[PDO::MYSQL_ATTR_CONNECT_TIMEOUT] = 5;
            }
            
            // Créer l'instance PDO
            $db = new PDO($dsn, DB_USER, DB_PASS, $options);
            
            error_log("Connexion DB réussie: " . DB_NAME);

            // Assurer la présence minimale des tables/colonnes attendues par l'app
            // (ex: compat statut/status + tables homepage_* + activity_logs)
            ensureACADSchema($db);
            
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            $isPdo = ($e instanceof PDOException);
            if ($isPdo && stripos($msg, 'Unknown database') !== false) {
                try {
                    $dsnNoDb = 'mysql:host=' . DB_HOST . ';charset=utf8mb4';
                    $bootstrapOpts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
                    if (defined('PDO::MYSQL_ATTR_CONNECT_TIMEOUT')) {
                        $bootstrapOpts[PDO::MYSQL_ATTR_CONNECT_TIMEOUT] = 5;
                    }
                    $bootstrap = new PDO($dsnNoDb, DB_USER, DB_PASS, $bootstrapOpts);
                    $bootstrap->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    $bootstrap = null;

                    $db = new PDO($dsn, DB_USER, DB_PASS, $options);
                    error_log("Base créée puis connexion DB réussie: " . DB_NAME);
                    ensureACADSchema($db);
                    return $db;
                } catch (Throwable $bootstrapError) {
                    error_log("ERREUR DB bootstrap: " . $bootstrapError->getMessage());
                    $msg = $bootstrapError->getMessage();
                }
            }

            error_log("ERREUR DB: " . $msg . " [" . $e->getFile() . ":" . $e->getLine() . "]");
            $db = null;
            $GLOBALS['_acad_db_last_error'] = $msg;

            if (php_sapi_name() === 'cli') {
                die("Erreur DB: " . $msg);
            }
            return null;
        }
    }
    
    return $db;
}

/**
 * Dernière erreur DB (pour diagnostic check_db / login).
 * @return string
 */
function getLastDbError() {
    return isset($GLOBALS['_acad_db_last_error']) ? (string) $GLOBALS['_acad_db_last_error'] : '';
}

/**
 * Assure la présence du schéma minimal requis par l'application.
 * - Ne détruit rien
 * - Crée uniquement ce qui manque (tables/colonnes)
 */
function ensureACADSchema(PDO $db): void {
    try {
        // --- Table users (compatibilité statut/status) ---
        $stmt = $db->query("SHOW TABLES LIKE 'users'");
        if ($stmt->rowCount() == 0) {
            // Créer le socle si absent
            createACADTables();
            return;
        }

        // Colonnes de compatibilité
        $stmt = $db->query("DESCRIBE users");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('status', $columns)) {
            $db->exec("ALTER TABLE users ADD COLUMN status ENUM('actif','inactif','suspendu') DEFAULT 'actif'");
        }
        if (!in_array('statut', $columns)) {
            $db->exec("ALTER TABLE users ADD COLUMN statut ENUM('actif','inactif','suspendu') DEFAULT 'actif'");
        }
        if (!in_array('last_login', $columns)) {
            $db->exec("ALTER TABLE users ADD COLUMN last_login DATETIME NULL");
        }
        if (!in_array('remember_token', $columns)) {
            $db->exec("ALTER TABLE users ADD COLUMN remember_token VARCHAR(100) NULL");
        }
        if (!in_array('twofa_secret', $columns)) {
            try {
                $db->exec("ALTER TABLE users ADD COLUMN twofa_secret VARCHAR(255) NULL");
            } catch (Exception $e) {}
        }
        if (!in_array('twofa_enabled', $columns)) {
            try {
                $db->exec("ALTER TABLE users ADD COLUMN twofa_enabled TINYINT(1) DEFAULT 0");
            } catch (Exception $e) {}
        }

        // Synchroniser status/statut
        $db->exec("UPDATE users SET status = COALESCE(status,'actif')");
        $db->exec("UPDATE users SET statut = COALESCE(statut, status, 'actif')");
        $db->exec("UPDATE users SET statut = status WHERE status IS NOT NULL AND statut IS NOT NULL AND status <> statut");

        // --- Table activity_logs (erreur actuelle dans logs/php_errors.log) ---
        $stmt = $db->query("SHOW TABLES LIKE 'activity_logs'");
        if ($stmt->rowCount() == 0) {
            $db->exec("
                CREATE TABLE IF NOT EXISTS activity_logs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NULL,
                    action VARCHAR(100) NOT NULL,
                    details TEXT NULL,
                    ip_address VARCHAR(45) NULL,
                    user_agent TEXT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_user (user_id),
                    INDEX idx_action (action),
                    INDEX idx_created_at (created_at),
                    INDEX idx_ip (ip_address),
                    CONSTRAINT fk_activity_logs_user
                        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // --- Tables de contenu homepage utilisées par index.php ---
        // homepage_slider
        $stmt = $db->query("SHOW TABLES LIKE 'homepage_slider'");
        if ($stmt->rowCount() == 0) {
            $db->exec("
                CREATE TABLE IF NOT EXISTS homepage_slider (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    title VARCHAR(200) NULL,
                    description TEXT NULL,
                    image_path VARCHAR(255) NOT NULL,
                    link_url VARCHAR(255) NULL,
                    position INT DEFAULT 0,
                    image_type ENUM('slider','sidebar') DEFAULT 'slider',
                    status ENUM('active','inactive') DEFAULT 'active',
                    created_by INT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX idx_status (status),
                    INDEX idx_position (position),
                    INDEX idx_image_type (image_type),
                    INDEX idx_created_by (created_by),
                    CONSTRAINT fk_homepage_slider_created_by
                        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } else {
            $stmt = $db->query("DESCRIBE homepage_slider");
            $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('created_by', $cols)) {
                $db->exec("ALTER TABLE homepage_slider ADD COLUMN created_by INT NULL");
            }
            if (!in_array('image_type', $cols)) {
                $db->exec("ALTER TABLE homepage_slider ADD COLUMN image_type ENUM('slider','sidebar') DEFAULT 'slider'");
                $db->exec("ALTER TABLE homepage_slider ADD INDEX idx_image_type (image_type)");
            }
        }

        // homepage_events
        $stmt = $db->query("SHOW TABLES LIKE 'homepage_events'");
        if ($stmt->rowCount() == 0) {
            $db->exec("
                CREATE TABLE IF NOT EXISTS homepage_events (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    title VARCHAR(200) NOT NULL,
                    description TEXT NULL,
                    event_type VARCHAR(50) DEFAULT 'evenement',
                    event_date DATE NOT NULL,
                    priority TINYINT DEFAULT 1,
                    status ENUM('active','inactive') DEFAULT 'active',
                    created_by INT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX idx_status (status),
                    INDEX idx_event_date (event_date),
                    INDEX idx_priority (priority),
                    INDEX idx_created_by (created_by),
                    CONSTRAINT fk_homepage_events_created_by
                        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } else {
            $stmt = $db->query("DESCRIBE homepage_events");
            $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('created_by', $cols)) {
                $db->exec("ALTER TABLE homepage_events ADD COLUMN created_by INT NULL");
            }
        }

        // homepage_videos
        $stmt = $db->query("SHOW TABLES LIKE 'homepage_videos'");
        if ($stmt->rowCount() == 0) {
            $db->exec("
                CREATE TABLE IF NOT EXISTS homepage_videos (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    title VARCHAR(200) NOT NULL,
                    description TEXT NULL,
                    video_url VARCHAR(255) NOT NULL,
                    video_type ENUM('youtube','vimeo','mp4','other') DEFAULT 'youtube',
                    status ENUM('active','inactive') DEFAULT 'active',
                    created_by INT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX idx_status (status),
                    INDEX idx_created_at (created_at),
                    INDEX idx_created_by (created_by),
                    CONSTRAINT fk_homepage_videos_created_by
                        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } else {
            $stmt = $db->query("DESCRIBE homepage_videos");
            $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('created_by', $cols)) {
                $db->exec("ALTER TABLE homepage_videos ADD COLUMN created_by INT NULL");
            }
        }

        // homepage_announcements (attendue par dashboard.php)
        $stmt = $db->query("SHOW TABLES LIKE 'homepage_announcements'");
        if ($stmt->rowCount() == 0) {
            $db->exec("
                CREATE TABLE IF NOT EXISTS homepage_announcements (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    title VARCHAR(200) NOT NULL,
                    content TEXT NOT NULL,
                    announcement_type VARCHAR(50) DEFAULT 'general',
                    status ENUM('active','inactive') DEFAULT 'active',
                    created_by INT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX idx_status (status),
                    INDEX idx_type (announcement_type),
                    INDEX idx_created_at (created_at),
                    INDEX idx_created_by (created_by),
                    CONSTRAINT fk_homepage_announcements_created_by
                        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } else {
            $stmt = $db->query("DESCRIBE homepage_announcements");
            $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('announcement_type', $cols)) {
                $db->exec("ALTER TABLE homepage_announcements ADD COLUMN announcement_type VARCHAR(50) DEFAULT 'general'");
            }
            if (!in_array('created_by', $cols)) {
                $db->exec("ALTER TABLE homepage_announcements ADD COLUMN created_by INT NULL");
            }
        }

        // homepage_testimonials (attendue par dashboard.php)
        $stmt = $db->query("SHOW TABLES LIKE 'homepage_testimonials'");
        if ($stmt->rowCount() == 0) {
            $db->exec("
                CREATE TABLE IF NOT EXISTS homepage_testimonials (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    content TEXT NOT NULL,
                    author VARCHAR(100) NOT NULL,
                    user_id INT NULL,
                    rating TINYINT DEFAULT 5,
                    status ENUM('active','inactive') DEFAULT 'active',
                    created_by INT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX idx_status (status),
                    INDEX idx_created_at (created_at),
                    INDEX idx_user_id (user_id),
                    INDEX idx_created_by (created_by),
                    CONSTRAINT fk_homepage_testimonials_user
                        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                    CONSTRAINT fk_homepage_testimonials_created_by
                        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } else {
            $stmt = $db->query("DESCRIBE homepage_testimonials");
            $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('author', $cols)) {
                $db->exec("ALTER TABLE homepage_testimonials ADD COLUMN author VARCHAR(100) NOT NULL DEFAULT 'Anonyme'");
            }
            if (!in_array('user_id', $cols)) {
                $db->exec("ALTER TABLE homepage_testimonials ADD COLUMN user_id INT NULL");
            }
            if (!in_array('rating', $cols)) {
                $db->exec("ALTER TABLE homepage_testimonials ADD COLUMN rating TINYINT DEFAULT 5");
            }
            if (!in_array('created_by', $cols)) {
                $db->exec("ALTER TABLE homepage_testimonials ADD COLUMN created_by INT NULL");
            }
        }

        // --- Messagerie (attendue par dashboard.php) ---
        $stmt = $db->query("SHOW TABLES LIKE 'messages'");
        if ($stmt->rowCount() == 0) {
            $db->exec("
                CREATE TABLE IF NOT EXISTS messages (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    sender_id INT NOT NULL,
                    receiver_id INT NOT NULL,
                    subject VARCHAR(200) NOT NULL,
                    content TEXT NOT NULL,
                    is_read TINYINT(1) DEFAULT 0,
                    read_at DATETIME NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_receiver (receiver_id),
                    INDEX idx_sender (sender_id),
                    INDEX idx_is_read (is_read),
                    INDEX idx_created_at (created_at),
                    CONSTRAINT fk_messages_sender
                        FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
                    CONSTRAINT fk_messages_receiver
                        FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // Vérifier et modifier la structure pour supporter les emails externes
            $stmt = $db->query("DESCRIBE messages");
            $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Modifier receiver_id pour accepter NULL si nécessaire
            try {
                $db->exec("ALTER TABLE messages MODIFY COLUMN receiver_id INT NULL");
            } catch (Exception $e) {
                // Ignorer si déjà modifié
            }
            
            // Ajouter receiver_email si elle n'existe pas
            if (!in_array('receiver_email', $columns)) {
                try {
                    $db->exec("ALTER TABLE messages ADD COLUMN receiver_email VARCHAR(255) NULL AFTER receiver_id");
                    $db->exec("ALTER TABLE messages ADD INDEX idx_receiver_email (receiver_email)");
                } catch (Exception $e) {
                    error_log("Erreur ajout receiver_email: " . $e->getMessage());
                }
            }
            
            // Ajouter attachment_path si elle n'existe pas
            if (!in_array('attachment_path', $columns)) {
                try {
                    $db->exec("ALTER TABLE messages ADD COLUMN attachment_path VARCHAR(500) NULL AFTER content");
                } catch (Exception $e) {
                    error_log("Erreur ajout attachment_path: " . $e->getMessage());
                }
            }
        } else {
            // Table existe déjà, vérifier les colonnes
            $stmt = $db->query("DESCRIBE messages");
            $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

            // receiver_email : pour envoyer à des adresses hors système
            if (!in_array('receiver_email', $columns)) {
                try {
                    $db->exec("ALTER TABLE messages ADD COLUMN receiver_email VARCHAR(255) NULL AFTER receiver_id");
                    $db->exec("ALTER TABLE messages ADD INDEX idx_receiver_email (receiver_email)");
                } catch (Exception $e) { error_log("Erreur receiver_email: " . $e->getMessage()); }
            }
            // receiver_id doit accepter NULL pour les emails externes
            try {
                $db->exec("ALTER TABLE messages MODIFY COLUMN receiver_id INT NULL");
            } catch (Exception $e) { /* ignorer si contrainte FK */ }

            if (!in_array('attachment_path', $columns)) {
                try {
                    $db->exec("ALTER TABLE messages ADD COLUMN attachment_path VARCHAR(500) NULL AFTER content");
                } catch (Exception $e) {
                    error_log("Erreur ajout attachment_path: " . $e->getMessage());
                }
            }
            if (!in_array('deleted_by_sender_at', $columns)) {
                try {
                    $db->exec("ALTER TABLE messages ADD COLUMN deleted_by_sender_at DATETIME NULL AFTER read_at");
                } catch (Exception $e) { error_log("Erreur deleted_by_sender_at: " . $e->getMessage()); }
            }
            if (!in_array('deleted_by_receiver_at', $columns)) {
                try {
                    $db->exec("ALTER TABLE messages ADD COLUMN deleted_by_receiver_at DATETIME NULL AFTER deleted_by_sender_at");
                } catch (Exception $e) { error_log("Erreur deleted_by_receiver_at: " . $e->getMessage()); }
            }
            if (!in_array('status', $columns)) {
                try {
                    $db->exec("ALTER TABLE messages ADD COLUMN status VARCHAR(20) DEFAULT 'sent' AFTER attachment_path");
                    $db->exec("UPDATE messages SET status = 'sent' WHERE status IS NULL");
                } catch (Exception $e) { error_log("Erreur status: " . $e->getMessage()); }
            }
            if (!in_array('sender_email', $columns)) {
                try {
                    $db->exec("ALTER TABLE messages ADD COLUMN sender_email VARCHAR(255) NULL AFTER sender_id");
                } catch (Exception $e) { error_log("Erreur sender_email: " . $e->getMessage()); }
            }
            if (!in_array('sender_name', $columns)) {
                try {
                    $db->exec("ALTER TABLE messages ADD COLUMN sender_name VARCHAR(200) NULL AFTER sender_email");
                } catch (Exception $e) { error_log("Erreur sender_name: " . $e->getMessage()); }
            }
        }

        // --- Table notifications (centre de notifications) ---
        $stmt = $db->query("SHOW TABLES LIKE 'notifications'");
        if ($stmt->rowCount() == 0) {
            $db->exec("
                CREATE TABLE IF NOT EXISTS notifications (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    title VARCHAR(200) NOT NULL,
                    message TEXT NOT NULL,
                    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
                    link VARCHAR(500) NULL,
                    metadata TEXT NULL,
                    is_read TINYINT(1) DEFAULT 0,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_user (user_id),
                    INDEX idx_is_read (is_read),
                    INDEX idx_created_at (created_at),
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } else {
            $stmt = $db->query("DESCRIBE notifications");
            $ncols = $stmt->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('link', $ncols)) {
                try { $db->exec("ALTER TABLE notifications ADD COLUMN link VARCHAR(500) NULL"); } catch (Exception $e) {}
            }
            if (!in_array('metadata', $ncols)) {
                try { $db->exec("ALTER TABLE notifications ADD COLUMN metadata TEXT NULL"); } catch (Exception $e) {}
            }
        }

        // Table message_flags (étoiles/favoris style Yahoo)
        $stmt = $db->query("SHOW TABLES LIKE 'message_flags'");
        if ($stmt->rowCount() == 0) {
            $db->exec("
                CREATE TABLE message_flags (
                    user_id INT NOT NULL,
                    message_id INT NOT NULL,
                    is_starred TINYINT(1) DEFAULT 0,
                    PRIMARY KEY (user_id, message_id),
                    INDEX idx_user_starred (user_id, is_starred),
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // --- Table budgets (utilisée par dashboard.php) ---
        $stmt = $db->query("SHOW TABLES LIKE 'budgets'");
        if ($stmt->rowCount() == 0) {
            $db->exec("
                CREATE TABLE IF NOT EXISTS budgets (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    year DATE NOT NULL,
                    category VARCHAR(50) NOT NULL,
                    amount DECIMAL(10,2) NOT NULL,
                    description TEXT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY uniq_year_category (year, category),
                    INDEX idx_year (year),
                    INDEX idx_category (category)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // --- Table rib_association (utilisée par dashboard.php) ---
        $stmt = $db->query("SHOW TABLES LIKE 'rib_association'");
        if ($stmt->rowCount() == 0) {
            $db->exec("
                CREATE TABLE IF NOT EXISTS rib_association (
                    id INT PRIMARY KEY DEFAULT 1,
                    banque VARCHAR(100) NULL,
                    iban VARCHAR(34) NOT NULL,
                    bic VARCHAR(11) NOT NULL,
                    titulaire VARCHAR(100) NOT NULL,
                    adresse TEXT NULL,
                    commentaire TEXT NULL,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // --- Table admin_page_content (utilisée par dashboard.php) ---
        $stmt = $db->query("SHOW TABLES LIKE 'admin_page_content'");
        if ($stmt->rowCount() == 0) {
            $db->exec("
                CREATE TABLE IF NOT EXISTS admin_page_content (
                    id INT PRIMARY KEY DEFAULT 1,
                    welcome_title VARCHAR(200) NULL,
                    welcome_text TEXT NULL,
                    contact_info TEXT NULL,
                    about_text TEXT NULL,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // --- Table newsletter_subscribers (inscriptions newsletter) ---
        $stmt = $db->query("SHOW TABLES LIKE 'newsletter_subscribers'");
        if ($stmt->rowCount() == 0) {
            $db->exec("
                CREATE TABLE IF NOT EXISTS newsletter_subscribers (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    email VARCHAR(255) NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    status VARCHAR(20) DEFAULT 'active',
                    UNIQUE KEY uniq_email (email),
                    INDEX idx_status (status)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // --- Table finances (CRITIQUE - doit exister) ---
        $stmt = $db->query("SHOW TABLES LIKE 'finances'");
        if ($stmt->rowCount() == 0) {
            // Créer la table finances si elle n'existe pas
            $db->exec("
                CREATE TABLE IF NOT EXISTS finances (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    type_transaction ENUM('entree', 'sortie') NOT NULL,
                    categorie VARCHAR(50) NOT NULL,
                    montant DECIMAL(10,2) NOT NULL,
                    description TEXT,
                    date_transaction DATE NOT NULL,
                    user_id INT NULL,
                    related_user_id INT NULL,
                    statut ENUM('confirme', 'en_attente') DEFAULT 'confirme',
                    payment_method VARCHAR(50) NULL,
                    reference VARCHAR(100) NULL,
                    methode_paiement VARCHAR(50) NULL,
                    reference_paiement VARCHAR(120) NULL,
                    stripe_payment_id VARCHAR(120) NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                    INDEX idx_type (type_transaction),
                    INDEX idx_categorie (categorie),
                    INDEX idx_date (date_transaction),
                    INDEX idx_statut (statut),
                    INDEX idx_user (user_id),
                    INDEX idx_created_at (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            error_log("Table finances créée avec succès");
        }
        
        // --- Colonnes finances attendues (dashboard.php + payment/process.php) ---
        $stmt = $db->query("SHOW TABLES LIKE 'finances'");
        if ($stmt->rowCount() > 0) {
            $stmt = $db->query("DESCRIBE finances");
            $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);

            // Dashboard
            if (!in_array('payment_method', $cols)) {
                $db->exec("ALTER TABLE finances ADD COLUMN payment_method VARCHAR(50) NULL");
            }
            if (!in_array('reference', $cols)) {
                $db->exec("ALTER TABLE finances ADD COLUMN reference VARCHAR(100) NULL");
            }

            // Payment module (ancien naming)
            if (!in_array('methode_paiement', $cols)) {
                $db->exec("ALTER TABLE finances ADD COLUMN methode_paiement VARCHAR(50) NULL");
            }
            if (!in_array('reference_paiement', $cols)) {
                $db->exec("ALTER TABLE finances ADD COLUMN reference_paiement VARCHAR(120) NULL");
            }
            if (!in_array('stripe_payment_id', $cols)) {
                $db->exec("ALTER TABLE finances ADD COLUMN stripe_payment_id VARCHAR(120) NULL");
            }
        }
    } catch (Throwable $e) {
        error_log("Erreur ensureACADSchema: " . $e->getMessage() . " [" . $e->getFile() . ":" . $e->getLine() . "]");
        throw $e;
    }
}

/**
 * Fonction pour créer les tables si elles n'existent pas
 */
function createACADTables() {
    $db = connectDatabase();
    
    // Table users - Version compatible (CORRIGÉE)
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        telephone VARCHAR(20),
        adresse TEXT,
        date_naissance DATE,
        role ENUM('super-admin', 'admin', 'fidele', 'adherent', 'membre') DEFAULT 'membre',
        status ENUM('actif', 'inactif', 'suspendu') DEFAULT 'actif',
        statut ENUM('actif', 'inactif', 'suspendu') DEFAULT 'actif',
        photo_profil VARCHAR(255),
        remember_token VARCHAR(100),
        last_login DATETIME,
        preferences TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $db->exec($sql);
    
    // Insérer un utilisateur super-admin par défaut si la table est vide
    $checkUser = $db->query("SELECT COUNT(*) as count FROM users");
    $result = $checkUser->fetch();
    
    if ($result['count'] == 0) {
        $hashedPassword = password_hash('SuperAdmin2024!', PASSWORD_DEFAULT);
        
        $insert = $db->prepare("
            INSERT INTO users 
            (nom, email, password, role, status, statut) 
            VALUES 
            ('Super Admin', 'superadmin@acad.org', ?, 'super-admin', 'actif', 'actif'),
            ('Administrateur', 'admin@acad.org', ?, 'admin', 'actif', 'actif'),
            ('Fidèle Test', 'fidele@acad.org', ?, 'fidele', 'actif', 'actif'),
            ('Adhérent Test', 'adherent@acad.org', ?, 'adherent', 'actif', 'actif')
        ");
        
        $insert->execute([
            $hashedPassword,
            password_hash('Admin123!', PASSWORD_DEFAULT),
            password_hash('Fidele123!', PASSWORD_DEFAULT),
            password_hash('Adherent123!', PASSWORD_DEFAULT)
        ]);
        
        error_log("Comptes par défaut créés avec succès");
    }
    
    // Table activites
    $sql = "CREATE TABLE IF NOT EXISTS activites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        titre VARCHAR(200) NOT NULL,
        description TEXT,
        type VARCHAR(50) NOT NULL,
        date_debut DATETIME NOT NULL,
        date_fin DATETIME,
        lieu VARCHAR(200),
        max_participants INT DEFAULT 0,
        statut ENUM('planifie', 'termine', 'annule') DEFAULT 'planifie',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $db->exec($sql);
    
    // Table inscriptions_activites
    $sql = "CREATE TABLE IF NOT EXISTS inscriptions_activites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        activite_id INT NOT NULL,
        date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (activite_id) REFERENCES activites(id) ON DELETE CASCADE,
        UNIQUE KEY unique_inscription (user_id, activite_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $db->exec($sql);
    
    // Table finances (CRITIQUE - manquante)
    $sql = "CREATE TABLE IF NOT EXISTS finances (
        id INT AUTO_INCREMENT PRIMARY KEY,
        type_transaction ENUM('entree', 'sortie') NOT NULL,
        categorie VARCHAR(50) NOT NULL,
        montant DECIMAL(10,2) NOT NULL,
        description TEXT,
        date_transaction DATE NOT NULL,
        user_id INT NULL,
        related_user_id INT NULL,
        statut ENUM('confirme', 'en_attente') DEFAULT 'confirme',
        payment_method VARCHAR(50) NULL,
        reference VARCHAR(100) NULL,
        methode_paiement VARCHAR(50) NULL,
        reference_paiement VARCHAR(120) NULL,
        stripe_payment_id VARCHAR(120) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
        INDEX idx_type (type_transaction),
        INDEX idx_categorie (categorie),
        INDEX idx_date (date_transaction),
        INDEX idx_statut (statut),
        INDEX idx_user (user_id),
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $db->exec($sql);
    
    // Table budgets
    $sql = "CREATE TABLE IF NOT EXISTS budgets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        year DATE NOT NULL,
        category VARCHAR(50) NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        description TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_year_category (year, category),
        INDEX idx_year (year),
        INDEX idx_category (category)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $db->exec($sql);
    
    // Table rib_association
    $sql = "CREATE TABLE IF NOT EXISTS rib_association (
        id INT PRIMARY KEY DEFAULT 1,
        banque VARCHAR(100) NULL,
        iban VARCHAR(34) NOT NULL DEFAULT 'LU12 3456 7890 1234 5678',
        bic VARCHAR(11) NOT NULL DEFAULT 'BGLLLULL',
        titulaire VARCHAR(100) NOT NULL DEFAULT 'ACAD Association',
        adresse TEXT NULL,
        commentaire TEXT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $db->exec($sql);
    
    // Insérer le RIB par défaut si la table est vide
    $checkRIB = $db->query("SELECT COUNT(*) as count FROM rib_association");
    $resultRIB = $checkRIB->fetch();
    if ($resultRIB['count'] == 0) {
        $db->exec("INSERT INTO rib_association (id, banque, iban, bic, titulaire, adresse, commentaire) VALUES 
                  (1, 'Banque de Luxembourg', 'LU12 3456 7890 1234 5678', 'BGLLLULL', 'ACAD Association', 'Luxembourg', 'Merci d\'indiquer votre nom en référence du virement')");
    }
    
    // Table admin_page_content
    $sql = "CREATE TABLE IF NOT EXISTS admin_page_content (
        id INT PRIMARY KEY DEFAULT 1,
        welcome_title VARCHAR(200) NULL,
        welcome_text TEXT NULL,
        contact_info TEXT NULL,
        about_text TEXT NULL,
        updated_by INT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $db->exec($sql);
    
    // Table messages
    $sql = "CREATE TABLE IF NOT EXISTS messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT NOT NULL,
        receiver_id INT NULL,
        receiver_email VARCHAR(255) NULL,
        subject VARCHAR(200) NOT NULL,
        content TEXT NOT NULL,
        is_read TINYINT(1) DEFAULT 0,
        read_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_receiver (receiver_id),
        INDEX idx_sender (sender_id),
        INDEX idx_is_read (is_read),
        INDEX idx_created_at (created_at),
        INDEX idx_receiver_email (receiver_email),
        FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $db->exec($sql);
    
    // Table site_settings (si nécessaire)
    $sql = "CREATE TABLE IF NOT EXISTS site_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT,
        updated_by INT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $db->exec($sql);
    
    error_log("Toutes les tables ACAD créées avec succès, y compris finances");
    
    return true;
}

/**
 * Fonction pour vérifier et réparer la structure de la table users
 */
function checkAndRepairUsersTable() {
    $db = connectDatabase();
    
    try {
        // Vérifier les colonnes existantes
        $stmt = $db->query("DESCRIBE users");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Vérifier et ajouter les colonnes manquantes
        if (!in_array('status', $columns)) {
            $db->exec("ALTER TABLE users ADD COLUMN status ENUM('actif','inactif','suspendu') DEFAULT 'actif'");
            error_log("Colonne 'status' ajoutée");
        }
        
        if (!in_array('statut', $columns)) {
            $db->exec("ALTER TABLE users ADD COLUMN statut ENUM('actif','inactif','suspendu') DEFAULT 'actif'");
            error_log("Colonne 'statut' ajoutée");
        }
        
        if (!in_array('last_login', $columns)) {
            $db->exec("ALTER TABLE users ADD COLUMN last_login DATETIME");
            error_log("Colonne 'last_login' ajoutée");
        }
        
        if (!in_array('remember_token', $columns)) {
            $db->exec("ALTER TABLE users ADD COLUMN remember_token VARCHAR(100)");
            error_log("Colonne 'remember_token' ajoutée");
        }
        
        // Mettre à jour les valeurs NULL pour status/statut
        $db->exec("UPDATE users SET status = 'actif' WHERE status IS NULL");
        $db->exec("UPDATE users SET statut = 'actif' WHERE statut IS NULL");
        
        // Synchroniser status et statut
        $db->exec("UPDATE users SET statut = status WHERE status != statut OR (status IS NOT NULL AND statut IS NULL)");
        
        return true;
        
    } catch (Exception $e) {
        error_log("Erreur réparation table users: " . $e->getMessage());
        return false;
    }
}

/**
 * Fonction pour tester la connexion et réparer automatiquement
 */
function initACADDatabase() {
    try {
        // Tester la connexion
        $db = connectDatabase();
        
        // Vérifier si la table users existe
        $stmt = $db->query("SHOW TABLES LIKE 'users'");
        if ($stmt->rowCount() == 0) {
            // Table n'existe pas, créer toutes les tables
            createACADTables();
            error_log("Tables ACAD créées avec succès");
        } else {
            // Table existe, vérifier et réparer
            checkAndRepairUsersTable();
        }
        
        return true;
        
    } catch (Exception $e) {
        error_log("Erreur initialisation DB: " . $e->getMessage());
        return false;
    }
}

// Option: initialiser automatiquement si défini
if (defined('AUTO_INIT_DB') && AUTO_INIT_DB === true) {
    initACADDatabase();
}

/**
 * Classe de compatibilité: de nombreux fichiers font `new Database()->getConnection()`.
 * On la réintroduit sans supprimer l'API fonctionnelle existante.
 */
class Database {
    public function getConnection(): PDO {
        return connectDatabase();
    }
}

/**
 * Fonction pour exécuter une requête SQL avec paramètres
 */
function executeQuery($sql, $params = []) {
    $db = connectDatabase();
    if (!$db) return false;
    
    try {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log("ERREUR SQL: " . $e->getMessage() . " - Requête: " . $sql);
        return false;
    }
}

/**
 * Fonction pour obtenir un utilisateur par email
 */
function getUserByEmail($email) {
    $db = connectDatabase();
    if (!$db) return false;
    
    try {
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Erreur getUserByEmail: " . $e->getMessage());
        return false;
    }
}

/**
 * Fonction pour mettre à jour le mot de passe d'un utilisateur
 */
function updateUserPassword($userId, $newPassword) {
    $db = connectDatabase();
    if (!$db) return false;
    
    try {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
        return $stmt->execute([$hashedPassword, $userId]);
    } catch (Exception $e) {
        error_log("Erreur updateUserPassword: " . $e->getMessage());
        return false;
    }
}

/**
 * Fonction pour vérifier les identifiants de connexion
 */
function verifyCredentials($email, $password) {
    $user = getUserByEmail($email);
    
    if (!$user) {
        return false;
    }
    
    // Vérifier le statut
    $status = $user['status'] ?? $user['statut'] ?? 'actif';
    if ($status !== 'actif') {
        return false;
    }
    
    // Vérifier le mot de passe
    if (password_verify($password, $user['password'])) {
        return $user;
    }
    
    // Support pour mots de passe en clair (migration)
    if ($user['password'] === $password) {
        // Mettre à jour avec hash
        updateUserPassword($user['id'], $password);
        return $user;
    }
    
    return false;
}
?>