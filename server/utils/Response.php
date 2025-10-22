<?php
/**
 * Classe para padronizar respostas da API
 */
class Response {
    
    /**
     * Resposta de sucesso
     */
    public static function success($data = [], $message = 'Sucesso', $code = 200) {
        http_response_code($code);
        
        return [
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Resposta de erro
     */
    public static function error($message = 'Erro', $code = 400, $data = []) {
        http_response_code($code);
        
        return [
            'success' => false,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Envia resposta JSON
     */
    public static function json($response) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit();
    }
    
    /**
     * Resposta de validação
     */
    public static function validation($errors, $message = 'Dados inválidos') {
        return self::error($message, 422, ['validation_errors' => $errors]);
    }
    
    /**
     * Resposta não encontrado
     */
    public static function notFound($message = 'Recurso não encontrado') {
        return self::error($message, 404);
    }
    
    /**
     * Resposta não autorizado
     */
    public static function unauthorized($message = 'Não autorizado') {
        return self::error($message, 401);
    }
    
    /**
     * Resposta acesso negado
     */
    public static function forbidden($message = 'Acesso negado') {
        return self::error($message, 403);
    }
    
    /**
     * Resposta erro interno
     */
    public static function serverError($message = 'Erro interno do servidor') {
        return self::error($message, 500);
    }
    
    /**
     * Resposta com paginação
     */
    public static function paginated($data, $total, $page, $limit, $message = 'Sucesso') {
        $totalPages = ceil($total / $limit);
        
        return self::success([
            'items' => $data,
            'pagination' => [
                'current_page' => (int)$page,
                'total_pages' => (int)$totalPages,
                'total_items' => (int)$total,
                'items_per_page' => (int)$limit,
                'has_next_page' => $page < $totalPages,
                'has_prev_page' => $page > 1
            ]
        ], $message);
    }
}
?>