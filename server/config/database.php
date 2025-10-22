<?php
/**
 * Configuração do banco de dados
 */

class Database {
    private $host = 'localhost';
    private $db_name = 'cyber_company';
    private $username = 'root';
    private $password = '';
    private $conn;

    /**
     * Conecta ao banco de dados
     */
    public function connect() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException $e) {
            echo "Erro de conexão: " . $e->getMessage();
        }

        return $this->conn;
    }

    /**
     * Cria as tabelas necessárias
     */
    public function createTables() {
        $sql = [
            // Tabela de usuários
            "CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(255) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                name VARCHAR(255) NOT NULL,
                role ENUM('customer', 'admin') DEFAULT 'customer',
                phone VARCHAR(20),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )",

            // Tabela de solicitações de reparo
            "CREATE TABLE IF NOT EXISTS repair_requests (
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
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )",

            // Tabela de arquivos da nuvem
            "CREATE TABLE IF NOT EXISTS cloud_files (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                filename VARCHAR(255) NOT NULL,
                original_name VARCHAR(255) NOT NULL,
                file_path VARCHAR(500) NOT NULL,
                file_size INT NOT NULL,
                mime_type VARCHAR(100) NOT NULL,
                is_public BOOLEAN DEFAULT FALSE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )",

            // Tabela de scripts
            "CREATE TABLE IF NOT EXISTS scripts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                name VARCHAR(255) NOT NULL,
                description TEXT,
                script_content TEXT NOT NULL,
                script_type ENUM('diagnostic', 'repair', 'maintenance') DEFAULT 'diagnostic',
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )",

            // Tabela de sessões
            "CREATE TABLE IF NOT EXISTS sessions (
                id VARCHAR(128) PRIMARY KEY,
                user_id INT NOT NULL,
                expires_at TIMESTAMP NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )"
        ];

        try {
            $conn = $this->connect();
            foreach ($sql as $query) {
                $conn->exec($query);
            }
            return true;
        } catch(PDOException $e) {
            error_log("Erro ao criar tabelas: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Insere usuários padrão (demo)
     */
    public function seedUsers() {
        try {
            $conn = $this->connect();
            
            // Verifica se já existem usuários
            $stmt = $conn->query("SELECT COUNT(*) FROM users");
            if ($stmt->fetchColumn() > 0) {
                return true; // Usuários já existem
            }

            // Usuários de demonstração
            $users = [
                [
                    'email' => 'admin@cybercompany.com',
                    'password' => password_hash('admin123', PASSWORD_DEFAULT),
                    'name' => 'Admin User',
                    'role' => 'admin',
                    'phone' => '(11) 99999-9999'
                ],
                [
                    'email' => 'customer@example.com',
                    'password' => password_hash('customer123', PASSWORD_DEFAULT),
                    'name' => 'Usuário de Teste',
                    'role' => 'customer',
                    'phone' => '(11) 88888-8888'
                ]
            ];

            $sql = "INSERT INTO users (email, password, name, role, phone) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);

            foreach ($users as $user) {
                $stmt->execute([
                    $user['email'],
                    $user['password'],
                    $user['name'],
                    $user['role'],
                    $user['phone']
                ]);
            }

            return true;
        } catch(PDOException $e) {
            error_log("Erro ao inserir usuários: " . $e->getMessage());
            return false;
        }
    }
}
?>