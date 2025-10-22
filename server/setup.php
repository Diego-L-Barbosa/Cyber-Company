<?php
/**
 * Setup do Sistema Cyber Company
 * 
 * Este script configura o banco de dados e cria usuários padrão.
 * Execute este arquivo uma vez após a instalação.
 */

// Configurações
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/utils/Response.php';

class Setup {
    private $db;
    private $conn;
    private $output = [];
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Executa o setup completo
     */
    public function run() {
        $this->output[] = "=== CYBER COMPANY SETUP ===\n";
        $this->output[] = "Iniciando configuração do sistema...\n";
        
        try {
            // 1. Conectar ao banco
            $this->connectDatabase();
            
            // 2. Criar tabelas
            $this->createTables();
            
            // 3. Criar usuários padrão
            $this->createDefaultUsers();
            
            // 4. Criar dados de exemplo (opcional)
            $this->createSampleData();
            
            // 5. Verificar configuração
            $this->verifySetup();
            
            $this->output[] = "\n✅ Setup concluído com sucesso!";
            $this->output[] = "\nUsuários criados:";
            $this->output[] = "📧 Admin: admin@cybercompany.com (senha: admin123)";
            $this->output[] = "👤 Cliente: customer@example.com (senha: customer123)";
            $this->output[] = "\nVocê pode acessar a API em: /server/api/";
            
        } catch (Exception $e) {
            $this->output[] = "\n❌ Erro durante o setup: " . $e->getMessage();
            throw $e;
        }
        
        return $this->output;
    }
    
    /**
     * Conecta ao banco de dados
     */
    private function connectDatabase() {
        $this->output[] = "🔌 Conectando ao banco de dados...";
        
        $this->conn = $this->db->connect();
        
        if (!$this->conn) {
            throw new Exception("Falha ao conectar com o banco de dados");
        }
        
        $this->output[] = "✅ Conexão estabelecida com sucesso";
    }
    
    /**
     * Cria as tabelas necessárias
     */
    private function createTables() {
        $this->output[] = "\n📋 Criando estrutura do banco de dados...";
        
        $tables = [
            // Tabela de usuários
            [
                'name' => 'users',
                'sql' => "CREATE TABLE IF NOT EXISTS users (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    email VARCHAR(255) UNIQUE NOT NULL,
                    password VARCHAR(255) NOT NULL,
                    name VARCHAR(255) NOT NULL,
                    role ENUM('customer', 'admin') DEFAULT 'customer',
                    phone VARCHAR(20),
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    
                    INDEX idx_email (email),
                    INDEX idx_role (role),
                    INDEX idx_created_at (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            ],
            
            // Tabela de solicitações de reparo
            [
                'name' => 'repair_requests',
                'sql' => "CREATE TABLE IF NOT EXISTS repair_requests (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    customer_name VARCHAR(255) NOT NULL,
                    email VARCHAR(255) NOT NULL,
                    phone VARCHAR(20) NOT NULL,
                    device_type ENUM('computer', 'notebook', 'tablet') NOT NULL,
                    device_brand VARCHAR(100) NOT NULL,
                    device_model VARCHAR(100) NOT NULL,
                    serial_number VARCHAR(100),
                    problem_description TEXT NOT NULL,
                    urgency ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
                    status ENUM('pending', 'in-progress', 'completed', 'cancelled') DEFAULT 'pending',
                    preferred_contact ENUM('email', 'phone', 'both'),
                    assigned_technician VARCHAR(255),
                    notes TEXT,
                    estimated_completion DATE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    INDEX idx_user_id (user_id),
                    INDEX idx_status (status),
                    INDEX idx_device_type (device_type),
                    INDEX idx_urgency (urgency),
                    INDEX idx_created_at (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            ],
            
            // Tabela de arquivos da nuvem
            [
                'name' => 'cloud_files',
                'sql' => "CREATE TABLE IF NOT EXISTS cloud_files (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    filename VARCHAR(255) NOT NULL,
                    original_name VARCHAR(255) NOT NULL,
                    file_path VARCHAR(500) NOT NULL,
                    file_size INT NOT NULL,
                    mime_type VARCHAR(100) NOT NULL,
                    is_public BOOLEAN DEFAULT FALSE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    INDEX idx_user_id (user_id),
                    INDEX idx_filename (filename),
                    INDEX idx_created_at (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            ],
            
            // Tabela de scripts
            [
                'name' => 'scripts',
                'sql' => "CREATE TABLE IF NOT EXISTS scripts (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    name VARCHAR(255) NOT NULL,
                    description TEXT,
                    script_content TEXT NOT NULL,
                    script_type ENUM('diagnostic', 'repair', 'maintenance') DEFAULT 'diagnostic',
                    is_active BOOLEAN DEFAULT TRUE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    INDEX idx_user_id (user_id),
                    INDEX idx_script_type (script_type),
                    INDEX idx_is_active (is_active)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            ],
            
            // Tabela de sessões
            [
                'name' => 'sessions',
                'sql' => "CREATE TABLE IF NOT EXISTS sessions (
                    id VARCHAR(128) PRIMARY KEY,
                    user_id INT NOT NULL,
                    expires_at TIMESTAMP NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    INDEX idx_user_id (user_id),
                    INDEX idx_expires_at (expires_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            ]
        ];
        
        foreach ($tables as $table) {
            try {
                $this->conn->exec($table['sql']);
                $this->output[] = "  ✅ Tabela '{$table['name']}' criada/verificada";
            } catch (PDOException $e) {
                $this->output[] = "  ❌ Erro ao criar tabela '{$table['name']}': " . $e->getMessage();
                throw $e;
            }
        }
    }
    
    /**
     * Cria usuários padrão do sistema
     */
    private function createDefaultUsers() {
        $this->output[] = "\n👥 Criando usuários padrão...";
        
        // Verificar se já existem usuários
        $stmt = $this->conn->query("SELECT COUNT(*) as count FROM users");
        $userCount = $stmt->fetch()['count'];
        
        if ($userCount > 0) {
            $this->output[] = "  ℹ️  Usuários já existem no sistema ($userCount encontrados)";
            
            // Verificar usuários específicos
            $this->checkSpecificUsers();
            return;
        }
        
        // Usuários padrão a serem criados
        $defaultUsers = [
            [
                'email' => 'admin@cybercompany.com',
                'password' => 'admin123',
                'name' => 'Administrator',
                'role' => 'admin',
                'phone' => '(11) 99999-9999'
            ],
            [
                'email' => 'customer@example.com',
                'password' => 'customer123',
                'name' => 'Cliente Teste',
                'role' => 'customer',
                'phone' => '(11) 88888-8888'
            ],
            [
                'email' => 'tecnico@cybercompany.com',
                'password' => 'tecnico123',
                'name' => 'Técnico Principal',
                'role' => 'admin',
                'phone' => '(11) 77777-7777'
            ]
        ];
        
        $sql = "INSERT INTO users (email, password, name, role, phone) VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        
        foreach ($defaultUsers as $user) {
            try {
                $hashedPassword = password_hash($user['password'], PASSWORD_DEFAULT);
                
                $success = $stmt->execute([
                    $user['email'],
                    $hashedPassword,
                    $user['name'],
                    $user['role'],
                    $user['phone']
                ]);
                
                if ($success) {
                    $this->output[] = "  ✅ Usuário criado: {$user['name']} ({$user['email']})";
                } else {
                    $this->output[] = "  ❌ Falha ao criar: {$user['email']}";
                }
                
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) { // Duplicate entry
                    $this->output[] = "  ⚠️  Usuário já existe: {$user['email']}";
                } else {
                    $this->output[] = "  ❌ Erro ao criar {$user['email']}: " . $e->getMessage();
                }
            }
        }
    }
    
    /**
     * Verifica se usuários específicos existem
     */
    private function checkSpecificUsers() {
        $requiredUsers = [
            'admin@cybercompany.com' => 'admin',
            'customer@example.com' => 'customer'
        ];
        
        foreach ($requiredUsers as $email => $expectedRole) {
            $stmt = $this->conn->prepare("SELECT role FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                $this->output[] = "  ✅ {$email} existe (role: {$user['role']})";
            } else {
                $this->output[] = "  ⚠️  {$email} não encontrado - criando...";
                $this->createMissingUser($email, $expectedRole);
            }
        }
    }
    
    /**
     * Cria usuário que estava faltando
     */
    private function createMissingUser($email, $role) {
        $userData = [
            'admin@cybercompany.com' => [
                'password' => 'admin123',
                'name' => 'Administrator',
                'phone' => '(11) 99999-9999'
            ],
            'customer@example.com' => [
                'password' => 'customer123',
                'name' => 'Cliente Teste',
                'phone' => '(11) 88888-8888'
            ]
        ];
        
        if (isset($userData[$email])) {
            $user = $userData[$email];
            $hashedPassword = password_hash($user['password'], PASSWORD_DEFAULT);
            
            $sql = "INSERT INTO users (email, password, name, role, phone) VALUES (?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($sql);
            
            try {
                $success = $stmt->execute([
                    $email,
                    $hashedPassword,
                    $user['name'],
                    $role,
                    $user['phone']
                ]);
                
                if ($success) {
                    $this->output[] = "    ✅ Usuário {$email} criado com sucesso";
                }
            } catch (PDOException $e) {
                $this->output[] = "    ❌ Erro ao criar {$email}: " . $e->getMessage();
            }
        }
    }
    
    /**
     * Cria dados de exemplo (opcional)
     */
    private function createSampleData() {
        $this->output[] = "\n📝 Verificando dados de exemplo...";
        
        // Verificar se já existem solicitações
        $stmt = $this->conn->query("SELECT COUNT(*) as count FROM repair_requests");
        $requestCount = $stmt->fetch()['count'];
        
        if ($requestCount > 0) {
            $this->output[] = "  ℹ️  Dados de exemplo já existem ($requestCount solicitações encontradas)";
            return;
        }
        
        // Buscar ID do usuário customer
        $stmt = $this->conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute(['customer@example.com']);
        $customer = $stmt->fetch();
        
        if (!$customer) {
            $this->output[] = "  ⚠️  Usuário cliente não encontrado - pulando dados de exemplo";
            return;
        }
        
        $customerId = $customer['id'];
        
        // Dados de exemplo
        $sampleRequests = [
            [
                'user_id' => $customerId,
                'customer_name' => 'Cliente Teste',
                'email' => 'customer@example.com',
                'phone' => '(11) 88888-8888',
                'device_type' => 'notebook',
                'device_brand' => 'Dell',
                'device_model' => 'Inspiron 15 3000',
                'serial_number' => 'DL123456789',
                'problem_description' => 'Notebook não está ligando. LED de energia pisca mas não inicializa.',
                'urgency' => 'high',
                'status' => 'pending',
                'preferred_contact' => 'email'
            ],
            [
                'user_id' => $customerId,
                'customer_name' => 'Cliente Teste',
                'email' => 'customer@example.com',
                'phone' => '(11) 88888-8888',
                'device_type' => 'computer',
                'device_brand' => 'HP',
                'device_model' => 'Pavilion Desktop',
                'problem_description' => 'Computador muito lento, travando constantemente.',
                'urgency' => 'medium',
                'status' => 'in-progress',
                'preferred_contact' => 'phone',
                'assigned_technician' => 'Técnico Principal'
            ]
        ];
        
        $sql = "INSERT INTO repair_requests 
                (user_id, customer_name, email, phone, device_type, device_brand, 
                 device_model, serial_number, problem_description, urgency, status, 
                 preferred_contact, assigned_technician) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($sql);
        
        foreach ($sampleRequests as $request) {
            try {
                $success = $stmt->execute([
                    $request['user_id'],
                    $request['customer_name'],
                    $request['email'],
                    $request['phone'],
                    $request['device_type'],
                    $request['device_brand'],
                    $request['device_model'],
                    $request['serial_number'] ?? null,
                    $request['problem_description'],
                    $request['urgency'],
                    $request['status'],
                    $request['preferred_contact'],
                    $request['assigned_technician'] ?? null
                ]);
                
                if ($success) {
                    $this->output[] = "  ✅ Solicitação de exemplo criada: {$request['device_brand']} {$request['device_model']}";
                }
            } catch (PDOException $e) {
                $this->output[] = "  ❌ Erro ao criar dados de exemplo: " . $e->getMessage();
            }
        }
    }
    
    /**
     * Verifica se o setup foi concluído corretamente
     */
    private function verifySetup() {
        $this->output[] = "\n🔍 Verificando configuração...";
        
        // Verificar tabelas
        $stmt = $this->conn->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $expectedTables = ['users', 'repair_requests', 'cloud_files', 'scripts', 'sessions'];
        
        foreach ($expectedTables as $table) {
            if (in_array($table, $tables)) {
                $this->output[] = "  ✅ Tabela '{$table}' OK";
            } else {
                $this->output[] = "  ❌ Tabela '{$table}' não encontrada";
            }
        }
        
        // Verificar usuários
        $stmt = $this->conn->query("SELECT COUNT(*) as count FROM users");
        $userCount = $stmt->fetch()['count'];
        $this->output[] = "  📊 Total de usuários: {$userCount}";
        
        // Verificar solicitações
        $stmt = $this->conn->query("SELECT COUNT(*) as count FROM repair_requests");
        $requestCount = $stmt->fetch()['count'];
        $this->output[] = "  📊 Total de solicitações: {$requestCount}";
        
        // Verificar diretórios necessários
        $directories = [
            __DIR__ . '/storage',
            __DIR__ . '/storage/uploads',
            __DIR__ . '/storage/logs'
        ];
        
        foreach ($directories as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
                $this->output[] = "  📁 Diretório criado: " . basename($dir);
            } else {
                $this->output[] = "  ✅ Diretório OK: " . basename($dir);
            }
        }
    }
    
    /**
     * Retorna informações sobre os usuários criados
     */
    public function getUserInfo() {
        if (!$this->conn) {
            return [];
        }
        
        $stmt = $this->conn->query("SELECT id, email, name, role, created_at FROM users ORDER BY role, name");
        return $stmt->fetchAll();
    }
    
    /**
     * Força recriação dos usuários padrão
     */
    public function recreateDefaultUsers() {
        $this->output[] = "\n🔄 Recriando usuários padrão...";
        
        // Remover usuários padrão existentes
        $defaultEmails = ['admin@cybercompany.com', 'customer@example.com', 'tecnico@cybercompany.com'];
        
        foreach ($defaultEmails as $email) {
            $stmt = $this->conn->prepare("DELETE FROM users WHERE email = ?");
            $stmt->execute([$email]);
        }
        
        // Recriar usuários
        $this->createDefaultUsers();
    }
}

// Execução do script
try {
    $setup = new Setup();
    
    // Verificar se é uma requisição via web ou linha de comando
    $isWeb = isset($_SERVER['HTTP_HOST']);
    
    if ($isWeb) {
        header('Content-Type: text/plain; charset=utf-8');
        
        // Verificar parâmetros
        $action = $_GET['action'] ?? 'setup';
        
        switch ($action) {
            case 'setup':
                $output = $setup->run();
                break;
                
            case 'info':
                $output = ["=== INFORMAÇÕES DO SISTEMA ===\n"];
                $users = $setup->getUserInfo();
                if (!empty($users)) {
                    $output[] = "Usuários no sistema:\n";
                    foreach ($users as $user) {
                        $output[] = "  - {$user['name']} ({$user['email']}) - Role: {$user['role']}";
                    }
                } else {
                    $output[] = "Nenhum usuário encontrado. Execute o setup primeiro.";
                }
                break;
                
            case 'recreate':
                $setup->connectDatabase();
                $setup->recreateDefaultUsers();
                $output = ["Usuários padrão recriados com sucesso!"];
                break;
                
            default:
                $output = ["Ação inválida. Use: setup, info ou recreate"];
        }
        
        foreach ($output as $line) {
            echo $line . "\n";
        }
        
    } else {
        // Execução via linha de comando
        $output = $setup->run();
        foreach ($output as $line) {
            echo $line . "\n";
        }
    }
    
} catch (Exception $e) {
    $message = "ERRO: " . $e->getMessage();
    if ($isWeb ?? false) {
        header('HTTP/1.1 500 Internal Server Error');
        echo $message;
    } else {
        echo $message . "\n";
    }
    exit(1);
}
?>