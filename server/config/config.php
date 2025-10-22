<?php
/**
 * Configurações gerais da aplicação
 */

// Configurações de ambiente
define('APP_ENV', 'development');
define('APP_NAME', 'Cyber Company API');
define('APP_VERSION', '1.0.0');

// Configurações de segurança
define('JWT_SECRET', 'sua_chave_secreta_super_segura_aqui');
define('JWT_EXPIRATION', 3600 * 24); // 24 horas
define('SESSION_EXPIRATION', 3600 * 24 * 7); // 7 dias

// Configurações de CORS
define('CORS_ALLOWED_ORIGINS', ['http://localhost:3000', 'https://localhost:3000']);
define('CORS_ALLOWED_METHODS', ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS']);
define('CORS_ALLOWED_HEADERS', ['Content-Type', 'Authorization', 'X-Requested-With']);

// Configurações de upload
define('UPLOAD_MAX_SIZE', 10 * 1024 * 1024); // 10MB
define('UPLOAD_ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'text/plain']);
define('UPLOAD_PATH', __DIR__ . '/../storage/uploads/');

// Configurações de log
define('LOG_PATH', __DIR__ . '/../storage/logs/');
define('LOG_LEVEL', 'info');

// Timezone
date_default_timezone_set('America/Sao_Paulo');

// Headers de segurança
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Configuração de erro baseada no ambiente
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Autoload básico
spl_autoload_register(function ($class) {
    $paths = [
        __DIR__ . '/../models/',
        __DIR__ . '/../controllers/',
        __DIR__ . '/../middleware/',
        __DIR__ . '/../utils/'
    ];
    
    foreach ($paths as $path) {
        $file = $path . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            break;
        }
    }
});

// Configurações específicas do PHP
ini_set('post_max_size', '10M');
ini_set('upload_max_filesize', '10M');
ini_set('max_execution_time', 60);
ini_set('memory_limit', '256M');
?>