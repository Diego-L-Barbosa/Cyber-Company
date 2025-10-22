<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/Response.php';

/**
 * Controller de Administração de Usuários
 */
class UserController {
    private $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

    /**
     * Lista todos os usuários (apenas admin)
     */
    public function index($filters = [], $userRole = 'customer') {
        try {
            if ($userRole !== 'admin') {
                return Response::error('Acesso negado', 403);
            }

            $users = $this->userModel->search($filters);
            
            // Remove senhas dos dados
            $users = array_map(function($user) {
                return $this->userModel->sanitizeUser($user);
            }, $users);

            return Response::success(['users' => $users]);

        } catch (Exception $e) {
            error_log('Erro ao listar usuários: ' . $e->getMessage());
            return Response::error('Erro interno do servidor', 500);
        }
    }

    /**
     * Busca um usuário específico
     */
    public function show($id, $currentUserId, $userRole = 'customer') {
        try {
            // Usuários podem ver apenas seus próprios dados, admins podem ver qualquer usuário
            if ($userRole !== 'admin' && $id != $currentUserId) {
                return Response::error('Acesso negado', 403);
            }

            $user = $this->userModel->findById($id);

            if (!$user) {
                return Response::error('Usuário não encontrado', 404);
            }

            $userData = $this->userModel->sanitizeUser($user);
            return Response::success(['user' => $userData]);

        } catch (Exception $e) {
            error_log('Erro ao buscar usuário: ' . $e->getMessage());
            return Response::error('Erro interno do servidor', 500);
        }
    }

    /**
     * Cria um novo usuário (apenas admin)
     */
    public function create($data, $userRole = 'customer') {
        try {
            if ($userRole !== 'admin') {
                return Response::error('Acesso negado', 403);
            }

            // Validação
            $errors = $this->validateUserData($data);
            if (!empty($errors)) {
                return Response::error('Dados inválidos', 400, ['errors' => $errors]);
            }

            // Verifica se email já existe
            if ($this->userModel->emailExists($data['email'])) {
                return Response::error('Email já está em uso', 409);
            }

            if ($this->userModel->create($data)) {
                $user = $this->userModel->findByEmail($data['email']);
                $userData = $this->userModel->sanitizeUser($user);

                return Response::success(['user' => $userData], 'Usuário criado com sucesso', 201);
            } else {
                return Response::error('Erro ao criar usuário', 500);
            }

        } catch (Exception $e) {
            error_log('Erro ao criar usuário: ' . $e->getMessage());
            return Response::error('Erro interno do servidor', 500);
        }
    }

    /**
     * Atualiza um usuário
     */
    public function update($id, $data, $currentUserId, $userRole = 'customer') {
        try {
            // Verifica permissões
            if ($userRole !== 'admin' && $id != $currentUserId) {
                return Response::error('Acesso negado', 403);
            }

            $user = $this->userModel->findById($id);
            if (!$user) {
                return Response::error('Usuário não encontrado', 404);
            }

            // Remove campos sensíveis se não for admin
            if ($userRole !== 'admin') {
                unset($data['role']);
            }

            // Validação de email se estiver sendo alterado
            if (isset($data['email']) && $data['email'] !== $user['email']) {
                if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                    return Response::error('Email inválido', 400);
                }
                if ($this->userModel->emailExists($data['email'], $id)) {
                    return Response::error('Email já está em uso', 409);
                }
            }

            // Validação de role se for admin
            if (isset($data['role']) && !in_array($data['role'], ['customer', 'admin'])) {
                return Response::error('Role inválida', 400);
            }

            if ($this->userModel->update($id, $data)) {
                $updatedUser = $this->userModel->findById($id);
                $userData = $this->userModel->sanitizeUser($updatedUser);
                
                return Response::success(['user' => $userData], 'Usuário atualizado com sucesso');
            } else {
                return Response::error('Erro ao atualizar usuário', 500);
            }

        } catch (Exception $e) {
            error_log('Erro ao atualizar usuário: ' . $e->getMessage());
            return Response::error('Erro interno do servidor', 500);
        }
    }

    /**
     * Exclui um usuário (apenas admin)
     */
    public function delete($id, $currentUserId, $userRole = 'customer') {
        try {
            if ($userRole !== 'admin') {
                return Response::error('Acesso negado', 403);
            }

            // Não permite excluir a si mesmo
            if ($id == $currentUserId) {
                return Response::error('Não é possível excluir seu próprio usuário', 400);
            }

            $user = $this->userModel->findById($id);
            if (!$user) {
                return Response::error('Usuário não encontrado', 404);
            }

            if ($this->userModel->delete($id)) {
                return Response::success([], 'Usuário excluído com sucesso');
            } else {
                return Response::error('Erro ao excluir usuário', 500);
            }

        } catch (Exception $e) {
            error_log('Erro ao excluir usuário: ' . $e->getMessage());
            return Response::error('Erro interno do servidor', 500);
        }
    }

    /**
     * Lista usuários por role
     */
    public function byRole($role, $userRole = 'customer') {
        try {
            if ($userRole !== 'admin') {
                return Response::error('Acesso negado', 403);
            }

            if (!in_array($role, ['customer', 'admin'])) {
                return Response::error('Role inválida', 400);
            }

            $users = $this->userModel->findByRole($role);
            
            // Remove senhas dos dados
            $users = array_map(function($user) {
                return $this->userModel->sanitizeUser($user);
            }, $users);

            return Response::success(['users' => $users]);

        } catch (Exception $e) {
            error_log('Erro ao buscar usuários por role: ' . $e->getMessage());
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