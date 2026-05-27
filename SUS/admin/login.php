<?php
// ============================================================
// LOGIN ADMINISTRATIVO - SUS AGENDAMENTO
// ============================================================

require_once __DIR__ . '/../php/config.php';

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
    $senha = isset($_POST['senha']) ? $_POST['senha'] : '';

    if (empty($email) || empty($senha)) {
        $erro = 'Preencha todos os campos.';
    } else {
        $sql = "SELECT id, nome, senha, cargo, nivel_acesso, ativo FROM administradores WHERE email = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();

            if (!$admin['ativo']) {
                $erro = 'Conta desativada.';
            } elseif (password_verify($senha, $admin['senha'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_nome'] = $admin['nome'];
                $_SESSION['admin_cargo'] = $admin['cargo'];
                $_SESSION['admin_nivel'] = $admin['nivel_acesso'];
                $_SESSION['tipo_usuario'] = 'admin';
                header('Location: index.php');
                exit;
            } else {
                $erro = 'Senha incorreta.';
            }
        } else {
            $erro = 'Usuario nao encontrado.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - SUS Agendamento</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-header">
            <div class="logo-sus">
                <img src="../img/susradar.jpg" alt="SUS" width="48" height="48">
            </div>
            <h1>Area Administrativa</h1>
            <p>Sistema de Agendamento de Visitas</p>
        </div>

        <?php if ($erro): ?>
            <div class="alert alert-erro"><?php echo $erro; ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="auth-form">
            <div class="form-group">
                <label for="email">E-mail Administrativo</label>
                <input type="email" id="email" name="email" placeholder="seu@email.gov.br" required>
            </div>
            <div class="form-group">
                <label for="senha">Senha</label>
                <input type="password" id="senha" name="senha" placeholder="Digite sua senha" required>
            </div>
            <button type="submit" class="btn btn-primary btn-full">Acessar Painel</button>
        </form>

        <div class="auth-footer">
            <p><a href="../index.php">Voltar ao site principal</a></p>
        </div>
    </div>
</body>
</html>

