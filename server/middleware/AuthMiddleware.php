<?php
require_once __DIR__ . '/../utils/JWT.php';
require_once __DIR__ . '/../utils/Response.php';

/**
 * Middleware de Autenticação
 */
class AuthMiddleware {
    
    /**
     * Verifica se o usuário está autenticado
     */
    public static function authenticate() {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        
        if (!$authHeader || !preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return Response::error('Token não fornecido', 401);
        }
        
        $token = $matches[1];
        $jwt = new JWT();
        
        try {
            $payload = $jwt->decode($token);
            
            if (!$payload || !isset($payload->user_id)) {
                return Response::error('Token inválido', 401);
            }
            
            // Verifica se o token não expirou
            if (isset($payload->exp) && time() > $payload->exp) {
                return Response::error('Token expirado', 401);
            }
            
            return $payload;
            
        } catch (Exception $e) {
            return Response::error('Token inválido', 401);
        }
    }
    
    /**
     * Verifica se o usuário é admin
     */
    public static function requireAdmin() {
        $auth = self::authenticate();
        
        if (is_array($auth) && isset($auth['success']) && !$auth['success']) {
            return $auth; // Retorna erro de autenticação
        }
        
        if ($auth->role !== 'admin') {
            return Response::error('Acesso negado. Privilégios de administrador requeridos', 403);
        }
        
        return $auth;
    }
    
    /**
     * Middleware opcional (permite acesso sem token, mas valida se fornecido)
     */
    public static function optional() {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        
        if (!$authHeader || !preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return null; // Sem token, mas permitido
        }
        
        $token = $matches[1];
        $jwt = new JWT();
        
        try {
            $payload = $jwt->decode($token);
            
            if (!$payload || !isset($payload->user_id)) {
                return null;
            }
            
            // Verifica se o token não expirou
            if (isset($payload->exp) && time() > $payload->exp) {
                return null;
            }
            
            return $payload;
            
        } catch (Exception $e) {
            return null;
        }
    }
}
?>