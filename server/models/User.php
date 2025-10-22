<?php
require_once 'BaseModel.php';

/**
 * Modelo de Usuário
 */
class User extends BaseModel {
    protected $table = 'users';

    /**
     * Cria um novo usuário
     */
    public function create($data) {
        $sql = "INSERT INTO {$this->table} (email, password, name, role, phone) 
                VALUES (:email, :password, :name, :role, :phone)";
        
        $stmt = $this->conn->prepare($sql);
        
        // Hash da senha
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        
        return $stmt->execute([
            ':email' => $data['email'],
            ':password' => $data['password'],
            ':name' => $data['name'],
            ':role' => $data['role'] ?? 'customer',
            ':phone' => $data['phone'] ?? null
        ]);
    }

    /**
     * Atualiza um usuário
     */
    public function update($id, $data) {
        $fields = [];
        $params = [':id' => $id];
        
        foreach ($data as $key => $value) {
            if ($key === 'password') {
                $value = password_hash($value, PASSWORD_DEFAULT);
            }
            $fields[] = "{$key} = :{$key}";
            $params[":{$key}"] = $value;
        }
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        
        return $stmt->execute($params);
    }

    /**
     * Busca usuário por email
     */
    public function findByEmail($email) {
        $sql = "SELECT * FROM {$this->table} WHERE email = :email";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        return $stmt->fetch();
    }

    /**
     * Verifica se o email já existe
     */
    public function emailExists($email, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE email = :email";
        $params = [':email' => $email];
        
        if ($excludeId) {
            $sql .= " AND id != :id";
            $params[':id'] = $excludeId;
        }
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Verifica a senha
     */
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }

    /**
     * Busca usuários por role
     */
    public function findByRole($role) {
        $sql = "SELECT * FROM {$this->table} WHERE role = :role ORDER BY name";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':role', $role);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Busca usuários com filtros
     */
    public function search($filters = []) {
        $where = [];
        $params = [];
        
        if (!empty($filters['name'])) {
            $where[] = "name LIKE :name";
            $params[':name'] = '%' . $filters['name'] . '%';
        }
        
        if (!empty($filters['email'])) {
            $where[] = "email LIKE :email";
            $params[':email'] = '%' . $filters['email'] . '%';
        }
        
        if (!empty($filters['role'])) {
            $where[] = "role = :role";
            $params[':role'] = $filters['role'];
        }
        
        $sql = "SELECT * FROM {$this->table}";
        
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
    }

    /**
     * Remove senha do array de dados antes de retornar
     */
    public function sanitizeUser($user) {
        if (is_array($user)) {
            unset($user['password']);
        }
        return $user;
    }
}
?>