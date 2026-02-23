# Changelog ACAD

## [2.1.1] - 2026-01

### Priorités hautes et moyennes – Corrections (2026-01)

- **display_errors** : verify_login, reset_install, install, register chargent config.php ; plus de ini_set display_errors 1.
- **Appels AJAX** : fetch get_member/get_activity/get_message remplacés par dashboard.php + action (FormData, secureFetch).
- **Rate limiting** : login checkRateLimit ; api/auth checkRateLimit login et register.
- **uploads/** : .htaccess pour interdire exécution .php.
- **api/auth** : config.php pour display_errors ; session via config ; fin de fichier sans ?>.
- **install** : fin de fichier sans ?>.
- **PDF module reports** : generatePDFFromReport utilise TCPDF si vendor présent ; contenu base64 ; fallback texte si erreur.
- **Rapports** : dashboard gère content+filename (PDF base64, CSV, TXT) ; téléchargement via Blob ; generateFinancialReportWithOptions idem.
- **Nettoyage rapports** : `reports/cleanup_old_reports.php` (CLI ou web admin) ; action `cleanup_old_reports` dans module administration ; bouton « Nettoyer les anciens rapports » (Maintenance) ; rétention 30 jours.
- **Chemins** : `__DIR__` pour config/database dans install, register, index, dashboard, api (index, activites, membres, profile, finances, auth), payment (process, complete), reports (generate, delete, list, cleanup), migrate_passwords, reset_passwords, create_tables, repair_database, finances_export, setup_database, includes/functions ; docs DEPLOYMENT section cron.
- **reports/generate.php** : `__DIR__` pour vendor/autoload, reports_dir, logo ; fin de fichier sans `?>`.
- **list_reports** : extension `.excel` reconnue ; `pathinfo['extension']` sécurisé (fichiers sans extension).
- **Pagination membres** : si total > 50, barre « Page 1 / N | Suiv. » sous le tableau ; `loadMembers(page)` appelle `get_members` (page, limit 50), remplace le tbody et met à jour la barre (Préc. | Suiv.) ; `data-user-id` sur `body` pour les actions.
- **Fins de fichier** : newline en fin de `list_reports.php`, `delete_report.php`.
- **Sécurité** : `reports/.htaccess` (Options -Indexes) ; `logs/.htaccess` (Require all denied). DEPLOYMENT précisé. `cache/` déjà protégé (Deny from all).
- **index.php** : chargement de `config.php` pour display_errors, .env et session ; suppression du `session_start()` redondant (géré par config).
- **Rapports filepath** : `list_reports` et `reports/generate.php` retournent `filepath` en URL relative (`reports/filename`) pour que `window.open` fonctionne.
- **console.log en production** : script early dans le dashboard qui définit `ACAD_DEBUG` selon `APP_ENV` et remplace `console.log` par un no-op si `APP_ENV=production`.
- **reports/generate.php** : chargement de `config.php` (display_errors, .env, session) ; suppression de `session_start()` redondant.
- **Helper status/statut** : `normalizeStatus($row, $default)` dans `security_helper.php` ; utilisé dans `get_members` (module members).
- **ANALYSE_PROJET_2026** : sections 3 et 6 mises à jour (faiblesses corrigées) ; nouvelle section 7 « Réalisé (2026-01) » avec tableau des actions faites.
- **Cache HTTP assets** : `assets/.htaccess` avec `Cache-Control: public, max-age=86400` pour JS, CSS, fonts, images.
- **window.open + noopener** : override global dans le dashboard ; toute fenêtre ouverte a `opener = null`.
- **PHPUnit** : `composer require-dev phpunit/phpunit` ; `phpunit.xml.dist`, `tests/bootstrap.php`, `tests/Unit/ConfigTest.php` ; section Tests dans `docs/DEPLOYMENT.md`.
- **Reports** : `list_reports.php` et `delete_report.php` chargent `config.php` ; suppression de `session_start` redondante. `delete_report.php` : paramètres `filename` ou `file`, validation `basename` + regex `[a-zA-Z0-9_.\-]`, vérification `realpath` pour éviter path traversal.
- **PHPUnit** : `tests/Unit/SecurityHelperTest.php` (tests pour `normalizeStatus`).
- **API** : rate limiting pour requêtes d'écriture (POST, PUT, DELETE, PATCH) sur `api/profile`, `api/activities`, `api/finances`, `api/members` via `checkRateLimit('api_write_<resource>', 80, 3600)` ; `api/auth` inchangé.
- **Section Administration (super-admin / admin)** : Toutes les fonctionnalités activées et opérationnelles.
- **api/permissions.php (500)** : Bootstrap minimal sans `config.php` (évite redirect/timeout) : `load_env` + constantes DB/APP définies localement, session gérée dans l’API. `get_roles` avec `GROUP BY` complet (MySQL strict) ; `get_users_for_roles` avec fallback `app_config`. Try/catch global `Throwable` → 500 + JSON avec message d’erreur. **APP_URL** : si absent ou `http://localhost/acad`, dérivation depuis `HTTP_HOST` + `SCRIPT_NAME` (ex. `http://localhost/ACAD-FINAL`) pour CORS et sous-chemins.
- **JS permissions** : Extraction dans `assets/js/dashboard-permissions.js` (super-admin) ; loadRoles, loadUsersForRoles, assignRoleToUser, saveDefaultRole, showCreateRoleModal, editRole, closeRoleModal, saveRole, deleteRole ; override switchSection ; chargement conditionnel.
- **api/permissions.php** : Tous les handlers (getRoles, getUsersForRoles, saveRole, deleteRole, etc.) et helpers (createPermissionsTable, createAppConfigTable) utilisent `catch (Throwable)` ; réponses 500 en dev incluent `file` et `line` ; `extractBackendMessage` + `X-Requested-With` dans dashboard-permissions.js.
- **Administration** : `get_system_settings` crée `system_settings` si absent (CREATE TABLE IF NOT EXISTS) ; module `ajax.php` `catch (Throwable)` et error_log avec file/line ; `dashboard-admin.js` en-tête `X-Requested-With` sur clear_cache et cleanupOldReports.
- **Diagnostic Permissions** : Page `api/permissions_diagnostic.html` pour tester ping, get_roles et get_users_for_roles ; ping auto au chargement ; affichage HTTP, JSON, file/line. Ouvrir via Apache : `http://localhost/ACAD-FINAL/api/permissions_diagnostic.html`.
- **500 HTML (Apache)** : Connexion MySQL timeout 5s (`PDO::MYSQL_ATTR_CONNECT_TIMEOUT`) dans `database.php` pour éviter blocage → 500 Apache ; `api/perm_bootstrap_only.php` (load_env + defines, sans DB) pour isoler l’erreur ; étape « Bootstrap sans DB » + auto au chargement dans la page diagnostic ; `permissions.php` logue `permissions.php: START` au démarrage ; note sur `C:\xampp\apache\logs\error.log` et `php_error_log` en cas de 500 HTML.
- **Performances** : Suppression des chargements en double de `dashboard-lazy.js` et `dashboard-admin.js` dans le dashboard ; `Cache-Control: no-store, no-cache, must-revalidate, max-age=0` sur toutes les réponses JSON (api permissions, administration, members, activities, finances, messaging, profile, homepage, reports, cleanup_old_reports) pour éviter cache navigateur sur données dynamiques ; `perm_bootstrap_only` renvoie 404 en production ; log `permissions.php: START` uniquement en dev ; preload `acad-base.css` pour LCP (dashboard).
- **Authentification, DB, page d'accueil** : `config/database.php` – indentation corrigée (`cache.php` dans le bloc `if (!defined('DB_HOST'))`) ; `connectDatabase` capture `Throwable` (pas seulement `PDOException`), log avec file/line, retourne `null` en cas d’erreur ; bootstrap DB (`Unknown database`) conserve `Throwable` pour le catch interne. **Dashboard** : `connectDatabase` appelé dans un try-catch, redirection vers login avec `$_SESSION['error_message']` si échec. **Login** : prise en charge de `$_SESSION['error_message']` (affichage puis unset) ; `?timeout=1` affiche « session expirée ». **Config** : timeout session – pas de redirection si requête AJAX (`$_GET['ajax']` ou `X-Requested-With: XMLHttpRequest`). **Index** : try-catch `Throwable` sur `connectDatabase`, log détaillé.
- **Diagnostic DB** : `check_db.php` – vérification MySQL (sans base), création de la base si absente, test `connectDatabase()` ; indication des comptes par défaut en cas de succès ; création de `.env` depuis `env.example` si absent (lien dédié). **install.php** : en échec de connexion, lien vers `check_db.php` ; catch `Throwable` ; message sur `.env` et XAMPP.
- **Erreur DB exposée** : `getLastDbError()` dans `database.php` ; `connectDatabase` enregistre la dernière erreur dans `$GLOBALS['_acad_db_last_error']`. **check_db** étape 4 : si `connectDatabase` échoue, affichage de l’erreur + test de connexion directe à la base ; si la base est joignable, lien « Réparer les tables » (`?fix_users=1`) qui crée `users` et les comptes par défaut. **Login** : en dev, ajout du détail `getLastDbError()` si « Erreur de connexion à la base de données ». **ensureACADSchema** : `catch (Throwable)` et `throw` pour propager l’erreur vers `connectDatabase`.
- **Modules AJAX** : Tous les modules (profile, homepage, members, activities, finances, messaging, administration, reports) vérifient `$db = connectDatabase()` et renvoient JSON + `Cache-Control: no-store` en cas de `null`. `catch (Throwable)` et log avec file/line dans chaque module. **Photo de profil** : `photoFileExists()` dans `functions.php` ; upload/suppression avec `secureFetch` ou `fetch` + `X-Requested-With`. **Témoignages** : `__realDeleteTestimonial` + `deleteTestimonial` avec confirm, CSRF et `X-Requested-With`. **Dashboard** : `X-Requested-With: XMLHttpRequest` ajouté à tous les `fetch('dashboard.php', ...)` pour éviter redirection session sur requêtes AJAX ; stubs editMember/deleteMember sans alerte.
  - **Configuration** : Paramètres système (site_title, site_email, site_phone) via `update_system_settings` ; **Éditer page admin** via `update_admin_page` (welcome_title, welcome_text, contact_info, about_text) ; **Modèles d'emails** (get/update_email_templates) avec formulaire chargé par AJAX ; **Notifications** (get/update_notification_settings) avec cases à cocher.
  - **Maintenance** : **Sauvegarde** (`create_backup`) ; **Journal d'activité** (`showLogs` → `showActivityHistory` / `get_activity_history`) ; **Vider le cache** (`clear_cache_old` + ACADCache + fichiers .cache) ; **Nettoyer anciens rapports** (`cleanupOldReports` → `cleanup_old_reports`), implémentation JS ajoutée.
  - **Rapports** : **Rapport mensuel** (`generateMonthlyReport` → `generate_financial_report` avec `report_type=monthly`, `period_options[month]`, affichage `content` en `<pre>`) ; **Rapport d'activités** et **Rapport financier** inchangés.
  - **Sécurité** : **Logs de sécurité** (`get_security_logs`, format type/user_name/details) ; **Sessions utilisateurs** (`get_user_sessions`, `terminate_session` avec user_id/session_id) ; **Info base de données** (`get_database_info`, database_size formatée).
  - **Actions rapides** : **Email groupé** (`send_mass_email`), **Importer membres** (`import_members`), **Mettre à jour** (ouvre paramètres système). CSRF ajouté à toutes les requêtes admin (updateAdminPage, updateSystemSettings, createBackup, clearCache, cleanupOldReports, terminateSession, sendMassEmailSubmit, importMembersSubmit, updateSystem, updateEmailTemplates, updateNotificationSettings).
  - **Backend** : `modules/administration/ajax.php` – `update_admin_page`, `update_system_settings` (site_title, site_email, site_phone), `get_user_sessions` (user_name, last_activity), `terminate_session` (user_id ou session_id), `get_security_logs` (type, user_name, details), `get_database_info` (database_size), `clear_cache` / `clear_cache_old` (require cache.php, suppression .cache), `get_email_templates` / `update_email_templates`, `get_notification_settings` / `update_notification_settings`. Routes dashboard : `get_email_templates`, `get_notification_settings` en lecture seule ; nouvelles actions administration.

---

## [2.1.0] - 2026-01

### 📦 Extraction JavaScript – Page d’accueil (suite)

#### Module `dashboard-messaging.js` enrichi
- ✅ **toggleRecipientInput** : bascule destinataire interne / externe (affichage, required)
- ✅ **updateMessagesDisplay(messages)** : mise à jour liste reçus + envoyés (escapeHtml, badges)
- ✅ **refreshMessages** : chargement AJAX puis `updateMessagesDisplay` + toast « Messages actualisés »
- ✅ **viewSentMessage** : stub pour détail message envoyé

#### Module `dashboard-homepage.js` enrichi
- ✅ **Slider / Sidebar** : `saveSliderImage`, `editSliderImage`, `deleteSliderImage`, `editSidebarImage`, `deleteSidebarImage`, `previewSidebarImage`
- ✅ **Événements** : `showAddHomepageEventModal`, `editHomepageEvent`, `deleteHomepageEvent`, `saveHomepageEvent`
- ✅ **Témoignages** : `editTestimonial` (chargement via `get_testimonial`), `deleteTestimonial` (suppression AJAX), `saveTestimonial`
- ✅ **Modales** : réutilisation de la même modale pour slider/sidebar avec type `image_type`

#### Bénéfices
- Code homepage centralisé dans un seul module
- Moins de JavaScript inline dans `dashboard.php`
- Fonctions réutilisables et maintenables

### 🎨 Style CSS unifié et thèmes par rôle (dashboard)

#### Design system unifié (`acad-base.css`)
- **Variables** : `--acad-primary`, `--acad-secondary`, `--acad-bg`, `--acad-text`, espacements, rayons, ombres, transitions
- **Transitions globales** : liens, boutons, formulaires, cartes
- **Animations** : `acad-fadeIn`, `acad-scaleIn`, etc.
- **Cartes** : `border-top` accent, `stat-icon` gradient
- **Modales** : fondus + scale à l’ouverture

#### Thèmes dashboard par rôle (`acad-theme-roles.css`)
- **super-admin** : violet/indigo (#5e35b1), or (#ffb300)
- **admin** : bleu (#1565c0), or (#d4af37)
- **adherent / fidele** : vert (#2e7d32), teal (#00897b)
- **Body** : `class="acad-dashboard"` + `data-role` pour appliquer le thème

#### Intégration
- **Dashboard** : `acad-base` + `acad-theme-roles` (en dernier), bloc inline allégé
- **Index / Login** : `acad-base` + `class="acad-site"` sur `<body>`

#### Page d'accueil – design system
- **`acad-homepage.css`** : photo sidebar et navbar via variables (`--acad-secondary`, `--acad-text`, etc.)
- **`index.php`** : chargement de `acad-homepage.css` ; suppression des blocs inline BARRE VERTICALE, NAVBAR et FORCE FINALE (plus de `#D4AF37` / `#1A1A1A` en dur)
- **`homepage-style.css`** : `.photo-sidebar`, `.photo-item`, `.logo`, `.nav-links`, `.btn-login` utilisent `var(--acad-*)` et `var(--acad-duration)` / `var(--acad-ease)`

#### Login – uniforme, chic, sobre
- **`acad-login.css`** : palette via `var(--acad-*)`, fond et bordures sobres, bouton/contenu harmonisés
- **`login.php`** : chargement de `acad-login.css` ; suppression des thèmes Luxembourg (theme-luxembourg-modern, override, force, force-luxembourg)

#### Dashboard – thèmes apaisants, doux, sobres
- **`acad-theme-roles.css`** : couleurs adoucies  
  - **super-admin** : lavande / gris-violet (#6d5d8a), accent #b8a88a  
  - **admin** : bleu-gris doux (#5c7c9a), accent #a89878  
  - **adherent / fidele** : vert sauge (#5a7c5a), teal doux #7a9e9a  

#### Droits d'accès – opérationnel
- **API `api/permissions.php`** : utilisation de `connectDatabase()` au lieu de `new Database()`
- **Modal rôles** : `showModal('roleModal')` / `closeModal('roleModal')`, suppression du `display` inline
- **Cartes rôles** : couleurs via variables ; checkboxes permissions avec `var(--acad-*)`
- **Chargement** : support de `?section=permissions` et `#permissions` au chargement ; `loadRoles()` appelé automatiquement

#### Suite – Login et permissions
- **`acad-login.css`** : sélecteur `.container` (parent de `.login-wrapper`) ; styles `.association-info` en plus de `.info-card`
- **Droits d'accès** : `loadRoles` au chargement si section active ou `?section=permissions` / `#permissions` ; vérification de `switchSection` avant wrapper

#### Droits d'accès – Attribuer rôles et rôle par défaut
- **Attribuer des rôles aux utilisateurs** : tableau (utilisateur, rôle système, rôle personnalisé, Appliquer) ; API `get_users_for_roles` + `assign_role` ; chargement avec `loadUsersForRoles` à l’affichage de la section.
- **Rôle par défaut pour les nouveaux inscrits** : bloc dédié avec select + « Enregistrer » ; API `get_default_role` / `set_default_role` ; stockage dans `app_config` (`default_custom_role_id`).
- **Helper** : `includes/permissions_helper.php` (`ensureAppConfigTable`, `ensureUsersCustomRoleId`, `getDefaultCustomRoleId`).
- **Intégration** : `register.php` et dashboard (`create_member`, `import_members`) utilisent `getDefaultCustomRoleId` et ajoutent `custom_role_id` à l’INSERT si un rôle par défaut est défini.

#### Droits d'accès – UX et correction erreur à la soumission
- **Voir l'utilisateur** : passage en **cartes utilisateur** ; chaque carte affiche nom, email, rôle système, puis choix du rôle personnalisé et « Appliquer ». Libellé « Attribuer des droits aux utilisateurs » avec exemple (ex. gérer uniquement les dons et son profil).
- **Fetch API** : `credentials: 'same-origin'` sur tous les appels à `api/permissions.php` ; `parseJsonResponse` pour réponses non OK et JSON invalide ; messages d'erreur via `err.body` ou `err.message`.
- **JS** : `escapeHtmlPerms` local ; `save_role` / `delete_role` avec credentials + `parseJsonResponse` ; rechargement de `loadUsersForRoles` après save/delete rôle.

---

## [2.0.0] - 2026-01

### 🎨 Application du thème "Élégance Spirituelle"

#### Thème visuel
- ✅ **Palette élégante** : Bleu profond (#2C5F7C) et or (#D4AF37)
- ✅ **Style apaisant** : Fond crème (#F8F6F0) avec accents dorés subtils
- ✅ **Composants stylisés** : Sidebar, cartes, boutons, formulaires, modales
- ✅ **Responsive** : Adapté mobile/tablette/desktop
- ✅ **Animations** : Transitions fluides et effets hover élégants

#### Fichiers créés
- `assets/css/theme-elegance-spirituelle.css` - CSS complet du thème
- Intégré dans `dashboard.php`, `index.php`, `login.php`

### 🚀 Optimisations majeures - Performance

#### Extraction JavaScript
- ✅ **Fichiers modulaires créés** :
  - `assets/js/dashboard-admin.js` - Fonctions administration
  - `assets/js/dashboard-lazy.js` - Lazy loading des sections
- ✅ **Réduction taille** : JavaScript extrait de `dashboard.php`
- ✅ **Chargement modulaire** : Scripts chargés selon les besoins

#### Lazy Loading
- ✅ **Chargement à la demande** : Sections chargées uniquement quand activées
- ✅ **Observer pattern** : MutationObserver pour détecter les changements
- ✅ **Configuration** : Délais adaptatifs pour sections lourdes
- ✅ **Endpoint AJAX** : `action=load_section` pour charger dynamiquement

#### Système de cache
- ✅ **Cache multi-niveaux** : Session (rapide) + Fichiers (persistant)
- ✅ **TTL configurable** : 1h en production, 5min en développement
- ✅ **Requêtes optimisées** : Activités, membres, événements mis en cache
- ✅ **Nettoyage automatique** : Suppression des fichiers expirés
- ✅ **Endpoint** : `action=clear_cache` pour vider le cache

### 🧹 Nettoyage du projet

#### Fichiers supprimés
- ✅ **25 fichiers de documentation obsolète** : Consolidation dans CHANGELOG.md et docs/
- ✅ **1 doublon** : docs/DEPLOIEMENT.md (gardé DEPLOYMENT.md)
- ✅ **5 fichiers de test/debug** : test_database.php, debug_users.php, fichiers de logs temporaires
- ✅ **6 fichiers API dupliqués** : get_activity.php, get_member.php, get_transaction.php (dans ACAD/ et ACAD/api/)
- ✅ **1 fichier obsolète** : index.html (remplacé par index.php dynamique)
- ✅ **Dossier sections/** : Vestiges d'ancienne architecture modulaire

**Total** : 38 fichiers supprimés pour un projet plus propre et maintenable

### 🎉 Optimisation majeure - Section Finances

#### Fonctionnalités modernes ajoutées
- ✅ **Graphiques interactifs** : 4 graphiques Chart.js (barres, ligne, camemberts)
- ✅ **KPIs en temps réel** : 5 indicateurs avec actualisation manuelle
- ✅ **Filtres avancés** : 7 critères de filtrage (date, catégorie, méthode, statut, montant, utilisateur)
- ✅ **Paiements en ligne Stripe** : Intégration complète avec Stripe Elements
- ✅ **Gestion paiements en attente** : Liste avec indicateurs d'urgence et confirmation rapide
- ✅ **Rapprochement bancaire** : Réconciliation automatique par période
- ✅ **Export amélioré** : Excel, PDF, CSV avec données structurées

#### Fichiers créés
- `assets/js/finances-advanced.js` : Module JavaScript finances avancé
- `assets/js/finances-init.js` : Initialisation automatique des graphiques
- `assets/css/finances-advanced.css` : Styles pour la section optimisée
- `docs/FINANCES_OPTIMISATION.md` : Documentation technique
- `GUIDE_UTILISATION_FINANCES.md` : Guide utilisateur

#### Actions AJAX ajoutées
- `get_financial_overview` : Vue d'ensemble mensuelle
- `get_financial_trends` : Tendances 12 mois
- `get_categories_stats` : Statistiques par catégorie
- `get_payment_methods_stats` : Statistiques par méthode
- `get_financial_stats_realtime` : KPIs en temps réel
- `get_transactions_filtered` : Transactions avec filtres
- `get_pending_payments` : Liste paiements en attente
- `reconcile_transactions` : Rapprochement bancaire

### Améliorations majeures

#### Configuration et environnement
- ✅ Externalisation de la configuration via `.env` (ACAD/.env)
- ✅ Support des variables d'environnement (APP_ENV, DB_*, APP_URL)
- ✅ Désactivation automatique de `display_errors` en production
- ✅ Fichier `env.example` pour documentation

#### Architecture JavaScript
- ✅ Extraction des utilitaires dans `assets/js/dashboard-utils.js`
- ✅ Extraction de la navigation dans `assets/js/dashboard-nav.js`
- ✅ Renforcement des modules JS (members, activities, messaging, profile)
- ✅ Fonctions modulaires et réutilisables

#### Performance
- ✅ Pagination des listes volumineuses :
  - Transactions financières (page, limit, total)
  - Membres (limite initiale 50, pagination AJAX)
  - Activités (pagination optionnelle, tous pour rapports)
  - Messages (pagination reçus/envoyés)

#### Base de données
- ✅ Compatibilité `status`/`statut` maintenue (migration progressive)
- ✅ Synchronisation automatique des colonnes
- ✅ Support `photo_profil` (pas `avatar`)

### Corrections

- ✅ Correction des erreurs `ReferenceError` pour fonctions administration
- ✅ Navigation sidebar fonctionnelle avec `onclick` explicites
- ✅ Chargement correct des modules JavaScript dans le `<head>`
- ✅ Gestion des tokens CSRF dans toutes les requêtes AJAX

### Documentation

- ✅ `ANALYSE_PROJET_2026.md` - Analyse complète forces/faiblesses
- ✅ `CHANGELOG.md` - Historique des modifications
- ✅ `env.example` - Template de configuration

---

## Notes techniques

### Configuration
- Créer `.env` à partir de `env.example` dans `ACAD/`
- `APP_ENV=production` désactive `display_errors` automatiquement
- Les constantes DB_* sont chargées depuis `.env` ou valeurs par défaut

### Modules JavaScript
- `dashboard-utils.js` : showAlert, showConfirm, secureFetch, parseJsonResponse, etc.
- `dashboard-nav.js` : switchSection
- `modules/*/functions.js` : Fonctions spécifiques par module

### Pagination
- Paramètres `page` et `limit` dans les requêtes AJAX
- Réponse inclut `pagination: { page, limit, total, pages }`
- UI de pagination pour transactions (Préc./Suiv.)

---

**Version précédente** : 1.x (monolithique)
