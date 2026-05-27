# SUS - Sistema de Agendamento de Visitas

Sistema completo para agendamento de visitas e acompanhamento de atendimentos medicos do SUS (Sistema Unico de Saude).

## Tecnologias Utilizadas

- HTML5, CSS3, JavaScript (Vanilla)
- PHP 7.4+ (Sem frameworks)
- MySQL 5.7+ / MariaDB 10+
- XAMPP (Ambiente de desenvolvimento recomendado)

## Requisitos

- XAMPP (ou equivalente: Apache + PHP + MySQL)
- Navegador web moderno

## Instalacao (XAMPP)

### 1. Copiar os arquivos

Copie a pasta `SUS` para o diretorio `htdocs` do XAMPP:

```
C:\xampp\htdocs\SUS\
```

### 2. Criar o banco de dados

1. Abra o phpMyAdmin: http://localhost/phpmyadmin
2. Clique em "Importar"
3. Selecione o arquivo `database/schema.sql` e clique em "Executar"
4. Repita o processo com o arquivo `database/seed.sql` para inserir dados de exemplo

### 3. Configurar a conexao

Edite o arquivo `php/config.php` se necessario:

```php
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'sus_agendamento');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### 4. Acessar o sistema

- **Site principal (pacientes):** http://localhost/SUS/
- **Painel administrativo:** http://localhost/SUS/admin/login.php

### 5. Credenciais de teste

#### Pacientes

| Nome | CPF | Email | Senha |
|------|-----|-------|-------|
| Pedro Alves Santos | 111.222.333-44 | pedro@email.com | paciente123 |
| Maria Oliveira Lima | 222.333.444-55 | maria@email.com | paciente123 |
| Joao Costa Neto | 333.444.555-66 | joao@email.com | paciente123 |

#### Administradores

| Nome | Email | Senha | Cargo |
|------|-------|-------|-------|
| Administrador Master | admin@sus.gov.br | admin123 | Administrador Geral |
| Maria Souza | maria.souza@sus.gov.br | admin123 | Atendente |
| Joao Pereira | joao.pereira@sus.gov.br | admin123 | Enfermeiro Chefe |

## Estrutura do Projeto

```
SUS/
  index.php              - Tela de login (pacientes)
  dashboard.php          - Dashboard do paciente
  agendar.php            - Solicitar agendamento
  fila.php               - Fila de espera
  detalhes.php           - Detalhes da visita
  historico.php          - Historico de atendimentos
  suporte.php            - Pagina de suporte/ajuda
  css/
    style.css            - Estilos principais + dark mode
    dark.css             - Complemento modo escuro
  js/
    main.js              - Funcoes principais (menu, dark mode, mascaras)
    script.js            - Funcoes avancadas (AJAX, pesquisa)
  php/
    config.php           - Configuracao do banco
    session.php          - Gerenciamento de sessao
    functions.php        - Funcoes utilitarias
    register.php         - Cadastro de pacientes
    logout.php           - Logout
    forgot_password.php  - Recuperacao de senha
    reset_password.php   - Redefinir senha
    api_fila.php         - API AJAX para fila
  admin/
    login.php            - Login administrativo
    index.php            - Dashboard admin
    solicitacoes.php     - Gerenciar solicitacoes
    fila.php             - Gerenciar fila
    gerenciar_pacientes.php - Gerenciar pacientes
    relatorios.php       - Relatorios
  uploads/               - Arquivos enviados
  database/
    schema.sql           - Estrutura do banco
    seed.sql             - Dados de exemplo
```

## Funcionalidades

### Pacientes
- Cadastro com CPF, Cartao SUS, dados pessoais
- Login por CPF ou e-mail
- Solicitacao de atendimento medico
- Acompanhamento da fila de espera em tempo real
- Visualizacao de detalhes da visita
- Historico completo de atendimentos
- Cancelamento de agendamentos
- Notificacoes do sistema
- Modo escuro
- Recuperacao de senha

### Administradores
- Painel administrativo com estatisticas
- Gerenciamento de solicitacoes (aprovar/rejeitar)
- Agendamento de visitas
- Controle da fila de espera
- Gerenciamento de pacientes
- Relatorios e exportacao para PDF
- Reordenacao manual da fila

## Seguranca

- Senhas criptografadas com bcrypt (password_hash)
- Prepared statements para prevencao de SQL Injection
- Sessao com controle de autenticacao
- Sanitizacao de dados de entrada
- Validacao de CPF
- Controle de acesso (paciente vs admin)

## Personalizacao

### Modo Escuro
Clique no botao no canto inferior direito para alternar entre modo claro e escuro. A preferencia e salva no navegador.

### Exportacao de Relatorios
No painel admin, acesse "Relatorios" e clique em "Exportar PDF" para gerar relatorios que podem ser impressos ou salvos.
