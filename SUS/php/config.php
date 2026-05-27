<?php
// ============================================================
// CONFIGURACAO DO SISTEMA - SUS AGENDAMENTO
// ============================================================
// Arquivo central de configuracao do sistema.
// Contem credenciais do banco, configs de sessao e constantes.
// ============================================================

// --- Configuracoes de Erro (desative em producao) ---
error_reporting(E_ALL);
ini_set('display_errors', 1);

// --- Timezone Brasil ---
date_default_timezone_set('America/Sao_Paulo');

// --- Compatibilidade password_hash para PHP 5.3 ---
require_once __DIR__ . '/password_compat.php';

// --- Constantes do Sistema ---
define('SISTEMA_NOME', 'SUS - Agendamento de Visitas');
define('SISTEMA_VERSAO', '1.0.0');
define('BASE_URL', 'http://localhost/sus');
define('UPLOAD_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR);

// --- Configuracao do Banco de Dados ---
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'sus_agendamento');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// --- Inicia sessao se ainda nao foi iniciada ---
if (session_id() === '') {
    session_start();
}

// ============================================================
// CONEXAO COM O BANCO DE DADOS (MySQLi)
// ============================================================
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

// Verifica conexao
if ($conn->connect_error) {
    die("Falha na conexao com o banco de dados: " . $conn->connect_error);
}

// Define charset da conexao
$conn->set_charset(DB_CHARSET);

// ============================================================
// FUNCAO PARA OBTER CONEXAO (para uso em escopo global)
// ============================================================
function getConnection() {
    global $conn;
    return $conn;
}
?>
