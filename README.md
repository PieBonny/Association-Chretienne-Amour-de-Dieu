# ACAD Association

Application web de gestion d'association (membres, finances, activités, messagerie, rapports).  
**PHP 8.0+** · **MySQL / MariaDB** · Prête pour **GitHub** et **déploiement** (hébergeur PHP, Netlify pour page d’info).

---

## Dépôt GitHub

Ce projet est prêt à être poussé sur GitHub :

```bash
git init
git add .
git commit -m "Initial commit - ACAD prêt déploiement"
git branch -M main
git remote add origin https://github.com/VOTRE_USER/ACAD-FINAL.git
git push -u origin main
```

- Ne jamais committer le fichier **`.env`** (il est dans `.gitignore`).
- Utiliser **`env.example`** comme modèle ; sur le serveur de déploiement, créer `.env` à partir de ce fichier.

---

## Démarrage rapide (local)

1. **Cloner** le dépôt (ou décompresser le projet).
2. **Copier** `env.example` en `.env` et renseigner `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `APP_URL`.
3. **Installation des dépendances** : `composer install` (ou `composer install --no-dev` en production).
4. **Créer la base** : `mysql -e "CREATE DATABASE acad_association CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"`
5. **Migrations** (optionnel) : `php database/migrate.php`
6. Lancer un serveur web (Apache/Nginx) ou `php -S localhost:8000` sur la racine du projet.

**Script tout-en-un (Windows)** : `deploy.bat`  
**Script tout-en-un (Linux/macOS)** : `./deploy.sh`

---

## Déployer sur Netlify

[![Deploy to Netlify](https://www.netlify.com/img/deploy/button.svg)](https://app.netlify.com/start/deploy?repository=https://github.com/VOTRE_USER/ACAD-FINAL)

Poussez le projet sur GitHub, puis cliquez sur le bouton ci-dessus (ou connectez le dépôt dans [app.netlify.com](https://app.netlify.com)). Le dossier **netlify-landing** est publié automatiquement. → [docs/DEPLOIEMENT_NETLIFY.md](docs/DEPLOIEMENT_NETLIFY.md)

---

## Déploiement (hébergeur PHP)

| Cible | Usage |
|-------|--------|
| **Hébergeur PHP** (Render, Railway, AlwaysData, OVH, o2switch, etc.) | Déployer tout le dépôt, configurer `.env`, `composer install --no-dev`, pointer la racine web sur le projet. Voir [docs/DEPLOIEMENT.md](docs/DEPLOIEMENT.md). |
| **Netlify** | Netlify **ne peut pas exécuter PHP** à la requête. Ce dépôt inclut une **page statique** (`netlify-landing/`) : si vous connectez le repo à Netlify, les visiteurs verront une page d’information avec un lien vers le dépôt et les instructions pour déployer l’app PHP ailleurs. Voir [docs/DEPLOIEMENT_NETLIFY.md](docs/DEPLOIEMENT_NETLIFY.md). |

---

## Documentation

| Fichier | Description |
|--------|-------------|
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Structure du projet, flux, BDD |
| [docs/INSTALL.md](docs/INSTALL.md) | Installation, prérequis, cron |
| [docs/DEPLOIEMENT.md](docs/DEPLOIEMENT.md) | Déploiement en production (checklist, .env, BDD) |
| [docs/DEPLOIEMENT_NETLIFY.md](docs/DEPLOIEMENT_NETLIFY.md) | **Déployer sur Netlify** (étapes, bouton Deploy) |
| [docs/DEPLOIEMENT_GITHUB_NETLIFY.md](docs/DEPLOIEMENT_GITHUB_NETLIFY.md) | GitHub + Netlify (détails, hébergeur PHP pour l'app complète) |
| [docs/BASE_DE_DONNEES.md](docs/BASE_DE_DONNEES.md) | **Base de données** : créer la base, .env, backups |
| [docs/API.md](docs/API.md) | API JSON, endpoints |
| [docs/STRUCTURE_RACINE.md](docs/STRUCTURE_RACINE.md) | Config à la racine (config.php, database.php) |
| [CHANGELOG.md](CHANGELOG.md) | Historique des versions |

---

## Prérequis

- **PHP** 8.0+ (extensions : PDO MySQL, JSON, mbstring, fileinfo, OpenSSL, dom, zip)
- **MySQL** 5.7+ ou **MariaDB** 10.3+
- **Composer** pour les dépendances PHP

---

## Scripts utiles

- **Migrations DB** : `php database/migrate.php`
- **Nettoyage cache** : `php scripts/clean_cache.php` (à mettre en cron si besoin)
- **Vérification déploiement** : `php scripts/verify_deploy.php`

---

## Licence et contribution

Projet ACAD – usage interne ou selon les termes définis par l’association.  
Pour toute contribution, ouvrir une issue ou une pull request sur le dépôt GitHub.
