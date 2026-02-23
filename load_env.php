<?php
/**
 * Charge les variables d'environnement depuis .env (racine du projet)
 * Tous les fichiers sont dans le même dossier racine - cohérence des chemins.
 */
$envDir = __DIR__;
$envFile = $envDir . DIRECTORY_SEPARATOR . '.env';
if (!is_file($envFile)) {
    return;
}
$lines = @file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if (!$lines) {
    return;
}
foreach ($lines as $line) {
    $line = trim($line);
    if ($line === '' || strpos($line, '#') === 0) {
        continue;
    }
    $eq = strpos($line, '=');
    if ($eq === false) {
        continue;
    }
    $key = trim(substr($line, 0, $eq));
    $value = trim(substr($line, $eq + 1));
    if ($key === '') {
        continue;
    }
    if ((strpos($value, '"') === 0 && substr($value, -1) === '"')
        || (strpos($value, "'") === 0 && substr($value, -1) === "'")) {
        $value = substr($value, 1, -1);
    }
    $_ENV[$key] = $value;
    putenv("$key=$value");
}
