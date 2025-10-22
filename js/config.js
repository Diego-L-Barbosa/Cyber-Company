/**
 * Configurações da aplicação frontend
 */
window.AppConfig = {
    // Configurações da API
    api: {
        // URL base da API (detectada automaticamente)
        get baseURL() {
            const protocol = window.location.protocol;
            const hostname = window.location.hostname || 'localhost';
            const port = window.location.port ? `:${window.location.port}` : '';
            return `${protocol}//${hostname}${port}/server/api`;
        },
        
        // Timeout para requisições (em milissegundos)
        timeout: 10000,
        
        // Retry automático em caso de falha
        retryAttempts: 3,
        
        // Intervalo entre tentativas (em milissegundos)
        retryDelay: 1000
    },
    
    // Configurações do sistema
    system: {
        // Tempo de exibição das notificações (em milissegundos)
        notificationDuration: 5000,
        
        // Auto-refresh de dados (em milissegundos)
        autoRefreshInterval: 60000 // 1 minuto
    },
    
    // Configurações de debug
    debug: {
        // Mostrar logs no console
        enableLogs: true,
        
        // Mostrar informações de rede
        logNetworkRequests: true,
        
        // Modo de desenvolvimento
        developmentMode: true
    },
    
    // URLs de desenvolvimento e produção
    environments: {
        development: {
            get apiURL() {
                const protocol = window.location.protocol;
                const hostname = window.location.hostname || 'localhost';
                const port = window.location.port ? `:${window.location.port}` : '';
                return `${protocol}//${hostname}${port}/server/api`;
            }
        },
        production: {
            get apiURL() {
                const protocol = 'https:';
                const hostname = window.location.hostname;
                return `${protocol}//${hostname}/server/api`;
            }
        }
    },
    
    // Configurações de interface
    ui: {
        // Tema padrão
        defaultTheme: 'light',
        
        // Animações
        enableAnimations: true,
        
        // Auto-refresh de dados (em milissegundos)
        autoRefreshInterval: 60000 // 1 minuto
    },
    
    // Configurações de cache
    cache: {
        // Tempo de vida do cache (em milissegundos)
        ttl: 300000, // 5 minutos
        
        // Tamanho máximo do cache
        maxSize: 100
    },
    
    /**
     * Obtém a URL da API baseada no ambiente
     */
    getApiUrl() {
        const env = this.debug.developmentMode ? 'development' : 'production';
        return this.environments[env].apiURL;
    },
    

    

    
    /**
     * Log helper
     */
    log(message, ...args) {
        if (this.debug.enableLogs) {
            console.log(`[CyberCompany] ${message}`, ...args);
        }
    },
    
    /**
     * Detecta se está online
     */
    isOnline() {
        return navigator.onLine;
    },
    
    /**
     * Formata data para exibição
     */
    formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('pt-BR', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit'
        });
    },
    
    /**
     * Gera ID único para novos itens
     */
    generateId() {
        return Date.now() + Math.random().toString(36).substr(2, 9);
    }
};

// Configuração inicial
document.addEventListener('DOMContentLoaded', () => {
    // Atualiza a URL da API no apiService se já estiver carregado
    if (window.apiService) {
        window.apiService.baseURL = window.AppConfig.getApiUrl();
    }
});

// Detecta mudanças no status de conexão
window.addEventListener('online', () => {
    window.AppConfig.log('Conexão restaurada');
    
    // Remove indicador offline se existir
    const offlineIndicator = document.querySelector('.offline-indicator');
    if (offlineIndicator) {
        offlineIndicator.remove();
    }
});

window.addEventListener('offline', () => {
    window.AppConfig.log('Conexão perdida');
    
    // Mostra indicador offline
    const offlineIndicator = document.createElement('div');
    offlineIndicator.className = 'offline-indicator';
    offlineIndicator.textContent = '🔴 Offline - Verifique sua conexão com a internet';
    document.body.appendChild(offlineIndicator);
});

