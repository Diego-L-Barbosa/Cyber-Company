<?php
require_once __DIR__ . '/../models/RepairRequest.php';
require_once __DIR__ . '/../utils/Response.php';

/**
 * Controller de Solicitações de Reparo
 */
class RepairRequestController {
    private $requestModel;

    public function __construct() {
        $this->requestModel = new RepairRequest();
    }

    /**
     * Cria uma nova solicitação de reparo
     */
    public function create($data, $userId) {
        try {
            // Validação
            $errors = $this->validateRequestData($data);
            if (!empty($errors)) {
                return Response::error('Dados inválidos', 400, ['errors' => $errors]);
            }

            $data['user_id'] = $userId;

            $requestId = $this->requestModel->create($data);
            
            if ($requestId) {
                // Busca a solicitação criada para retornar
                $newRequest = $this->requestModel->findById($requestId);
                return Response::success(['request' => $newRequest], 'Solicitação criada com sucesso', 201);
            } else {
                return Response::error('Erro ao criar solicitação', 500);
            }

        } catch (Exception $e) {
            error_log('Erro ao criar solicitação: ' . $e->getMessage());
            return Response::error('Erro interno do servidor', 500);
        }
    }

    /**
     * Lista solicitações
     */
    public function index($filters = [], $userId = null, $userRole = 'customer') {
        try {
            if ($userRole === 'customer' && $userId) {
                // Clientes só veem suas próprias solicitações
                $requests = $this->requestModel->findByUser($userId);
            } else {
                // Administradores veem todas as solicitações
                $requests = $this->requestModel->search($filters);
            }

            return Response::success(['requests' => $requests]);

        } catch (Exception $e) {
            error_log('Erro ao listar solicitações: ' . $e->getMessage());
            return Response::error('Erro interno do servidor', 500);
        }
    }

    /**
     * Busca uma solicitação específica
     */
    public function show($id, $userId = null, $userRole = 'customer') {
        try {
            $request = $this->requestModel->findById($id);

            if (!$request) {
                return Response::error('Solicitação não encontrada', 404);
            }

            // Verifica permissões
            if ($userRole === 'customer' && $request['user_id'] != $userId) {
                return Response::error('Acesso negado', 403);
            }

            return Response::success(['request' => $request]);

        } catch (Exception $e) {
            error_log('Erro ao buscar solicitação: ' . $e->getMessage());
            return Response::error('Erro interno do servidor', 500);
        }
    }

    /**
     * Atualiza uma solicitação (apenas admin)
     */
    public function update($id, $data, $userRole = 'customer') {
        try {
            if ($userRole !== 'admin') {
                return Response::error('Acesso negado', 403);
            }

            $request = $this->requestModel->findById($id);
            if (!$request) {
                return Response::error('Solicitação não encontrada', 404);
            }

            // Validação dos campos atualizáveis
            $allowedFields = ['status', 'assigned_technician', 'notes', 'estimated_completion'];
            $updateData = [];
            
            foreach ($data as $key => $value) {
                if (in_array($key, $allowedFields)) {
                    $updateData[$key] = $value;
                }
            }

            if (empty($updateData)) {
                return Response::error('Nenhum campo válido para atualizar', 400);
            }

            if ($this->requestModel->update($id, $updateData)) {
                $updatedRequest = $this->requestModel->findById($id);
                return Response::success(['request' => $updatedRequest], 'Solicitação atualizada com sucesso');
            } else {
                return Response::error('Erro ao atualizar solicitação', 500);
            }

        } catch (Exception $e) {
            error_log('Erro ao atualizar solicitação: ' . $e->getMessage());
            return Response::error('Erro interno do servidor', 500);
        }
    }

    /**
     * Exclui uma solicitação (apenas admin)
     */
    public function delete($id, $userRole = 'customer') {
        try {
            if ($userRole !== 'admin') {
                return Response::error('Acesso negado', 403);
            }

            $request = $this->requestModel->findById($id);
            if (!$request) {
                return Response::error('Solicitação não encontrada', 404);
            }

            if ($this->requestModel->delete($id)) {
                return Response::success([], 'Solicitação excluída com sucesso');
            } else {
                return Response::error('Erro ao excluir solicitação', 500);
            }

        } catch (Exception $e) {
            error_log('Erro ao excluir solicitação: ' . $e->getMessage());
            return Response::error('Erro interno do servidor', 500);
        }
    }

    /**
     * Busca estatísticas das solicitações (apenas admin)
     */
    public function statistics($userRole = 'customer') {
        try {
            if ($userRole !== 'admin') {
                return Response::error('Acesso negado', 403);
            }

            $stats = $this->requestModel->getStatistics();
            return Response::success(['statistics' => $stats]);

        } catch (Exception $e) {
            error_log('Erro ao buscar estatísticas: ' . $e->getMessage());
            return Response::error('Erro interno do servidor', 500);
        }
    }

    /**
     * Busca solicitações recentes
     */
    public function recent($limit = 10, $userRole = 'customer') {
        try {
            if ($userRole !== 'admin') {
                return Response::error('Acesso negado', 403);
            }

            $requests = $this->requestModel->getRecent($limit);
            return Response::success(['requests' => $requests]);

        } catch (Exception $e) {
            error_log('Erro ao buscar solicitações recentes: ' . $e->getMessage());
            return Response::error('Erro interno do servidor', 500);
        }
    }

    /**
     * Busca solicitações urgentes
     */
    public function urgent($userRole = 'customer') {
        try {
            if ($userRole !== 'admin') {
                return Response::error('Acesso negado', 403);
            }

            $requests = $this->requestModel->getUrgent();
            return Response::success(['requests' => $requests]);

        } catch (Exception $e) {
            error_log('Erro ao buscar solicitações urgentes: ' . $e->getMessage());
            return Response::error('Erro interno do servidor', 500);
        }
    }

    /**
     * Valida dados da solicitação
     */
    private function validateRequestData($data) {
        $errors = [];

        // Campos obrigatórios
        $required = ['customer_name', 'device_type', 'device_brand', 'device_model', 'problem_description'];
        
        foreach ($required as $field) {
            if (empty($data[$field])) {
                $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' é obrigatório';
            }
        }

        // Validação de email
        if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email inválido';
        }

        // Validação de device_type
        if (!empty($data['device_type']) && !in_array($data['device_type'], ['computer', 'notebook', 'tablet'])) {
            $errors['device_type'] = 'Tipo de dispositivo inválido';
        }

        // Validação de urgency
        if (!empty($data['urgency']) && !in_array($data['urgency'], ['low', 'medium', 'high', 'urgent'])) {
            $errors['urgency'] = 'Nível de urgência inválido';
        }

        // Validação de preferred_contact
        if (!empty($data['preferred_contact']) && !in_array($data['preferred_contact'], ['email', 'phone', 'both'])) {
            $errors['preferred_contact'] = 'Método de contato preferido inválido';
        }

        return $errors;
    }
}
?>