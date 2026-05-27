<?php
// ============================================================
// REGISTRO/CADASTRO DE PACIENTES - SUS AGENDAMENTO
// ============================================================

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = sanitizarArray($_POST);

    $nome = isset($dados['nome_completo']) ? $dados['nome_completo'] : '';
    $cpf = isset($dados['cpf']) ? $dados['cpf'] : '';
    $cartaoSus = isset($dados['cartao_sus']) ? $dados['cartao_sus'] : '';
    $dataNasc = isset($dados['data_nascimento']) ? $dados['data_nascimento'] : '';
    $telefone = isset($dados['telefone']) ? $dados['telefone'] : '';
    $endereco = isset($dados['endereco']) ? $dados['endereco'] : '';
    $email = isset($dados['email']) ? $dados['email'] : '';
    $senha = isset($dados['senha']) ? $dados['senha'] : '';
    $senhaConfirm = isset($dados['senha_confirm']) ? $dados['senha_confirm'] : '';

    if (empty($nome) || empty($cpf) || empty($email) || empty($senha)) {
        $erro = 'Preencha todos os campos obrigatorios.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'E-mail invalido.';
    } elseif (!validarCPF($cpf)) {
        $erro = 'CPF invalido.';
    } elseif ($senha !== $senhaConfirm) {
        $erro = 'As senhas nao conferem.';
    } elseif (strlen($senha) < 6) {
        $erro = 'A senha deve ter no minimo 6 caracteres.';
    } else {
        // Verifica se CPF, Cartao SUS ou Email ja existem
        $sql = "SELECT id FROM pacientes WHERE cpf = ? OR cartao_sus = ? OR email = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $cpf, $cartaoSus, $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $erro = 'CPF, Cartao SUS ou E-mail ja cadastrados no sistema.';
        } else {
            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
            $sql = "INSERT INTO pacientes (nome_completo, cpf, cartao_sus, data_nascimento, telefone, endereco, email, senha)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssss", $nome, $cpf, $cartaoSus, $dataNasc, $telefone, $endereco, $email, $senhaHash);

            if ($stmt->execute()) {
                $sucesso = 'Cadastro realizado com sucesso! Redirecionando para o login...';
                echo '<meta http-equiv="refresh" content="2;url=../index.php">';
            } else {
                $erro = 'Erro ao realizar cadastro. Tente novamente.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro - SUS Agendamento</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-header">
            <div class="logo-sus">
                <img src="../img/susradar.jpg" alt="SUS" width="48" height="48">
            </div>
            <h1>Criar Conta</h1>
            <p>Sistema de Agendamento de Visitas</p>
        </div>

        <?php if ($erro): ?>
            <div class="alert alert-erro"><?php echo $erro; ?></div>
        <?php endif; ?>
        <?php if ($sucesso): ?>
            <div class="alert alert-sucesso"><?php echo $sucesso; ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="auth-form">
            <div class="form-grid">
                <div class="form-group full-width">
                    <label for="nome_completo">Nome Completo *</label>
                    <input type="text" id="nome_completo" name="nome_completo" placeholder="Digite seu nome completo" required>
                </div>

                <div class="form-group">
                    <label for="cpf">CPF *</label>
                    <input type="text" id="cpf" name="cpf" placeholder="000.000.000-00" maxlength="14" required>
                </div>

                <div class="form-group">
                    <label for="cartao_sus">Cartao SUS</label>
                    <input type="text" id="cartao_sus" name="cartao_sus" placeholder="Digite numero do Cartao SUS">
                </div>

                <div class="form-group">
                    <label for="data_nascimento">Data de Nascimento</label>
                    <input type="date" id="data_nascimento" name="data_nascimento">
                </div>

                <div class="form-group">
                    <label for="telefone">Telefone</label>
                    <input type="text" id="telefone" name="telefone" placeholder="(11) 99999-0000">
                </div>

                <div class="form-group full-width">
                    <label for="endereco">Endereco</label>
                    <input type="text" id="endereco" name="endereco" placeholder="Rua, numero, bairro - Cidade/UF">
                </div>

                <div class="form-group full-width">
                    <label for="email">E-mail *</label>
                    <input type="email" id="email" name="email" placeholder="seu@email.com" required>
                </div>

                <div class="form-group">
                    <label for="senha">Senha *</label>
                    <input type="password" id="senha" name="senha" placeholder="Minimo 6 caracteres" minlength="6" required>
                </div>

                <div class="form-group">
                    <label for="senha_confirm">Confirmar Senha *</label>
                    <input type="password" id="senha_confirm" name="senha_confirm" placeholder="Repita a senha" minlength="6" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-full">Cadastrar</button>
        </form>

        <div class="auth-footer">
            <p>Ja possui conta? <a href="index.php">Faca login</a></p>
        </div>
    </div>

    <script src="../js/main.js"></script>
</body>
</html>

