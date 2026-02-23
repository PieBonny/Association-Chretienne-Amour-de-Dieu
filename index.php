<?php
// index.php - PAGE D'ACCUEIL AVEC SLIDER, ÉVÉNEMENTS ET VIDÉOS
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/includes/security_helper.php';

// ============================================
// Récupérer le contenu dynamique
// ============================================

// Connexion à la base de données
try {
    $db = connectDatabase();
} catch (Throwable $e) {
    error_log("Erreur connexion DB index: " . $e->getMessage() . " [" . $e->getFile() . ":" . $e->getLine() . "]");
    $db = null;
}

require_once __DIR__ . '/includes/home/data.php';

// Statistiques (conservées pour une utilisation future si nécessaire)
$stats = [
    'total_members' => 0,
    'total_donations' => 0,
    'upcoming_activities' => count($upcoming_activities)
];

if ($db) {
    try {
        // Nombre total de membres
        $query = "SELECT COUNT(*) as total FROM users WHERE status = 'actif' OR status IS NULL";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['total_members'] = $result['total'] ?? 0;
        
        // Total des dons
        $query = "SELECT SUM(montant) as total FROM finances WHERE statut = 'confirme' AND type_transaction = 'entree'";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch();
        $stats['total_donations'] = $result['total'] ?? 0;
    } catch (PDOException $e) {
        error_log("Erreur stats: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ACAD Association - Accueil</title>
    <meta name="description" content="Association Chrétienne Amour de Dieu (ACAD) Luxembourg - Communauté de foi, culte dominical, activités et événements.">
    <meta property="og:title" content="ACAD Association - Accueil">
    <meta property="og:description" content="Association Chrétienne Amour de Dieu (ACAD) Luxembourg - Communauté de foi et d'amour.">
    <meta property="og:type" content="website">
    <?php if (defined('APP_URL') && APP_URL !== ''): ?>
    <meta property="og:url" content="<?php echo htmlspecialchars(APP_URL . '/index.php'); ?>">
    <link rel="canonical" href="<?php echo escapeHtmlAttr(APP_URL . '/index.php'); ?>">
    <?php elseif (!empty($_SERVER['HTTP_HOST'])): $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'); ?>
    <meta property="og:url" content="<?php echo htmlspecialchars($baseUrl . '/index.php'); ?>">
    <link rel="canonical" href="<?php echo escapeHtmlAttr($baseUrl . '/index.php'); ?>">
    <?php endif; ?>
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#2C5F7C">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="sitemap" type="application/xml" title="Sitemap" href="<?php echo defined('APP_URL') ? escapeHtmlAttr(APP_URL . '/sitemap.php') : 'sitemap.php'; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/acad-base.css">
    <link rel="stylesheet" href="assets/css/acad-unified-premium.css">
    <link rel="stylesheet" href="assets/css/homepage-style.css">
    <link rel="stylesheet" href="assets/css/acad-homepage.css">
    <style>
        /* Styles spécifiques supplémentaires pour index.php */
        /* ============================================
           COULEURS DU LUXEMBOURG
           Rouge: #ed2939
           Blanc: #ffffff
           Bleu clair: #00a1de
           ============================================ */
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f8f9fa;
        }
        
        /* ============================================
           HERO SLIDER AMÉLIORÉ
           ============================================ */
        .hero-slider {
            height: 650px;
            position: relative;
            overflow: hidden;
            margin-top: 70px;
        }
        
        .slider-container {
            height: 100%;
            position: relative;
        }
        
        .slide {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            transition: opacity 1s ease;
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .slide::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(0, 0, 0, 0.35) 0%, rgba(0, 0, 0, 0.15) 100%);
            pointer-events: none;
        }
        
        .slide.active {
            opacity: 1;
        }
        
        .slide .slide-content {
            position: relative;
            z-index: 1;
        }
        
        .slide-content {
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
            padding: 2.5rem 3rem;
            border-radius: 20px;
            max-width: 640px;
            text-align: center;
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.22);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12), inset 0 1px 0 rgba(255, 255, 255, 0.15);
        }
        
        .slide-title {
            font-size: 2.8rem;
            margin-bottom: 1rem;
            color: #fff;
            font-weight: 800;
            text-shadow: 0 2px 12px rgba(0, 0, 0, 0.5), 0 0 2px rgba(0, 0, 0, 0.4);
            letter-spacing: 0.02em;
        }
        
        .slide-description {
            font-size: 1.2rem;
            margin-bottom: 1.5rem;
            color: rgba(255, 255, 255, 0.98);
            line-height: 1.7;
            background: rgba(0, 0, 0, 0.28);
            padding: 1rem 1.25rem;
            border-radius: 12px;
            border-left: 4px solid rgba(255, 255, 255, 0.5);
            text-shadow: 0 1px 4px rgba(0, 0, 0, 0.4);
            font-weight: 500;
        }
        
        .btn-slider {
            background: rgba(255, 255, 255, 0.18);
            color: #fff;
            padding: 0.85rem 2.5rem;
            border-radius: 28px;
            text-decoration: none;
            font-weight: 700;
            display: inline-block;
            transition: all 0.3s ease;
            border: 2px solid rgba(255, 255, 255, 0.5);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.3);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
        }
        
        .btn-slider:hover {
            background: rgba(255, 255, 255, 0.35);
            color: #fff;
            border-color: rgba(255, 255, 255, 0.8);
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
        }
        
        .slider-controls {
            position: absolute;
            bottom: 2rem;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 1rem;
        }
        
        .slider-dot {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.7);
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid white;
        }
        
        .slider-dot.active {
            background: #ed2939;
            transform: scale(1.3);
            border-color: #ed2939;
        }
        
        /* ============================================
           SECTION PRÉSENTATION ACAD
           ============================================ */
        .presentation-section {
            padding: 6rem 2rem;
            background: linear-gradient(135deg, #ffffff 0%, #f0f8ff 100%);
            position: relative;
            overflow: hidden;
        }
        
        .presentation-container {
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }
        
        .presentation-title {
            text-align: center;
            font-size: 3rem;
            color: #0A0A0A !important;
            margin-bottom: 2rem;
            font-weight: 800;
            position: relative;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .presentation-title span {
            color: #00a1de;
        }
        
        .presentation-title:after {
            content: '';
            display: block;
            width: 150px;
            height: 4px;
            background: linear-gradient(90deg, #ED2939, #87CEEB, #D4AF37);
            margin: 1.5rem auto;
            border-radius: 2px;
        }
        
        .presentation-subtitle {
            text-align: center;
            font-size: 1.5rem;
            color: #2c3e50;
            margin-bottom: 3rem;
            font-weight: 600;
            font-style: italic;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.8;
        }
        
        .presentation-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
            margin-bottom: 4rem;
        }
        
        .presentation-text {
            font-size: 1.15rem;
            line-height: 1.8;
            color: #444;
            text-align: justify;
        }
        
        .presentation-text p {
            margin-bottom: 1.5rem;
        }
        
        .presentation-text strong {
            color: #ed2939;
            font-weight: 700;
        }
        
        .presentation-image {
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            height: 400px;
            background: linear-gradient(45deg, #00a1de, #ed2939);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        
        .presentation-image:before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('https://images.unsplash.com/photo-1500382017468-9049fed747ef?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            opacity: 0.95;
        }
        
        
        .mission-vision {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 3rem;
            margin-top: 4rem;
        }
        
        .mission-card, .vision-card {
            background: white;
            padding: 3rem;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            text-align: center;
            transition: all 0.4s ease;
            border-top: 5px solid #00a1de;
            border: 2px solid rgba(212, 175, 55, 0.2);
        }
        
        .mission-card h3,
        .vision-card h3 {
            color: #0A0A0A !important;
            font-weight: 700;
        }
        
        .mission-card p,
        .vision-card p {
            color: #1A1A1A !important;
            line-height: 1.8;
        }
        
        .mission-card strong,
        .vision-card strong {
            color: #0A0A0A !important;
            font-weight: 700;
        }
        
        .mission-card:hover, .vision-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 25px 50px rgba(0, 161, 222, 0.2);
        }
        
        .mission-card {
            border-top-color: #ed2939;
        }
        
        .mission-card:hover {
            box-shadow: 0 25px 50px rgba(237, 41, 57, 0.2);
        }
        
        .card-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(45deg, #ed2939, #00a1de);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            color: white;
            font-size: 2.5rem;
        }
        
        .mission-card .card-icon {
            background: linear-gradient(45deg, #ed2939, #ff6b6b);
        }
        
        .vision-card .card-icon {
            background: linear-gradient(45deg, #00a1de, #4d96ff);
        }
        
        .card-title {
            font-size: 1.8rem;
            color: #0A0A0A !important;
            margin-bottom: 1.5rem;
            font-weight: 700;
        }
        
        .card-content {
            color: #1A1A1A !important;
            line-height: 1.8;
            font-size: 1.1rem;
            font-weight: 500;
        }
        
        .card-content strong {
            color: #0A0A0A !important;
            font-weight: 700;
        }
        
        .scripture-verse {
            text-align: center;
            margin-top: 4rem;
            padding: 2.5rem;
            background: linear-gradient(135deg, #ed2939, #ff6b6b);
            border-radius: 15px;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .scripture-verse:before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('https://images.unsplash.com/photo-1500382017468-9049fed747ef?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            opacity: 0.1;
        }
        
        .scripture-text {
            font-size: 1.4rem;
            font-style: italic;
            margin-bottom: 1rem;
            line-height: 1.8;
            position: relative;
            z-index: 1;
            font-weight: 500;
        }
        
        .scripture-reference {
            font-size: 1.1rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
            font-weight: 600;
        }
        
        /* ============================================
           ANNONCES
           ============================================ */
        #announcements {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 20px;
            margin-bottom: 4rem;
        }
        
        .announcements-container {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            border-left: 5px solid #ed2939;
        }
        
        .announcement-item {
            border: 1px solid rgba(212, 175, 55, 0.2);
            padding: 1.5rem;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            transition: all 0.3s ease;
        }
        
        .announcement-item h4,
        .announcement-item h3 {
            color: #0A0A0A !important;
            font-weight: 700;
        }
        
        .announcement-item p {
            color: #1A1A1A !important;
            line-height: 1.8;
        }
        
        .announcement-item strong {
            color: #0A0A0A !important;
            font-weight: 700;
        }
        
        .announcement-item:last-child {
            border-bottom: none;
        }
        
        .announcement-item:hover {
            background: #f8f9fa;
            transform: translateX(5px);
        }
        
        .announcement-icon {
            color: #ed2939;
            font-size: 1.5rem;
            min-width: 40px;
        }
        
        .announcement-title {
            color: #0A0A0A !important;
            font-weight: 700;
        }
        
        .announcement-content {
            color: #1A1A1A !important;
            line-height: 1.8;
        }
        
        .announcement-content strong {
            color: #0A0A0A !important;
            font-weight: 700;
        }
        
        .announcement-content h4 {
            color: #0A0A0A !important;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .announcement-content p {
            color: #1A1A1A !important;
            line-height: 1.8;
        }
        
        .announcement-content strong {
            color: #0A0A0A !important;
            font-weight: 700;
        }
        
        .announcement-content p {
            color: #666;
            font-size: 0.95rem;
            line-height: 1.5;
        }
        
        .announcement-date {
            color: #00a1de;
            font-size: 0.85rem;
            font-weight: 600;
            margin-top: 0.5rem;
        }
        
        .no-announcements {
            text-align: center;
            padding: 3rem;
            color: #7f8c8d;
        }
        
        /* ============================================
           TÉMOIGNAGES
           ============================================ */
        #testimonials {
            background: linear-gradient(135deg, #00a1de 0%, #0077b6 100%);
            color: white;
            border-radius: 20px;
            margin-bottom: 4rem;
        }
        
        #testimonials .section-title {
            color: white;
        }
        
        #testimonials .section-title:after {
            background: white;
        }
        
        .testimonials-slider {
            position: relative;
            overflow: hidden;
            padding: 2rem 0;
        }
        
        .testimonials-container {
            display: flex;
            transition: transform 0.5s ease;
        }
        
        .testimonial-group {
            display: flex;
            gap: 2rem;
            min-width: 100%;
            padding: 0 1rem;
        }
        
        .testimonial-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 2rem;
            flex: 1;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            border-top: 4px solid #ed2939;
            border: 2px solid rgba(212, 175, 55, 0.2);
        }
        
        .testimonial-content {
            color: #1A1A1A !important;
            font-style: italic;
            line-height: 1.8;
            margin-bottom: 1.5rem;
            font-size: 1.05rem;
            position: relative;
            padding-left: 1.5rem;
            font-weight: 500;
        }
        
        .testimonial-content strong {
            color: #0A0A0A !important;
            font-weight: 700;
        }
        
        .testimonial-content:before {
            content: '"';
            font-size: 4rem;
            color: #00a1de;
            position: absolute;
            left: -0.5rem;
            top: -1rem;
            opacity: 0.5;
            font-family: serif;
        }
        
        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .testimonial-author strong {
            color: #0A0A0A !important;
            font-weight: 700;
        }
        
        .testimonial-author span {
            color: #1A1A1A !important;
            font-weight: 500;
        }
        
        .author-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(45deg, #ed2939, #00a1de);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .author-info h4 {
            color: #2c3e50;
            margin-bottom: 0.25rem;
        }
        
        .author-info p {
            color: #00a1de;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .testimonials-controls {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .testimonial-prev,
        .testimonial-next {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: white;
            color: #00a1de;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .testimonial-prev:hover,
        .testimonial-next:hover {
            background: #ed2939;
            color: white;
            transform: scale(1.1);
        }
        
        .testimonial-dots {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
            margin-top: 1.5rem;
        }
        
        .testimonial-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.5);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .testimonial-dot.active {
            background: white;
            transform: scale(1.3);
        }
        
        /* ============================================
           ÉVÉNEMENTS
           ============================================ */
        .section {
            padding: 5rem 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .section-title {
            text-align: center;
            font-size: 2.5rem;
            color: #0A0A0A !important;
            margin-bottom: 3rem;
            position: relative;
            font-weight: 700;
        }
        
        .section-title:after {
            content: '';
            display: block;
            width: 100px;
            height: 4px;
            background: linear-gradient(90deg, #ED2939, #87CEEB, #D4AF37);
            margin: 1rem auto;
            border-radius: 2px;
        }
        
        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 4rem;
        }
        
        .event-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            transition: all 0.4s ease;
            border-top: 4px solid #ed2939;
            border: 2px solid rgba(212, 175, 55, 0.2);
        }
        
        .event-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(237, 41, 57, 0.15);
            border-color: rgba(212, 175, 55, 0.4);
        }
        
        .event-card h3,
        .event-card h4 {
            color: #0A0A0A !important;
            font-weight: 700;
        }
        
        .event-card p {
            color: #1A1A1A !important;
            line-height: 1.8;
        }
        
        .event-card strong {
            color: #0A0A0A !important;
            font-weight: 700;
        }
        
        .event-header {
            padding: 1.8rem;
            background: linear-gradient(90deg, #00a1de 0%, #2c3e50 100%);
            color: white;
        }
        
        .event-date {
            font-size: 1rem;
            opacity: 0.9;
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .event-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.8rem;
        }
        
        .event-type {
            display: inline-block;
            padding: 0.4rem 1rem;
            background: rgba(255,255,255,0.25);
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .event-body {
            padding: 1.8rem;
        }
        
        .event-body h3,
        .event-body h4 {
            color: #0A0A0A !important;
            font-weight: 700;
        }
        
        .event-body p {
            color: #1A1A1A !important;
            line-height: 1.8;
        }
        
        .event-body strong {
            color: #0A0A0A !important;
            font-weight: 700;
        }
        
        .event-description {
            color: #1A1A1A !important;
            line-height: 1.8;
            font-weight: 500;
            margin-top: 1rem;
        }
        
        .event-description strong {
            color: #0A0A0A !important;
            font-weight: 700;
        }
        
        .event-priority {
            display: inline-block;
            padding: 0.4rem 1.2rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 700;
        }
        
        .priority-high {
            background: #ffebee;
            color: #c62828;
            border: 2px solid #c62828;
        }
        
        .priority-medium {
            background: #fff8e1;
            color: #f57c00;
            border: 2px solid #f57c00;
        }
        
        .priority-low {
            background: #e8f5e9;
            color: #2e7d32;
            border: 2px solid #2e7d32;
        }
        
        /* ============================================
           VIDÉOS
           ============================================ */
        .videos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 4rem;
        }
        
        .video-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .video-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 161, 222, 0.2);
        }
        
        .video-thumbnail {
            height: 220px;
            background: linear-gradient(45deg, #2c3e50, #00a1de);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 4rem;
            position: relative;
            overflow: hidden;
        }
        
        .video-play-btn {
            position: absolute;
            background: rgba(237, 41, 57, 0.95);
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .video-play-btn:hover {
            transform: scale(1.15);
            background: rgba(237, 41, 57, 1);
            box-shadow: 0 0 30px rgba(237, 41, 57, 0.7);
        }
        
        .video-info {
            padding: 1.8rem;
        }
        
        .video-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: #0A0A0A !important;
            margin-bottom: 0.8rem;
        }
        
        .video-description {
            color: #1A1A1A !important;
            font-size: 1rem;
            line-height: 1.8;
            font-weight: 500;
        }
        
        .video-description strong {
            color: #0A0A0A !important;
            font-weight: 700;
        }
        
        /* ============================================
           ACTIVITÉS
           ============================================ */
        .activities-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
        }
        
        .activity-item {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            gap: 1.5rem;
            transition: all 0.3s ease;
            border-left: 4px solid #00a1de;
        }
        
        .activity-item:hover {
            transform: translateX(10px);
            box-shadow: 0 15px 30px rgba(0, 161, 222, 0.15);
        }
        
        .activity-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(45deg, #ed2939, #00a1de);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }
        
        .activity-details {
            flex: 1;
        }
        
        .activity-title {
            font-weight: 700;
            color: #0A0A0A !important;
            margin-bottom: 0.5rem;
            font-size: 1.2rem;
        }
        
        .activity-date {
            color: #ED2939 !important;
            font-size: 1rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .activity-details p {
            color: #1A1A1A !important;
            line-height: 1.8;
        }
        
        .activity-details strong {
            color: #0A0A0A !important;
            font-weight: 700;
        }
        
        /* ============================================
           À PROPOS
           ============================================ */
        #about {
            background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
            color: white;
            border-radius: 20px;
        }
        
        #about .section-title {
            color: white;
        }
        
        #about .section-title:after {
            background: linear-gradient(90deg, #ed2939, #00a1de);
        }
        
        .about-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 3rem;
            margin-top: 3rem;
        }
        
        .about-card {
            text-align: center;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .about-card h3,
        .about-card h4 {
            color: #FFFFFF !important;
            font-weight: 700;
        }
        
        .about-card p {
            color: rgba(255, 255, 255, 0.95) !important;
            line-height: 1.8;
        }
        
        .about-card strong {
            color: #FFFFFF !important;
            font-weight: 700;
        }
        
        .about-card:hover {
            transform: translateY(-10px);
            background: rgba(255, 255, 255, 0.15);
            border-color: #00a1de;
        }
        
        .about-card i {
            font-size: 3rem;
            margin-bottom: 1.5rem;
            color: #00a1de;
        }
        
        .about-card h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: #FFFFFF !important;
            font-weight: 700;
        }
        
        .about-card p {
            color: rgba(255, 255, 255, 0.95) !important;
            line-height: 1.8;
            font-weight: 500;
        }
        
        .about-card p strong {
            color: #FFFFFF !important;
            font-weight: 700;
        }
        
        /* ============================================
           FOOTER
           ============================================ */
        .footer {
            background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
            color: white;
            padding: 4rem 2rem 2rem;
            border-top: 5px solid #ed2939;
        }
        
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 3rem;
        }
        
        .footer-section h3 {
            font-size: 1.4rem;
            margin-bottom: 1.5rem;
            color: #00a1de;
        }
        
        .footer-section p {
            color: #bdc3c7;
            line-height: 1.6;
            margin-bottom: 1rem;
        }
        
        .footer-links {
            list-style: none;
        }
        
        .footer-links li {
            margin-bottom: 0.8rem;
        }
        
        .footer-links a {
            color: #bdc3c7;
            text-decoration: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .footer-links a:hover {
            color: #00a1de;
            transform: translateX(5px);
        }
        
        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .social-links a {
            width: 45px;
            height: 45px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 1.2rem;
        }
        
        .social-links a:hover {
            background: #ed2939;
            transform: translateY(-5px) rotate(10deg);
            box-shadow: 0 5px 15px rgba(237, 41, 57, 0.4);
        }
        
        .footer-bottom {
            text-align: center;
            margin-top: 4rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            color: #bdc3c7;
            font-size: 0.95rem;
        }
        
        /* ============================================
           MODAL VIDÉO
           ============================================ */
        #videoModal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.95);
            z-index: 3000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            position: relative;
            width: 90%;
            max-width: 900px;
            animation: modalFadeIn 0.3s ease;
        }
        
        @keyframes modalFadeIn {
            from { opacity: 0; transform: scale(0.9); }
            to { opacity: 1; transform: scale(1); }
        }
        
        .close-modal {
            position: absolute;
            top: -50px;
            right: 0;
            background: #ed2939;
            border: none;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            font-size: 1.2rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .close-modal:hover {
            background: white;
            color: #ed2939;
            transform: rotate(90deg);
        }
        
        #videoPlayer {
            width: 100%;
            aspect-ratio: 16/9;
            background: #000;
            border-radius: 10px;
            overflow: hidden;
        }
        
        /* ============================================
           RESPONSIVE
           ============================================ */
        @media (max-width: 1024px) {
            .hero-slider {
                height: 550px;
            }
            
            .slide-content {
                padding: 2.5rem;
                margin: 1.5rem;
            }
            
            .slide-title {
                font-size: 2.3rem;
            }
            
            .presentation-content {
                grid-template-columns: 1fr;
                gap: 3rem;
            }
            
            .presentation-title {
                font-size: 2.5rem;
            }
        }
        
        @media (max-width: 768px) {
            .navbar {
                padding: 0.8rem 1rem;
            }
            
            .nav-links {
                gap: 0.8rem;
            }
            
            .nav-links a {
                font-size: 0.9rem;
                padding: 0.4rem 0.8rem;
            }
            
            .btn-login {
                padding: 0.5rem 1.2rem;
                font-size: 0.9rem;
            }
            
            .hero-slider {
                height: 450px;
            }
            
            .slide-content {
                padding: 2rem;
                margin: 1rem;
            }
            
            .slide-title {
                font-size: 1.8rem;
            }
            
            .slide-description {
                font-size: 1rem;
            }
            
            .presentation-section {
                padding: 4rem 1.5rem;
            }
            
            .presentation-title {
                font-size: 2rem;
            }
            
            .presentation-subtitle {
                font-size: 1.2rem;
            }
            
            .mission-vision {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .mission-card, .vision-card {
                padding: 2rem;
            }
            
            .section {
                padding: 3rem 1rem;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .testimonial-group {
                flex-direction: column;
            }
            
            .events-grid,
            .videos-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .navbar-container {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem 0;
            }
            
            .nav-links {
                width: 100%;
                justify-content: center;
                flex-wrap: wrap;
            }
            
            .hero-slider {
                height: 350px;
                margin-top: 120px;
            }
            
            .slide-content {
                padding: 1.5rem;
            }
            
            .slide-title {
                font-size: 1.5rem;
            }
            
            .presentation-title {
                font-size: 1.8rem;
            }
            
            .presentation-subtitle {
                font-size: 1.1rem;
            }
            
            .scripture-text {
                font-size: 1.2rem;
            }
            
            .activity-item {
                flex-direction: column;
                text-align: center;
                padding: 1.5rem;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
            }
        }
        .btn-theme-toggle {
            background: rgba(255,255,255,0.15);
            border: none;
            color: #fff;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 8px;
        }
        .btn-theme-toggle:hover { background: rgba(255,255,255,0.25); }
        .skip-to-content {
            position: absolute;
            top: -100px;
            left: 10px;
            padding: 10px 16px;
            background: #2C5F7C;
            color: #fff;
            text-decoration: none;
            font-weight: 600;
            border-radius: 6px;
            z-index: 10000;
            transition: top 0.2s;
        }
        .skip-to-content:focus { top: 10px; outline: 2px solid #00a1de; outline-offset: 2px; }
        .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
        body.theme-dark .navbar { background: #1a1a2e; }
        body.theme-dark .section { background: #16213e; color: #e8e8e8; }
        body.theme-dark .footer { background: linear-gradient(135deg, #1a1a2e 0%, #0f0f1a 100%); }
        body.theme-dark .home-card, body.theme-dark .activity-item { background: rgba(255,255,255,0.05); color: #e8e8e8; }
    </style>
    <script type="application/ld+json">
    {"@context":"https://schema.org","@type":"Organization","name":"ACAD Association Chrétienne Amour de Dieu","url":<?php echo json_encode(defined('APP_URL') ? APP_URL : ''); ?>,"description":"Association chrétienne au Luxembourg - Communauté de foi, culte dominical, activités et événements.","address":{"@type":"PostalAddress","addressCountry":"LU"}}
    </script>
</head>
<body class="acad-site" id="acad-body">
    <a href="#presentation" class="skip-to-content">Aller au contenu principal</a>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="navbar-container">
            <a href="index.php" class="logo">
                <i class="fas fa-church"></i>
                <span>ACAD Luxembourg</span>
            </a>
            
            <div class="nav-links">
                <a href="index.php" class="active">Accueil</a>
                <a href="#announcements">Annonces</a>
                <a href="#events">Événements</a>
                <a href="#activities">Activités</a>
                <a href="#videos">Vidéos</a>
                <a href="#about">À propos</a>
                <a href="contact.php">Contact</a>
                <a href="dashboard.php" class="nav-link-dashboard" title="Espace membre">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Espace membre</span>
                </a>
                <button type="button" class="btn-theme-toggle" id="themeToggle" title="Mode sombre / clair" aria-label="Basculer le thème">
                    <i class="fas fa-moon" id="themeIcon" aria-hidden="true"></i>
                </button>
                <a href="login.php" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>Connexion</span>
                </a>
            </div>
        </div>
    </nav>
    
    <!-- Barre verticale de photos à gauche -->
    <div class="photo-sidebar" id="photoSidebar">
        <div class="photo-sidebar-header">
            <h3>Galerie Photos</h3>
            <button class="photo-sidebar-toggle" onclick="togglePhotoSidebar()" type="button" aria-label="Ouvrir ou fermer la galerie photos">
                <i class="fas fa-chevron-left" aria-hidden="true"></i>
            </button>
        </div>
        <div class="photo-sidebar-content" id="photoSidebarContent">
            <?php
            // Utiliser les images spécifiques pour la barre verticale
            if (!empty($sidebar_gallery_images)):
                foreach ($sidebar_gallery_images as $gallery_image):
            ?>
                <div class="photo-item" data-image-path="<?php echo escapeHtmlAttr($gallery_image['image_path'] ?? ''); ?>" role="button" tabindex="0" title="Voir en grand">
                    <img src="<?php echo escapeHtml($gallery_image['image_path'] ?? ''); ?>" alt="<?php echo escapeHtmlAttr($gallery_image['title'] ?? 'Photo'); ?>" loading="lazy">
                    <div class="photo-overlay">
                        <i class="fas fa-eye"></i>
                    </div>
                </div>
            <?php 
                endforeach;
            else:
            ?>
                <div class="photo-empty">
                    <i class="fas fa-images"></i>
                    <p>Aucune photo disponible</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php require __DIR__ . '/includes/home/slider.php'; ?>
    
    <!-- Présentation ACAD -->
    <?php require __DIR__ . '/includes/home/presentation.php'; ?>
    
    <?php require __DIR__ . '/includes/home/announcements.php'; ?>
    
    <?php require __DIR__ . '/includes/home/testimonials.php'; ?>
    
    <?php require __DIR__ . '/includes/home/events.php'; ?>
    
    <?php require __DIR__ . '/includes/home/videos.php'; ?>
    
    <?php require __DIR__ . '/includes/home/activities.php'; ?>
    
    <?php require __DIR__ . '/includes/home/about.php'; ?>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>ACAD Association</h3>
                <p>
                    Une communauté dédiée à la foi, l'espoir et l'amour. 
                    Rejoignez-nous pour partager des moments inoubliables et grandir ensemble spirituellement.
                </p>
                <form id="newsletter-form" class="footer-newsletter" style="margin-top:1rem;">
                    <label for="newsletter-email" class="sr-only">Email pour la newsletter</label>
                    <input type="email" id="newsletter-email" name="email" placeholder="Votre email (newsletter)" required style="padding:8px 12px;border-radius:6px;border:1px solid rgba(255,255,255,0.3);background:rgba(255,255,255,0.1);color:#fff;width:100%;max-width:260px;">
                    <button type="submit" style="margin-top:8px;padding:8px 16px;background:#00a1de;color:#fff;border:none;border-radius:6px;cursor:pointer;font-weight:600;">S'inscrire</button>
                </form>
                <p id="newsletter-msg" style="margin-top:8px;font-size:0.9rem;display:none;"></p>
                <div class="social-links">
                    <?php if (!empty($contact_social['social_facebook'])): ?>
                    <a href="<?php echo escapeHtmlAttr($contact_social['social_facebook']); ?>" target="_blank" rel="noopener noreferrer" title="Facebook" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <?php endif; ?>
                    <?php if (!empty($contact_social['social_twitter'])): ?>
                    <a href="<?php echo escapeHtmlAttr($contact_social['social_twitter']); ?>" target="_blank" rel="noopener noreferrer" title="Twitter" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <?php endif; ?>
                    <?php if (!empty($contact_social['social_instagram'])): ?>
                    <a href="<?php echo escapeHtmlAttr($contact_social['social_instagram']); ?>" target="_blank" rel="noopener noreferrer" title="Instagram" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <?php endif; ?>
                    <?php if (!empty($contact_social['social_youtube'])): ?>
                    <a href="<?php echo escapeHtmlAttr($contact_social['social_youtube']); ?>" target="_blank" rel="noopener noreferrer" title="YouTube" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                    <?php endif; ?>
                    <?php if (!empty($footer_whatsapp_url)): ?>
                    <a href="<?php echo escapeHtmlAttr($footer_whatsapp_url); ?>" target="_blank" rel="noopener noreferrer" title="WhatsApp" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                    <?php endif; ?>
                    <?php if (!empty($contact_social['social_linkedin'])): ?>
                    <a href="<?php echo escapeHtmlAttr($contact_social['social_linkedin']); ?>" target="_blank" rel="noopener noreferrer" title="LinkedIn" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="footer-section">
                <h3>Liens rapides</h3>
                <ul class="footer-links">
                    <li><a href="index.php"><i class="fas fa-home"></i> Accueil</a></li>
                    <li><a href="#presentation"><i class="fas fa-info-circle"></i> Notre Mission</a></li>
                    <li><a href="#announcements"><i class="fas fa-bullhorn"></i> Annonces</a></li>
                    <li><a href="#events"><i class="fas fa-calendar"></i> Événements</a></li>
                    <li><a href="#activities"><i class="fas fa-running"></i> Activités</a></li>
                    <li><a href="contact.php"><i class="fas fa-envelope"></i> Contact</a></li>
                    <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Espace membre</a></li>
                    <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Connexion</a></li>
                    <li><a href="premiers-pas.php"><i class="fas fa-road"></i> Premiers pas</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3>Contact</h3>
                <?php if (!empty($contact_social['contact_address'])): ?>
                <p><i class="fas fa-map-marker-alt"></i> <?php echo escapeHtml($contact_social['contact_address']); ?></p>
                <?php endif; ?>
                <?php if (!empty($contact_social['contact_phone'])): ?>
                <p><i class="fas fa-phone"></i> <a href="tel:<?php echo escapeHtmlAttr(preg_replace('/\s+/', '', $contact_social['contact_phone'])); ?>" style="color:inherit;"><?php echo escapeHtml($contact_social['contact_phone']); ?></a></p>
                <?php endif; ?>
                <?php if (!empty($contact_social['contact_email'])): ?>
                <p><i class="fas fa-envelope"></i> <a href="mailto:<?php echo escapeHtmlAttr($contact_social['contact_email']); ?>" style="color:inherit;"><?php echo escapeHtml($contact_social['contact_email']); ?></a></p>
                <?php endif; ?>
                <?php if (!empty($contact_social['contact_hours'])): ?>
                <p><i class="fas fa-clock"></i> <?php echo escapeHtml($contact_social['contact_hours']); ?></p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> ACAD Association Chrétienne Amour de Dieu. Tous droits réservés.</p>
        </div>
    </footer>
    
    <!-- Video Modal -->
    <div id="videoModal">
        <div class="modal-content">
            <button class="close-modal" onclick="closeVideo()">
                <i class="fas fa-times"></i>
            </button>
            <div id="videoPlayer"></div>
        </div>
    </div>
    
    <script>
    // ============================================
    // Slider functionality
    // ============================================
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize slider
        initSlider();
        
        // Initialize smooth scrolling
        initSmoothScroll();
        
        // Initialize testimonials slider
        initTestimonialsSlider();
        
        // Initialize navigation scroll effect
        initNavbarEffect();
    });
    
    function initSlider() {
        const slides = document.querySelectorAll('.slide');
        const dots = document.querySelectorAll('.slider-dot');
        let currentSlide = 0;
        
        if (slides.length === 0) return;
        
        // Auto slide every 6 seconds
        setInterval(() => {
            nextSlide();
        }, 6000);
        
        // Add click events to dots
        dots.forEach((dot, index) => {
            dot.addEventListener('click', () => {
                goToSlide(index);
            });
        });
        
        function nextSlide() {
            slides[currentSlide].classList.remove('active');
            dots[currentSlide].classList.remove('active');
            
            currentSlide = (currentSlide + 1) % slides.length;
            
            slides[currentSlide].classList.add('active');
            dots[currentSlide].classList.add('active');
        }
        
        function goToSlide(index) {
            slides[currentSlide].classList.remove('active');
            dots[currentSlide].classList.remove('active');
            
            currentSlide = index;
            
            slides[currentSlide].classList.add('active');
            dots[currentSlide].classList.add('active');
        }
    }
    
    // ============================================
    // Testimonials Slider
    // ============================================
    function initTestimonialsSlider() {
        const testimonials = <?php echo json_encode($testimonials); ?>;
        const container = document.getElementById('testimonialsContainer');
        const dotsContainer = document.getElementById('testimonialDots');
        const prevBtn = document.getElementById('testimonialPrev');
        const nextBtn = document.getElementById('testimonialNext');
        
        if (testimonials.length === 0) return;
        
        // Group testimonials by 2
        const groups = [];
        for (let i = 0; i < testimonials.length; i += 2) {
            groups.push(testimonials.slice(i, i + 2));
        }
        
        // Create HTML for each group
        groups.forEach((group, groupIndex) => {
            const groupDiv = document.createElement('div');
            groupDiv.className = 'testimonial-group';
            groupDiv.style.transform = `translateX(${groupIndex * 100}%)`;
            
            group.forEach(testimonial => {
                const firstLetter = testimonial.author_name ? testimonial.author_name.charAt(0).toUpperCase() : 'A';
                
                groupDiv.innerHTML += `
                    <div class="testimonial-card">
                        <div class="testimonial-content">
                            ${testimonial.content}
                        </div>
                        <div class="testimonial-author">
                            <div class="author-avatar">${firstLetter}</div>
                            <div class="author-info">
                                <h4>${testimonial.author_name || 'Anonyme'}</h4>
                                <p>${testimonial.author_role || 'Membre'}</p>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            container.appendChild(groupDiv);
        });
        
        // Create dots
        groups.forEach((_, index) => {
            const dot = document.createElement('div');
            dot.className = `testimonial-dot ${index === 0 ? 'active' : ''}`;
            dot.dataset.index = index;
            dot.addEventListener('click', () => {
                goToTestimonialGroup(index);
            });
            dotsContainer.appendChild(dot);
        });
        
        let currentGroup = 0;
        const totalGroups = groups.length;
        
        // Set initial position
        updateSliderPosition();
        
        // Event listeners
        prevBtn.addEventListener('click', () => {
            currentGroup = (currentGroup - 1 + totalGroups) % totalGroups;
            updateSliderPosition();
        });
        
        nextBtn.addEventListener('click', () => {
            currentGroup = (currentGroup + 1) % totalGroups;
            updateSliderPosition();
        });
        
        // Auto slide every 8 seconds
        setInterval(() => {
            currentGroup = (currentGroup + 1) % totalGroups;
            updateSliderPosition();
        }, 8000);
        
        function updateSliderPosition() {
            container.style.transform = `translateX(-${currentGroup * 100}%)`;
            
            // Update dots
            document.querySelectorAll('.testimonial-dot').forEach((dot, index) => {
                dot.classList.toggle('active', index === currentGroup);
            });
        }
        
        function goToTestimonialGroup(index) {
            currentGroup = index;
            updateSliderPosition();
        }
    }
    
    // ============================================
    // Smooth Scrolling
    // ============================================
    function initSmoothScroll() {
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                
                if (href === '#') return;
                
                e.preventDefault();
                
                const target = document.querySelector(href);
                if (target) {
                    window.scrollTo({
                        top: target.offsetTop - 80,
                        behavior: 'smooth'
                    });
                    
                    // Update active nav link
                    document.querySelectorAll('.nav-links a').forEach(link => {
                        link.classList.remove('active');
                    });
                    this.classList.add('active');
                }
            });
        });
    }
    
    // ============================================
    // Video functionality
    // ============================================
    function playVideo(url, type) {
        const modal = document.getElementById('videoModal');
        const player = document.getElementById('videoPlayer');
        
        modal.style.display = 'flex';
        
        if (type === 'youtube') {
            const videoId = extractYouTubeId(url);
            if (videoId) {
                player.innerHTML = `
                    <iframe 
                        src="https://www.youtube.com/embed/${videoId}?autoplay=1&rel=0&modestbranding=1" 
                        frameborder="0" 
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                        allowfullscreen
                        style="width: 100%; height: 100%;"
                    ></iframe>
                `;
            }
        } else if (type === 'vimeo') {
            const videoId = extractVimeoId(url);
            if (videoId) {
                player.innerHTML = `
                    <iframe 
                        src="https://player.vimeo.com/video/${videoId}?autoplay=1&title=0&byline=0&portrait=0" 
                        frameborder="0" 
                        allow="autoplay; fullscreen; picture-in-picture" 
                        allowfullscreen
                        style="width: 100%; height: 100%;"
                    ></iframe>
                `;
            }
        } else {
            player.innerHTML = `
                <video controls autoplay style="width: 100%; height: 100%;">
                    <source src="${url}" type="video/mp4">
                    Votre navigateur ne supporte pas la lecture de vidéos.
                </video>
            `;
        }
    }
    
    function extractYouTubeId(url) {
        const regExp = /^.*((youtu.be\/)|(v\/)|(\/u\/\w\/)|(embed\/)|(watch\?))\??v?=?([^#&?]*).*/;
        const match = url.match(regExp);
        return (match && match[7].length === 11) ? match[7] : false;
    }
    
    function extractVimeoId(url) {
        const regExp = /^.*(vimeo\.com\/)((channels\/[A-z]+\/)|(groups\/[A-z]+\/videos\/))?([0-9]+)/;
        const match = url.match(regExp);
        return match ? match[5] : false;
    }
    
    function closeVideo() {
        const modal = document.getElementById('videoModal');
        const player = document.getElementById('videoPlayer');
        
        modal.style.display = 'none';
        player.innerHTML = '';
    }
    
    // Close video when clicking outside
    document.getElementById('videoModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeVideo();
        }
    });
    
    // ============================================
    // Navigation scroll effect - Premium
    // ============================================
    function initNavbarEffect() {
        const navbar = document.querySelector('.navbar');
        
        // L'effet scroll est déjà géré par la classe .scrolled dans le CSS
        // On ajoute juste la détection du scroll
        window.addEventListener('scroll', function() {
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
            
            // Update active nav link based on scroll position
            const sections = document.querySelectorAll('section[id]');
            let current = '';
            
            sections.forEach(section => {
                const sectionTop = section.offsetTop - 100;
                const sectionHeight = section.clientHeight;
                if (window.scrollY >= sectionTop && window.scrollY < sectionTop + sectionHeight) {
                    current = section.getAttribute('id');
                }
            });
            
            document.querySelectorAll('.nav-links a').forEach(link => {
                link.classList.remove('active');
                if (link.getAttribute('href') === `#${current}` || 
                    (current === '' && link.getAttribute('href') === 'index.php')) {
                    link.classList.add('active');
                }
            });
        });
    }
    </script>
    
    <script>
    // Fonctions pour la barre verticale de photos
    function togglePhotoSidebar() {
        const sidebar = document.getElementById('photoSidebar');
        const toggle = document.querySelector('.photo-sidebar-toggle i');
        
        if (sidebar.classList.contains('collapsed')) {
            sidebar.classList.remove('collapsed');
            toggle.classList.remove('fa-chevron-right');
            toggle.classList.add('fa-chevron-left');
        } else {
            sidebar.classList.add('collapsed');
            toggle.classList.remove('fa-chevron-left');
            toggle.classList.add('fa-chevron-right');
        }
    }
    
    function viewPhotoInSlider(imagePath, index) {
        // Trouver le slide correspondant et l'activer
        const slides = document.querySelectorAll('.slide');
        const dots = document.querySelectorAll('.slider-dot');
        
        // Trouver l'index du slide avec cette image
        let slideIndex = -1;
        slides.forEach((slide, i) => {
            if (slide.style.backgroundImage.includes(imagePath)) {
                slideIndex = i;
            }
        });
        
        if (slideIndex >= 0) {
            // Désactiver tous les slides
            slides.forEach(slide => slide.classList.remove('active'));
            dots.forEach(dot => dot.classList.remove('active'));
            
            // Activer le slide correspondant
            slides[slideIndex].classList.add('active');
            dots[slideIndex].classList.add('active');
            
            // Faire défiler jusqu'au slider
            document.getElementById('slider').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
    
    function viewSidebarPhoto(imagePath) {
        if (!imagePath) return;
        // URL absolue pour les chemins relatifs (ex: uploads/slider/photo.jpg)
        var url = imagePath;
        if (!/^https?:\/\//i.test(url)) {
            var base = window.location.pathname.replace(/\/[^/]*$/, '') || '';
            url = (base ? base + '/' : '/') + url.replace(/^\//, '');
            url = window.location.origin + url;
        }
        window.open(url, '_blank');
    }
    
    // Liaison clic barre verticale (photos) et vidéos au chargement
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.photo-item[data-image-path]').forEach(function(el) {
            el.addEventListener('click', function() { viewSidebarPhoto(this.getAttribute('data-image-path')); });
            el.addEventListener('keydown', function(e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); viewSidebarPhoto(this.getAttribute('data-image-path')); } });
        });
        document.querySelectorAll('.video-play-btn[data-video-url]').forEach(function(el) {
            el.addEventListener('click', function() { playVideo(this.getAttribute('data-video-url'), this.getAttribute('data-video-type') || 'youtube'); });
            el.addEventListener('keydown', function(e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); playVideo(this.getAttribute('data-video-url'), this.getAttribute('data-video-type') || 'youtube'); } });
        });
    });
    
    // Navbar Premium - Effets interactifs
    document.addEventListener('DOMContentLoaded', function() {
        const navbar = document.querySelector('.navbar');
        
        // Effet au scroll
        window.addEventListener('scroll', function() {
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
        
        // Animation des liens au survol et au clic
        document.querySelectorAll('.nav-links a').forEach(link => {
            // Effet de clic
            link.addEventListener('click', function(e) {
                // Ne pas ajouter l'animation si c'est un lien externe
                if (this.getAttribute('href') && !this.getAttribute('href').startsWith('#')) {
                    return;
                }
                
                // Ajouter l'animation de clic
                this.classList.add('clicked');
                setTimeout(() => {
                    this.classList.remove('clicked');
                }, 300);
            });
        });
        
        // Effet parallaxe léger pour le logo
        let lastScroll = 0;
        const logo = document.querySelector('.logo');
        
        window.addEventListener('scroll', function() {
            const currentScroll = window.pageYOffset;
            
            if (currentScroll > lastScroll && currentScroll > 100) {
                logo.style.transform = 'translateY(-5px)';
            } else {
                logo.style.transform = 'translateY(0)';
            }
            
            lastScroll = currentScroll;
        });
    });
    </script>
    
    <!-- Script pour forcer l'application du thème Luxembourg -->
    <script src="assets/js/theme-luxembourg-apply.js"></script>
    <script>
        // Application FORCÉE du thème "Luxembourg Moderne" sur la page d'accueil
        (function() {
            'use strict';
            const theme = {
                red: '#ED2939',
                redDark: '#C41E2E',
                blue: '#00A1DE',
                blueDark: '#0080B3',
                white: '#FFFFFF',
                bgPrimary: '#F8F9FA',
                gradient: 'linear-gradient(135deg, #ED2939 0%, #00A1DE 100%)'
            };
            
            function forceTheme() {
                // Hero sections
                const heroSections = document.querySelectorAll('.hero-section, .banner-section, section[class*="hero"], section[class*="banner"]');
                heroSections.forEach(section => {
                    section.style.setProperty('background', theme.gradient, 'important');
                    section.style.setProperty('background-image', theme.gradient, 'important');
                    section.style.setProperty('color', theme.white, 'important');
                });
                
                // Titres hero
                const heroTitles = document.querySelectorAll('.hero-title, .banner-title, h1.hero-title, h1.banner-title');
                heroTitles.forEach(title => {
                    title.style.setProperty('color', theme.white, 'important');
                });
                
                // Cartes de la page d'accueil
                const homeCards = document.querySelectorAll('.home-card, .feature-card, .card[class*="home"], .card[class*="feature"]');
                homeCards.forEach(card => {
                    card.style.setProperty('background', theme.bgPrimary === '#F8F9FA' ? '#FFFFFF' : theme.bgPrimary, 'important');
                });
                
                // Boutons
                const btnPrimary = document.querySelectorAll('.btn-primary, button.btn-primary, a.btn-primary');
                btnPrimary.forEach(btn => {
                    btn.style.setProperty('background', `linear-gradient(135deg, ${theme.red} 0%, ${theme.redDark} 100%)`, 'important');
                    btn.style.setProperty('color', theme.white, 'important');
                });
                
                const btnSecondary = document.querySelectorAll('.btn-secondary, button.btn-secondary, a.btn-secondary');
                btnSecondary.forEach(btn => {
                    btn.style.setProperty('background', `linear-gradient(135deg, ${theme.blue} 0%, ${theme.blueDark} 100%)`, 'important');
                    btn.style.setProperty('color', theme.white, 'important');
                });
            }
            
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', forceTheme);
            } else {
                forceTheme();
            }
            
            setTimeout(forceTheme, 100);
            setTimeout(forceTheme, 500);
            setTimeout(forceTheme, 1000);
        })();
    </script>
    <script>
    (function(){
        var key = 'acad_home_theme';
        var body = document.getElementById('acad-body');
        var toggle = document.getElementById('themeToggle');
        var icon = document.getElementById('themeIcon');
        var isDark = localStorage.getItem(key) === 'dark';
        function apply() {
            if (isDark) {
                body.classList.add('theme-dark');
                if (icon) { icon.className = 'fas fa-sun'; }
            } else {
                body.classList.remove('theme-dark');
                if (icon) { icon.className = 'fas fa-moon'; }
            }
        }
        apply();
        if (toggle) toggle.addEventListener('click', function() {
            isDark = !isDark;
            localStorage.setItem(key, isDark ? 'dark' : 'light');
            apply();
        });
    })();
    </script>
    <script>
    (function(){
        var form = document.getElementById('newsletter-form');
        var msg = document.getElementById('newsletter-msg');
        if (form && msg) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                var email = document.getElementById('newsletter-email');
                if (!email || !email.value) return;
                msg.style.display = 'block';
                msg.textContent = 'Inscription en cours...';
                msg.style.color = '#bdc3c7';
                var fd = new FormData();
                fd.append('email', email.value);
                fetch('newsletter_subscribe.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        msg.textContent = data.message || (data.success ? 'Merci, vous êtes inscrit.' : 'Erreur.');
                        msg.style.color = data.success ? '#2ecc71' : '#e74c3c';
                        if (data.success) form.reset();
                    })
                    .catch(function() { msg.textContent = 'Erreur de connexion.'; msg.style.color = '#e74c3c'; });
            });
        }
    })();
    </script>
    <script>if ('serviceWorker' in navigator) navigator.serviceWorker.register('sw.js').catch(function(){});</script>
    <?php require_once __DIR__ . '/includes/cookie_consent_banner.php'; ?>
</body>