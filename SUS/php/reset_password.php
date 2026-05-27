<?php
// ============================================================
// REDEFINIR SENHA - SUS AGENDAMENTO
// ============================================================

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

$erro = '';
$sucesso = '';
$tokenValido = false;
$token = isset($_GET['token']) ? $_GET['token'] : '';

if (empty($token)) {
    $erro = 'Token invalido.';
} else {
    $sql = "SELECT id, nome_completo FROM pacientes WHERE token_recuperacao = ? AND token_expiracao > NOW() LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $tokenValido = true;
        $paciente = $result->fetch_assoc();
    } else {
        $erro = 'Token invalido ou expirado. Solicite uma nova recuperacao de senha.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenValido) {
    $senha = isset($_POST['senha']) ? $_POST['senha'] : '';
    $senhaConfirm = isset($_POST['senha_confirm']) ? $_POST['senha_confirm'] : '';

    if (empty($senha) || strlen($senha) < 6) {
        $erro = 'A senha deve ter no minimo 6 caracteres.';
    } elseif ($senha !== $senhaConfirm) {
        $erro = 'As senhas nao conferem.';
    } else {
        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
        $sql = "UPDATE pacientes SET senha = ?, token_recuperacao = NULL, token_expiracao = NULL WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $senhaHash, $paciente['id']);

        if ($stmt->execute()) {
            $sucesso = 'Senha redefinida com sucesso! Redirecionando para o login...';
            echo '<meta http-equiv="refresh" content="2;url=../index.php">';
        } else {
            $erro = 'Erro ao redefinir senha. Tente novamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinir Senha - SUS Agendamento</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-header">
            <div class="logo-sus">
                <img src="../img/susradar.jpg" alt="SUS" width="48" height="48">
            </div>
            <h1>Redefinir Senha</h1>
        </div>

        <?php if ($erro): ?>
            <div class="alert alert-erro"><?php echo $erro; ?></div>
        <?php endif; ?>
        <?php if ($sucesso): ?>
            <div class="alert alert-sucesso"><?php echo $sucesso; ?></div>
        <?php endif; ?>

        <?php if ($tokenValido): ?>
        <form method="POST" action="" class="auth-form">
            <p>Olá, <strong><?php echo $paciente['nome_completo']; ?></strong>. Defina sua nova senha:</p>

            <div class="form-group">
                <label for="senha">Nova Senha</label>
                <input type="password" id="senha" name="senha" placeholder="Minimo 6 caracteres" minlength="6" required>
            </div>

            <div class="form-group">
                <label for="senha_confirm">Confirmar Nova Senha</label>
                <input type="password" id="senha_confirm" name="senha_confirm" placeholder="Repita a senha" minlength="6" required>
            </div>

            <button type="submit" class="btn btn-primary btn-full">Redefinir Senha</button>
        </form>
        <?php endif; ?>

        <div class="auth-footer">
            <p><a href="../index.php">Voltar ao Login</a></p>
        </div>
    </div>

    <script src="../js/main.js"></script>
</body>
</html>

