#!/bin/bash
# ACAD - Déploiement en une commande (Linux / macOS)
set -e

ROOT="$(cd "$(dirname "$0")" && pwd)"
cd "$ROOT"

echo ""
echo "========================================"
echo "  ACAD - Déploiement simplifié"
echo "========================================"
echo ""
echo "Dossier projet : $ROOT"
echo ""

# 1. Créer .env depuis env.example si absent
if [ ! -f "$ROOT/.env" ]; then
    echo "[1/5] Création de .env depuis env.example..."
    cp "$ROOT/env.example" "$ROOT/.env"
    echo "      .env créé. Pensez à l'éditer (APP_URL, DB_*, APP_ENV)."
else
    echo "[1/5] .env existe déjà - OK"
fi

# 2. Dépendances Composer
echo ""
echo "[2/5] Dépendances PHP (Composer)..."
if [ -f "$ROOT/vendor/autoload.php" ]; then
    echo "      vendor/ présent - OK"
else
    if command -v composer &>/dev/null; then
        composer install --no-dev --ignore-platform-reqs
        echo "      Dépendances installées - OK"
    elif [ -f "$ROOT/composer.phar" ]; then
        php composer.phar install --no-dev --ignore-platform-reqs
        echo "      Dépendances installées - OK"
    else
        echo "      Composer absent. Installez les dépendances manuellement (composer install --no-dev)."
    fi
fi

# 3. Base de données (optionnel)
echo ""
echo "[3/5] Base de données..."
if command -v mysql &>/dev/null; then
    DB_NAME="acad_association"
    mysql -e "CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" 2>/dev/null && echo "      Base $DB_NAME prête - OK" || echo "      Créez la base manuellement (mysql -e \"CREATE DATABASE acad_association ...\")."
else
    echo "      MySQL en CLI absent. Créez la base acad_association via phpMyAdmin ou l'hébergeur."
fi

# 4. Permissions
echo ""
echo "[4/5] Permissions (uploads, cache, logs, reports)..."
for dir in uploads cache logs reports; do
    [ ! -d "$ROOT/$dir" ] && mkdir -p "$ROOT/$dir"
    chmod -R 755 "$ROOT/$dir" 2>/dev/null || true
done
echo "      Dossiers prêts - OK"

# 5. Vérification
echo ""
echo "[5/5] Vérification..."
if [ -f "$ROOT/scripts/verify_deploy.php" ]; then
    php "$ROOT/scripts/verify_deploy.php" || echo "      Vérifiez .env et la base MySQL puis relancez."
else
    echo "      Script de vérification absent - OK"
fi

echo ""
echo "========================================"
echo "  Déploiement terminé"
echo "========================================"
echo ""
echo "Prochaines étapes :"
echo "  1. Éditez .env (APP_URL, DB_HOST, DB_NAME, DB_USER, DB_PASS, APP_ENV)."
echo "  2. En production : APP_ENV=production et APP_URL=https://votredomaine.com"
echo "  3. Ouvrez le site dans le navigateur."
echo ""
