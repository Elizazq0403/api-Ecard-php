<?php
// router.php - Para servidor PHP de desarrollo
$request_uri = $_SERVER['REQUEST_URI'];
$script_name = $_SERVER['SCRIPT_NAME'];

// Remover query string
$uri = parse_url($request_uri, PHP_URL_PATH);

// Si es un archivo/directorio real, servirlo
if ($uri !== '/' && file_exists(__DIR__ . $uri)) {
    return false; // Deja que PHP sirva el archivo
}

// Si no existe, redirigir a index.php
$_GET['route'] = ltrim($uri, '/');
require_once __DIR__ . '/index.php';
?>