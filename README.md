# Cyber Company - Sistema de Suporte Técnico

Sistema web para gerenciamento de solicitações de reparo de dispositivos eletrônicos (computadores, notebooks e tablets).

## 📋 Pré-requisitos

- **Servidor Web** (Apache/Nginx)
- **PHP 7.4+** com extensões:
  - PDO
  - MySQLi
  - JSON
- **MySQL 5.7+** ou **MariaDB 10.2+**
- **Navegador Web** moderno (Chrome, Firefox, Safari, Edge)

## 🚀 Instalação e Configuração

### 1. Download e Extração

1. Baixe ou clone o projeto
2. Extraia os arquivos para o diretório do seu servidor web:
   - **XAMPP/WAMP**: `htdocs/cybercompany/`
   - **Servidor Linux**: `/var/www/html/cybercompany/`

### 2. Configuração do Banco de Dados

1. **Crie um banco de dados MySQL:**
   ```sql
   CREATE DATABASE cyber_company CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. **Configure a conexão no arquivo `server/config/database.php`:**
   ```php
   private $host = 'localhost';        // Seu host MySQL
   private $db_name = 'cyber_company'; // Nome do banco
   private $username = 'root';         // Usuário MySQL
   private $password = '';             // Senha MySQL
   ```

### 3. Executar Setup Inicial

**Opção A - Via Navegador (Recomendado):**
1. Acesse: `http://localhost/cybercompany/server/setup.php`
2. O setup criará:
   - Todas as tabelas necessárias
   - Usuários padrão do sistema
   - Dados de exemplo

**Opção B - Via Linha de Comando:**
```bash
cd /caminho/para/cybercompany/server
php setup.php
```

### 4. Verificar Instalação

Após executar o setup, você verá uma mensagem como:
```
✅ Setup concluído com sucesso!

Usuários criados:
📧 Admin: admin@cybercompany.com (senha: admin123)
👤 Cliente: customer@example.com (senha: customer123)

Você pode acessar a API em: /server/api/
```

### 5. Configuração da URL da API

O sistema detecta automaticamente a URL da API, mas você pode configurar manualmente no `js/config.js`:

```javascript
// URLs de desenvolvimento e produção
environments: {
    development: {
        get apiURL() {
            return 'http://localhost/cybercompany/server/api';
        }
    },
    production: {
        get apiURL() {
            return 'https://seudominio.com/server/api';
        }
    }
}
```

## 🔧 Configurações Avançadas

### Configuração de Segurança (server/config/config.php)

```php
// Altere para uma chave segura em produção
define('JWT_SECRET', 'sua_chave_secreta_super_segura_aqui');

// Tempo de expiração do token (em segundos)
define('JWT_EXPIRATION', 3600 * 24); // 24 horas

// Ambiente (development/production)
define('APP_ENV', 'development');
```

### Configuração de CORS

Para permitir requisições de diferentes domínios, edite `server/config/config.php`:
```php
define('CORS_ALLOWED_ORIGINS', [
    'http://localhost:3000',
    'https://seudominio.com'
]);
```

## 🌐 Testando a Instalação

### 1. Teste Básico de Conectividade

Acesse: `http://localhost/cybercompany/server/api/test`

Resposta esperada:
```json
{
    "success": true,
    "message": "API Cyber Company funcionando!",
    "version": "1.0.0",
    "timestamp": "2025-10-08 10:30:00"
}
```

### 2. Teste Completo da Integração

Acesse: `http://localhost/cybercompany/teste-integracao.html`

Esta página testa:
- ✅ Conectividade com a API
- ✅ Login de usuários
- ✅ Validação de tokens
- ✅ Listagem de solicitações

### 3. Acessar a Aplicação

Acesse: `http://localhost/cybercompany/`

**Credenciais padrão:**
- **Admin**: `admin@cybercompany.com` / `admin123`
- **Cliente**: `customer@example.com` / `customer123`

## 📁 Estrutura de Arquivos

```
cybercompany/
├── index.html              # Página principal
├── css/styles.css          # Estilos CSS
├── js/                     # Scripts JavaScript
│   ├── config.js          # Configurações
│   ├── api.js             # Serviço de API
│   ├── auth.js            # Autenticação
│   └── app.js             # Lógica principal
├── server/                # Backend PHP
│   ├── api/index.php      # Endpoint principal
│   ├── config/            # Configurações
│   ├── controllers/       # Controladores
│   ├── models/            # Modelos de dados
│   ├── middleware/        # Middlewares
│   ├── utils/             # Utilitários
│   └── setup.php          # Script de instalação
└── README.md              # Este arquivo
```

## 🔧 Solução de Problemas

### Erro: "API não encontrada"
1. Verifique se o servidor web está rodando
2. Confirme se o PHP está funcionando
3. Verifique as permissões de arquivo
4. Teste: `http://localhost/cybercompany/server/api/test`

### Erro: "Conexão com banco de dados"
1. Verifique se o MySQL está rodando
2. Confirme as credenciais em `server/config/database.php`
3. Certifique-se que o banco `cyber_company` existe

### Erro: "CORS Policy"
1. Configure as origens permitidas em `server/config/config.php`
2. Verifique se o middleware CORS está ativo

### Erro: "Token inválido"
1. Limpe o localStorage do navegador: `F12 > Application > Storage > Clear`
2. Faça login novamente

## 📱 Funcionalidades

### Para Clientes:
- ✅ Login seguro
- ✅ Criar solicitações de reparo
- ✅ Acompanhar status das solicitações
- ✅ Histórico de reparos

### Para Administradores:
- ✅ Gerenciar todas as solicitações
- ✅ Atualizar status dos reparos
- ✅ Visualizar estatísticas
- ✅ Gerenciar usuários

## 🔄 Atualizações

Para atualizar o sistema:
1. Faça backup do banco de dados
2. Substitua os arquivos
3. Execute novamente o `setup.php` se necessário

## 📞 Suporte

Se encontrar problemas:
1. Verifique o console do navegador (F12)
2. Verifique os logs do servidor web
3. Use a página de teste: `teste-integracao.html`

---

**Versão:** 1.0.0  
**Desenvolvido para:** Gerenciamento de Suporte Técnico  
**Compatibilidade:** PHP 7.4+, MySQL 5.7+, Navegadores modernos