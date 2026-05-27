<?php
// ============================================================
// RECUPERACAO DE SENHA - SUS AGENDAMENTO
// ============================================================

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizar(isset($_POST['email']) ? $_POST['email'] : '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe um e-mail valido.';
    } else {
        $sql = "SELECT id, nome_completo FROM pacientes WHERE email = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $paciente = $result->fetch_assoc();
            $token = bin2hex(random_bytes(32));
            $expiracao = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $sql = "UPDATE pacientes SET token_recuperacao = ?, token_expiracao = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $token, $expiracao, $paciente['id']);
            $stmt->execute();

            // Em ambiente real, enviar e-mail com link.
            // Aqui exibimos o link para testes locais.
            $linkRecuperacao = BASE_URL . "/php/reset_password.php?token=" . $token;
            $sucesso = "Link de recuperacao gerado (modo demonstracao): <br>
                        <a href='{$linkRecuperacao}'>Clique aqui para redefinir sua senha</a>
                        <br><small>Em producao, este link seria enviado por e-mail.</small>";
        } else {
            $sucesso = 'Se o e-mail estiver cadastrado, voce recebera um link de recuperacao.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha - SUS Agendamento</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-header">
            <div class="logo-sus">
                <img src="../img/susradar.jpg" alt="SUS" width="48" height="48">
            </div>
            <h1>Recuperar Senha</h1>
            <p>Digite seu e-mail para receber o link de recuperacao</p>
        </div>

        <?php if ($erro): ?>
            <div class="alert alert-erro"><?php echo $erro; ?></div>
        <?php endif; ?>
        <?php if ($sucesso): ?>
            <div class="alert alert-sucesso"><?php echo $sucesso; ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="auth-form">
            <div class="form-group">
                <label for="email">E-mail cadastrado</label>
                <input type="email" id="email" name="email" placeholder="Digite seu e-mail" required>
            </div>

            <button type="submit" class="btn btn-primary btn-full">Enviar Link</button>
        </form>

        <div class="auth-footer">
            <p><a href="../index.php">Voltar ao Login</a></p>
        </div>
    </div>

    <script src="../js/main.js"></script>
</body>
</html>

