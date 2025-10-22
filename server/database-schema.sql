-- Cyber Company Database Schema
-- Execute estes comandos no MySQL/MariaDB para criar o banco manualmente

-- Criar banco de dados
CREATE DATABASE IF NOT EXISTS cyber_company 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

-- Usar o banco criado
USE cyber_company;

-- Tabela de usuários
CREATE TABLE IF NOT EXISTS users (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de solicitações de reparo
CREATE TABLE IF NOT EXISTS repair_requests (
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
    INDEX idx_created_at (created_at),
    INDEX idx_customer_name (customer_name),
    INDEX idx_device_brand (device_brand)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de arquivos da nuvem
CREATE TABLE IF NOT EXISTS cloud_files (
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
    INDEX idx_created_at (created_at),
    INDEX idx_is_public (is_public)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de scripts
CREATE TABLE IF NOT EXISTS scripts (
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
    INDEX idx_is_active (is_active),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de sessões (opcional, para controle de sessões server-side)
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inserir usuários de demonstração
INSERT INTO users (email, password, name, role, phone) VALUES 
(
    'admin@cybercompany.com', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- admin123
    'Admin User', 
    'admin',
    '(11) 99999-9999'
),
(
    'customer@example.com', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- customer123
    'Usuário de Teste', 
    'customer',
    '(11) 88888-8888'
)
ON DUPLICATE KEY UPDATE 
    name = VALUES(name),
    phone = VALUES(phone);

-- Inserir algumas solicitações de exemplo (opcional)
INSERT INTO repair_requests (
    user_id, customer_name, email, phone, device_type, device_brand, 
    device_model, problem_description, urgency, status, estimated_completion
) VALUES 
(
    2, -- ID do usuário customer
    'Usuário de Teste',
    'customer@example.com',
    '(11) 88888-8888',
    'notebook',
    'Dell',
    'Inspiron 15',
    'Notebook não está ligando. Já tentei trocar o carregador mas o problema persiste.',
    'high',
    'pending',
    DATE_ADD(CURDATE(), INTERVAL 7 DAY)
),
(
    2,
    'Usuário de Teste',
    'customer@example.com',
    '(11) 88888-8888',
    'computer',
    'HP',
    'Pavilion Desktop',
    'Computador está muito lento e travando constantemente.',
    'medium',
    'in-progress',
    DATE_ADD(CURDATE(), INTERVAL 5 DAY)
),
(
    2,
    'Usuário de Teste',
    'customer@example.com',
    '(11) 88888-8888',
    'tablet',
    'Samsung',
    'Galaxy Tab',
    'Tela rachada após queda. Touchscreen não funciona em algumas áreas.',
    'low',
    'completed',
    DATE_SUB(CURDATE(), INTERVAL 2 DAY)
);

-- Criar views úteis para relatórios
CREATE OR REPLACE VIEW vw_request_summary AS
SELECT 
    r.id,
    r.customer_name,
    r.device_type,
    r.device_brand,
    r.device_model,
    r.status,
    r.urgency,
    r.created_at,
    r.estimated_completion,
    u.name as created_by,
    u.role as user_role,
    DATEDIFF(r.estimated_completion, CURDATE()) as days_to_completion,
    CASE 
        WHEN r.status = 'completed' THEN 'Concluído'
        WHEN r.status = 'cancelled' THEN 'Cancelado'
        WHEN DATEDIFF(r.estimated_completion, CURDATE()) < 0 THEN 'Atrasado'
        WHEN DATEDIFF(r.estimated_completion, CURDATE()) <= 2 THEN 'Urgente'
        ELSE 'No Prazo'
    END as priority_status
FROM repair_requests r
JOIN users u ON r.user_id = u.id
ORDER BY r.created_at DESC;

-- View para estatísticas rápidas
CREATE OR REPLACE VIEW vw_dashboard_stats AS
SELECT 
    COUNT(*) as total_requests,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_requests,
    SUM(CASE WHEN status = 'in-progress' THEN 1 ELSE 0 END) as in_progress_requests,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_requests,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_requests,
    SUM(CASE WHEN urgency IN ('urgent', 'high') AND status IN ('pending', 'in-progress') THEN 1 ELSE 0 END) as urgent_requests,
    SUM(CASE WHEN device_type = 'computer' THEN 1 ELSE 0 END) as computer_requests,
    SUM(CASE WHEN device_type = 'notebook' THEN 1 ELSE 0 END) as notebook_requests,
    SUM(CASE WHEN device_type = 'tablet' THEN 1 ELSE 0 END) as tablet_requests
FROM repair_requests;

-- Triggers para auditoria (opcional)
DELIMITER //

CREATE TRIGGER repair_request_audit_insert
    AFTER INSERT ON repair_requests
    FOR EACH ROW
BEGIN
    INSERT INTO audit_log (table_name, operation, record_id, user_id, timestamp, data)
    VALUES ('repair_requests', 'INSERT', NEW.id, NEW.user_id, NOW(), 
            JSON_OBJECT('action', 'created', 'status', NEW.status, 'device', CONCAT(NEW.device_brand, ' ', NEW.device_model)));
END//

CREATE TRIGGER repair_request_audit_update
    AFTER UPDATE ON repair_requests
    FOR EACH ROW
BEGIN
    IF OLD.status != NEW.status THEN
        INSERT INTO audit_log (table_name, operation, record_id, user_id, timestamp, data)
        VALUES ('repair_requests', 'UPDATE', NEW.id, NEW.user_id, NOW(), 
                JSON_OBJECT('action', 'status_change', 'old_status', OLD.status, 'new_status', NEW.status));
    END IF;
END//

DELIMITER ;

-- Tabela de auditoria (opcional)
CREATE TABLE IF NOT EXISTS audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_name VARCHAR(50) NOT NULL,
    operation ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
    record_id INT NOT NULL,
    user_id INT,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data JSON,
    
    INDEX idx_table_name (table_name),
    INDEX idx_operation (operation),
    INDEX idx_record_id (record_id),
    INDEX idx_user_id (user_id),
    INDEX idx_timestamp (timestamp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Procedure para limpeza de sessões expiradas
DELIMITER //

CREATE PROCEDURE CleanExpiredSessions()
BEGIN
    DELETE FROM sessions WHERE expires_at < NOW();
    SELECT ROW_COUNT() as cleaned_sessions;
END//

DELIMITER ;

-- Event para limpeza automática de sessões (executar a cada hora)
CREATE EVENT IF NOT EXISTS clean_expired_sessions
    ON SCHEDULE EVERY 1 HOUR
    DO
        CALL CleanExpiredSessions();

-- Mostrar informações finais
SELECT 'Banco de dados criado com sucesso!' as status;
SELECT 'Tabelas criadas:' as info, COUNT(*) as count FROM information_schema.tables WHERE table_schema = 'cyber_company';
SELECT 'Usuários inseridos:' as info, COUNT(*) as count FROM users;
SELECT 'Solicitações de exemplo:' as info, COUNT(*) as count FROM repair_requests;