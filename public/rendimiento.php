<?php

header('Content-Type: application/json');

$estado = function_exists('opcache_get_status') ? opcache_get_status(false) : false;

echo json_encode([
    'php' => PHP_VERSION,
    'servidor' => PHP_SAPI,
    'opcache_instalado' => extension_loaded('Zend OPcache'),
    'opcache_activo' => $estado !== false && $estado['opcache_enabled'],
    'archivos_en_cache' => $estado['opcache_statistics']['num_cached_scripts'] ?? 0,
    'aciertos_cache' => $estado['opcache_statistics']['hits'] ?? 0,
], JSON_PRETTY_PRINT);
