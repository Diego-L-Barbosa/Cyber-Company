// API Service para integração com o backend PHP
class APIService {
    constructor() {
        // Detecta automaticamente o hostname e protocolo
        const protocol = window.location.protocol;
        const hostname = window.location.hostname || 'localhost';
        const port = window.location.port ? `:${window.location.port}` : '';
        const defaultApiUrl = `${protocol}//${hostname}${port}/server/api`;
        
        this.baseURL = window.AppConfig ? window.AppConfig.getApiUrl() : defaultApiUrl;
        this.token = localStorage.getItem('auth_token');
        this.timeout = 10000;
        
        // Log da URL detectada para debug
        console.log(`[APIService] URL da API detectada: ${this.baseURL}`);
    }

    /**
     * Faz uma requisição HTTP para a API
     */
    async request(endpoint, options = {}) {
        const url = `${this.baseURL}${endpoint}`;
        
        const config = {
            method: options.method || 'GET',
            headers: {
                'Content-Type': 'application/json',
                ...options.headers
            },
            ...options
        };

        // Adiciona token de autorização se disponível
        if (this.token) {
            config.headers.Authorization = `Bearer ${this.token}`;
        }

        // Serializa body se for objeto
        if (config.body && typeof config.body === 'object') {
            config.body = JSON.stringify(config.body);
        }

        try {
            const response = await fetch(url, config);
            
            // Se o token expirou, limpa e redireciona para login
            if (response.status === 401) {
                this.clearAuth();
                return { success: false, error: 'Sessão expirada. Faça login novamente.' };
            }

            // Verifica se a resposta tem conteúdo JSON
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                return { success: false, error: 'Resposta inválida do servidor' };
            }

            const data = await response.json();
            return data || { success: false, error: 'Resposta vazia do servidor' };
        } catch (error) {
            console.error('Erro na requisição:', error);
            return { success: false, error: 'Erro de conexão com o servidor' };
        }
    }

    /**
     * Define o token de autenticação
     */
    setAuthToken(token) {
        this.token = token;
        if (token) {
            localStorage.setItem('auth_token', token);
        } else {
            localStorage.removeItem('auth_token');
        }
    }

    /**
     * Limpa dados de autenticação
     */
    clearAuth() {
        this.token = null;
        localStorage.removeItem('auth_token');
        localStorage.removeItem('currentUser');
    }

    // ==================== MÉTODOS DE AUTENTICAÇÃO ====================

    /**
     * Realiza login do usuário
     */
    async login(email, password) {
        const response = await this.request('/auth/login', {
            method: 'POST',
            body: { email, password }
        });

        if (response.success && response.data.token) {
            this.setAuthToken(response.data.token);
            localStorage.setItem('currentUser', JSON.stringify(response.data.user));
        }

        return response;
    }

    /**
     * Realiza registro de novo usuário
     */
    async register(userData) {
        return await this.request('/auth/register', {
            method: 'POST',
            body: userData
        });
    }

    /**
     * Obtém informações do usuário atual
     */
    async getCurrentUser() {
        return await this.request('/auth/me');
    }

    /**
     * Realiza logout
     */
    async logout() {
        const response = await this.request('/auth/logout', { method: 'POST' });
        this.clearAuth();
        return response;
    }

    /**
     * Atualiza perfil do usuário
     */
    async updateProfile(profileData) {
        return await this.request('/auth/profile', {
            method: 'PUT',
            body: profileData
        });
    }

    /**
     * Altera senha do usuário
     */
    async changePassword(passwordData) {
        return await this.request('/auth/password', {
            method: 'PUT',
            body: passwordData
        });
    }

    // ==================== MÉTODOS DE SOLICITAÇÕES ====================

    /**
     * Obtém lista de solicitações
     */
    async getRequests(filters = {}) {
        const queryParams = new URLSearchParams(filters).toString();
        const endpoint = `/requests${queryParams ? `?${queryParams}` : ''}`;
        return await this.request(endpoint);
    }

    /**
     * Cria nova solicitação de reparo
     */
    async createRequest(requestData) {
        return await this.request('/requests', {
            method: 'POST',
            body: requestData
        });
    }

    /**
     * Obtém detalhes de uma solicitação específica
     */
    async getRequest(id) {
        return await this.request(`/requests/${id}`);
    }

    /**
     * Atualiza uma solicitação (admin)
     */
    async updateRequest(id, requestData) {
        return await this.request(`/requests/${id}`, {
            method: 'PUT',
            body: requestData
        });
    }

    /**
     * Remove uma solicitação (admin)
     */
    async deleteRequest(id) {
        return await this.request(`/requests/${id}`, {
            method: 'DELETE'
        });
    }

    /**
     * Obtém estatísticas das solicitações
     */
    async getRequestStatistics() {
        return await this.request('/requests/statistics');
    }

    /**
     * Obtém solicitações recentes
     */
    async getRecentRequests(limit = 10) {
        return await this.request(`/requests/recent?limit=${limit}`);
    }

    /**
     * Obtém solicitações urgentes
     */
    async getUrgentRequests() {
        return await this.request('/requests/urgent');
    }

    // ==================== MÉTODOS DE USUÁRIOS ====================

    /**
     * Obtém lista de usuários (admin)
     */
    async getUsers(filters = {}) {
        const queryParams = new URLSearchParams(filters).toString();
        const endpoint = `/users${queryParams ? `?${queryParams}` : ''}`;
        return await this.request(endpoint);
    }

    /**
     * Cria novo usuário (admin)
     */
    async createUser(userData) {
        return await this.request('/users', {
            method: 'POST',
            body: userData
        });
    }

    /**
     * Obtém detalhes de um usuário específico
     */
    async getUser(id) {
        return await this.request(`/users/${id}`);
    }

    /**
     * Atualiza um usuário
     */
    async updateUser(id, userData) {
        return await this.request(`/users/${id}`, {
            method: 'PUT',
            body: userData
        });
    }

    /**
     * Remove um usuário (admin)
     */
    async deleteUser(id) {
        return await this.request(`/users/${id}`, {
            method: 'DELETE'
        });
    }

    /**
     * Obtém usuários por role
     */
    async getUsersByRole(role) {
        return await this.request(`/users/role/${role}`);
    }

    // ==================== MÉTODO DE TESTE ====================

    /**
     * Testa conexão com a API
     */
    async test() {
        return await this.request('/test');
    }
}

// Instância global do serviço de API
try {
    window.apiService = new APIService();
} catch (error) {
    console.error('Erro ao inicializar APIService:', error);
    window.apiService = null;
}