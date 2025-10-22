<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/JWT.php';
require_once __DIR__ . '/../utils/Response.php';

/**
 * Controller de Autenticação
 */
class AuthController {
    private $userModel;
    private $jwt;

    public function __construct() {
        $this->userModel = new User();
        $this->jwt = new JWT();
    }

    /**
     * Login do usuário
     */
    public function login($data) {
        try {
            // Validação
            if (empty($data['email']) || empty($data['password'])) {
                return Response::error('Email e senha são obrigatórios', 400);
            }

            // Busca usuário
            $user = $this->userModel->findByEmail($data['email']);
            
            if (!$user) {
                return Response::error('Email ou senha inválidos', 401);
            }

            // Verifica senha
            if (!$this->userModel->verifyPassword($data['password'], $user['password'])) {
                return Response::error('Email ou senha inválidos', 401);
            }

            // Gera token
            $token = $this->jwt->encode([
                'user_id' => $user['id'],
                'email' => $user['email'],
                'role' => $user['role'],
                'exp' => time() + JWT_EXPIRATION
            ]);

            // Remove senha dos dados do usuário
            $userData = $this->userModel->sanitizeUser($user);

            return Response::success([
                'user' => $userData,
                'token' => $token,
                'expires_in' => JWT_EXPIRATION
            ], 'Login realizado com sucesso');

        } catch (Exception $e) {
            error_log('Erro no login: ' . $e->getMessage());
            return Response::error('Erro interno do servidor', 500);
        }
    }

    /**
     * Registro de novo usuário
     */
    public function register($data) {
        try {
            // Validação
            $errors = $this->validateUserData($data);
            if (!empty($errors)) {
                return Response::error('Dados inválidos', 400, ['errors' => $errors]);
            }

            // Verifica se email já existe
            if ($this->userModel->emailExists($data['email'])) {
                return Response::error('Email já está em uso', 409);
            }

            // Cria usuário
            if ($this->userModel->create($data)) {
                // Busca usuário criado
                $user = $this->userModel->findByEmail($data['email']);
                $userData = $this->userModel->sanitizeUser($user);

                return Response::success([
                    'user' => $userData
                ], 'Usuário criado com sucesso', 201);
            } else {
                return Response::error('Erro ao criar usuário', 500);
            }

        } catch (Exception $e) {
            error_log('Erro no registro: ' . $e->getMessage());
            return Response::error('Erro interno do servidor', 500);
        }
    }

    /**
     * Verifica token e retorna dados do usuário
     */
    public function me($token) {
        try {
            $payload = $this->jwt->decode($token);
            
            if (!$payload || !isset($payload->user_id)) {
                return Response::error('Token inválido', 401);
            }

            $user = $this->userModel->findById($payload->user_id);
            
            if (!$user) {
                return Response::error('Usuário não encontrado', 404);
            }

            $userData = $this->userModel->sanitizeUser($user);
            
            return Response::success(['user' => $userData]);

        } catch (Exception $e) {
            error_log('Erro ao verificar token: ' . $e->getMessage());
            return Response::error('Token inválido', 401);
        }
    }

    /**
     * Logout (invalidar token no lado cliente)
     */
    public function logout() {
        return Response::success(['message' => 'Logout realizado com sucesso']);
    }

    /**
     * Atualiza perfil do usuário
     */
    public function updateProfile($userId, $data) {
        try {
            // Remove campos sensíveis que não devem ser atualizados aqui
            unset($data['password'], $data['role'], $data['email']);

            if (empty($data)) {
                return Response::error('Nenhum dado para atualizar', 400);
            }

            if ($this->userModel->update($userId, $data)) {
                $user = $this->userModel->findById($userId);
                $userData = $this->userModel->sanitizeUser($user);
                
                return Response::success(['user' => $userData], 'Perfil atualizado com sucesso');
            } else {
                return Response::error('Erro ao atualizar perfil', 500);
            }

        } catch (Exception $e) {
            error_log('Erro ao atualizar perfil: ' . $e->getMessage());
            return Response::error('Erro interno do servidor', 500);
        }
    }

    /**
     * Altera senha do usuário
     */
    public function changePassword($userId, $data) {
        try {
            // Validação
            if (empty($data['current_password']) || empty($data['new_password'])) {
                return Response::error('Senha atual e nova senha são obrigatórias', 400);
            }

            if (strlen($data['new_password']) < 6) {
                return Response::error('Nova senha deve ter pelo menos 6 caracteres', 400);
            }

            // Busca usuário atual
            $user = $this->userModel->findById($userId);
            if (!$user) {
                return Response::error('Usuário não encontrado', 404);
            }

            // Verifica senha atual
            if (!$this->userModel->verifyPassword($data['current_password'], $user['password'])) {
                return Response::error('Senha atual incorreta', 400);
            }

            // Atualiza senha
            if ($this->userModel->update($userId, ['password' => $data['new_password']])) {
                return Response::success([], 'Senha alterada com sucesso');
            } else {
                return Response::error('Erro ao alterar senha', 500);
            }

        } catch (Exception $e) {
            error_log('Erro ao alterar senha: ' . $e->getMessage());
            return Response::error('Erro interno do servidor', 500);
        }
    }

    /**
     * Valida dados do usuário
     */
    private function validateUserData($data) {
        $errors = [];

        if (empty($data['name'])) {
            $errors['name'] = 'Nome é obrigatório';
        }

        if (empty($data['email'])) {
            $errors['email'] = 'Email é obrigatório';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email inválido';
        }

        if (empty($data['password'])) {
            $errors['password'] = 'Senha é obrigatória';
        } elseif (strlen($data['password']) < 6) {
            $errors['password'] = 'Senha deve ter pelo menos 6 caracteres';
        }

        if (!empty($data['role']) && !in_array($data['role'], ['customer', 'admin'])) {
            $errors['role'] = 'Role inválida';
        }

        return $errors;
    }
}
?>