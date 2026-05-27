<?php
// ============================================================
// PAGINA DE SUPORTE/AJUDA - SUS AGENDAMENTO
// ============================================================

require_once __DIR__ . '/php/session.php';
requirePacienteLogin();

$conn = getConnection();
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mensagem = sanitizar(isset($_POST['mensagem']) ? $_POST['mensagem'] : '');
    $assunto = sanitizar(isset($_POST['assunto']) ? $_POST['assunto'] : '');

    if (!empty($mensagem) && !empty($assunto)) {
        $sql = "INSERT INTO historico_atualizacoes (id_paciente, acao, descricao)
                VALUES (?, 'Suporte', ?)";
        $stmt = $conn->prepare($sql);
        $id = $_SESSION['paciente_id'];
        $descricao = "Assunto: {$assunto} | Mensagem: {$mensagem}";
        $stmt->bind_param("is", $id, $descricao);
        $stmt->execute();
        $sucesso = 'Mensagem enviada com sucesso! Entraremos em contato em breve.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suporte - SUS Agendamento</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="app-container">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="logo-sus small">
                    <img src="img/susradar.jpg" alt="SUS">
                </div>
                <span class="sidebar-title">SUS Agendamento</span>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item"><span class="nav-icon">&#9679;</span><span>Dashboard</span></a>
                <a href="agendar.php" class="nav-item"><span class="nav-icon">&#9679;</span><span>Agendar Visita</span></a>
                <a href="fila.php" class="nav-item"><span class="nav-icon">&#9679;</span><span>Fila de Espera</span></a>
                <a href="historico.php" class="nav-item"><span class="nav-icon">&#9679;</span><span>Historico</span></a>
                <a href="suporte.php" class="nav-item active"><span class="nav-icon">&#9679;</span><span>Suporte</span></a>
            </nav>
            <div class="sidebar-footer">
                <span class="user-name"><?php echo $_SESSION['paciente_nome']; ?></span>
                <a href="php/logout.php" class="btn-logout">Sair</a>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <button class="menu-toggle" id="menuToggle">&#9776;</button>
                <h2>Suporte e Ajuda</h2>
                <span class="topbar-data"><?php echo date('d/m/Y'); ?></span>
            </header>

            <div class="content">
                <div class="cards-row">
                    <div class="card support-card">
                        <h3>Perguntas Frequentes</h3>
                        <div class="faq-item">
                            <strong>Como agendar uma consulta?</strong>
                            <p>Va em "Agendar Visita", preencha o formulario com seus dados e envie a solicitacao.</p>
                        </div>
                        <div class="faq-item">
                            <strong>Como ver minha posicao na fila?</strong>
                            <p>Acesse "Fila de Espera" no menu lateral para acompanhar sua posicao.</p>
                        </div>
                        <div class="faq-item">
                            <strong>Posso cancelar um agendamento?</strong>
                            <p>Sim, acesse os detalhes da visita e clique em "Cancelar Agendamento".</p>
                        </div>
                        <div class="faq-item">
                            <strong>Como recuperar minha senha?</strong>
                            <p>Na tela de login, clique em "Esqueceu a senha?" e siga as instrucoes.</p>
                        </div>
                    </div>

                    <div class="card form-card">
                        <h3>Fale Conosco</h3>
                        <?php if ($sucesso): ?>
                            <div class="alert alert-sucesso"><?php echo $sucesso; ?></div>
                        <?php endif; ?>
                        <form method="POST" action="">
                            <div class="form-group">
                                <label for="assunto">Assunto</label>
                                <select id="assunto" name="assunto" required>
                                    <option value="">Selecione...</option>
                                    <option value="Duvida sobre agendamento">Duvida sobre agendamento</option>
                                    <option value="Problema no sistema">Problema no sistema</option>
                                    <option value="Recuperacao de senha">Recuperacao de senha</option>
                                    <option value="Cancelamento">Cancelamento</option>
                                    <option value="Outro">Outro</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="mensagem">Mensagem</label>
                                <textarea id="mensagem" name="mensagem" rows="5" placeholder="Descreva seu problema ou duvida..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Enviar Mensagem</button>
                        </form>
                    </div>
                </div>

                <div class="card full-card">
                    <h3>Contatos</h3>
                    <div class="contatos-grid">
                        <div class="contato-item">
                            <strong>Central de Atendimento</strong>
                            <p>Telefone: 136</p>
                            <p>Segunda a Sexta, 07h as 19h</p>
                        </div>
                        <div class="contato-item">
                            <strong>Ouvidoria SUS</strong>
                            <p>Telefone: 0800-000-0000</p>
                            <p>E-mail: ouvidoria@sus.gov.br</p>
                        </div>
                        <div class="contato-item">
                            <strong>Emergencia</strong>
                            <p>Samu: 192</p>
                            <p>UPA mais proxima: consulte no dashboard</p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="js/main.js"></script>
</body>
</html>
