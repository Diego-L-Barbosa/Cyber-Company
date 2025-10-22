<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../middleware/CORSMiddleware.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/RepairRequestController.php';
require_once __DIR__ . '/../controllers/UserController.php';

/**
 * Roteador principal da API
 */
class Router {
    private $routes = [];
    
    public function __construct() {
        // Configura CORS para todas as rotas
        CORSMiddleware::handle();
        
        // Define rotas da API
        $this->defineRoutes();
    }
    
    /**
     * Define todas as rotas da API
     */
    private function defineRoutes() {
        // Rotas de autenticação
        $this->routes['POST']['/auth/login'] = [$this, 'login'];
        $this->routes['POST']['/auth/register'] = [$this, 'register'];
        $this->routes['GET']['/auth/me'] = [$this, 'me'];
        $this->routes['POST']['/auth/logout'] = [$this, 'logout'];
        $this->routes['PUT']['/auth/profile'] = [$this, 'updateProfile'];
        $this->routes['PUT']['/auth/password'] = [$this, 'changePassword'];
        
        // Rotas de solicitações de reparo
        $this->routes['GET']['/requests'] = [$this, 'getRequests'];
        $this->routes['POST']['/requests'] = [$this, 'createRequest'];
        $this->routes['GET']['/requests/{id}'] = [$this, 'getRequest'];
        $this->routes['PUT']['/requests/{id}'] = [$this, 'updateRequest'];
        $this->routes['DELETE']['/requests/{id}'] = [$this, 'deleteRequest'];
        $this->routes['GET']['/requests/statistics'] = [$this, 'getRequestStatistics'];
        $this->routes['GET']['/requests/recent'] = [$this, 'getRecentRequests'];
        $this->routes['GET']['/requests/urgent'] = [$this, 'getUrgentRequests'];
        
        // Rotas de usuários (admin)
        $this->routes['GET']['/users'] = [$this, 'getUsers'];
        $this->routes['POST']['/users'] = [$this, 'createUser'];
        $this->routes['GET']['/users/{id}'] = [$this, 'getUser'];
        $this->routes['PUT']['/users/{id}'] = [$this, 'updateUser'];
        $this->routes['DELETE']['/users/{id}'] = [$this, 'deleteUser'];
        $this->routes['GET']['/users/role/{role}'] = [$this, 'getUsersByRole'];
        
        // Rota de teste
        $this->routes['GET']['/test'] = [$this, 'test'];
    }
    
    /**
     * Processa a requisição
     */
    public function handleRequest() {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = $this->getPath();
        
        // Debug: Log da requisição (remover em produção)
        error_log("API Request - Method: $method, Path: $path, URI: " . $_SERVER['REQUEST_URI']);
        
        // Busca rota correspondente
        $handler = $this->findRoute($method, $path);
        
        if (!$handler) {
            // Debug: Log das rotas disponíveis (remover em produção)
            error_log("Available routes for method $method: " . json_encode(array_keys($this->routes[$method] ?? [])));
            Response::json(Response::error('Rota não encontrada', 404));
        }
        
        // Executa o handler da rota
        try {
            $result = call_user_func($handler['callback'], $handler['params']);
            Response::json($result);
        } catch (Exception $e) {
            error_log('Erro na API: ' . $e->getMessage());
            Response::json(Response::error('Erro interno do servidor', 500));
        }
    }
    
    /**
     * Busca rota correspondente
     */
    private function findRoute($method, $path) {
        if (!isset($this->routes[$method])) {
            return null;
        }
        
        foreach ($this->routes[$method] as $route => $callback) {
            $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $route);
            $pattern = '#^' . $pattern . '$#';
            
            if (preg_match($pattern, $path, $matches)) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = $value;
                    }
                }
                
                return [
                    'callback' => $callback,
                    'params' => $params
                ];
            }
        }
        
        return null;
    }
    
    /**
     * Obtém o caminho da URL
     */
    private function getPath() {
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // Remove /server/api se presente (para URLs completas)
        if (strpos($path, '/server/api') === 0) {
            $path = substr($path, 11); // Remove '/server/api'
        }
        // Remove /api se presente (para URLs relativas)
        elseif (strpos($path, '/api') === 0) {
            $path = substr($path, 4);
        }
        
        return $path ?: '/';
    }
    
    /**
     * Obtém dados do corpo da requisição
     */
    private function getRequestData() {
        $input = file_get_contents('php://input');
        return json_decode($input, true) ?: [];
    }
    
    /**
     * Obtém parâmetros da query string
     */
    private function getQueryParams() {
        return $_GET;
    }
    
    // ==================== HANDLERS DE ROTAS ====================
    
    /**
     * Rota de teste
     */
    public function test($params) {
        return Response::success([
            'message' => 'API Cyber Company funcionando!',
            'version' => APP_VERSION,
            'timestamp' => date('Y-m-d H:i:s'),
            'environment' => APP_ENV
        ]);
    }
    
    // ==================== AUTENTICAÇÃO ====================
    
    public function login($params) {
        $data = $this->getRequestData();
        $controller = new AuthController();
        return $controller->login($data);
    }
    
    public function register($params) {
        $data = $this->getRequestData();
        $controller = new AuthController();
        return $controller->register($data);
    }
    
    public function me($params) {
        $auth = AuthMiddleware::authenticate();
        if (is_array($auth) && isset($auth['success']) && !$auth['success']) {
            return $auth;
        }
        
        $controller = new AuthController();
        return $controller->me($this->getToken());
    }
    
    public function logout($params) {
        $controller = new AuthController();
        return $controller->logout();
    }
    
    public function updateProfile($params) {
        $auth = AuthMiddleware::authenticate();
        if (is_array($auth) && isset($auth['success']) && !$auth['success']) {
            return $auth;
        }
        
        $data = $this->getRequestData();
        $controller = new AuthController();
        return $controller->updateProfile($auth->user_id, $data);
    }
    
    public function changePassword($params) {
        $auth = AuthMiddleware::authenticate();
        if (is_array($auth) && isset($auth['success']) && !$auth['success']) {
            return $auth;
        }
        
        $data = $this->getRequestData();
        $controller = new AuthController();
        return $controller->changePassword($auth->user_id, $data);
    }
    
    // ==================== SOLICITAÇÕES DE REPARO ====================
    
    public function getRequests($params) {
        $auth = AuthMiddleware::authenticate();
        if (is_array($auth) && isset($auth['success']) && !$auth['success']) {
            return $auth;
        }
        
        $filters = $this->getQueryParams();
        $controller = new RepairRequestController();
        return $controller->index($filters, $auth->user_id, $auth->role);
    }
    
    public function createRequest($params) {
        $auth = AuthMiddleware::authenticate();
        if (is_array($auth) && isset($auth['success']) && !$auth['success']) {
            return $auth;
        }
        
        $data = $this->getRequestData();
        $controller = new RepairRequestController();
        return $controller->create($data, $auth->user_id);
    }
    
    public function getRequest($params) {
        $auth = AuthMiddleware::authenticate();
        if (is_array($auth) && isset($auth['success']) && !$auth['success']) {
            return $auth;
        }
        
        $controller = new RepairRequestController();
        return $controller->show($params['id'], $auth->user_id, $auth->role);
    }
    
    public function updateRequest($params) {
        $auth = AuthMiddleware::authenticate();
        if (is_array($auth) && isset($auth['success']) && !$auth['success']) {
            return $auth;
        }
        
        $data = $this->getRequestData();
        $controller = new RepairRequestController();
        return $controller->update($params['id'], $data, $auth->role);
    }
    
    public function deleteRequest($params) {
        $auth = AuthMiddleware::authenticate();
        if (is_array($auth) && isset($auth['success']) && !$auth['success']) {
            return $auth;
        }
        
        $controller = new RepairRequestController();
        return $controller->delete($params['id'], $auth->role);
    }
    
    public function getRequestStatistics($params) {
        $auth = AuthMiddleware::authenticate();
        if (is_array($auth) && isset($auth['success']) && !$auth['success']) {
            return $auth;
        }
        
        $controller = new RepairRequestController();
        return $controller->statistics($auth->role);
    }
    
    public function getRecentRequests($params) {
        $auth = AuthMiddleware::authenticate();
        if (is_array($auth) && isset($auth['success']) && !$auth['success']) {
            return $auth;
        }
        
        $limit = $_GET['limit'] ?? 10;
        $controller = new RepairRequestController();
        return $controller->recent($limit, $auth->role);
    }
    
    public function getUrgentRequests($params) {
        $auth = AuthMiddleware::authenticate();
        if (is_array($auth) && isset($auth['success']) && !$auth['success']) {
            return $auth;
        }
        
        $controller = new RepairRequestController();
        return $controller->urgent($auth->role);
    }
    
    // ==================== USUÁRIOS ====================
    
    public function getUsers($params) {
        $auth = AuthMiddleware::authenticate();
        if (is_array($auth) && isset($auth['success']) && !$auth['success']) {
            return $auth;
        }
        
        $filters = $this->getQueryParams();
        $controller = new UserController();
        return $controller->index($filters, $auth->role);
    }
    
    public function createUser($params) {
        $auth = AuthMiddleware::authenticate();
        if (is_array($auth) && isset($auth['success']) && !$auth['success']) {
            return $auth;
        }
        
        $data = $this->getRequestData();
        $controller = new UserController();
        return $controller->create($data, $auth->role);
    }
    
    public function getUser($params) {
        $auth = AuthMiddleware::authenticate();
        if (is_array($auth) && isset($auth['success']) && !$auth['success']) {
            return $auth;
        }
        
        $controller = new UserController();
        return $controller->show($params['id'], $auth->user_id, $auth->role);
    }
    
    public function updateUser($params) {
        $auth = AuthMiddleware::authenticate();
        if (is_array($auth) && isset($auth['success']) && !$auth['success']) {
            return $auth;
        }
        
        $data = $this->getRequestData();
        $controller = new UserController();
        return $controller->update($params['id'], $data, $auth->user_id, $auth->role);
    }
    
    public function deleteUser($params) {
        $auth = AuthMiddleware::authenticate();
        if (is_array($auth) && isset($auth['success']) && !$auth['success']) {
            return $auth;
        }
        
        $controller = new UserController();
        return $controller->delete($params['id'], $auth->user_id, $auth->role);
    }
    
    public function getUsersByRole($params) {
        $auth = AuthMiddleware::authenticate();
        if (is_array($auth) && isset($auth['success']) && !$auth['success']) {
            return $auth;
        }
        
        $controller = new UserController();
        return $controller->byRole($params['role'], $auth->role);
    }
    
    // ==================== UTILITÁRIOS ====================
    
    private function getToken() {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        
        if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return $matches[1];
        }
        
        return null;
    }
}

// Processa a requisição
$router = new Router();
$router->handleRequest();
?>