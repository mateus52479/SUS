<?php
// ============================================================
// TELA DE LOGIN - SUS AGENDAMENTO
// ============================================================
// Pagina inicial do sistema. Permite login de pacientes
// com CPF/E-mail + senha.
// ============================================================

require_once __DIR__ . '/php/config.php';
require_once __DIR__ . '/php/functions.php';

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = sanitizar(isset($_POST['login']) ? $_POST['login'] : '');
    $senha = isset($_POST['senha']) ? $_POST['senha'] : '';

    if (empty($login) || empty($senha)) {
        $erro = 'Preencha todos os campos.';
    } else {
        // Busca paciente por CPF ou E-mail
        $sql = "SELECT id, nome_completo, senha, ativo FROM pacientes WHERE (email = ? OR cpf = ?) LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $login, $login);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $paciente = $result->fetch_assoc();

            if (!$paciente['ativo']) {
                $erro = 'Conta desativada. Entre em contato com o suporte.';
            } elseif (password_verify($senha, $paciente['senha'])) {
                $_SESSION['paciente_id'] = $paciente['id'];
                $_SESSION['paciente_nome'] = $paciente['nome_completo'];
                $_SESSION['tipo_usuario'] = 'paciente';
                header('Location: dashboard.php');
                exit;
            } else {
                $erro = 'Senha incorreta.';
            }
        } else {
            $erro = 'Usuario nao encontrado com esses dados.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SUS Agendamento</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-header">
            <div class="logo-sus">
                <img src="img/susradar.jpg" alt="SUS" width="56" height="56">
            </div>
            <h1>Sistema de Agendamento</h1>
            <p>Acesse sua conta para agendar consultas e acompanhar atendimentos</p>
        </div>

        <?php if ($erro): ?>
            <div class="alert alert-erro"><?php echo $erro; ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="auth-form">
            <div class="form-group">
                <label for="login">CPF ou E-mail</label>
                <input type="text" id="login" name="login" placeholder="Digite seu CPF ou e-mail" required>
            </div>

            <div class="form-group">
                <label for="senha">Senha</label>
                <input type="password" id="senha" name="senha" placeholder="Digite sua senha" required>
            </div>

            <button type="submit" class="btn btn-primary btn-full">Entrar</button>
        </form>

        <div class="auth-links">
            <a href="php/forgot_password.php">Esqueceu a senha?</a>
        </div>

        <div class="auth-footer">
            <p>Nao possui conta? <a href="php/register.php">Cadastre-se</a></p>
            <hr>
            <p><a href="admin/login.php">Area Administrativa</a></p>
        </div>
    </div>

    <script src="js/main.js"></script>
</body>
</html>

