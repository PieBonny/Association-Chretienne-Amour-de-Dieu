<?php
/**
 * Bootstrap ACAD - Point d'entrée unique pour config et base de données.
 * Tous les fichiers dans le même dossier racine ; cohérence, intégrité, connexion BDD.
 */
if (!defined('ROOT_PATH')) {
    require_once __DIR__ . '/config.php';
}
if (!function_exists('connectDatabase')) {
    require_once __DIR__ . '/database.php';
}
