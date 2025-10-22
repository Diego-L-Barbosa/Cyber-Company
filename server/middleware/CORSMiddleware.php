<?php
/**
 * Middleware de CORS
 */
class CORSMiddleware {
    
    /**
     * Configura headers de CORS
     */
    public static function handle() {
        // Headers de CORS
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        
        if (in_array($origin, CORS_ALLOWED_ORIGINS) || APP_ENV === 'development') {
            header("Access-Control-Allow-Origin: " . $origin);
        }
        
        header("Access-Control-Allow-Methods: " . implode(', ', CORS_ALLOWED_METHODS));
        header("Access-Control-Allow-Headers: " . implode(', ', CORS_ALLOWED_HEADERS));
        header("Access-Control-Allow-Credentials: true");
        header("Access-Control-Max-Age: 86400"); // 24 horas
        
        // Responde para OPTIONS requests (preflight)
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
    }
}
?>