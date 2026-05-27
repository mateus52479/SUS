<?php
// ============================================================
// GERENCIAMENTO DE SESSAO - SUS AGENDAMENTO
// ============================================================
// Responsavel por gerenciar as sessoes de pacientes e admins
// ============================================================

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

// ============================================================
// VERIFICA SE O PACIENTE ESTA LOGADO
// ============================================================
function isPacienteLogado() {
    return isset($_SESSION['paciente_id']) && !empty($_SESSION['paciente_id']);
}

// ============================================================
// VERIFICA SE O ADMIN ESTA LOGADO
// ============================================================
function isAdminLogado() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

// ============================================================
// REDIRECIONA SE NAO ESTIVER LOGADO (PACIENTE)
// ============================================================
function requirePacienteLogin() {
    if (!isPacienteLogado()) {
        header('Location: ../index.php');
        exit;
    }
}

// ============================================================
// REDIRECIONA SE NAO ESTIVER LOGADO (ADMIN)
// ============================================================
function requireAdminLogin() {
    if (!isAdminLogado()) {
        header('Location: login.php');
        exit;
    }
}

// ============================================================
// LOGOUT DO PACIENTE
// ============================================================
function logoutPaciente() {
    unset($_SESSION['paciente_id']);
    unset($_SESSION['paciente_nome']);
    session_destroy();
    header('Location: ../index.php');
    exit;
}

// ============================================================
// LOGOUT DO ADMIN
// ============================================================
function logoutAdmin() {
    unset($_SESSION['admin_id']);
    unset($_SESSION['admin_nome']);
    session_destroy();
    header('Location: login.php');
    exit;
}

// ============================================================
// DADOS DO PACIENTE LOGADO
// ============================================================
function getPacienteDados() {
    if (!isPacienteLogado()) return null;
    $conn = getConnection();
    $id = intval($_SESSION['paciente_id']);
    $sql = "SELECT * FROM pacientes WHERE id = ? AND ativo = 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// ============================================================
// DADOS DO ADMIN LOGADO
// ============================================================
function getAdminDados() {
    if (!isAdminLogado()) return null;
    $conn = getConnection();
    $id = intval($_SESSION['admin_id']);
    $sql = "SELECT * FROM administradores WHERE id = ? AND ativo = 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}
?>
