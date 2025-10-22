// Main application logic
class App {
    constructor() {
        this.currentDeviceType = null;
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.checkAuthState();
        
        // Hide loading screen after a short delay
        setTimeout(() => {
            document.getElementById('loading').style.display = 'none';
        }, 500);
    }

    setupEventListeners() {
        // Login form
        const loginForm = document.getElementById('loginForm');
        if (loginForm) {
            loginForm.addEventListener('submit', this.handleLogin.bind(this));
        }

        // Logout button
        const logoutBtn = document.getElementById('logout-btn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', this.handleLogout.bind(this));
        }

        // Repair form
        const repairForm = document.getElementById('repair-form');
        if (repairForm) {
            repairForm.addEventListener('submit', this.handleRepairSubmit.bind(this));
        }

        // Modal close events
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                this.closeModal();
            }
        });

        // Keyboard events for accessibility
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.closeModal();
            }
        });

        // Service card keyboard navigation
        const serviceCards = document.querySelectorAll('.service-card');
        serviceCards.forEach(card => {
            card.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    card.click();
                }
            });
        });
    }

    checkAuthState() {
        if (window.authService && window.authService.isLoggedIn()) {
            this.showDashboard();
        } else {
            this.showLogin();
        }
    }

    async handleLogin(e) {
        e.preventDefault();
        
        const loginBtn = document.getElementById('login-btn');
        const btnText = loginBtn.querySelector('.btn-text');
        const btnSpinner = loginBtn.querySelector('.btn-spinner');
        const errorElement = document.getElementById('error-message');
        
        // Show loading state
        loginBtn.disabled = true;
        btnText.textContent = 'Entrando...';
        btnSpinner.style.display = 'inline';
        errorElement.style.display = 'none';

        const formData = new FormData(e.target);
        const email = formData.get('email');
        const password = formData.get('password');

        try {
            if (!window.authService) {
                this.showError('Serviço de autenticação não disponível.');
                return;
            }

            const result = await window.authService.login(email, password);
            
            if (result && result.success) {
                this.showDashboard();
            } else {
                this.showError((result && result.error) || 'Erro no login');
            }
        } catch (error) {
            this.showError('Erro interno. Tente novamente.');
        } finally {
            // Reset button state
            loginBtn.disabled = false;
            btnText.textContent = 'Entrar';
            btnSpinner.style.display = 'none';
        }
    }

    handleLogout() {
        if (window.authService) {
            window.authService.logout();
        }
        this.showLogin();
    }

    showLogin() {
        document.getElementById('login-form').style.display = 'flex';
        document.getElementById('dashboard').style.display = 'none';
        
        // Clear form
        const form = document.getElementById('loginForm');
        if (form) {
            form.reset();
        }
        
        // Clear any errors
        document.getElementById('error-message').style.display = 'none';
    }

    showDashboard() {
        document.getElementById('login-form').style.display = 'none';
        document.getElementById('dashboard').style.display = 'block';
        
        if (window.authService) {
            const user = window.authService.getCurrentUser();
            if (user) {
                this.updateDashboard(user);
            } else {
                this.showLogin();
            }
        } else {
            this.showLogin();
        }
    }

    updateDashboard(user) {
        // Update user info
        document.getElementById('user-name').textContent = user.name;
        document.getElementById('user-role').textContent = user.role;
        
        // Update welcome message
        document.getElementById('welcome-title').textContent = `Bem-vindo de volta, ${user.name}!`;
        
        if (user.role === 'admin') {
            document.getElementById('welcome-description').textContent = 
                'Gerencie solicitações de reparo, armazenamento em nuvem e scripts automatizados';
            document.getElementById('admin-actions').style.display = 'block';
            document.getElementById('track-requests').style.display = 'none';
            
            // Update service button texts
            document.getElementById('computer-btn-text').textContent = 'Gerenciar Solicitações';
            document.getElementById('notebook-btn-text').textContent = 'Gerenciar Solicitações';
            document.getElementById('tablet-btn-text').textContent = 'Gerenciar Solicitações';
        } else {
            document.getElementById('welcome-description').textContent = 
                'Envie e acompanhe suas solicitações de reparo de dispositivos';
            document.getElementById('admin-actions').style.display = 'none';
            document.getElementById('track-requests').style.display = 'block';
            
            // Update service button texts
            document.getElementById('computer-btn-text').textContent = 'Nova Solicitação';
            document.getElementById('notebook-btn-text').textContent = 'Nova Solicitação';
            document.getElementById('tablet-btn-text').textContent = 'Nova Solicitação';
        }
    }

    showError(message) {
        const errorElement = document.getElementById('error-message');
        const errorDescription = errorElement.querySelector('.alert-description');
        
        errorDescription.textContent = message;
        errorElement.style.display = 'block';
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            errorElement.style.display = 'none';
        }, 5000);
    }

    async handleRepairSubmit(e) {
        e.preventDefault();
        
        const submitBtn = e.target.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;
        
        // Show loading state
        submitBtn.disabled = true;
        submitBtn.innerHTML = `
            <svg class="btn-spinner" style="display: inline; width: 16px; height: 16px; margin-right: 8px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 12a9 9 0 11-6.219-8.56"/>
            </svg>
            Enviando...
        `;
        
        const formData = new FormData(e.target);
        const user = window.authService.getCurrentUser();
        
        const requestData = {
            device_type: this.currentDeviceType,
            customer_name: formData.get('clientName'),
            device_brand: formData.get('deviceBrand'),
            device_model: formData.get('deviceModel'),
            problem_description: formData.get('problemDescription'),
            email: user ? user.email : '',
            phone: user ? (user.phone || '(00) 00000-0000') : '(00) 00000-0000'
        };

        try {
            if (!window.apiService) {
                this.showErrorMessage('Serviço de API não disponível. Verifique sua conexão.');
                return;
            }

            const response = await window.apiService.createRequest(requestData);
            
            if (response.success) {
                this.showSuccessMessage('Solicitação enviada com sucesso! Você receberá atualizações sobre o status do reparo.');
                this.closeModal();
                e.target.reset();
            } else {
                this.showErrorMessage(response.error || 'Erro ao processar solicitação. Tente novamente.');
            }
            
        } catch (error) {
            console.error('Erro ao enviar solicitação:', error);
            this.showErrorMessage('Erro de conexão com o servidor. Verifique sua conexão e tente novamente.');
        } finally {
            // Reset button state
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    }





    /**
     * Exibe mensagem de sucesso
     */
    showSuccessMessage(message) {
        // Cria e exibe uma notificação de sucesso
        const notification = document.createElement('div');
        notification.className = 'notification notification-success';
        notification.innerHTML = `
            <div class="notification-content">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22,4 12,14.01 9,11.01"/>
                </svg>
                <span>${message}</span>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 5000);
    }

    /**
     * Exibe mensagem de erro
     */
    showErrorMessage(message) {
        const errorElement = document.querySelector('#error-message');
        if (errorElement) {
            const errorDescription = errorElement.querySelector('.alert-description');
            errorDescription.textContent = message;
            errorElement.style.display = 'block';
            
            setTimeout(() => {
                errorElement.style.display = 'none';
            }, 5000);
        } else {
            alert(message); // Fallback
        }
    }

    closeModal() {
        document.getElementById('repair-modal').style.display = 'none';
        document.getElementById('requests-modal').style.display = 'none';
    }
}

// Global functions for onclick events
function handleServiceClick(deviceType) {
    if (!window.authService) {
        alert('Serviço de autenticação não disponível');
        return;
    }

    const user = window.authService.getCurrentUser();
    
    if (!user) {
        alert('Usuário não encontrado. Faça login novamente.');
        return;
    }
    
    if (user.role === 'admin') {
        handleAdminAction('requests');
        return;
    }
    
    app.currentDeviceType = deviceType;
    
    const modal = document.getElementById('repair-modal');
    const modalTitle = document.getElementById('modal-title');
    
    const deviceNames = {
        computer: 'Computador',
        notebook: 'Notebook',
        tablet: 'Tablet'
    };
    
    modalTitle.textContent = `Nova Solicitação de Reparo - ${deviceNames[deviceType]}`;
    modal.style.display = 'flex';
    
    // Focus first input for accessibility
    setTimeout(() => {
        document.getElementById('client-name').focus();
    }, 100);
}

function closeModal() {
    app.closeModal();
}

function closeRequestsModal() {
    app.closeModal();
}

async function showMyRequests() {
    if (!window.authService) {
        alert('Serviço de autenticação não disponível');
        return;
    }

    const user = window.authService.getCurrentUser();
    if (!user) {
        alert('Usuário não encontrado. Faça login novamente.');
        return;
    }

    const requestsList = document.getElementById('requests-list');
    
    // Mostra loading
    requestsList.innerHTML = `
        <div class="text-center" style="padding: 2rem;">
            <svg class="loading-spinner" style="width: 32px; height: 32px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 12a9 9 0 11-6.219-8.56"/>
            </svg>
            <p>Carregando solicitações...</p>
        </div>
    `;
    
    document.getElementById('requests-modal').style.display = 'flex';
    
    try {
        if (!window.apiService) {
            requestsList.innerHTML = `
                <div class="text-center" style="padding: 2rem; color: var(--muted-foreground);">
                    <p>Erro: Serviço de API não disponível.</p>
                    <p>Verifique sua conexão com o servidor.</p>
                </div>
            `;
            return;
        }

        const response = await window.apiService.getRequests();

        if (!response.success) {
            requestsList.innerHTML = `
                <div class="text-center" style="padding: 2rem; color: var(--muted-foreground);">
                    <p>Erro ao carregar solicitações: ${response.error}</p>
                    <p>Tente novamente em alguns instantes.</p>
                </div>
            `;
            return;
        }

        const userRequests = (response.data && response.data.requests) ? response.data.requests.map(req => ({
            id: req.id,
            userId: req.user_id,
            deviceType: req.device_type,
            clientName: req.customer_name,
            deviceBrand: req.device_brand,
            deviceModel: req.device_model,
            problemDescription: req.problem_description,
            status: req.status,
            createdAt: req.created_at,
            updatedAt: req.updated_at
        })) : [];
        
        if (userRequests.length === 0) {
            requestsList.innerHTML = `
                <div class="text-center" style="padding: 2rem; color: var(--muted-foreground);">
                    <p>Você ainda não tem solicitações de reparo.</p>
                    <p>Clique em um dos serviços acima para criar sua primeira solicitação.</p>
                </div>
            `;
        } else {
            requestsList.innerHTML = userRequests.map(request => `
                <div class="request-item">
                    <div class="request-header">
                        <div>
                            <div class="request-id">
                                Solicitação #${request.id}
                            </div>
                            <div class="request-details">
                                <strong>Dispositivo:</strong> ${request.deviceType} - ${request.deviceBrand} ${request.deviceModel}
                            </div>
                        </div>
                        <div class="request-status status-${request.status}">
                            ${getStatusLabel(request.status)}
                        </div>
                    </div>
                    <div class="request-details">
                        <strong>Cliente:</strong> ${request.clientName}<br>
                        <strong>Problema:</strong> ${request.problemDescription}<br>
                        <strong>Data:</strong> ${new Date(request.createdAt).toLocaleDateString('pt-BR')}
                    </div>
                </div>
            `).join('');
        }
        
    } catch (error) {
        console.error('Erro ao carregar solicitações:', error);
        requestsList.innerHTML = `
            <div class="text-center" style="padding: 2rem; color: var(--muted-foreground);">
                <p>Erro de conexão com o servidor.</p>
                <p>Verifique sua conexão e tente novamente.</p>
            </div>
        `;
    }
}

function getStatusLabel(status) {
    const labels = {
        pending: 'Pendente',
        'in-progress': 'Em Andamento',
        completed: 'Concluído'
    };
    return labels[status] || status;
}

function handleAdminAction(action) {
    const actions = {
        requests: 'Gerenciar Solicitações',
        users: 'Gerenciar Usuários',
        analytics: 'Ver Análises',
        cloud: 'Armazenamento em Nuvem',
        scripts: 'Gerenciador de Scripts',
        settings: 'Configurações do Sistema'
    };
    
    if (action === 'requests') {
        showAllRequests();
    } else {
        // Funcionalidades administrativas avançadas
        app.showErrorMessage(`A funcionalidade "${actions[action]}" ainda não foi implementada.`);
    }
}

async function showAllRequests() {
    const requestsList = document.getElementById('requests-list');
    
    // Mostra loading
    requestsList.innerHTML = `
        <div class="text-center" style="padding: 2rem;">
            <svg class="loading-spinner" style="width: 32px; height: 32px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 12a9 9 0 11-6.219-8.56"/>
            </svg>
            <p>Carregando todas as solicitações...</p>
        </div>
    `;
    
    document.getElementById('requests-modal').style.display = 'flex';
    
    try {
        if (!window.apiService) {
            requestsList.innerHTML = `
                <div class="text-center" style="padding: 2rem; color: var(--muted-foreground);">
                    <p>Erro: Serviço de API não disponível.</p>
                    <p>Verifique sua conexão com o servidor.</p>
                </div>
            `;
            return;
        }

        const response = await window.apiService.getRequests();
        
        if (!response.success) {
            requestsList.innerHTML = `
                <div class="text-center" style="padding: 2rem; color: var(--muted-foreground);">
                    <p>Erro ao carregar solicitações: ${response.error}</p>
                    <p>Tente novamente em alguns instantes.</p>
                </div>
            `;
            return;
        }

        const allRequests = (response.data && response.data.requests) ? response.data.requests.map(req => ({
            id: req.id,
            userId: req.user_id,
            deviceType: req.device_type,
            clientName: req.customer_name,
            deviceBrand: req.device_brand,
            deviceModel: req.device_model,
            problemDescription: req.problem_description,
            status: req.status,
            createdAt: req.created_at,
            updatedAt: req.updated_at
        })) : [];
        
        if (allRequests.length === 0) {
            requestsList.innerHTML = `
                <div class="text-center" style="padding: 2rem; color: var(--muted-foreground);">
                    <p>Não há solicitações de reparo no momento.</p>
                </div>
            `;
        } else {
            // Agrupa solicitações por status para melhor organização
            const requestsByStatus = {
                pending: allRequests.filter(r => r.status === 'pending'),
                'in-progress': allRequests.filter(r => r.status === 'in-progress'),
                completed: allRequests.filter(r => r.status === 'completed')
            };
            
            let html = '';
            
            // Adiciona filtros e estatísticas
            html += `
                <div class="admin-requests-header">
                    <div class="requests-stats">
                        <div class="stat-item">
                            <span class="stat-number">${allRequests.length}</span>
                            <span class="stat-label">Total</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">${requestsByStatus.pending.length}</span>
                            <span class="stat-label">Pendentes</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">${requestsByStatus['in-progress'].length}</span>
                            <span class="stat-label">Em Andamento</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">${requestsByStatus.completed.length}</span>
                            <span class="stat-label">Concluídas</span>
                        </div>
                    </div>
                </div>
            `;
            
            html += allRequests.map(request => `
                <div class="request-item admin-request-item" data-request-id="${request.id}">
                    <div class="request-header">
                        <div>
                            <div class="request-id">
                                Solicitação #${request.id}
                            </div>
                            <div class="request-details">
                                <strong>Dispositivo:</strong> ${request.deviceType} - ${request.deviceBrand} ${request.deviceModel}
                            </div>
                        </div>
                        <div class="request-actions">
                            <select class="status-select" onchange="updateRequestStatus(${request.id}, this.value)">
                                <option value="pending" ${request.status === 'pending' ? 'selected' : ''}>Pendente</option>
                                <option value="in-progress" ${request.status === 'in-progress' ? 'selected' : ''}>Em Andamento</option>
                                <option value="completed" ${request.status === 'completed' ? 'selected' : ''}>Concluído</option>
                            </select>
                            <div class="request-status status-${request.status}">
                                ${getStatusLabel(request.status)}
                            </div>
                        </div>
                    </div>
                    <div class="request-details">
                        <strong>Cliente:</strong> ${request.clientName}<br>
                        <strong>Problema:</strong> ${request.problemDescription}<br>
                        <strong>Data:</strong> ${new Date(request.createdAt).toLocaleDateString('pt-BR')}<br>
                        <strong>ID do Usuário:</strong> ${request.userId}
                    </div>
                </div>
            `).join('');
            
            requestsList.innerHTML = html;
        }
        
    } catch (error) {
        console.error('Erro ao carregar solicitações:', error);
        requestsList.innerHTML = `
            <div class="text-center" style="padding: 2rem; color: var(--muted-foreground);">
                <p>Erro de conexão com o servidor.</p>
                <p>Verifique sua conexão e tente novamente.</p>
            </div>
        `;
    }
}

/**
 * Atualiza o status de uma solicitação (admin)
 */
async function updateRequestStatus(requestId, newStatus) {
    if (!window.authService) {
        alert('Serviço de autenticação não disponível');
        return;
    }

    const user = window.authService.getCurrentUser();
    
    if (!user) {
        alert('Usuário não encontrado. Faça login novamente.');
        return;
    }
    
    if (user.role !== 'admin') {
        alert('Apenas administradores podem alterar o status das solicitações.');
        return;
    }
    
    try {
        if (!window.apiService) {
            app.showErrorMessage('Serviço de API não disponível. Verifique sua conexão.');
            return;
        }

        const response = await window.apiService.updateRequest(requestId, { status: newStatus });
        
        if (response.success) {
            app.showSuccessMessage('Status atualizado com sucesso!');
        } else {
            app.showErrorMessage(response.error || 'Erro ao atualizar status. Tente novamente.');
            return;
        }
        
        // Atualiza a interface
        const requestItem = document.querySelector(`[data-request-id="${requestId}"]`);
        if (requestItem) {
            const statusElement = requestItem.querySelector('.request-status');
            statusElement.className = `request-status status-${newStatus}`;
            statusElement.textContent = getStatusLabel(newStatus);
        }
        
    } catch (error) {
        console.error('Erro ao atualizar status:', error);
        app.showErrorMessage('Erro de conexão com o servidor. Verifique sua conexão e tente novamente.');
        return;
    }
}



// Initialize app when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.app = new App();
});

