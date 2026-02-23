@echo off
chcp 65001 >nul
setlocal
title ACAD - Deploiement

set "ROOT=%~dp0"
set "ROOT=%ROOT:~0,-1%"
cd /d "%ROOT%"

echo.
echo ========================================
echo   ACAD - Deploiement simplifie
echo ========================================
echo.
echo Dossier : %ROOT%
echo.

if not exist "%ROOT%\.env" (
    echo [1/5] Creation de .env...
    copy /Y "%ROOT%\env.example" "%ROOT%\.env" >nul
    echo       .env cree. Editez-le : APP_URL, DB_*, APP_ENV.
) else (
    echo [1/5] .env existe - OK
)

echo.
echo [2/5] Composer...
set PHP=php
if exist "C:\xampp\php\php.exe" set PHP=C:\xampp\php\php.exe
if exist "%ROOT%\vendor\autoload.php" (
    echo       vendor present - OK
) else (
    if exist "%ROOT%\composer.phar" (
        "%PHP%" "%ROOT%\composer.phar" install --no-dev --ignore-platform-reqs
    ) else (
        composer install --no-dev --ignore-platform-reqs
    )
)

echo.
echo [3/5] Base MySQL...
set MYSQL=C:\xampp\mysql\bin\mysql.exe
if exist "%MYSQL%" (
    "%MYSQL%" -u root -e "CREATE DATABASE IF NOT EXISTS acad_association CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" 2>nul && echo       Base acad_association OK || echo       Demarrez MySQL ou creez la base a la main.
) else (
    echo       Creez la base acad_association manuellement.
)

echo.
echo [4/5] Dossiers...
for %%D in (uploads cache logs reports) do if not exist "%ROOT%\%%D" mkdir "%ROOT%\%%D"
echo       OK

echo.
echo [5/5] Verification...
if exist "%ROOT%\scripts\verify_deploy.php" "%PHP%" "%ROOT%\scripts\verify_deploy.php"

echo.
echo ========================================
echo   Termine
echo ========================================
echo   Editez .env puis ouvrez le site.
echo.
pause
