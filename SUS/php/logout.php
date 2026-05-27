<?php
// ============================================================
// LOGOUT - SUS AGENDAMENTO
// ============================================================

require_once __DIR__ . '/session.php';

// Limpa todas as variaveis de sessao
$_SESSION = array();

// Destroi o cookie da sessao
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroi a sessao
session_destroy();

// Redireciona para o login
header('Location: ../index.php');
exit;
?>
