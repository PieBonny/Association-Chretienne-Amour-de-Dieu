<?php
// dashboard.php - VERSION PROFESSIONNELLE ET SÉCURISÉE
/**
 * Dashboard principal ACAD
 * 
 * Cette version intègre :
 * - Gestion d'erreurs centralisée
 * - Protection CSRF stricte
 * - Validation robuste des entrées
 * - Optimisations de performance
 */

// Définir l'environnement si non défini (config à la racine)
if (!defined('ENVIRONMENT')) {
    if (file_exists(__DIR__ . '/config.php')) {
        require_once __DIR__ . '/config.php';
    } else {
        define('ENVIRONMENT', 'development');
    }
}

// Démarrer le buffer de sortie dès le début pour capturer tout HTML
if (ob_get_level() == 0) {
    ob_start();
}

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Charger les fichiers de base (dans l'ordre correct)
// Utiliser try-catch pour chaque include pour éviter que le gestionnaire d'erreurs bloque la page
try {
    require_once __DIR__ . '/database.php';
} catch (Throwable $e) {
    error_log("Erreur chargement database.php: " . $e->getMessage());
}

try {
    require_once __DIR__ . '/includes/exceptions.php';
} catch (Throwable $e) {
    error_log("Erreur chargement exceptions.php: " . $e->getMessage());
}

try {
    require_once __DIR__ . '/includes/error_handler.php'; // Doit être après exceptions.php
} catch (Throwable $e) {
    error_log("Erreur chargement error_handler.php: " . $e->getMessage());
}

try {
    require_once __DIR__ . '/includes/security.php';
} catch (Throwable $e) {
    error_log("Erreur chargement security.php: " . $e->getMessage());
}

try {
    require_once __DIR__ . '/includes/csrf_helper.php';
} catch (Throwable $e) {
    error_log("Erreur chargement csrf_helper.php: " . $e->getMessage());
}

try {
    require_once __DIR__ . '/includes/functions.php';
    require_once __DIR__ . '/includes/security_helper.php';
} catch (Throwable $e) {
    error_log("Erreur chargement functions.php: " . $e->getMessage());
}

try {
    require_once __DIR__ . '/includes/cache.php'; // Système de cache
} catch (Throwable $e) {
    error_log("Erreur chargement cache.php: " . $e->getMessage());
}

try {
    require_once __DIR__ . '/includes/permissions_helper.php';
} catch (Throwable $e) {
    error_log("Erreur chargement permissions_helper.php: " . $e->getMessage());
}

// Générer le token CSRF au démarrage de la session
if (function_exists('generateCsrfToken')) {
    generateCsrfToken();
}

// Fonction pour vérifier l'authentification
function checkAuth() {
    if (isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
        return [
            'authenticated' => true,
            'user_id' => $_SESSION['user_id'],
            'user_role' => $_SESSION['user_role'] ?? 'adherent',
            'user_nom' => $_SESSION['user_nom'] ?? 'Utilisateur',
            'user_email' => $_SESSION['user_email'] ?? '',
            'user_telephone' => $_SESSION['user_telephone'] ?? '',
            'user_adresse' => $_SESSION['user_adresse'] ?? '',
            'user_photo' => $_SESSION['user_photo'] ?? ''
        ];
    }
    
    // Vérifier le cookie si pas de session
    if (isset($_COOKIE['acad_token'])) {
        return checkTokenAuth($_COOKIE['acad_token']);
    }
    
    return ['authenticated' => false];
}

// Fonction pour vérifier via token
function checkTokenAuth($token) {
    try {
        $db = connectDatabase();
        if (!$db) {
            return ['authenticated' => false];
        }
        $sql = "SELECT id, nom, email, role, status, telephone, adresse, photo_profil FROM users WHERE remember_token = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$token]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && ($user['status'] === 'actif' || $user['status'] === null)) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nom'] = $user['nom'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_telephone'] = $user['telephone'] ?? '';
            $_SESSION['user_adresse'] = $user['adresse'] ?? '';
            $_SESSION['user_photo'] = $user['photo_profil'] ?? '';
            $_SESSION['logged_in'] = true;
            $_SESSION['login_time'] = time();
            
            return [
                'authenticated' => true,
                'user_id' => $user['id'],
                'user_role' => $user['role'],
                'user_nom' => $user['nom'],
                'user_email' => $user['email'],
                'user_telephone' => $user['telephone'] ?? '',
                'user_adresse' => $user['adresse'] ?? '',
                'user_photo' => $user['photo_profil'] ?? ''
            ];
        }
    } catch (Exception $e) {
        error_log("Token auth error: " . $e->getMessage());
    }
    
    return ['authenticated' => false];
}

// Vérifier l'authentification
$auth = checkAuth();

if (!$auth['authenticated']) {
    header('Location: login.php');
    exit();
}

$user_id = $auth['user_id'];
$user_role = $auth['user_role'];
$user_nom = $auth['user_nom'];
$user_email = $auth['user_email'];
$user_telephone = $auth['user_telephone'];
$user_adresse = $auth['user_adresse'];
$user_photo = $auth['user_photo'] ?? '';

// Connexion à la base de données
$db = null;
try {
    $db = connectDatabase();
} catch (Throwable $e) {
    error_log("Dashboard: Erreur connexion DB " . $e->getMessage() . " [" . $e->getFile() . ":" . $e->getLine() . "]");
}

if (!$db) {
    error_log("Dashboard: Échec de connexion à la base de données");
    $_SESSION['error_message'] = 'Erreur de connexion à la base de données. Veuillez réessayer.';
    header('Location: login.php');
    exit();
}

// Permissions par utilisateur (pour afficher/masquer les sections selon les droits)
$user_custom_permissions = [];
if ($db) {
    try {
        require_once __DIR__ . '/includes/permissions_handlers.php';
        permissions_ensure_tables($db);
        $user_custom_permissions = get_user_permissions($db, (int) $user_id);
    } catch (Throwable $e) {
        if (defined('APP_ENV') && APP_ENV === 'development') {
            @error_log('Dashboard permissions: ' . $e->getMessage());
        }
    }
}
$has_perm = function_exists('user_has_any_permission') ? 'user_has_any_permission' : function(array $p, array $r) { return !empty($p) && count(array_intersect($p, $r)) > 0; };
$show_section_finances = ($user_role === 'super-admin' || $user_role === 'admin') || empty($user_custom_permissions) || $has_perm($user_custom_permissions, ['view_finances', 'manage_finances']);
$show_section_activities = ($user_role === 'super-admin' || $user_role === 'admin') || empty($user_custom_permissions) || $has_perm($user_custom_permissions, ['view_activities', 'manage_activities']);

// S'assurer que toutes les tables nécessaires existent (notamment finances)
if ($db) {
    try {
        // Vérifier et créer la table finances si elle n'existe pas
        $stmt = $db->query("SHOW TABLES LIKE 'finances'");
        if ($stmt->rowCount() == 0) {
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
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                    INDEX idx_type (type_transaction),
                    INDEX idx_categorie (categorie),
                    INDEX idx_date (date_transaction),
                    INDEX idx_statut (statut),
                    INDEX idx_user (user_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            error_log("Table finances créée depuis dashboard.php");
        }
    } catch (PDOException $e) {
        error_log("Erreur lors de la vérification/création de finances: " . $e->getMessage());
    }
}

// Téléchargement rapport financier : point d'entrée unique = download_rapport_financier.php (pas de GET ici)

// ============================================
// Récupérer les événements de la page d'accueil (avec cache)
// ============================================
$homepage_events = [];
if ($db) {
    try {
        ACADCache::init();
        $cacheKey = 'homepage_events_v2_' . date('Y-m-d');
        $cached = ACADCache::get($cacheKey);
        
        if ($cached !== null) {
            $homepage_events = $cached;
        } else {
            $query = "SELECT id, title, description, event_date, event_type, priority, status, created_at 
                     FROM homepage_events 
                     WHERE status = 'active' 
                     ORDER BY event_date DESC, created_at DESC 
                     LIMIT 50";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $homepage_events = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Mettre en cache pour 10 minutes
            ACADCache::set($cacheKey, $homepage_events, 600);
        }
    } catch (PDOException $e) {
        error_log("Erreur événements page d'accueil: " . $e->getMessage());
        $homepage_events = [];
    } catch (Exception $e) {
        error_log("Erreur cache événements: " . $e->getMessage());
        // Fallback sans cache
        try {
            $query = "SELECT id, title, description, event_date, event_type, priority, status, created_at 
                     FROM homepage_events 
                     WHERE status = 'active' 
                     ORDER BY event_date DESC, created_at DESC 
                     LIMIT 50";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $homepage_events = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e2) {
            $homepage_events = [];
        }
    }
}

// ============================================
// Récupérer les images slider
// ============================================
// Récupérer les images slider (type 'slider') - avec cache
$slider_images = [];
if ($db) {
    try {
        ACADCache::init();
        $cacheKey = 'slider_images_' . date('Y-m-d');
        $cached = ACADCache::get($cacheKey);
        
        if ($cached !== null) {
            $slider_images = $cached;
        } else {
            $query = "SELECT id, image_path, title, description, position, created_at 
                     FROM homepage_slider 
                     WHERE status = 'active' AND image_type = 'slider' 
                     ORDER BY position ASC 
                     LIMIT 20";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $slider_images = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Mettre en cache pour 30 minutes
            ACADCache::set($cacheKey, $slider_images, 1800);
        }
    } catch (PDOException $e) {
        error_log("Erreur slider images: " . $e->getMessage());
        $slider_images = [];
    } catch (Exception $e) {
        error_log("Erreur cache slider: " . $e->getMessage());
        // Fallback sans cache
        try {
            $query = "SELECT id, image_path, title, description, position, created_at 
                     FROM homepage_slider 
                     WHERE status = 'active' AND image_type = 'slider' 
                     ORDER BY position ASC 
                     LIMIT 20";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $slider_images = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e2) {
            $slider_images = [];
        }
    }
}

// Récupérer les images sidebar (type 'sidebar') - avec cache
$sidebar_images = [];
if ($db) {
    try {
        ACADCache::init();
        $cacheKey = 'sidebar_images_' . date('Y-m-d');
        $cached = ACADCache::get($cacheKey);
        
        if ($cached !== null) {
            $sidebar_images = $cached;
        } else {
            $query = "SELECT id, image_path, title, description, position, created_at 
                     FROM homepage_slider 
                     WHERE status = 'active' AND image_type = 'sidebar' 
                     ORDER BY position ASC, created_at DESC 
                     LIMIT 30";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $sidebar_images = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Mettre en cache pour 30 minutes
            ACADCache::set($cacheKey, $sidebar_images, 1800);
        }
    } catch (PDOException $e) {
        error_log("Erreur sidebar images: " . $e->getMessage());
        $sidebar_images = [];
    } catch (Exception $e) {
        error_log("Erreur cache sidebar: " . $e->getMessage());
        // Fallback sans cache
        try {
            $query = "SELECT id, image_path, title, description, position, created_at 
                     FROM homepage_slider 
                     WHERE status = 'active' AND image_type = 'sidebar' 
                     ORDER BY position ASC, created_at DESC 
                     LIMIT 30";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $sidebar_images = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e2) {
            $sidebar_images = [];
        }
    }
}

// ============================================
// Récupérer les vidéos (toutes les actives pour la section Page d'accueil)
// ============================================
$homepage_videos = [];
$homepage_videos_count = 0;
if ($db) {
    try {
        // Comptage total des vidéos actives pour les stats
        $countQuery = "SELECT COUNT(*) as total FROM homepage_videos WHERE status = 'active'";
        $stmtCount = $db->prepare($countQuery);
        $stmtCount->execute();
        $homepage_videos_count = (int) ($stmtCount->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
        // Liste des vidéos (toutes les actives, pour affichage dans le dashboard)
        // Colonnes réelles : id, title, description, video_url, video_type, status, created_at (pas thumbnail_url)
        $query = "SELECT id, video_url, title, description, status, created_at, video_type 
                 FROM homepage_videos 
                 WHERE status = 'active' 
                 ORDER BY created_at DESC 
                 LIMIT 100";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $homepage_videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur homepage videos: " . $e->getMessage());
        $homepage_videos = [];
    }
}

// ============================================
// NOUVEAU : Récupérer les annonces
// ============================================
$homepage_announcements = [];
if ($db) {
    try {
        $query = "SELECT id, title, content, announcement_type, status, created_at 
                 FROM homepage_announcements 
                 WHERE status = 'active' 
                 ORDER BY created_at DESC 
                 LIMIT 10";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $homepage_announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur homepage announcements: " . $e->getMessage());
        $homepage_announcements = [];
    }
}

// ============================================
// NOUVEAU : Récupérer les témoignages
// ============================================
$homepage_testimonials = [];
if ($db) {
    try {
        $query = "SELECT ht.id, ht.content, ht.author, ht.rating, ht.status, ht.created_at, 
                         u.nom as user_name, u.photo_profil as user_photo 
                 FROM homepage_testimonials ht 
                 LEFT JOIN users u ON ht.user_id = u.id 
                 WHERE ht.status = 'active' 
                 ORDER BY ht.created_at DESC 
                 LIMIT 10";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $homepage_testimonials = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur homepage testimonials: " . $e->getMessage());
        $homepage_testimonials = [];
    }
}

// ============================================
// NOUVEAU : Récupérer les messages
// ============================================
$user_messages = [];
$unread_messages_count = 0;
if ($db) {
    try {
        // Messages reçus
        $query = "SELECT m.*, COALESCE(m.sender_name, u1.nom) as sender_name, u1.photo_profil as sender_photo, 
                         u2.nom as receiver_name,
                         IFNULL(u2.email, '') as receiver_email_display
                  FROM messages m 
                  LEFT JOIN users u1 ON m.sender_id = u1.id 
                  LEFT JOIN users u2 ON m.receiver_id = u2.id 
                  WHERE m.receiver_id = :user_id 
                  ORDER BY m.created_at DESC 
                  LIMIT 50";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $received_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Messages envoyés
        $query = "SELECT m.*, 
                         IFNULL(u.nom, '') as receiver_name, 
                         u.photo_profil as receiver_photo,
                         IFNULL(u.email, '') as receiver_email_display
                  FROM messages m 
                  LEFT JOIN users u ON m.receiver_id = u.id 
                  WHERE m.sender_id = :user_id 
                  ORDER BY m.created_at DESC 
                  LIMIT 50";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $sent_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Post-traitement : si receiver_id est NULL, utiliser receiver_email de la table
        foreach ($sent_messages as &$msg) {
            if (empty($msg['receiver_id']) && isset($msg['receiver_email']) && !empty($msg['receiver_email'])) {
                // C'est un email externe
                if (empty($msg['receiver_name'])) {
                    $msg['receiver_name'] = $msg['receiver_email'];
                }
                if (empty($msg['receiver_email_display'])) {
                    $msg['receiver_email_display'] = $msg['receiver_email'];
                }
            }
        }
        unset($msg);
        
        $user_messages = [
            'received' => $received_messages,
            'sent' => $sent_messages
        ];
        
        // Compter les messages non lus
        $query = "SELECT COUNT(*) as count FROM messages WHERE receiver_id = :user_id AND is_read = 0";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $result = $stmt->fetch();
        $unread_messages_count = $result['count'] ?? 0;
        
    } catch (PDOException $e) {
        error_log("Erreur messages: " . $e->getMessage());
    }
}

// Notifications (centre de notifications)
$notifications_unread_count = 0;
if ($db && file_exists(__DIR__ . '/includes/NotificationService.php')) {
    try {
        require_once __DIR__ . '/includes/NotificationService.php';
        $notifications_unread_count = NotificationService::countUnread($user_id);
    } catch (Throwable $e) {
        if (defined('APP_ENV') && APP_ENV === 'development') {
            @error_log('Notifications: ' . $e->getMessage());
        }
    }
}

// Récupérer les activités (avec cache)
$activities = [];
if ($db) {
    try {
        ACADCache::init();
        $cacheKey = 'activities_' . $user_role . '_' . date('Y-m-d');
        $cached = ACADCache::get($cacheKey);
        
        if ($cached !== null) {
            $activities = $cached;
        } else {
            // Pour admin et super-admin : afficher toutes les activités récentes (des 30 derniers jours + futures) - LIMIT pour optimiser
            if ($user_role === 'super-admin' || $user_role === 'admin') {
                $query = "SELECT id, titre, type, date_debut, date_fin, lieu, statut, max_participants, created_at 
                         FROM activites 
                         WHERE date_debut >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) 
                         ORDER BY date_debut DESC LIMIT 50";
            } else {
                // Pour les autres utilisateurs : seulement les activités futures planifiées
                $query = "SELECT id, titre, type, date_debut, date_fin, lieu, statut, max_participants 
                         FROM activites 
                         WHERE date_debut >= CURDATE() AND statut = 'planifie' 
                         ORDER BY date_debut ASC LIMIT 10";
            }
            $stmt = $db->prepare($query);
            $stmt->execute();
            $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Mettre en cache pour 5 minutes
            ACADCache::set($cacheKey, $activities, 300);
        }
    } catch (PDOException $e) {
        error_log("Erreur activités: " . $e->getMessage());
        $activities = [];
    } catch (Exception $e) {
        error_log("Erreur cache activités: " . $e->getMessage());
        // Continuer sans cache en cas d'erreur
        try {
            if ($user_role === 'super-admin' || $user_role === 'admin') {
                $query = "SELECT id, titre, type, date_debut, date_fin, lieu, statut, max_participants, created_at 
                         FROM activites 
                         WHERE date_debut >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) 
                         ORDER BY date_debut DESC LIMIT 50";
            } else {
                $query = "SELECT id, titre, type, date_debut, date_fin, lieu, statut, max_participants 
                         FROM activites 
                         WHERE date_debut >= CURDATE() AND statut = 'planifie' 
                         ORDER BY date_debut ASC LIMIT 10";
            }
            $stmt = $db->prepare($query);
            $stmt->execute();
            $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e2) {
            error_log("Erreur activités (fallback): " . $e2->getMessage());
            $activities = [];
        }
    }
}

// Récupérer les membres (pour admin seulement) - pagination : 50 premiers en chargement initial (avec cache)
$members = [];
$members_total = 0;
if (($user_role === 'super-admin' || $user_role === 'admin') && $db) {
    try {
        ACADCache::init();
        $cacheKey = 'members_list_' . date('Y-m-d-H');
        $cached = ACADCache::get($cacheKey);
        
        if ($cached !== null && isset($cached['members']) && isset($cached['total'])) {
            $members = $cached['members'];
            $members_total = $cached['total'];
        } else {
            $countStmt = $db->query("SELECT COUNT(*) as total FROM users");
            $members_total = (int) $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
            $members_limit = 50;
            $query = "SELECT id, nom, email, role, telephone, created_at, status, photo_profil FROM users ORDER BY created_at DESC LIMIT " . (int) $members_limit;
            $stmt = $db->prepare($query);
            $stmt->execute();
            $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Mettre en cache pour 1 heure
            ACADCache::set($cacheKey, ['members' => $members, 'total' => $members_total], 3600);
        }
    } catch (PDOException $e) {
        error_log("Erreur membres: " . $e->getMessage());
        $members = [];
    } catch (Exception $e) {
        error_log("Erreur cache membres: " . $e->getMessage());
        // Fallback sans cache
        try {
            $countStmt = $db->query("SELECT COUNT(*) as total FROM users");
            $members_total = (int) $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
            $members_limit = 50;
            $query = "SELECT id, nom, email, role, telephone, created_at, status, photo_profil FROM users ORDER BY created_at DESC LIMIT " . (int) $members_limit;
            $stmt = $db->prepare($query);
            $stmt->execute();
            $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e2) {
            error_log("Erreur membres (fallback): " . $e2->getMessage());
            $members = [];
        }
    }
}

// ============================================
// Gestion complète des finances par rôles
// ============================================
$finances = [];
$admin_finances = [];
$total_entrees = 0;
$total_sorties = 0;
$solde = 0;
$budgets = [];
$financial_years = [];
$current_year = date('Y');
$selected_year = $current_year;

// Récupérer l'année sélectionnée
if (isset($_GET['financial_year']) && is_numeric($_GET['financial_year'])) {
    $selected_year = intval($_GET['financial_year']);
}

if ($db) {
    try {
        // Pour tous les utilisateurs : obtenir les années disponibles
        $years_query = "SELECT DISTINCT YEAR(date_transaction) as year FROM finances WHERE date_transaction IS NOT NULL ORDER BY year DESC";
        $years_stmt = $db->prepare($years_query);
        $years_stmt->execute();
        $financial_years = $years_stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        
        if (!in_array($current_year, $financial_years)) {
            $financial_years[] = $current_year;
        }
        
        if ($user_role === 'super-admin' || $user_role === 'admin') {
            // Pour admin: toutes les transactions de l'année sélectionnée
            $query = "SELECT f.*, u.nom as user_nom, u.role as user_role 
                     FROM finances f 
                     LEFT JOIN users u ON f.user_id = u.id 
                     WHERE YEAR(f.date_transaction) = :year
                     ORDER BY f.date_transaction DESC, f.created_at DESC 
                     LIMIT 100";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':year', $selected_year);
            $stmt->execute();
            $admin_finances = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $finances = $admin_finances;
            
            // Récupérer les budgets de l'année
            $budget_query = "SELECT id, category, amount, year, description, created_at 
                            FROM budgets 
                            WHERE YEAR(year) = :year 
                            ORDER BY category 
                            LIMIT 100";
            $budget_stmt = $db->prepare($budget_query);
            $budget_stmt->bindParam(':year', $selected_year);
            $budget_stmt->execute();
            $budgets = $budget_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Montants réellement dépensés par catégorie (sorties) pour l'année
            $spent_by_category = [];
            $spent_stmt = $db->prepare("SELECT categorie, SUM(montant) as total FROM finances 
                WHERE type_transaction = 'sortie' AND YEAR(date_transaction) = :year AND statut = 'confirme' 
                GROUP BY categorie");
            $spent_stmt->execute([':year' => $selected_year]);
            while ($row = $spent_stmt->fetch(PDO::FETCH_ASSOC)) {
                $spent_by_category[$row['categorie']] = (float) $row['total'];
            }
            foreach ($budgets as &$b) {
                $used = $spent_by_category[$b['category']] ?? 0;
                $b['used'] = $used;
                $b['percentage'] = $b['amount'] > 0 ? min(150, round(($used / (float) $b['amount']) * 100)) : 0;
            }
            unset($b);
            
        } elseif ($user_role === 'fidele') {
            // Pour fidèles: leurs entrées + sorties liées à leurs activités
            $query = "SELECT f.*, u.nom as user_nom 
                     FROM finances f 
                     LEFT JOIN users u ON f.user_id = u.id 
                     WHERE (f.user_id = :user_id OR f.related_user_id = :user_id)
                     AND YEAR(f.date_transaction) = :year
                     AND f.statut = 'confirme'
                     ORDER BY f.date_transaction DESC 
                     LIMIT 50";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':year', $selected_year);
            $stmt->execute();
            $finances = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } else {
            // Pour adherents: seulement leurs entrées
            $query = "SELECT f.*, u.nom as user_nom 
                     FROM finances f 
                     LEFT JOIN users u ON f.user_id = u.id 
                     WHERE f.user_id = :user_id 
                     AND f.type_transaction = 'entree'
                     AND YEAR(f.date_transaction) = :year
                     AND f.statut = 'confirme'
                     ORDER BY f.date_transaction DESC 
                     LIMIT 30";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':year', $selected_year);
            $stmt->execute();
            $finances = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        // Calculer les totaux selon le rôle
        if ($user_role === 'super-admin' || $user_role === 'admin') {
            // Totaux complets pour l'année
            $totals_query = "SELECT 
                SUM(CASE WHEN type_transaction = 'entree' AND statut = 'confirme' THEN montant ELSE 0 END) as total_entrees,
                SUM(CASE WHEN type_transaction = 'sortie' AND statut = 'confirme' THEN montant ELSE 0 END) as total_sorties
                FROM finances 
                WHERE YEAR(date_transaction) = :year";
            $totals_stmt = $db->prepare($totals_query);
            $totals_stmt->bindParam(':year', $selected_year);
            $totals_stmt->execute();
            $totals = $totals_stmt->fetch();
            
            $total_entrees = $totals['total_entrees'] ?? 0;
            $total_sorties = $totals['total_sorties'] ?? 0;
            $solde = $total_entrees - $total_sorties;
            
        } elseif ($user_role === 'fidele') {
            // Totaux personnels pour fidèles
            $totals_query = "SELECT 
                SUM(CASE WHEN type_transaction = 'entree' AND user_id = :user_id AND statut = 'confirme' THEN montant ELSE 0 END) as total_entrees,
                SUM(CASE WHEN type_transaction = 'sortie' AND user_id = :user_id AND statut = 'confirme' THEN montant ELSE 0 END) as total_sorties
                FROM finances 
                WHERE YEAR(date_transaction) = :year";
            $totals_stmt = $db->prepare($totals_query);
            $totals_stmt->bindParam(':user_id', $user_id);
            $totals_stmt->bindParam(':year', $selected_year);
            $totals_stmt->execute();
            $totals = $totals_stmt->fetch();
            
            $total_entrees = $totals['total_entrees'] ?? 0;
            $total_sorties = $totals['total_sorties'] ?? 0;
            $solde = $total_entrees - $total_sorties;
            
        } else {
            // Totaux entrées seulement pour adhérents
            $totals_query = "SELECT 
                SUM(CASE WHEN type_transaction = 'entree' AND statut = 'confirme' THEN montant ELSE 0 END) as total_entrees
                FROM finances 
                WHERE user_id = :user_id 
                AND YEAR(date_transaction) = :year";
            $totals_stmt = $db->prepare($totals_query);
            $totals_stmt->bindParam(':user_id', $user_id);
            $totals_stmt->bindParam(':year', $selected_year);
            $totals_stmt->execute();
            $totals = $totals_stmt->fetch();
            
            $total_entrees = $totals['total_entrees'] ?? 0;
            $solde = $total_entrees;
        }
        
    } catch (PDOException $e) {
        error_log("Erreur finances: " . $e->getMessage());
    }
}

// Récupérer le RIB de l'association (super-admin, admin, fidèle pour aperçu / copie)
$rib_info = [];
if (($user_role === 'super-admin' || $user_role === 'admin' || $user_role === 'fidele') && $db) {
    try {
        $query = "SELECT * FROM rib_association WHERE id = 1";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $rib_info = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$rib_info) {
            $rib_info = [
                'banque' => 'Banque de Luxembourg',
                'iban' => 'LU12 3456 7890 1234 5678',
                'bic' => 'BGLLLULL',
                'titulaire' => 'ACAD Association',
                'adresse' => 'Luxembourg',
                'commentaire' => 'Merci d\'indiquer votre nom en référence du virement'
            ];
        }
    } catch (PDOException $e) {
        $rib_info = [
            'banque' => 'Banque de Luxembourg',
            'iban' => 'LU12 3456 7890 1234 5678',
            'bic' => 'BGLLLULL',
            'titulaire' => 'ACAD Association',
            'adresse' => 'Luxembourg',
            'commentaire' => 'Merci d\'indiquer votre nom en référence du virement'
        ];
    }
}
// Toujours avoir les clés RIB (évite "undefined array key" pour adherent / autres rôles)
$rib_info = array_merge(
    ['banque' => '', 'iban' => '', 'bic' => '', 'titulaire' => '', 'adresse' => '', 'commentaire' => ''],
    is_array($rib_info) ? $rib_info : []
);

// Récupérer les stats
$stats = [
    'total_members' => 0,
    'month_donations' => 0,
    'upcoming_activities' => count($activities),
    'total_donations' => 0,
    'user_total_donations' => 0,
    'total_entrees' => $total_entrees,
    'total_sorties' => $total_sorties,
    'solde' => $solde,
    'homepage_events' => count($homepage_events),
    'slider_images' => count($slider_images),
    'homepage_videos' => $homepage_videos_count,
    'homepage_announcements' => count($homepage_announcements),
    'homepage_testimonials' => count($homepage_testimonials),
    'unread_messages' => $unread_messages_count
];

if ($db) {
    try {
        // Nombre total de membres
        $query = "SELECT COUNT(*) as total FROM users WHERE status = 'actif' OR status IS NULL";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['total_members'] = $result['total'] ?? 0;
        
        if ($user_role === 'super-admin' || $user_role === 'admin') {
            // Dons du mois (entrées uniquement)
            $query = "SELECT SUM(montant) as total FROM finances 
                     WHERE MONTH(date_transaction) = MONTH(CURDATE()) 
                     AND YEAR(date_transaction) = YEAR(CURDATE()) 
                     AND statut = 'confirme' 
                     AND type_transaction = 'entree'";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $result = $stmt->fetch();
            $stats['month_donations'] = $result['total'] ?? 0;
            
            // Total des dons (entrées uniquement)
            $query = "SELECT SUM(montant) as total FROM finances 
                     WHERE statut = 'confirme' 
                     AND type_transaction = 'entree'";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $result = $stmt->fetch();
            $stats['total_donations'] = $result['total'] ?? 0;
        }
        
        // Total des dons de l'utilisateur
        $query = "SELECT SUM(montant) as total FROM finances 
                 WHERE user_id = :user_id 
                 AND statut = 'confirme' 
                 AND type_transaction = 'entree'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['user_total_donations'] = $result['total'] ?? 0;
        
    } catch (PDOException $e) {
        error_log("Erreur stats: " . $e->getMessage());
    }
}

// Récupérer les inscriptions de l'utilisateur
$user_inscriptions = [];
if ($db) {
    try {
        $query = "SELECT a.* FROM activites a 
                  JOIN inscriptions_activites ia ON a.id = ia.activite_id 
                  WHERE ia.user_id = :user_id 
                  AND a.date_debut >= CURDATE() 
                  ORDER BY a.date_debut ASC";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $user_inscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur inscriptions: " . $e->getMessage());
    }
}

// Récupérer les infos du profil (toujours un tableau pour éviter "undefined array key")
$profile_info = ['telephone' => '', 'adresse' => '', 'date_naissance' => '', 'created_at' => '', 'photo_profil' => ''];
if ($db) {
    try {
        $query = "SELECT telephone, adresse, date_naissance, created_at, photo_profil FROM users WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $user_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (is_array($row)) {
            $profile_info = array_merge($profile_info, $row);
        }
    } catch (PDOException $e) {
        error_log("Erreur profil: " . $e->getMessage());
    }
}

// Récupérer les préférences utilisateur (toujours notifications, newsletter, language pour éviter "undefined array key")
$user_preferences = ['notifications' => 1, 'newsletter' => 1, 'language' => 'fr'];
if ($db) {
    try {
        $query = "SELECT preferences FROM users WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $user_id);
        $stmt->execute();
        $result = $stmt->fetch();
        if ($result && !empty($result['preferences'])) {
            $decoded = json_decode($result['preferences'], true);
            if (is_array($decoded)) {
                $user_preferences = array_merge($user_preferences, $decoded);
            }
        }
    } catch (PDOException $e) {
        error_log("Erreur préférences: " . $e->getMessage());
    }
}

// Récupérer les informations de la page admin
$admin_page_info = [];
if (($user_role === 'super-admin' || $user_role === 'admin') && $db) {
    try {
        $query = "SELECT * FROM admin_page_content WHERE id = 1";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $admin_page_info = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$admin_page_info) {
            // Créer une entrée par défaut si elle n'existe pas
            $query = "INSERT INTO admin_page_content (id, welcome_title, welcome_text, contact_info, about_text, updated_at) 
                     VALUES (1, 'Bienvenue sur ACAD', 'Contenu de bienvenue...', 'Contact info...', 'À propos de nous...', NOW())";
            $stmt = $db->prepare($query);
            $stmt->execute();
            
            // Récupérer les données
            $query = "SELECT * FROM admin_page_content WHERE id = 1";
            $stmt = $db->prepare($query);
            $stmt->execute();
            $admin_page_info = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        error_log("Erreur admin page: " . $e->getMessage());
    }
}
$admin_page_info = array_merge(
    ['welcome_title' => '', 'welcome_text' => '', 'contact_info' => '', 'about_text' => ''],
    is_array($admin_page_info) ? $admin_page_info : []
);

// Récupérer la dernière connexion
$last_login = $_SESSION['login_time'] ?? time();

// Traitement des actions AJAX
// Accepter les requêtes AJAX ou avec action dans POST
$isAjaxRequest = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
                 || (isset($_POST['action']) && !empty($_POST['action']));

if ($isAjaxRequest) {
    // Démarrer le buffer de sortie pour capturer tout HTML indésirable
    ob_start();
    
    // Vider tout ce qui a pu être affiché avant
    if (ob_get_level() > 0) {
        ob_clean();
    }
    
    if (isset($_POST['action']) && !empty($_POST['action'])) {
        // Actions en lecture seule exemptées de CSRF (pour performance)
        $readOnlyActions = [
            'get_transactions', 'get_members', 'get_activities', 'get_profile',
            'get_homepage_events', 'get_slider_images', 'get_videos', 
            'get_testimonials', 'get_announcements', 'get_my_transactions',
            'get_statistics', 'get_notifications', 'search_members',
            'get_homepage_video', 'get_announcement', 'get_activity', 'get_member',
            'get_homepage_event', 'get_slider_image', 'get_transaction', 'get_messages',
            'get_list', 'get_notifications_list', 'get_unread_count',
            'get_activity_history', 'get_security_logs', 'get_database_info', 'get_user_sessions',
            'get_email_templates', 'get_notification_settings',
            'generate_financial_report', 'get_testimonial',
            'get_financial_overview', 'get_financial_trends', 'get_categories_stats',
            'get_payment_methods_stats', 'get_financial_stats_realtime', 'get_transactions_filtered',
            'get_pending_payments', 'load_section',
            'get_users_with_permissions'
        ];
        
        $action = $_POST['action'];
        
        // Router les actions vers les modules dédiés
        $moduleRoutes = [
            'homepage' => [
                'add_homepage_event', 'update_homepage_event', 'delete_homepage_event', 'get_homepage_event',
                'upload_slider_image', 'update_slider_image', 'delete_slider_image', 'get_slider_image',
                'upload_sidebar_image', 'update_sidebar_image', 'delete_sidebar_image',
                'add_homepage_video', 'update_homepage_video', 'delete_homepage_video', 'get_homepage_video',
                'add_announcement', 'update_announcement', 'delete_announcement', 'get_announcement',
                'add_testimonial', 'update_testimonial', 'delete_testimonial', 'get_testimonial'
            ],
            'finances' => [
                'add_transaction', 'update_transaction', 'delete_transaction', 'get_transaction',
                'add_budget', 'update_rib', 'add_donation', 'get_transactions', 'get_transactions_filtered',
                'get_financial_overview', 'get_financial_trends', 'get_categories_stats',
                'get_payment_methods_stats', 'get_financial_stats_realtime', 'get_pending_payments',
                'reconcile_transactions', 'download_my_transactions', 'process_card_payment'
            ],
            'members' => [
                'create_member', 'update_member', 'delete_member', 'change_member_password', 'get_member', 'get_members',
                'search_members', 'send_payment_reminder', 'import_members', 'generate_members_report'
            ],
            'activities' => [
                'create_activity', 'update_activity', 'delete_activity', 'register_activity', 
                'cancel_registration', 'get_activity', 'get_activities', 'participate_activity',
                'cancel_activity_registration'
            ],
            'messaging' => [
                'send_message', 'get_messages', 'mark_read', 'mark_message_read', 'mark_unread',
                'delete_message', 'view_message', 'send_mass_email',
                'save_draft', 'toggle_star', 'move_to_trash', 'restore_from_trash', 'bulk_action'
            ],
            'notifications' => [
                'get_list', 'get_notifications_list', 'get_unread_count', 'mark_read', 'mark_all_read'
            ],
            'profile' => [
                'update_profile', 'change_password', 'upload_profile_photo', 'delete_profile_photo',
                'save_preferences', 'get_profile'
            ],
            'administration' => [
                'get_system_settings', 'update_system_settings', 'get_contact_social_settings', 'update_contact_social_settings', 'get_backup_reminder', 'get_newsletter_subscribers',
                'get_activity_logs', 'get_activity_history',
                'create_backup', 'get_security_logs', 'get_database_info', 'get_user_sessions',
                'terminate_session', 'clear_cache', 'clear_cache_old', 'cleanup_old_reports', 'update_system', 'update_admin_page',
                'get_email_templates', 'update_email_templates', 'get_notification_settings', 'update_notification_settings'
            ],
            'reports' => [
                'generate_financial_report', 'generate_activity_report', 'generate_my_activity_report'
            ]
        ];
        
        // Router vers les modules appropriés
        foreach ($moduleRoutes as $module => $actions) {
            if (in_array($action, $actions)) {
                $moduleFile = __DIR__ . '/modules/' . $module . '/ajax.php';
                if (file_exists($moduleFile)) {
                    require_once $moduleFile;
                    exit();
                } else {
                    error_log("Module file not found: $moduleFile");
                }
            }
        }
        
        // Valider CSRF pour toutes les actions modifiantes (sécurité stricte)
        if (!in_array($action, $readOnlyActions)) {
            try {
                validateCsrfRequest();
            } catch (CsrfException $e) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'error_code' => 'CSRF_ERROR'
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
        }
        
        $response = ['success' => false, 'message' => ''];
        
        try {
            require_once __DIR__ . '/includes/dashboard_ajax_fallback.php';
            if (!handleDashboardAjaxFallback($action, $response, $user_id, $user_role, $db)) {
                throw new Exception('Action non reconnue: ' . ($_POST['action'] ?? 'none'));
            }
        } catch (Throwable $e) {
            error_log("Dashboard AJAX Error: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
            $response['success'] = false;
            
            // Masquer les détails techniques en production
            $isProduction = (defined('ENVIRONMENT') && ENVIRONMENT === 'production');
            $response['message'] = getSafeErrorMessage($e, $isProduction);
            
            // Ajouter les détails de debug uniquement en développement
            if (!$isProduction) {
                $response['debug'] = [
                    'action' => $_POST['action'] ?? 'none',
                    'file' => basename($e->getFile()),
                    'line' => $e->getLine()
                ];
            }
        }
        
        // Nettoyer tout buffer et renvoyer uniquement du JSON
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        
        // Toujours renvoyer du JSON, même en cas d'erreur
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-cache, must-revalidate');
        }
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        exit();
    } else {
        // Si c'est une requête AJAX mais sans action, renvoyer une erreur JSON
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            'success' => false,
            'message' => 'Aucune action spécifiée'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <title>Tableau de Bord - ACAD</title>
    <link rel="preload" href="./assets/css/acad-base.css?v=1" as="style">
    <link rel="stylesheet" href="./assets/css/acad-base.css?v=1">
    <link rel="stylesheet" href="./assets/css/acad-unified-premium.css?v=1">
    <link rel="stylesheet" href="./assets/css/acad-style.css?v=1">
    <link rel="stylesheet" href="./assets/css/dashboard.css?v=8">
    <link rel="stylesheet" href="./assets/css/dashboard-overrides.css?v=2">
    <link rel="stylesheet" href="./assets/css/acad-finances.css?v=1">
    <link rel="stylesheet" href="./assets/css/acad-theme-roles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php require __DIR__ . '/includes/dashboard/inline-config.php'; ?>
    <!-- SweetAlert2 (critique pour showAlert) -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Chart.js et Stripe (sans defer : nécessaires pour section finances / paiements) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="https://js.stripe.com/v3/"></script>
    <script src="./assets/js/shared/api.js?v=1"></script>
    <script src="./assets/js/dashboard-core.js?v=1"></script>
    <script src="./assets/js/dashboard-init.js?v=1"></script>
    <script src="./assets/js/dashboard-stubs.js?v=1"></script>
    <script src="./assets/js/dashboard-nav.js?v=1"></script>
    <script src="./assets/js/dashboard-reports.js?v=1"></script>
    <script src="./assets/js/dashboard-finances-core.js?v=1"></script>
    <script src="./assets/js/finances-rib.js?v=1"></script>
    <script src="./assets/js/dashboard-homepage.js" defer></script>
    <script src="./assets/js/acad-finances-module.js" defer></script>
    <script src="./assets/js/dashboard-activities.js" defer></script>
    <script src="./assets/js/dashboard-user-functions.js?v=3" defer></script>
    <script src="./assets/js/dashboard-members.js" defer></script>
    <script src="./assets/js/dashboard-messaging.js?v=8" defer></script>
    <script src="./assets/js/dashboard-upload-photo-inline.js" defer></script>
    <script src="./assets/js/dashboard-profile.js?v=5" defer></script>
    <script src="./assets/js/dashboard-notifications.js?v=10" defer></script>
    <script src="./assets/js/dashboard-search.js" defer></script>
    <script src="./assets/js/dashboard-app-init.js" defer></script>
    <script src="./assets/js/dashboard-lazy.js" defer></script>
    <script src="./assets/js/qrcode.min.js" defer></script>
    <?php if ($user_role === 'super-admin' || $user_role === 'admin'): ?>
    <script src="./assets/js/dashboard-admin.js" defer></script>
    <script src="./assets/js/dashboard-administration.js?v=1" defer></script>
    <?php endif; ?>
    
    <!-- Charger les modules JavaScript AVANT le rendu HTML -->
    <?php 
    if (!isset($currentSection)) {
        require_once __DIR__ . '/includes/security_helper.php';
        $currentSection = sanitizeInput($_GET['section'] ?? 'overview', 'string');
    }
    if ($user_role === 'super-admin' || $user_role === 'admin'): ?>
    <script src="modules/homepage/functions.js" defer></script>
    <?php endif; ?>
    <?php if ($user_role === 'super-admin' || $user_role === 'admin'): ?>
    <script src="modules/members/functions.js" defer></script>
    <script src="modules/activities/functions.js" defer></script>
    <?php endif; ?>
    <script src="modules/messaging/functions.js" defer></script>
    <script src="modules/profile/functions.js" defer></script>
    <?php 
    $__acad_prev_err = set_error_handler(function($no, $msg, $file, $line) {
        if ($file && (strpos($file, 'dashboard') !== false || strpos(basename($file), 'dashboard') !== false)) return true;
        return false;
    }, E_WARNING | E_NOTICE | E_DEPRECATED);
    ?>
    <script>
        // Config (CSRF, URLs, RIB, userNom) → includes/dashboard/inline-config.php
        // updateProfile, changePassword, savePreferences, deleteMyProfilePhoto, showActivityHistory → assets/js/dashboard-profile.js
        // generateMyActivityReport → assets/js/dashboard-user-functions.js
        // sendMessage → assets/js/dashboard-messaging.js
        // showChangeMemberPasswordModal*, submitChangeMemberPassword → assets/js/dashboard-members.js
        
        // Configuration Stripe pour paiements en ligne (inclure sans sortie HTML en cas d'erreur)
        <?php 
        $stripeConfig = [];
        $stripeFile = __DIR__ . '/stripe.php';
        if (is_file($stripeFile)) {
            $c = @include $stripeFile;
            if (is_array($c)) $stripeConfig = $c;
        }
        $stripePk = isset($stripeConfig['stripe']['publishable_key']) ? $stripeConfig['stripe']['publishable_key'] : '';
        $stripeCur = isset($stripeConfig['stripe']['currency']) ? $stripeConfig['stripe']['currency'] : 'eur';
        ?>
        window.stripeConfig = {
            publishable_key: <?php echo json_encode($stripePk, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
            currency: <?php echo json_encode($stripeCur, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>
        };
        
        // switchSubTab, modales homepage → dashboard-init.js ; sendMessage → dashboard-messaging.js
        // showAlert, showConfirm, showModal, closeModal, showLoading, hideLoading → dashboard-core.js
        // saveMember → assets/js/dashboard-members.js (source unique)
    </script>
    <?php 
    if (isset($__acad_prev_err)) { 
        if (is_callable($__acad_prev_err)) { set_error_handler($__acad_prev_err); } 
        else { restore_error_handler(); } 
        unset($__acad_prev_err); 
    } 
    ?>
    <!-- Layout dashboard – overrides dans dashboard-overrides.css -->
</head>
<?php require __DIR__ . '/includes/dashboard/layout-top.php'; ?>
<?php require __DIR__ . '/includes/dashboard/sections/overview.php'; ?>

<?php require __DIR__ . '/includes/dashboard/sections/finances.php'; ?>

<?php require __DIR__ . '/includes/dashboard/sections/activities.php'; ?>

<?php require __DIR__ . '/includes/dashboard/sections/messaging.php'; ?>
                <?php if ($user_role === 'super-admin' || $user_role === 'admin'): ?>
                <?php require __DIR__ . '/includes/dashboard/sections/members.php'; ?>
                <?php require __DIR__ . '/includes/dashboard/sections/homepage.php'; ?>
                <?php require __DIR__ . '/includes/dashboard/sections/admin.php'; ?>
                <?php endif; ?>
                <?php if ($user_role === 'super-admin'): ?>
                <?php require __DIR__ . '/includes/dashboard/sections/permissions.php'; ?>
                <?php endif; ?>
                <?php require __DIR__ . '/includes/dashboard/sections/profile.php'; ?>
            </div>
        </main>
    </div>

    <?php require __DIR__ . '/includes/dashboard/modals.php'; ?>
    <!-- Scripts JavaScript : init (URL params, tooltips, datepickers, erreurs) → dashboard-app-init.js ; currentMessageId, loadMessages → dashboard-messaging.js -->
    <script>
        // Références : switchSection → dashboard-nav.js ; showRIBModal, copyRIB, printRIB → finances-rib.js ;
        // viewMyReceipts, copyUserRIB, generateMyActivityReport → dashboard-user-functions.js ;
        // sendMessage, viewMessage → dashboard-messaging.js ; generateMembersReport → dashboard-reports.js
    </script>
    
    <!-- Modal pour ajouter une vidéo (suite du code existant) -->
</form>
            </div>
        </div>
    </div>

    <!-- Scripts JavaScript CORRIGÉS -->
    <script>
    // ============================================
    // FONCTIONS GÉNÉRALES DE BASE - RECONSTRUITES
    // ============================================
    
    // switchSection → assets/js/dashboard-nav.js
    
    // ============================================
    // INITIALISATION ROBUSTE DU DASHBOARD - UNIFIÉE POUR TOUS LES RÔLES
    // ============================================
    document.addEventListener('DOMContentLoaded', function() {
        if (window.ACAD_DEBUG) console.log('[Dashboard] Initialisation en cours...');
        
        var spinner = document.getElementById('loadingSpinner');
        if (spinner) {
            spinner.style.display = 'none';
            spinner.classList.remove('active');
        }
        var container = document.getElementById('sectionsContainer');
        if (container) {
            container.style.display = 'block';
            container.style.visibility = 'visible';
        }
        
        setTimeout(function() {
            if (typeof window.switchSection !== 'function') {
                console.error('[Dashboard] ERREUR: switchSection n\'est pas défini!');
                return;
            }
            
            var overviewSection = document.getElementById('overview');
            if (overviewSection) {
                overviewSection.classList.add('active');
                overviewSection.style.setProperty('display', 'block', 'important');
                overviewSection.style.setProperty('visibility', 'visible', 'important');
                overviewSection.style.setProperty('opacity', '1', 'important');
                if (window.ACAD_DEBUG) console.log('[Dashboard] Section overview affichée');
            } else {
                if (window.ACAD_DEBUG) console.warn('[Dashboard] Section overview non trouvée');
            }
            
            var allSections = document.querySelectorAll('.dashboard-section');
            if (window.ACAD_DEBUG) console.log('[Dashboard] Nombre de sections trouvées:', allSections.length);
            
            allSections.forEach(function(section) {
                if (section.id !== 'overview') {
                    section.classList.remove('active');
                    section.style.setProperty('display', 'none', 'important');
                    section.style.setProperty('visibility', 'hidden', 'important');
                    section.style.setProperty('opacity', '0', 'important');
                }
            });
            
            // Initialiser les QR codes si nécessaire
            if (typeof initializeQRCodes === 'function') {
                setTimeout(initializeQRCodes, 500);
            }
            
            // Gestion du menu mobile
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const sidebar = document.getElementById('sidebar');
            
            if (mobileMenuBtn && sidebar) {
                mobileMenuBtn.addEventListener('click', function() {
                    sidebar.classList.toggle('show');
                });
            }
            
            // Fermer le menu mobile en cliquant à l'extérieur
            document.addEventListener('click', function(event) {
                if (window.innerWidth <= 992 && sidebar && mobileMenuBtn) {
                    if (!sidebar.contains(event.target) && !mobileMenuBtn.contains(event.target)) {
                        sidebar.classList.remove('show');
                    }
                }
            });
            
            // IMPORTANT: Attacher explicitement le gestionnaire d'événement au formulaire de message
            // Attendre un peu pour s'assurer que le DOM est prêt
            setTimeout(function() {
                const messageForm = document.getElementById('messageForm');
                if (messageForm) {
                    if (window.ACAD_DEBUG) console.log('[Dashboard] ✓ Formulaire de message trouvé');
                    
                    // Ajouter un gestionnaire addEventListener en complément (sécurité supplémentaire)
                    messageForm.addEventListener('submit', function(e) {
                        if (window.ACAD_DEBUG) console.log('[Dashboard] addEventListener: Soumission détectée');
                        if (!sendMessageFormHandler || typeof sendMessageFormHandler !== 'function') {
                            if (window.ACAD_DEBUG) console.warn('[Dashboard] sendMessageFormHandler non disponible, utilisation directe de sendMessage');
                            if (typeof window.sendMessage === 'function') {
                                e.preventDefault();
                                e.stopPropagation();
                                return window.sendMessage(e);
                            }
                        }
                    }, false);
                    
                    if (window.ACAD_DEBUG) console.log('[Dashboard] ✓ Gestionnaire attaché au formulaire de message');
                } else {
                    if (window.ACAD_DEBUG) console.warn('[Dashboard] ⚠ Formulaire de message non trouvé après délai');
                }
            }, 500);
            
            // Délégation sur la sidebar : un seul listener sur le menu (robuste, pas de replaceChild)
            var sidebarNav = document.querySelector('.sidebar-menu');
            if (sidebarNav) {
                sidebarNav.addEventListener('click', function(e) {
                    var node = e.target;
                    var link = null;
                    while (node && node !== document) {
                        if (node.nodeName === 'A' && node.classList && node.classList.contains('nav-link') && node.getAttribute('data-section')) {
                            link = node;
                            break;
                        }
                        node = node.parentNode;
                    }
                    if (!link) return;
                    var href = link.getAttribute('href');
                    if (href && (href.indexOf('logout') !== -1)) return;
                    e.preventDefault();
                    e.stopPropagation();
                    var sectionId = link.getAttribute('data-section');
                    if (!sectionId) return;
                    try {
                        if (typeof window.switchSection === 'function') {
                            window.switchSection(sectionId);
                        } else {
                            var sec = document.getElementById(sectionId);
                            if (sec) {
                                document.querySelectorAll('.dashboard-section').forEach(function(s) {
                                    s.classList.remove('active');
                                    s.style.setProperty('display', 'none', 'important');
                                });
                                sec.classList.add('active');
                                sec.style.setProperty('display', 'block', 'important');
                                sec.style.setProperty('visibility', 'visible', 'important');
                                sec.style.setProperty('opacity', '1', 'important');
                                document.querySelectorAll('.nav-link[data-section]').forEach(function(l) {
                                    l.classList.toggle('active', l.getAttribute('data-section') === sectionId);
                                });
                            }
                        }
                    } catch (err) {
                        if (window.ACAD_DEBUG) console.error('[Dashboard] switchSection erreur:', err);
                    }
                    if (window.innerWidth <= 992 && sidebar) {
                        sidebar.classList.remove('show');
                    }
                });
                if (window.ACAD_DEBUG) console.log('[Dashboard] Délégation sidebar-menu OK');
            }
            
            // Ne plus forcer overview (causait retour intempestif quand on ouvre un message)
            
            if (window.ACAD_DEBUG) console.log('[Dashboard] Initialisation terminée avec succès');
        }, 100); // Délai de 100ms pour garantir le chargement complet
    });

    window.forceSwitch = function(sectionId) {
        return typeof window.switchSection === 'function' ? window.switchSection(sectionId) : false;
    };
    window.reinitDashboard = function() {
        var overview = document.getElementById('overview');
        if (overview) {
            document.querySelectorAll('.dashboard-section').forEach(function(s) {
                s.classList.remove('active');
                s.style.setProperty('display', s.id === 'overview' ? 'block' : 'none', 'important');
                s.style.setProperty('visibility', s.id === 'overview' ? 'visible' : 'hidden', 'important');
                s.style.setProperty('opacity', s.id === 'overview' ? '1' : '0', 'important');
                if (s.id === 'overview') s.classList.add('active');
            });
            document.querySelectorAll('.nav-link[data-section]').forEach(function(l) {
                l.classList.toggle('active', l.getAttribute('data-section') === 'overview');
            });
        }
    };

    // ============================================
    // FONCTIONS DE GESTION DES MODALES
    // ============================================
    
    function showLoading(show = true) {
        const spinner = document.getElementById('loadingSpinner');
        if (spinner) {
            if (show) {
                spinner.classList.add('active');
            } else {
                spinner.classList.remove('active');
            }
        }
    }
    
    function hideLoading() {
        showLoading(false);
    }
    
    // Exposer ces fonctions globalement
    window.showLoading = window.showLoading || showLoading;
    window.hideLoading = window.hideLoading || hideLoading;
    
    function showModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }
    
    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
            // Réinitialiser les formulaires dans le modal
            const forms = modal.querySelectorAll('form');
            forms.forEach(form => form.reset());
        }
    }
    
    function showModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }
    
    // Exposer ces fonctions globalement
    window.closeModal = window.closeModal || closeModal;
    window.showModal = window.showModal || showModal;
    
    function hideRIBModal() {
        closeModal('ribModal');
    }
    
    // Fonction pour ajouter une transaction au tableau dynamiquement
    function addTransactionToTable(transaction) {
        const tbody = document.getElementById('transactionsTableBody');
        if (!tbody) return;
        
        // Vérifier si la transaction existe déjà
        if (document.getElementById('transaction-' + transaction.id)) {
            return;
        }
        
        const categories_labels = {
            'don': 'Don',
            'dime': 'Dîme',
            'cotisation': 'Cotisation',
            'offrande': 'Offrande',
            'depense': 'Dépense',
            'salaires': 'Salaires',
            'location': 'Location',
            'equipement': 'Équipement',
            'autre': 'Autre'
        };
        
        const payment_methods = {
            'virement': 'Virement',
            'especes': 'Espèces',
            'cheque': 'Chèque',
            'carte': 'Carte'
        };
        
        const date = new Date(transaction.date_transaction);
        const formattedDate = date.toLocaleDateString('fr-FR');
        const typeLabel = transaction.type_transaction === 'entree' ? 'Entrée' : 'Sortie';
        const typeColor = transaction.type_transaction === 'entree' ? 'color: #2ecc71;' : 'color: #e74c3c;';
        const sign = transaction.type_transaction === 'entree' ? '+' : '-';
        
        const row = document.createElement('tr');
        row.className = 'transaction-row';
        row.setAttribute('data-type', transaction.type_transaction);
        row.id = 'transaction-' + transaction.id;
        row.innerHTML = `
            <td>${formattedDate}</td>
            <td>
                <span class="badge badge-${transaction.type_transaction}">
                    ${typeLabel}
                </span>
            </td>
            <td>${transaction.user_nom || 'Association'}</td>
            <td>
                ${transaction.user_role ? `<span class="badge badge-${transaction.user_role}">${transaction.user_role.charAt(0).toUpperCase() + transaction.user_role.slice(1)}</span>` : ''}
            </td>
            <td>${categories_labels[transaction.categorie] || transaction.categorie}</td>
            <td style="font-weight: 600; ${typeColor}">
                ${sign} ${parseFloat(transaction.montant).toLocaleString('fr-FR', {minimumFractionDigits: 2, maximumFractionDigits: 2})}€
            </td>
            <td>${payment_methods[transaction.payment_method] || transaction.payment_method}</td>
            <td>${transaction.description || ''}</td>
            <td style="font-family: monospace; font-size: 0.9rem;">${transaction.reference || ''}</td>
            <td>
                <span class="badge badge-${transaction.statut}">
                    ${transaction.statut === 'confirme' ? 'Confirmé' : 'En attente'}
                </span>
            </td>
            <td>
                <div class="action-buttons">
                    <button class="action-btn edit" onclick="showEditTransactionModal(${transaction.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="action-btn delete" onclick="deleteTransaction(${transaction.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                    ${transaction.type_transaction === 'entree' && transaction.user_id ? `
                    <button class="action-btn view" onclick="generateReceipt(${transaction.id})">
                        <i class="fas fa-receipt"></i>
                    </button>
                    ` : ''}
                </div>
            </td>
        `;
        
        // Insérer en haut du tableau
        tbody.insertBefore(row, tbody.firstChild);
    }
    
    // Fonction pour charger les transactions (pagination: page, limit)
    function loadTransactions(page) {
        page = typeof page === 'number' ? page : 1;
        const activeYearBadge = document.querySelector('.year-badge.active');
        const year = activeYearBadge ? activeYearBadge.textContent.trim() : new Date().getFullYear();
        
        const formData = new FormData();
        formData.append('action', 'get_transactions');
        formData.append('year', year);
        formData.append('page', String(page));
        formData.append('limit', '20');
        
        secureFetch('dashboard.php', formData)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.transactions) {
                const tbody = document.getElementById('transactionsTableBody');
                if (tbody) {
                    tbody.innerHTML = '';
                    data.transactions.forEach(transaction => {
                        addTransactionToTable(transaction);
                    });
                }
                const pag = data.pagination;
                const pagEl = document.getElementById('transactionsPagination');
                if (pagEl && pag && pag.pages > 1) {
                    let html = '';
                    if (pag.page > 1) {
                        html += '<button type="button" class="btn btn-secondary btn-sm" onclick="loadTransactions(' + (pag.page - 1) + ')">&larr; Préc.</button>';
                    }
                    html += '<span style="margin:0 0.5rem;">Page ' + pag.page + ' / ' + pag.pages + ' (' + pag.total + ' au total)</span>';
                    if (pag.page < pag.pages) {
                        html += '<button type="button" class="btn btn-secondary btn-sm" onclick="loadTransactions(' + (pag.page + 1) + ')">Suiv. &rarr;</button>';
                    }
                    pagEl.innerHTML = html;
                    pagEl.style.display = 'flex';
                } else if (pagEl) {
                    pagEl.innerHTML = pag && pag.total ? '<span>Page 1 (' + pag.total + ' au total)</span>' : '';
                    pagEl.style.display = pag && pag.total ? 'flex' : 'none';
                }
            }
        })
        .catch(error => {
            console.error('Erreur lors du chargement des transactions:', error);
        });
    }
    
    // Fonction pour mettre à jour les statistiques financières
    function updateFinancialStats() {
        // Recharger la page pour mettre à jour les stats (ou implémenter une mise à jour AJAX)
        // Pour l'instant, on recharge simplement la section
        setTimeout(() => {
            location.reload();
        }, 2000);
    }
    
    // Fermer les modales en cliquant à l'extérieur
    document.addEventListener('click', function(event) {
        const modals = document.querySelectorAll('.modal.active');
        modals.forEach(modal => {
            if (event.target === modal) {
                closeModal(modal.id);
            }
        });
    });

    // ============================================
    // FONCTIONS FINANCIÈRES
    // ============================================
    
    // Fonction pour générer un QR Code via API
    function generateQRCodeAPI(data, targetElement, size = 200) {
        if (!targetElement) return;
        
        // Utiliser l'API QR Code Server pour générer les QR codes
        const encodedData = encodeURIComponent(data);
        const qrApiUrl = `https://api.qrserver.com/v1/create-qr-code/?size=${size}x${size}&data=${encodedData}&format=png`;
        
        // Créer une image
        const img = document.createElement('img');
        img.src = qrApiUrl;
        img.alt = 'QR Code';
        img.style.width = size + 'px';
        img.style.height = size + 'px';
        img.style.display = 'block';
        img.style.margin = '0 auto';
        
        // En cas d'erreur de chargement
        img.onerror = function() {
            targetElement.innerHTML = '<div style="padding:20px;text-align:center;color:#999;">QR Code indisponible<br><small>Erreur de connexion</small></div>';
        };
        
        targetElement.innerHTML = '';
        targetElement.appendChild(img);
    }
    
    function initializeQRCodes() {
        try {
            var ribStr = '';
            if (typeof window !== 'undefined' && window.ribData) {
                ribStr = 'Banque: ' + (window.ribData.banque || '') + '\nIBAN: ' + (window.ribData.iban || '') + '\nBIC: ' + (window.ribData.bic || '') + '\nTitulaire: ' + (window.ribData.titulaire || '') + '\nAdresse: ' + (window.ribData.adresse || '');
            } else {
                ribStr = 'ACAD Association\nIBAN: (non configuré)\nBIC:\nTitulaire:';
            }
            var qrcodeDiv = document.getElementById('qrcode');
            if (qrcodeDiv && typeof generateQRCodeAPI === 'function') {
                generateQRCodeAPI(ribStr, qrcodeDiv, 200);
            }
            var userRibStr = ribStr + (window.userNom ? '\nRéf: ' + window.userNom : '');
            var userQrcodeDiv = document.getElementById('userQRCode');
            if (userQrcodeDiv && typeof generateQRCodeAPI === 'function') {
                generateQRCodeAPI(userRibStr, userQrcodeDiv, 150);
            }
        } catch (error) {
            console.error('Error initializing QR codes:', error);
        }
    }
    if (typeof window !== 'undefined') { window.initializeQRCodes = initializeQRCodes; }
    
    function copyRIB() {
        const iban = String(<?php echo json_encode($rib_info['iban'] ?? '', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>);
        navigator.clipboard.writeText(iban).then(() => {
            alert('IBAN copi\u00e9 dans le presse-papier !');
        }).catch(err => {
            console.error('Erreur de copie:', err);
            alert('Erreur lors de la copie');
        });
    }
    
    function copyUserRIB() {
        if (typeof window.copyUserRIB === 'function' && window.copyUserRIB !== copyUserRIB) {
            return window.copyUserRIB();
        }
        if (!window.ribData) {
            alert('Informations RIB non disponibles');
            return;
        }
        var ribText = 'Banque: ' + (window.ribData.banque || '') + '\nIBAN: ' + (window.ribData.iban || '') + '\nBIC: ' + (window.ribData.bic || '') + '\nTitulaire: ' + (window.ribData.titulaire || '') + '\nAdresse: ' + (window.ribData.adresse || '');
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(ribText).then(function() {
                if (typeof showAlert === 'function') showAlert('RIB copi\u00e9 dans le presse-papier !', 'success'); else alert('RIB copi\u00e9 dans le presse-papier !');
            }).catch(function(err) {
                console.error('Erreur de copie:', err);
                alert('Erreur lors de la copie');
            });
        } else {
            try {
                var ta = document.createElement('textarea'); ta.value = ribText; ta.style.opacity = '0'; document.body.appendChild(ta); ta.select();
                document.execCommand('copy'); document.body.removeChild(ta);
                if (typeof showAlert === 'function') showAlert('RIB copi\u00e9 dans le presse-papier !', 'success'); else alert('RIB copi\u00e9 dans le presse-papier !');
            } catch (_) { alert('Erreur lors de la copie'); }
        }
    }
    
    function showRIBModal() {
        const modalContent = document.getElementById('ribModalContent');
        if (modalContent) {
            modalContent.innerHTML = `
                <div style="text-align: center; margin-bottom: 25px;">
                    <div id="modalQRCode" style="margin: 0 auto 20px; width: 200px; height: 200px;"></div>
                </div>
                
                <div style="background: #f8f9fa; padding: 20px; border-radius: 10px;">
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #7f8c8d;">Banque:</strong>
                        <div style="font-size: 1.1rem; margin-top: 5px;"><?php echo escapeHtml($rib_info['banque'] ?? ''); ?></div>
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #7f8c8d;">IBAN:</strong>
                        <div style="font-size: 1.3rem; font-family: monospace; margin-top: 5px; color: #2c3e50; font-weight: 600;">
                            <?php echo escapeHtml($rib_info['iban'] ?? ''); ?>
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #7f8c8d;">BIC/SWIFT:</strong>
                        <div style="font-size: 1.1rem; font-family: monospace; margin-top: 5px;"><?php echo escapeHtml($rib_info['bic'] ?? ''); ?></div>
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #7f8c8d;">Titulaire:</strong>
                        <div style="font-size: 1.1rem; margin-top: 5px;"><?php echo escapeHtml($rib_info['titulaire'] ?? ''); ?></div>
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #7f8c8d;">Adresse:</strong>
                        <div style="font-size: 1rem; margin-top: 5px;"><?php echo escapeHtml($rib_info['adresse'] ?? ''); ?></div>
                    </div>
                    
                    <div style="background: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #f39c12;">
                        <strong><i class="fas fa-info-circle"></i> Important:</strong>
                        <div style="margin-top: 8px;"><?php echo escapeHtml($rib_info['commentaire'] ?? 'Merci d\'indiquer votre nom en référence du virement'); ?></div>
                    </div>
                </div>
            `;
            
            // Générer QR code pour la modal via API
            setTimeout(() => {
                const modalQR = document.getElementById('modalQRCode');
                if (modalQR) {
                    const ribText = 'Banque:' + String(<?php echo json_encode($rib_info['banque'] ?? '', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>) + '|IBAN:' + String(<?php echo json_encode($rib_info['iban'] ?? '', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>) + '|BIC:' + String(<?php echo json_encode($rib_info['bic'] ?? '', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>);
                    if (typeof generateQRCodeAPI === 'function') {
                        generateQRCodeAPI(ribText, modalQR, 200);
                    }
                }
            }, 100);
        }
        showModal('ribModal');
    }
    
    function printRIB() {
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <html>
            <head>
                <title>RIB ACAD</title>
                <style>
                    body { font-family: Arial, sans-serif; padding: 20px; }
                    .rib-header { text-align: center; margin-bottom: 30px; }
                    .rib-info { margin: 20px 0; }
                    .rib-field { margin: 10px 0; }
                    .label { font-weight: bold; color: #666; }
                    .value { font-size: 1.2rem; margin-top: 5px; }
                    .iban { font-size: 1.4rem; font-family: monospace; font-weight: bold; }
                    .footer { margin-top: 40px; font-size: 0.9rem; color: #999; }
                </style>
            </head>
            <body>
                <div class="rib-header">
                    <h1>RIB Association ACAD</h1>
                    <p>Date d'émission: ${new Date().toLocaleDateString('fr-FR')}</p>
                </div>
                
                <div class="rib-info">
                    <div class="rib-field">
                        <div class="label">Banque:</div>
                        <div class="value"><?php echo escapeHtml($rib_info['banque'] ?? ''); ?></div>
                    </div>
                    
                    <div class="rib-field">
                        <div class="label">IBAN:</div>
                        <div class="value iban"><?php echo escapeHtml($rib_info['iban'] ?? ''); ?></div>
                    </div>
                    
                    <div class="rib-field">
                        <div class="label">BIC/SWIFT:</div>
                        <div class="value"><?php echo escapeHtml($rib_info['bic'] ?? ''); ?></div>
                    </div>
                    
                    <div class="rib-field">
                        <div class="label">Titulaire:</div>
                        <div class="value"><?php echo escapeHtml($rib_info['titulaire'] ?? ''); ?></div>
                    </div>
                    
                    <div class="rib-field">
                        <div class="label">Adresse:</div>
                        <div class="value"><?php echo escapeHtml($rib_info['adresse'] ?? ''); ?></div>
                    </div>
                </div>
                
                <div class="footer">
                    <p>Merci d'indiquer votre nom en référence du virement.</p>
                    <p>Document généré le ${new Date().toLocaleString('fr-FR')}</p>
                </div>
            </body>
            </html>
        `);
        printWindow.document.close();
        printWindow.focus();
        setTimeout(() => {
            printWindow.print();
            printWindow.close();
        }, 500);
    }
    
    function editRIB() {
        showModal('editRIBModal');
    }
    
    function showAddTransactionModal(type) {
        const modal = document.getElementById('addTransactionModal');
        const title = document.getElementById('modalTransactionTitle');
        const transactionType = document.getElementById('transactionType');
        const userField = document.getElementById('userField');
        
        if (modal && title && transactionType) {
            // Réinitialiser le formulaire
            document.getElementById('transactionForm').reset();
            document.getElementById('transactionId').value = '';
            document.getElementById('transactionDate').valueAsDate = new Date();
            
            // Définir le type
            transactionType.value = type;
            
            // Mettre à jour le titre
            title.textContent = type === 'entree' ? 'Ajouter une entrée' : 'Ajouter une sortie';
            
            // Afficher/masquer les champs appropriés
            if (userField) {
                userField.style.display = type === 'entree' ? 'block' : 'none';
            }
            
            // Afficher/masquer les catégories appropriées
            const incomeCategories = document.getElementById('incomeCategories');
            const expenseCategories = document.getElementById('expenseCategories');
            if (incomeCategories && expenseCategories) {
                incomeCategories.style.display = type === 'entree' ? 'block' : 'none';
                expenseCategories.style.display = type === 'sortie' ? 'block' : 'none';
            }
            
            showModal('addTransactionModal');
            
            // Écouter le changement de méthode de paiement (retirer l'ancien listener d'abord)
            const paymentMethodSelect = document.getElementById('transactionPaymentMethod');
            if (paymentMethodSelect) {
                // Retirer l'ancien listener s'il existe
                const newSelect = paymentMethodSelect.cloneNode(true);
                paymentMethodSelect.parentNode.replaceChild(newSelect, paymentMethodSelect);
                
                // Ajouter le nouveau listener
                newSelect.addEventListener('change', function() {
                    if (this.value === 'carte' && type === 'entree') {
                        // Récupérer les valeurs du formulaire avant de fermer
                        var amtEl = document.getElementById('transactionAmount');
                        const amount = (amtEl && amtEl.value) || '';
                        var catEl = document.getElementById('transactionCategory');
                        const category = (catEl && catEl.value) || '';
                        var descEl = document.getElementById('transactionDescription');
                        const description = (descEl && descEl.value) || '';
                        
                        // Fermer le modal de transaction
                        closeModal('addTransactionModal');
                        
                        // Ouvrir le modal de paiement après un court délai
                        setTimeout(() => {
                            showCardPaymentModal(type, amount, category, description);
                        }, 300);
                    }
                });
            }
        }
    }
    
    // Afficher le modal de paiement par carte
    function showCardPaymentModal(transactionType = 'entree', prefillAmount = null, prefillCategory = null, prefillDescription = null) {
        const modal = document.getElementById('cardPaymentModal');
        const amountField = document.getElementById('cardPaymentAmount');
        const categoryField = document.getElementById('paymentCategory');
        const descriptionField = document.getElementById('cardPaymentDescription');
        
        if (modal && amountField) {
            // Préremplir les champs si fournis
            if (prefillAmount) {
                amountField.value = prefillAmount;
            }
            if (prefillCategory) {
                categoryField.value = prefillCategory;
            }
            if (prefillDescription) {
                descriptionField.value = prefillDescription;
            }
            
            // Réinitialiser le formulaire de carte
            document.getElementById('cardPaymentForm').reset();
            if (amountField.value) {
                document.getElementById('cardPaymentAmount').value = amountField.value;
            }
            
            showModal('cardPaymentModal');
        }
    }
    
    // Traiter le paiement par carte
    function processCardPayment(event) {
        event.preventDefault();
        
        const amount = parseFloat(document.getElementById('cardPaymentAmount').value);
        const description = document.getElementById('cardPaymentDescription').value || 'Paiement par carte';
        const category = document.getElementById('paymentCategory').value || 'don';
        const cardNumber = document.getElementById('cardNumber').value.replace(/\s/g, '');
        const cardExpiry = document.getElementById('cardExpiry').value;
        const cardCvv = document.getElementById('cardCvv').value;
        const cardName = document.getElementById('cardName').value;
        const submitBtn = document.getElementById('submitPaymentBtn');
        
        // Validation basique
        if (!cardNumber || cardNumber.length < 13 || cardNumber.length > 19) {
            showAlert('Num\u00e9ro de carte invalide', 'error');
            return;
        }
        
        if (!cardExpiry || !/^\d{2}\/\d{2}$/.test(cardExpiry)) {
            showAlert('Date d\'expiration invalide (format MM/AA)', 'error');
            return;
        }
        
        if (!cardCvv || cardCvv.length < 3) {
            showAlert('Code CVV invalide', 'error');
            return;
        }
        
        if (!cardName || cardName.length < 3) {
            showAlert('Nom du porteur requis', 'error');
            return;
        }
        
        // Désactiver le bouton
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Traitement...';
        showLoading(true);
        
        // Préparer les données
        const [month, year] = cardExpiry.split('/');
        const formData = new FormData();
        formData.append('action', 'process_card_payment');
        formData.append('amount', amount);
        formData.append('description', description);
        formData.append('category', category);
        formData.append('card_number', cardNumber);
        formData.append('card_exp_month', month);
        formData.append('card_exp_year', '20' + year);
        formData.append('card_cvv', cardCvv);
        formData.append('card_name', cardName);
        
        // Envoyer la requête
        secureFetch('dashboard.php', formData)
        .then(async response => {
            const data = await response.json();
            hideLoading();
            
            if (data.success) {
                showAlert('Paiement effectu\u00e9 avec succ\u00e8s !', 'success');
                closeModal('cardPaymentModal');
                
                // Recharger les transactions dynamiquement
                setTimeout(() => {
                    loadTransactions();
                }, 500);
            } else {
                showAlert(data.message || 'Erreur lors du paiement', 'error');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-lock"></i> Payer maintenant';
            }
        })
        .catch(error => {
            hideLoading();
            console.error('Erreur paiement:', error);
            showAlert('Erreur de connexion lors du paiement', 'error');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-lock"></i> Payer maintenant';
        });
    }
    
    function showEditTransactionModal(transactionId) {
        // Récupérer les données de la transaction
        const row = document.getElementById(`transaction-${transactionId}`);
        if (!row) return;
        
        // Remplir le formulaire avec les données existantes
        // Note: Vous devrez implémenter la récupération des données réelles
        document.getElementById('transactionId').value = transactionId;
        document.getElementById('transactionType').value = 'entree'; // À adapter
        document.getElementById('transactionAmount').value = '100'; // À adapter
        document.getElementById('transactionDescription').value = 'Description...'; // À adapter
        
        showModal('addTransactionModal');
    }
    
    // ============================================
    // FONCTIONS AJAX GÉNÉRIQUES
    // ============================================
    
    function sendAjaxRequest(data, successCallback, errorCallback) {
        showLoading(true);
        
        fetch('', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: new URLSearchParams(data)
        })
        .then(response => response.json())
        .then(result => {
            showLoading(false);
            if (result.success) {
                if (successCallback) successCallback(result);
                showSuccessMessage(result.message || 'Opération réussie');
                
                // Recharger la page après un court délai si nécessaire
                if (result.reload) {
                    setTimeout(() => location.reload(), 1500);
                }
            } else {
                if (errorCallback) errorCallback(result);
                showErrorMessage(result.message || 'Une erreur est survenue');
            }
        })
        .catch(error => {
            showLoading(false);
            console.error('AJAX Error:', error);
            showErrorMessage('Erreur de communication avec le serveur');
            if (errorCallback) errorCallback({message: 'Erreur réseau'});
        });
    }
    
    // ============================================
    // FONCTIONS DE MESSAGES
    // ============================================
    
    // ============================================
    // FONCTIONS DE NOTIFICATION AVEC SWEETALERT2
    // ============================================
    
    // Fonction globale pour les alertes avec SweetAlert2
    window.showAlert = function(message, type = 'info', title = null) {
        var titleMap = { 'success': 'Succès', 'error': 'Erreur', 'warning': 'Attention', 'info': 'Information' };
        var label = (title || titleMap[type] || type) + ': ' + message;
        var announcer = document.getElementById('acad-alert-announcer');
        if (announcer) {
            announcer.textContent = '';
            setTimeout(function() { announcer.textContent = label; }, 100);
        }
        if (typeof Swal !== 'undefined') {
            var iconMap = { 'success': 'success', 'error': 'error', 'warning': 'warning', 'info': 'info' };
            Swal.fire({
                icon: iconMap[type] || 'info',
                title: title || titleMap[type],
                text: message,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 4000,
                timerProgressBar: true
            });
        } else {
            alert(message);
        }
    };
    
    // NOTE: On ne peut pas remplacer window.confirm() directement car c'est une fonction native
    // Utiliser showConfirm() à la place pour les confirmations avec SweetAlert2
    
    // Fonction legacy pour compatibilité
    function showSuccessMessage(message) {
        showAlert(message, 'success');
    }
    
    function showErrorMessage(message) {
        showAlert(message, 'error');
    }
    
    function showMessage(message, type = 'info') {
        showAlert(message, type);
    }
    
    // Fonction helper pour les confirmations (retourne une Promise)
    window.showConfirm = function(message, title = 'Confirmation') {
        return new Promise((resolve) => {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: title,
                    text: message,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Oui',
                    cancelButtonText: 'Non'
                }).then((result) => {
                    resolve(result.isConfirmed);
                });
            } else {
                resolve(window.confirm(message));
            }
        });
    };

    // ============================================
    // FONCTIONS SPÉCIFIQUES POUR LE FORMULAIRE DE TRANSACTION
    // ============================================
    
    function saveTransaction(event) {
        event.preventDefault();
        
        const form = document.getElementById('transactionForm');
        const formData = new FormData(form);
        
        // Ajouter l'action
        const transactionId = document.getElementById('transactionId').value;
        const action = transactionId ? 'update_transaction' : 'add_transaction';
        
        const data = {
            action: action,
            type: document.getElementById('transactionType').value,
            montant: document.getElementById('transactionAmount').value,
            categorie: document.getElementById('transactionCategory').value,
            description: document.getElementById('transactionDescription').value,
            date_transaction: document.getElementById('transactionDate').value,
            payment_method: document.getElementById('transactionPaymentMethod').value,
            statut: document.getElementById('transactionStatus').value
        };
        
        if (transactionId) {
            data.id = transactionId;
        }
        
        if (document.getElementById('transactionUser')) {
            data.user_id = document.getElementById('transactionUser').value;
        }
        
        sendAjaxRequest(data, function(result) {
            closeModal('addTransactionModal');
            // Recharger la page après un court délai
            setTimeout(() => location.reload(), 1500);
        });
    }
    
    function deleteTransaction(id) {
        showConfirm('Êtes-vous sûr de vouloir supprimer cette transaction ?', 'Supprimer la transaction')
            .then((confirmed) => {
                if (confirmed) {
                    sendAjaxRequest({
                        action: 'delete_transaction',
                        id: id
                    }, function(result) {
                        // Supprimer la ligne du tableau
                        const row = document.getElementById(`transaction-${id}`);
                        if (row) {
                            row.style.opacity = '0.5';
                            row.style.transition = 'opacity 0.5s';
                            setTimeout(() => {
                                row.remove();
                                showAlert('Transaction supprim\u00e9e avec succ\u00e8s', 'success');
                            }, 500);
                        } else {
                            showAlert('Transaction supprim\u00e9e avec succ\u00e8s', 'success');
                            setTimeout(() => location.reload(), 1500);
                        }
                    });
                }
            });
    }

    // ============================================
    // FONCTIONS POUR LES AUTRES SECTIONS
    // ============================================
    
    function showAddBudgetModal() {
        showModal('addBudgetModal');
    }
    
    function saveBudget(event) {
        event.preventDefault();
        // Implémenter la logique d'enregistrement du budget
        showSuccessMessage('Fonctionnalité en développement');
        closeModal('addBudgetModal');
    }
    
    function saveRIB(event) {
        event.preventDefault();
        // Implémenter la logique d'enregistrement du RIB
        showSuccessMessage('Fonctionnalité en développement');
        closeModal('editRIBModal');
    }
    
    // Fonctions pour la gestion de la page d'accueil
    function switchHomepageTab(tabName) {
        const tabs = document.querySelectorAll('.homepage-tab');
        const contents = document.querySelectorAll('.homepage-content');
        
        tabs.forEach(tab => {
            tab.classList.remove('active');
            if (tab.getAttribute('data-tab') === tabName) {
                tab.classList.add('active');
            }
        });
        
        contents.forEach(content => {
            content.classList.remove('active');
            if (content.id === tabName + 'Tab') {
                content.classList.add('active');
            }
        });
    }
    
    // showAddHomepageEventModal et showAddSliderImageModal sont déjà définies plus tôt comme window.*
    // Ces définitions locales sont supprimées pour éviter les conflits
    // Utiliser window.showAddHomepageEventModal() et window.showAddSliderImageModal()
    
    

    // ============================================
    // FONCTIONS POUR LE PROFIL
    // ============================================
    
    function updateProfile(event) {
        event.preventDefault();
        
        const data = {
            action: 'update_profile',
            nom: document.getElementById('profileName').value,
            email: document.getElementById('profileEmail').value,
            telephone: document.getElementById('profilePhone').value,
            adresse: document.getElementById('profileAddress').value,
            date_naissance: document.getElementById('profileBirthdate').value
        };
        
        sendAjaxRequest(data, function(result) {
            showSuccessMessage('Profil mis à jour avec succès');
        });
    }
    
    function changePassword(event) {
        event.preventDefault();
        
        const currentPassword = document.getElementById('currentPassword').value;
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        
        if (newPassword !== confirmPassword) {
            showErrorMessage('Les mots de passe ne correspondent pas');
            return;
        }
        
        if (newPassword.length < 6) {
            showErrorMessage('Le mot de passe doit contenir au moins 6 caractères');
            return;
        }
        
        const data = {
            action: 'change_password',
            current_password: currentPassword,
            new_password: newPassword,
            confirm_password: confirmPassword
        };
        
        sendAjaxRequest(data, function(result) {
            document.getElementById('passwordForm').reset();
            showSuccessMessage('Mot de passe changé avec succès');
        });
    }
    
    window.savePreferences = function() {
        const notificationsEl = document.getElementById('notificationsEmail');
        const newsletterEl = document.getElementById('newsletter');
        const languageEl = document.getElementById('language');
        const data = {
            action: 'save_preferences',
            notifications: notificationsEl ? (notificationsEl.checked ? 1 : 0) : 0,
            newsletter: newsletterEl ? (newsletterEl.checked ? 1 : 0) : 0,
            language: languageEl ? languageEl.value : 'fr'
        };
        if (typeof sendAjaxRequest === 'function') {
            sendAjaxRequest(data, function(result) {
                if (typeof showSuccessMessage === 'function') showSuccessMessage('Préférences enregistrées');
                else if (result && result.message) alert(result.message);
                else alert('Préférences enregistrées');
            });
        } else {
            if (typeof showErrorMessage === 'function') showErrorMessage('Fonctions AJAX non disponibles');
            else alert('Fonctions AJAX non disponibles');
        }
    };

    // ============================================
    // FONCTIONS POUR LES ACTIVITÉS
    // ============================================
    
    function registerActivity(activityId) {
        if (!confirm('\u00cates-vous s\u00fbr de vouloir vous inscrire \u00e0 cette activit\u00e9 ?')) {
            return;
        }
        
        sendAjaxRequest({
            action: 'register_activity',
            activity_id: activityId
        }, function(result) {
            showSuccessMessage('Inscription réussie');
            setTimeout(() => location.reload(), 1500);
        });
    }
    
    function cancelRegistration(activityId) {
        if (!confirm('\u00cates-vous s\u00fbr de vouloir annuler votre inscription ?')) {
            return;
        }
        
        sendAjaxRequest({
            action: 'cancel_registration',
            activity_id: activityId
        }, function(result) {
            showSuccessMessage('Inscription annulée');
            setTimeout(() => location.reload(), 1500);
        });
    }

    // ============================================
    // FONCTIONS POUR LA MESSAGERIE
    // ============================================
    
    function refreshMessages() {
        showSuccessMessage('Messages actualisés');
    }
    

    // ============================================
    // FONCTIONS DE DÉVELOPPEMENT/TEST
    // ============================================
    
    // Fonctions temporaires pour tester
    // Ces fonctions sont maintenant définies globalement plus haut dans le fichier
    // makeDonation, viewMyReceipts, copyUserRIB, showUploadPhotoModal sont déjà définies avec window.
    
    // Ces fonctions sont déjà exposées globalement plus haut
    // showAdminPageEditor et hideAdminPageEditor sont définies avec window.
    
    // showUploadPhotoModal est déjà définie globalement plus haut
    if (typeof window.showUploadPhotoModal !== 'function') {
        window.showUploadPhotoModal = function() {
        var modal = document.getElementById('uploadPhotoModal');
        if (!modal) {
            var modalHtml = '<div class="modal" id="uploadPhotoModal"><div class="modal-content" style="max-width: 500px;"><div class="modal-header"><h3 id="uploadPhotoTitle"><i class="fas fa-camera"></i> Changer la photo de profil</h3><button onclick="closeModal(\'uploadPhotoModal\')" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button></div><div class="modal-body"><form id="uploadPhotoForm" onsubmit="uploadProfilePhoto(event)"><input type="hidden" id="uploadUserId" name="user_id" value="<?php echo (int) $user_id; ?>"><div style="text-align: center; margin-bottom: 20px;"><div id="uploadPreview" style="width: 200px; height: 200px; margin: 0 auto; border-radius: 50%; overflow: hidden; background: #f0f0f0; display: flex; align-items: center; justify-content: center;"><i class="fas fa-user" style="font-size: 4rem; color: #999;"></i></div></div><div class="form-group"><label>Sélectionner une photo</label><input type="file" id="profilePhotoInput" name="profile_photo" accept="image/*" required onchange="previewProfilePhoto(this)"><small>Formats acceptés: JPG, PNG, GIF, WebP (max 5MB)</small></div><div style="margin-top: 20px;"><button type="submit" class="btn btn-primary"><i class="fas fa-upload"></i> Uploader</button><button type="button" class="btn btn-secondary" onclick="closeModal(\'uploadPhotoModal\')" style="margin-left: 10px;">Annuler</button></div></form></div></div></div>';
            document.body.insertAdjacentHTML('beforeend', modalHtml);
            modal = document.getElementById('uploadPhotoModal');
        }
        var uploadPhotoForm = document.getElementById('uploadPhotoForm');
        var photoForm = document.getElementById('photoForm');
        if (uploadPhotoForm) {
            uploadPhotoForm.reset();
            var uploadPreview = document.getElementById('uploadPreview');
            if (uploadPreview) uploadPreview.innerHTML = '<i class="fas fa-user" style="font-size: 4rem; color: #999;"></i>';
        } else if (photoForm) {
            photoForm.reset();
            var photoPreview = document.getElementById('photoPreviewImg');
            var placeholder = document.getElementById('photoPreviewPlaceholder');
            if (photoPreview) { photoPreview.style.display = 'none'; photoPreview.src = ''; }
            if (placeholder) placeholder.style.display = 'flex';
        }
        var uploadPhotoTitle = document.getElementById('uploadPhotoTitle');
        if (uploadPhotoTitle) uploadPhotoTitle.textContent = 'Changer ma photo de profil';
        var uploadUserId = document.getElementById('uploadUserId');
        var photoUserId = document.getElementById('photoUserId');
        if (uploadUserId) uploadUserId.value = '<?php echo (int) $user_id; ?>';
        if (photoUserId) photoUserId.value = '<?php echo (int) $user_id; ?>';
        if (typeof showModal === 'function') showModal('uploadPhotoModal');
        else if (modal) modal.classList.add('active');
    }
    
    window.previewProfilePhoto = function(input) {
        if (input && input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                var preview = document.getElementById('uploadPreview');
                if (preview) preview.innerHTML = '<img src="' + e.target.result + '" style="width: 100%; height: 100%; object-fit: cover;">';
            };
            reader.readAsDataURL(input.files[0]);
        }
    };
    
    window.uploadProfilePhoto = function(event) {
        if (event) event.preventDefault();
        if (typeof showLoading === 'function') showLoading();
        var form = document.getElementById('photoForm');
        var fileInput = document.getElementById('profilePhoto');
        if (!form || !fileInput || !fileInput.files || !fileInput.files[0]) {
            if (typeof hideLoading === 'function') hideLoading();
            if (typeof showAlert === 'function') showAlert('Veuillez s\u00e9lectionner une photo', 'error');
            return;
        }
        var formData = new FormData(form);
        formData.append('action', 'upload_profile_photo');
        var uid = document.getElementById('photoUserId');
        if (uid && uid.value) formData.append('user_id', uid.value);
        if (window.csrfToken) formData.append('csrf_token', window.csrfToken);
        var req = (typeof secureFetch === 'function') ? secureFetch('dashboard.php', formData) : fetch('dashboard.php', { method: 'POST', body: formData, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        req.then(function(r) { return (typeof parseJsonResponse === 'function') ? parseJsonResponse(r) : r.json(); })
        .then(function(data) {
            if (typeof hideLoading === 'function') hideLoading();
            if (data.success) {
                if (typeof showAlert === 'function') showAlert(data.message || 'Photo mise \u00e0 jour', 'success');
                if (typeof closeModal === 'function') closeModal('uploadPhotoModal');
                var path = data.photo_path || data.filepath;
                if (path) {
                    var currentPhoto = document.getElementById('currentPhoto');
                    var photoPlaceholder = document.getElementById('photoPlaceholder');
                    if (currentPhoto) { currentPhoto.src = path + '?t=' + Date.now(); currentPhoto.style.display = 'block'; }
                    if (photoPlaceholder) photoPlaceholder.style.display = 'none';
                }
                setTimeout(function() { location.reload(); }, 1500);
            } else {
                if (typeof showAlert === 'function') showAlert(data.message || 'Erreur upload', 'error');
            }
        })
        .catch(function(err) {
            if (typeof hideLoading === 'function') hideLoading();
            if (typeof showAlert === 'function') showAlert('Erreur: ' + (err.body || err.message || 'Upload impossible'), 'error');
        });
    };
    
    window.deleteMyProfilePhoto = window.deleteMyProfilePhoto || function() {
        if (!confirm('\u00cates-vous s\u00fbr de vouloir supprimer votre photo de profil ?')) return;
        if (typeof showLoading === 'function') showLoading();
        var fd = new FormData();
        fd.append('action', 'delete_profile_photo');
        fd.append('user_id', <?php echo json_encode($user_id, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
        if (window.csrfToken) fd.append('csrf_token', window.csrfToken);
        var req = typeof secureFetch === 'function' ? secureFetch('dashboard.php', fd) : fetch('dashboard.php', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        req.then(function(r) { return (r.json && r.json()) || r.text().then(function(t) { try { return JSON.parse(t); } catch (e) { return { success: false, message: t }; }); })
            .then(function(data) {
                if (typeof hideLoading === 'function') hideLoading();
                if (data.success) {
                    if (typeof showAlert === 'function') showAlert('Photo de profil supprim\u00e9e', 'success');
                    setTimeout(function() { location.reload(); }, 1000);
                } else {
                    if (typeof showAlert === 'function') showAlert('Erreur: ' + (data.message || 'Erreur'), 'error');
                }
            })
            .catch(function(err) {
                if (typeof hideLoading === 'function') hideLoading();
                console.error('deleteMyProfilePhoto:', err);
                if (typeof showAlert === 'function') showAlert('Erreur lors de la suppression', 'error');
            });
    };
    
    // ============================================
    // GESTION DES FILTRES
    // ============================================
    
    function filterTransactions(type) {
        const rows = document.querySelectorAll('.transaction-row');
        const filterBadges = document.querySelectorAll('.filter-badge');
        
        // Mettre à jour les badges actifs
        filterBadges.forEach(badge => {
            badge.classList.remove('active');
            if (badge.textContent.includes(type === 'all' ? 'Toutes' : 
                                          type === 'entree' ? 'Entrées' : 'Sorties')) {
                badge.classList.add('active');
            }
        });
        
        // Filtrer les lignes
        rows.forEach(row => {
            if (type === 'all' || row.getAttribute('data-type') === type) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
    
    function searchTransactions(searchTerm) {
        const rows = document.querySelectorAll('.transaction-row');
        const lowerSearchTerm = searchTerm.toLowerCase();
        
        rows.forEach(row => {
            const rowText = row.textContent.toLowerCase();
            row.style.display = rowText.includes(lowerSearchTerm) ? '' : 'none';
        });
    }
    
    function searchMembers(searchTerm) {
        const rows = document.querySelectorAll('.member-row');
        const lowerSearchTerm = searchTerm.toLowerCase();
        
        rows.forEach(row => {
            const rowText = row.textContent.toLowerCase();
            row.style.display = rowText.includes(lowerSearchTerm) ? '' : 'none';
        });
    }
    
    function filterMembersByRole(role) {
        const rows = document.querySelectorAll('.member-row');
        
        rows.forEach(row => {
            const rowRole = row.getAttribute('data-role');
            if (!role || rowRole === role) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
    
    function filterMembersByStatus(status) {
        const rows = document.querySelectorAll('.member-row');
        
        rows.forEach(row => {
            const rowStatus = row.getAttribute('data-status');
            if (!status || rowStatus === status) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    // ============================================
    // CORRECTIONS POUR LES LIENS MANQUANTS
    // ============================================
    
    // Gestion des liens dans la page
    document.addEventListener('click', function(e) {
        // Gestion des liens internes avec hash
        if (e.target.tagName === 'A' && e.target.getAttribute('href') && 
            e.target.getAttribute('href').startsWith('#')) {
            e.preventDefault();
            const sectionId = e.target.getAttribute('href').substring(1);
            switchSection(sectionId);
        }
        
        // Gestion des boutons avec onclick non fonctionnels
        if (e.target.tagName === 'BUTTON' && !e.target.onclick) {
            const btnText = e.target.textContent || e.target.innerHTML;
            if (btnText.includes('Faire un don') || btnText.includes('don')) {
                makeDonation();
            } else if (btnText.includes('Reçu') || btnText.includes('receipt')) {
                viewMyReceipts();
            }
        }
    });

    // ============================================
    // FONCTIONS MANQUANTES POUR LES FONCTIONNALITÉS DES SECTIONS
    // ============================================
    
    // Fonction pour copier le RIB utilisateur - VERSION GLOBALE (utilise window.ribData)
    window.copyUserRIB = function() {
        if (!window.ribData) {
            if (typeof showAlert === 'function') showAlert('Informations RIB non disponibles', 'error');
            else alert('Informations RIB non disponibles');
            return;
        }
        const ribText = 'Banque: ' + (window.ribData.banque || '') + '\nIBAN: ' + (window.ribData.iban || '') + '\nBIC: ' + (window.ribData.bic || '') + '\nTitulaire: ' + (window.ribData.titulaire || '') + '\nAdresse: ' + (window.ribData.adresse || '');
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(ribText).then(function() {
                if (typeof showAlert === 'function') showAlert('RIB copi\u00e9 dans le presse-papiers !', 'success');
                else alert('RIB copi\u00e9 dans le presse-papiers !');
            }).catch(function(err) {
                console.error('Erreur lors de la copie:', err);
                if (typeof copyToClipboardFallback === 'function') copyToClipboardFallback(ribText);
            });
        } else {
            if (typeof copyToClipboardFallback === 'function') copyToClipboardFallback(ribText);
        }
    };
    
    function copyToClipboardFallback(text) {
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.position = 'fixed';
        textArea.style.left = '-999999px';
        document.body.appendChild(textArea);
        textArea.select();
        try {
            document.execCommand('copy');
            if (typeof showAlert === 'function') {
                showAlert('RIB copi\u00e9 dans le presse-papiers !', 'success');
            } else {
                alert('RIB copi\u00e9 dans le presse-papiers !');
            }
        } catch (err) {
            if (typeof showAlert === 'function') {
                showAlert('Erreur lors de la copie. Veuillez copier manuellement.', 'error');
            } else {
                alert('Erreur lors de la copie. Veuillez copier manuellement.');
            }
        }
        document.body.removeChild(textArea);
    }
    
    // Fonction pour faire un don - VERSION GLOBALE
    window.makeDonation = function() {
        const modal = document.getElementById('donationModal');
        if (modal) {
            if (typeof showModal === 'function') {
                showModal('donationModal');
            } else {
                modal.classList.add('active');
            }
        } else {
            if (typeof showAlert === 'function') {
                showAlert('Erreur: Le formulaire de don est introuvable', 'error');
            } else {
                alert('Erreur: Le formulaire de don est introuvable');
            }
        }
    };
    
    // Fonction pour voir mes reçus - VERSION GLOBALE
    window.viewMyReceipts = function() {
        // Basculer vers la section finances
        if (typeof window.switchSection === 'function') {
            window.switchSection('finances');
        }
        
        // Attendre que la section soit visible puis filtrer
        setTimeout(() => {
            // Filtrer les transactions pour montrer seulement les entrées
            const transactionRows = document.querySelectorAll('.payment-item, .transaction-row');
            transactionRows.forEach(row => {
                const type = row.getAttribute('data-type') || '';
                if (type === 'entree' || row.textContent.includes('+')) {
                    row.style.display = '';
                    row.style.borderLeft = '4px solid #2ecc71';
                } else {
                    row.style.display = 'none';
                }
            });
            
            if (typeof showAlert === 'function') {
                showAlert('Affichage de vos re\u00e7us de contribution', 'info');
            }
        }, 500);
    };
    
    // Fonction pour participer à une activité (fidele/adherent) - VERSION GLOBALE
    window.participateInActivity = function(activityId) {
        if (!confirm('Voulez-vous participer \u00e0 cette activit\u00e9 ?')) {
            return;
        }
        
        showLoading();
        
        const formData = new FormData();
        formData.append('action', 'participate_activity');
        formData.append('activity_id', activityId);
        
        secureFetch('dashboard.php', formData)
        .then(response => parseJsonResponse(response))
        .then(data => {
            hideLoading();
            if (data.success) {
                showAlert(data.message || 'Inscription r\u00e9ussie !', 'success');
                setTimeout(() => location.reload(), 1500);
            } else {
                showAlert(data.message || 'Erreur lors de l\'inscription', 'error');
            }
        })
        .catch(error => {
            hideLoading();
            console.error('Error:', error);
            showAlert('Erreur lors de l\'inscription \u00e0 l\'activit\u00e9', 'error');
        });
    }
    
    // Fonction pour générer le rapport d'activités (fidele) - VERSION GLOBALE
    window.generateMyActivityReport = function() {
        showLoading();
        
        const formData = new FormData();
        formData.append('action', 'generate_activity_report');
        
        secureFetch('dashboard.php', formData)
        .then(response => parseJsonResponse(response))
        .then(data => {
            hideLoading();
            if (data.success) {
                showAlert('Rapport d\'activit\u00e9s g\u00e9n\u00e9r\u00e9 avec succ\u00e8s !', 'success');
                if (data.filepath) {
                    const currentPath = window.location.pathname;
                    const basePath = currentPath.substring(0, currentPath.lastIndexOf('/'));
                    const fileUrl = basePath + '/' + data.filepath;
                    window.open(fileUrl, '_blank');
                }
            } else {
                showAlert(data.message || 'Erreur lors de la g\u00e9n\u00e9ration du rapport', 'error');
            }
        })
        .catch(error => {
            hideLoading();
            console.error('Error:', error);
            showAlert('Erreur lors de la g\u00e9n\u00e9ration du rapport d\'activit\u00e9s', 'error');
        });
    }
    
    // Fonction pour afficher un message - VERSION GLOBALE
    window.viewMessage = function(messageId) {
        showLoading();
        
        const formData = new FormData();
        formData.append('action', 'view_message');
        formData.append('message_id', messageId);
        
        secureFetch('dashboard.php', formData)
        .then(response => parseJsonResponse(response))
        .then(data => {
            hideLoading();
            if (data.success) {
                const message = data.message;
                if (typeof window.switchSection === 'function') window.switchSection('messaging');
                const detailsContainer = document.getElementById('messageDetails');
                
                if (!detailsContainer) {
                    showAlert('Erreur: Conteneur de message introuvable', 'error');
                    return;
                }
                
                // Échapper les valeurs pour éviter les erreurs d'échappement hexadécimal
                const subject = (message.subject || 'Sans objet').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                const senderName = (message.sender_name || 'Expéditeur inconnu').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                const content = (message.content || 'Aucun contenu').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                const dateStr = new Date(message.created_at).toLocaleString('fr-FR');
                const subjectEscaped = JSON.stringify(message.subject || '');
                const senderId = message.sender_id || 0;
                const messageId = message.id;
                
                var attachHtml = message.attachment_path ? '<div style="margin-bottom:20px;padding:12px;background:#e3f2fd;border-radius:8px;border-left:4px solid #2196f3;"><strong><i class="fas fa-paperclip"></i> Fichier joint</strong><br><a href="download_message_attachment.php?message_id=' + message.id + '" class="btn btn-sm btn-outline-primary" style="margin-top:8px;display:inline-flex;align-items:center;gap:6px;"><i class="fas fa-download"></i> Télécharger le fichier</a></div>' : '';
                var subjForReply = (message.subject || '').replace(/'/g, "\\'");
                var emailEsc = (message.sender_email || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
                var replyArgs = senderId + ',' + (message.sender_email ? ("'" + emailEsc + "'") : 'null') + ",'" + subjForReply + "'";
                var html = '<div class="message-header" style="border-bottom: 2px solid #e9ecef; padding-bottom: 20px; margin-bottom: 20px;">' +
                    '<h4 style="margin-bottom: 10px; color: #2c3e50;">' + subject + '</h4>' +
                    '<div style="display: flex; justify-content: space-between; color: #666; flex-wrap: wrap;">' +
                    '<div><strong>De:</strong> ' + senderName + '</div>' +
                    '<div>' + dateStr + '</div>' +
                    '</div></div>' +
                    '<div class="message-content" style="white-space: pre-wrap; margin-bottom: 20px; padding: 20px; background: #f8f9fa; border-radius: 8px;">' +
                    content +
                    '</div>' +
                    attachHtml +
                    '<div class="message-actions" style="display: flex; gap: 10px; flex-wrap: wrap;">' +
                    '<button class="btn btn-primary" onclick="replyToMessage(' + replyArgs + ')"><i class="fas fa-reply"></i> Répondre</button>' +
                    '<button class="btn btn-secondary" onclick="forwardMessage(' + messageId + ')"><i class="fas fa-share"></i> Transférer</button>' +
                    '<button class="btn btn-danger" onclick="deleteMessage(' + messageId + ')"><i class="fas fa-trash"></i> Supprimer</button>' +
                    '</div>';
                
                detailsContainer.innerHTML = html;
                
                // Marquer le message comme lu visuellement
                const messageItem = document.querySelector('.message-item[onclick*="' + messageId + '"], .message-item[data-id="' + messageId + '"]');
                if (messageItem) {
                    messageItem.classList.remove('unread');
                    const badge = messageItem.querySelector('.badge');
                    if (badge) badge.remove();
                }
            } else {
                showAlert(data.message || 'Erreur lors du chargement du message', 'error');
            }
        })
        .catch(error => {
            hideLoading();
            console.error('Error:', error);
            showAlert('Erreur lors du chargement du message', 'error');
        });
    }
    
    // Fonction pour afficher le modal de nouveau message - VERSION GLOBALE
    window.showNewMessageModal = function() {
        const modal = document.getElementById('newMessageModal');
        if (modal) {
            const form = modal.querySelector('form');
            if (form) form.reset();
            showModal('newMessageModal');
        } else {
            showAlert('Le formulaire de message est introuvable. Veuillez recharger la page.', 'error');
        }
    }
    
    // Fonction pour supprimer un message - VERSION GLOBALE
    window.deleteMessage = function(messageId) {
        if (!confirm('\u00cates-vous s\u00fbr de vouloir supprimer ce message ?')) {
            return;
        }
        
        showLoading();
        
        const formData = new FormData();
        formData.append('action', 'delete_message');
        formData.append('message_id', messageId);
        
        secureFetch('dashboard.php', formData)
        .then(response => parseJsonResponse(response))
        .then(data => {
            hideLoading();
            if (data.success) {
                showAlert('Message supprim\u00e9 avec succ\u00e8s', 'success');
                const messageItem = document.querySelector('.message-item[onclick*="' + messageId + '"], .message-item[data-id="' + messageId + '"]');
                if (messageItem) messageItem.remove();
                const detailsContainer = document.getElementById('messageDetails');
                if (detailsContainer) {
                    detailsContainer.innerHTML = '<div style="text-align: center; padding: 40px; color: #95a5a6;"><i class="fas fa-envelope-open fa-3x" style="margin-bottom: 20px;"></i><p>Sélectionnez un message pour le lire</p></div>';
                }
                setTimeout(() => refreshMessages(), 500);
            } else {
                showAlert(data.message || 'Erreur lors de la suppression', 'error');
            }
        })
        .catch(error => {
            hideLoading();
            console.error('Error:', error);
            showAlert('Erreur lors de la suppression du message', 'error');
        });
    };
    
    // ============================================
    // FONCTIONS COMPLÉMENTAIRES POUR FIDELE/ADHERENT
    // ============================================
    
    // Afficher le modal de contribution avec type pré-sélectionné
    window.showContributionModal = function(type) {
        const modal = document.getElementById('contributionModal');
        const modalTitle = document.getElementById('contributionModalTitle');
        const typeInput = document.getElementById('contributionType');
        const form = document.getElementById('contributionForm');
        
        if (!modal || !modalTitle || !typeInput) {
            showAlert('Erreur: Modal de contribution introuvable', 'error');
            return;
        }
        
        const typeLabels = {
            'don': 'Faire un don',
            'cotisation': 'Payer une cotisation',
            'dime': 'Dîme',
            'offrande': 'Offrande'
        };
        
        modalTitle.textContent = typeLabels[type] || 'Effectuer une contribution';
        typeInput.value = type;
        
        if (form) form.reset();
        typeInput.value = type;
        
        showModal('contributionModal');
    };
    
    // Soumettre une contribution
    window.submitContribution = function(e) {
        if (e) e.preventDefault();
        
        const form = document.getElementById('contributionForm');
        if (!form) {
            showAlert('Erreur: Formulaire introuvable', 'error');
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'add_donation');
        formData.append('categorie', document.getElementById('contributionType').value);
        formData.append('montant', document.getElementById('contributionAmount').value);
        formData.append('description', document.getElementById('contributionDescription').value || '');
        formData.append('payment_method', document.getElementById('contributionPaymentMethod').value);
        
        const amount = parseFloat(document.getElementById('contributionAmount').value || 0);
        if (!amount || amount <= 0) {
            showAlert('Veuillez entrer un montant valide', 'error');
            return;
        }
        
        showLoading();
        
        secureFetch('dashboard.php', formData)
        .then(response => parseJsonResponse(response))
        .then(data => {
            hideLoading();
            if (data.success) {
                showAlert(data.message || 'Contribution enregistr\u00e9e avec succ\u00e8s !', 'success');
                closeModal('contributionModal');
                form.reset();
                setTimeout(() => location.reload(), 1500);
            } else {
                showAlert(data.message || 'Erreur lors de l\'enregistrement', 'error');
            }
        })
        .catch(error => {
            hideLoading();
            console.error('Error:', error);
            showAlert('Erreur lors de l\'enregistrement de la contribution', 'error');
        });
    };
    
    // Se désinscrire d'une activité
    window.cancelActivityRegistration = function(activityId) {
        if (!confirm('Êtes-vous sûr de vouloir vous désinscrire de cette activité ?')) {
            return;
        }
        
        showLoading();
        
        const formData = new FormData();
        formData.append('action', 'cancel_activity_registration');
        formData.append('activity_id', activityId);
        
        secureFetch('dashboard.php', formData)
        .then(response => parseJsonResponse(response))
        .then(data => {
            hideLoading();
            if (data.success) {
                showAlert(data.message || 'Désinscription réussie', 'success');
                setTimeout(() => location.reload(), 1500);
            } else {
                showAlert(data.message || 'Erreur lors de la désinscription', 'error');
            }
        })
        .catch(error => {
            hideLoading();
            console.error('Error:', error);
            showAlert('Erreur lors de la d\u00e9sinscription', 'error');
        });
    };
    
    // Télécharger mes transactions
    window.downloadMyTransactions = function() {
        showLoading();
        
        const formData = new FormData();
        formData.append('action', 'download_my_transactions');
        
        secureFetch('dashboard.php', formData)
        .then(response => {
            if (response.ok) {
                return response.blob();
            }
            return response.json().then(data => {
                throw new Error(data.message || 'Erreur lors du téléchargement');
            });
        })
        .then(blob => {
            hideLoading();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'mes_transactions_' + new Date().toISOString().split('T')[0] + '.txt';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
            showAlert('T\u00e9l\u00e9chargement r\u00e9ussi !', 'success');
        })
        .catch(error => {
            hideLoading();
            console.error('Error:', error);
            showAlert(error.message || 'Erreur lors du téléchargement', 'error');
        });
    };
    
    // Imprimer mes transactions
    window.printMyTransactions = function() {
        const transactions = document.querySelectorAll('.payment-item');
        if (transactions.length === 0) {
            showAlert('Aucune transaction \u00e0 imprimer', 'info');
            return;
        }
        
        let printContent = '<html><head><title>Mes Transactions - ACAD</title>';
        printContent += '<style>body{font-family:Arial,sans-serif;padding:20px;}h1{color:#2c3e50;}table{width:100%;border-collapse:collapse;margin-top:20px;}th,td{border:1px solid #ddd;padding:8px;text-align:left;}th{background-color:#3498db;color:white;}</style>';
        printContent += '</head><body><h1>Mes Transactions - ACAD</h1><table><tr><th>Date</th><th>Description</th><th>Catégorie</th><th>Montant</th><th>Statut</th></tr>';
        
        transactions.forEach(item => {
            var dEl = item.querySelector('div[style*="font-weight: 600"]');
            const description = (dEl && dEl.textContent) || '';
            var dtEl = item.querySelector('div[style*="font-size: 0.9rem"]');
            const details = (dtEl && dtEl.textContent) || '';
            var mEl = item.querySelector('div[style*="font-weight: 700"]');
            const montant = (mEl && mEl.textContent) || '';
            var sEl = item.querySelector('.badge');
            const statut = (sEl && sEl.textContent) || '';
            
            const parts = details.split('•');
            const date = (parts[0] && parts[0].trim) ? parts[0].trim() : '';
            const categorie = (parts[1] && parts[1].trim) ? parts[1].trim() : '';
            
            printContent += `<tr><td>${date}</td><td>${description}</td><td>${categorie}</td><td>${montant}</td><td>${statut}</td></tr>`;
        });
        
        printContent += '</table></body></html>';
        
        const printWindow = window.open('', '_blank');
        printWindow.document.write(printContent);
        printWindow.document.close();
        printWindow.print();
    };

    if (window.ACAD_DEBUG) console.log('Dashboard JavaScript chargé avec succès');// Forcer l'affichage de la section overview
            const overview = document.getElementById('overview');
            if (overview) {
                overview.style.display = 'block';
                overview.style.visibility = 'visible';
                overview.style.opacity = '1';
                overview.classList.add('active');
            }
            
            // S'assurer que main-content est visible
            const mainContent = document.querySelector('.main-content');
            if (mainContent) {
                mainContent.style.display = 'block';
                mainContent.style.visibility = 'visible';
            }
            
            // S'assurer que sectionsContainer est visible
            const sectionsContainer = document.getElementById('sectionsContainer');
            if (sectionsContainer) {
                sectionsContainer.style.display = 'block';
                sectionsContainer.style.visibility = 'visible';
            }
        }
        
        // Exécuter immédiatement
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', forceDisplaySections);
        } else {
            forceDisplaySections();
        }
        
        // Réessayer après un court délai
        setTimeout(forceDisplaySections, 100);
        setTimeout(forceDisplaySections, 500);
    })();
    </script>

    <!-- Styles supplémentaires : voir assets/css/dashboard-overrides.css -->

    <script src="./assets/js/dashboard-contributions-fallbacks.js?v=1"></script>
    
    <!-- Script pour forcer l'application du thème Luxembourg (theme-luxembourg-apply.js) -->
    <script src="./assets/js/theme-luxembourg-apply.js"></script>
    
    <!-- Script pour la gestion des permissions (Super Admin uniquement) -->
    <?php if ($user_role === 'super-admin'): ?>
    <script src="./assets/js/dashboard-permissions.js?v=2"></script>
    <?php endif; ?>
    
    <?php if ($user_role === 'super-admin' || $user_role === 'admin'): ?>
    <script src="./assets/js/dashboard-admin-stubs-apply.js?v=1"></script>
    <?php endif; ?>
    <!-- PWA : enregistrement du Service Worker -->
    <script>if ('serviceWorker' in navigator) navigator.serviceWorker.register('sw.js').catch(function(){});</script>
    <!-- RIB : ACAD_RIB, ribData → includes/dashboard/inline-config.php (head) -->

</body>
</html>
