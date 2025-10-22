// Authentication module
class AuthService {
    constructor() {
        this.currentUser = null;
        this.isAuthenticated = false;
        this.init();
    }

    init() {
        // Check for existing session
        const savedUser = localStorage.getItem('currentUser');
        const token = localStorage.getItem('auth_token');
        
        if (savedUser && token) {
            try {
                this.currentUser = JSON.parse(savedUser);
                this.isAuthenticated = true;
                
                // Verifica se o token ainda é válido se a API estiver disponível
                if (window.apiService) {
                    this.validateSession();
                }
            } catch (error) {
                console.error('Erro ao carregar sessão salva:', error);
                this.logout();
            }
        }
    }

    /**
     * Valida a sessão atual com o backend
     */
    async validateSession() {
        if (!window.apiService) {
            this.logout();
            return false;
        }
        
        try {
            const response = await window.apiService.getCurrentUser();
            
            if (!response || !response.success) {
                this.logout();
                return false;
            }
            
            // Atualiza dados do usuário se necessário
            if (response.data) {
                this.currentUser = response.data;
                localStorage.setItem('currentUser', JSON.stringify(this.currentUser));
            }
            
            return true;
        } catch (error) {
            console.error('Erro ao validar sessão:', error);
            this.logout();
            return false;
        }
    }

    async login(email, password) {
        if (!window.apiService) {
            return { success: false, error: 'Serviço de API não disponível. Verifique sua conexão.' };
        }

        try {
            const response = await window.apiService.login(email, password);
            
            if (response && response.success && response.data) {
                this.currentUser = response.data.user;
                this.isAuthenticated = true;
                return { success: true, user: this.currentUser };
            } else {
                return { success: false, error: (response && response.error) || 'Email ou senha inválidos' };
            }
        } catch (error) {
            console.error('Erro no login:', error);
            return { success: false, error: 'Erro de conexão com o servidor. Verifique sua conexão.' };
        }
    }



    async logout() {
        // Notifica o servidor se possível
        if (window.apiService && this.isAuthenticated) {
            try {
                await window.apiService.logout();
            } catch (error) {
                console.error('Erro no logout:', error);
            }
        }
        
        this.currentUser = null;
        this.isAuthenticated = false;
        localStorage.removeItem('currentUser');
        localStorage.removeItem('auth_token');
    }

    getCurrentUser() {
        return this.currentUser;
    }

    isLoggedIn() {
        return this.isAuthenticated && this.currentUser !== null;
    }


}

// Initialize auth service
try {
    window.authService = new AuthService();
} catch (error) {
    console.error('Erro ao inicializar AuthService:', error);
    window.authService = null;
}