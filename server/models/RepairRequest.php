<?php
require_once 'BaseModel.php';

/**
 * Modelo de Solicitação de Reparo
 */
class RepairRequest extends BaseModel {
    protected $table = 'repair_requests';

    /**
     * Cria uma nova solicitação de reparo
     */
    public function create($data) {
        // Se não tiver email/phone, buscar do usuário
        if (empty($data['email'] ?? '') || empty($data['phone'] ?? '')) {
            require_once 'User.php';
            $userModel = new User();
            $user = $userModel->findById($data['user_id']);
            
            if ($user) {
                $data['email'] = ($data['email'] ?? '') ?: $user['email'];
                $data['phone'] = ($data['phone'] ?? '') ?: ($user['phone'] ?: '(00) 00000-0000');
            }
        }
        
        $sql = "INSERT INTO {$this->table} 
                (user_id, customer_name, email, phone, device_type, device_brand, 
                 device_model, serial_number, problem_description, urgency, 
                 preferred_contact, estimated_completion)
                VALUES 
                (:user_id, :customer_name, :email, :phone, :device_type, :device_brand,
                 :device_model, :serial_number, :problem_description, :urgency,
                 :preferred_contact, :estimated_completion)";
        
        $stmt = $this->conn->prepare($sql);
        
        // Calcula data estimada de conclusão (7 dias a partir de hoje)
        $estimatedCompletion = date('Y-m-d', strtotime('+7 days'));
        
        $result = $stmt->execute([
            ':user_id' => $data['user_id'],
            ':customer_name' => $data['customer_name'],
            ':email' => ($data['email'] ?? '') ?: 'nao-informado@example.com',
            ':phone' => ($data['phone'] ?? '') ?: '(00) 00000-0000',
            ':device_type' => $data['device_type'],
            ':device_brand' => $data['device_brand'],
            ':device_model' => $data['device_model'],
            ':serial_number' => $data['serial_number'] ?? null,
            ':problem_description' => $data['problem_description'],
            ':urgency' => $data['urgency'] ?? 'medium',
            ':preferred_contact' => $data['preferred_contact'] ?? 'email',
            ':estimated_completion' => $estimatedCompletion
        ]);
        
        // Retorna o ID da nova solicitação se bem-sucedido
        if ($result) {
            return $this->conn->lastInsertId();
        }
        
        return false;
    }

    /**
     * Atualiza uma solicitação de reparo
     */
    public function update($id, $data) {
        $allowedFields = ['status', 'assigned_technician', 'notes', 'estimated_completion'];
        $fields = [];
        $params = [':id' => $id];
        
        foreach ($data as $key => $value) {
            if (in_array($key, $allowedFields)) {
                $fields[] = "{$key} = :{$key}";
                $params[":{$key}"] = $value;
            }
        }
        
        if (empty($fields)) {
            return false;
        }
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        
        return $stmt->execute($params);
    }

    /**
     * Busca solicitações por usuário
     */
    public function findByUser($userId) {
        $sql = "SELECT * FROM {$this->table} WHERE user_id = :user_id ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Busca solicitações com filtros
     */
    public function search($filters = []) {
        $where = [];
        $params = [];
        
        if (!empty($filters['status'])) {
            $where[] = "status = :status";
            $params[':status'] = $filters['status'];
        }
        
        if (!empty($filters['device_type'])) {
            $where[] = "device_type = :device_type";
            $params[':device_type'] = $filters['device_type'];
        }
        
        if (!empty($filters['urgency'])) {
            $where[] = "urgency = :urgency";
            $params[':urgency'] = $filters['urgency'];
        }
        
        if (!empty($filters['customer_name'])) {
            $where[] = "customer_name LIKE :customer_name";
            $params[':customer_name'] = '%' . $filters['customer_name'] . '%';
        }
        
        if (!empty($filters['device_brand'])) {
            $where[] = "device_brand LIKE :device_brand";
            $params[':device_brand'] = '%' . $filters['device_brand'] . '%';
        }
        
        if (!empty($filters['device_model'])) {
            $where[] = "device_model LIKE :device_model";
            $params[':device_model'] = '%' . $filters['device_model'] . '%';
        }
        
        if (!empty($filters['date_from'])) {
            $where[] = "DATE(created_at) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $where[] = "DATE(created_at) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }
        
        $sql = "SELECT * FROM {$this->table}";
        
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        if (!empty($filters['limit'])) {
            $sql .= " LIMIT " . (int)$filters['limit'];
            
            if (!empty($filters['offset'])) {
                $sql .= " OFFSET " . (int)$filters['offset'];
            }
        }
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
    }

    /**
     * Conta solicitações por status
     */
    public function countByStatus() {
        $sql = "SELECT 
                    status,
                    COUNT(*) as count
                FROM {$this->table} 
                GROUP BY status";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        
        $results = $stmt->fetchAll();
        $counts = [];
        
        foreach ($results as $row) {
            $counts[$row['status']] = (int)$row['count'];
        }
        
        return $counts;
    }

    /**
     * Busca estatísticas de solicitações
     */
    public function getStatistics() {
        $stats = [];
        
        // Total de solicitações
        $stats['total'] = $this->count();
        
        // Contagem por status
        $stats['by_status'] = $this->countByStatus();
        
        // Contagem por dispositivo
        $sql = "SELECT device_type, COUNT(*) as count FROM {$this->table} GROUP BY device_type";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        $deviceCounts = [];
        while ($row = $stmt->fetch()) {
            $deviceCounts[$row['device_type']] = (int)$row['count'];
        }
        $stats['by_device'] = $deviceCounts;
        
        // Solicitações por mês (últimos 6 meses)
        $sql = "SELECT 
                    DATE_FORMAT(created_at, '%Y-%m') as month,
                    COUNT(*) as count
                FROM {$this->table}
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                GROUP BY month
                ORDER BY month DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        $monthCounts = [];
        while ($row = $stmt->fetch()) {
            $monthCounts[$row['month']] = (int)$row['count'];
        }
        $stats['by_month'] = $monthCounts;
        
        return $stats;
    }

    /**
     * Busca solicitações recentes
     */
    public function getRecent($limit = 10) {
        $sql = "SELECT * FROM {$this->table} ORDER BY created_at DESC LIMIT :limit";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Busca solicitações urgentes
     */
    public function getUrgent() {
        $sql = "SELECT * FROM {$this->table} 
                WHERE urgency IN ('urgent', 'high') AND status IN ('pending', 'in-progress')
                ORDER BY 
                    CASE urgency 
                        WHEN 'urgent' THEN 1 
                        WHEN 'high' THEN 2 
                        ELSE 3 
                    END,
                    created_at ASC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>