<?php
// ============================================================
// DETALHES DA VISITA - SUS AGENDAMENTO
// ============================================================
// Exibe informacoes completas de um agendamento:
// data, horario, profissional, unidade, observacoes,
// status e opcao de cancelar/remarcar.
// ============================================================

require_once __DIR__ . '/php/session.php';
requirePacienteLogin();

$conn = getConnection();
$idPaciente = $_SESSION['paciente_id'];
$idAgendamento = intval(isset($_GET['id']) ? $_GET['id'] : 0);

$erro = '';
$sucesso = '';

// Busca dados do agendamento (apenas do paciente logado)
$sql = "SELECT a.*, e.nome as especialidade_nome, e.descricao as especialidade_desc,
               p.nome as profissional_nome, p.especialidade as profissional_esp,
               u.nome as unidade_nome, u.endereco as unidade_endereco, u.telefone as unidade_telefone
        FROM agendamentos a
        LEFT JOIN especialidades e ON a.id_especialidade = e.id
        LEFT JOIN profissionais p ON a.id_profissional = p.id
        LEFT JOIN unidades_saude u ON a.id_unidade = u.id
        WHERE a.id = ? AND a.id_paciente = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $idAgendamento, $idPaciente);
$stmt->execute();
$agendamento = $stmt->get_result()->fetch_assoc();

if (!$agendamento) {
    $erro = 'Agendamento nao encontrado.';
}

// Busca historico de atualizacoes
if ($agendamento) {
    $sqlHist = "SELECT h.*, adm.nome as admin_nome
                FROM historico_atualizacoes h
                LEFT JOIN administradores adm ON h.id_administrador = adm.id
                WHERE h.id_agendamento = ?
                ORDER BY h.created_at DESC";
    $stmt = $conn->prepare($sqlHist);
    $stmt->bind_param("i", $idAgendamento);
    $stmt->execute();
    $historico = $stmt->get_result();
}

// Cancelar agendamento
if (isset($_GET['cancelar']) && $agendamento) {
    if ($agendamento['status'] !== 'finalizado' && $agendamento['status'] !== 'cancelado') {
        $sqlUpd = "UPDATE agendamentos SET status = 'cancelado' WHERE id = ?";
        $stmt = $conn->prepare($sqlUpd);
        $stmt->bind_param("i", $idAgendamento);
        $stmt->execute();

        $sqlHist = "INSERT INTO historico_atualizacoes (id_agendamento, id_paciente, acao, descricao)
                    VALUES (?, ?, 'Cancelado', 'Solicitacao cancelada pelo paciente.')";
        $stmt = $conn->prepare($sqlHist);
        $stmt->bind_param("ii", $idAgendamento, $idPaciente);
        $stmt->execute();

        $sqlNotif = "INSERT INTO notificacoes (id_paciente, titulo, mensagem)
                     VALUES (?, 'Agendamento Cancelado', ?)";
        $msg = "Seu agendamento protocolo {$agendamento['numero_protocolo']} foi cancelado.";
        $stmt = $conn->prepare($sqlNotif);
        $stmt->bind_param("is", $idPaciente, $msg);
        $stmt->execute();

        $sucesso = 'Agendamento cancelado com sucesso.';
        $agendamento['status'] = 'cancelado';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalhes da Visita - SUS Agendamento</title>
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
                <a href="suporte.php" class="nav-item"><span class="nav-icon">&#9679;</span><span>Suporte</span></a>
            </nav>
            <div class="sidebar-footer">
                <span class="user-name"><?php echo $_SESSION['paciente_nome']; ?></span>
                <a href="php/logout.php" class="btn-logout">Sair</a>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <button class="menu-toggle" id="menuToggle">&#9776;</button>
                <h2>Detalhes da Visita</h2>
                <span class="topbar-data"><?php echo date('d/m/Y'); ?></span>
            </header>

            <div class="content">
                <?php if ($erro): ?>
                    <div class="alert alert-erro"><?php echo $erro; ?></div>
                    <a href="dashboard.php" class="btn btn-primary">Voltar ao Dashboard</a>
                <?php else: ?>
                    <?php if ($sucesso): ?>
                        <div class="alert alert-sucesso"><?php echo $sucesso; ?></div>
                    <?php endif; ?>

                    <?php $statusInfo = getStatusInfo($agendamento['status']); ?>
                    <?php $urgenciaInfo = getUrgenciaInfo($agendamento['tipo_urgencia']); ?>

                    <!-- Cabecalho do Agendamento -->
                    <div class="card full-card">
                        <div class="agendamento-header-detalhes">
                            <div class="agendamento-titulo">
                                <h3>Protocolo: <?php echo $agendamento['numero_protocolo']; ?></h3>
                                <span class="status-tag" style="background: <?php echo $statusInfo['cor']; ?>;">
                                    <?php echo $statusInfo['label']; ?>
                                </span>
                            </div>
                            <p class="text-muted">Solicitado em <?php echo formatarDataHora($agendamento['data_solicitacao']); ?></p>
                        </div>

                        <div class="detalhes-grid">
                            <div class="detalhe-card">
                                <h4>Informacoes da Consulta</h4>
                                <div class="detalhe-item">
                                    <span class="detalhe-label">Especialidade</span>
                                    <span class="detalhe-value"><?php echo isset($agendamento['especialidade_nome']) ? $agendamento['especialidade_nome'] : 'Nao definida'; ?></span>
                                </div>
                                <?php if ($agendamento['data_agendada']): ?>
                                <div class="detalhe-item">
                                    <span class="detalhe-label">Data Agendada</span>
                                    <span class="detalhe-value"><?php echo formatarDataHora($agendamento['data_agendada']); ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if ($agendamento['data_preferencial']): ?>
                                <div class="detalhe-item">
                                    <span class="detalhe-label">Data Preferencial</span>
                                    <span class="detalhe-value"><?php echo formatarData($agendamento['data_preferencial']); ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="detalhe-item">
                                    <span class="detalhe-label">Nivel de Urgencia</span>
                                    <span class="detalhe-value" style="color: <?php echo $urgenciaInfo['cor']; ?>;"><?php echo $urgenciaInfo['label']; ?></span>
                                </div>
                            </div>

                            <div class="detalhe-card">
                                <h4>Profissional e Unidade</h4>
                                <div class="detalhe-item">
                                    <span class="detalhe-label">Profissional</span>
                                    <span class="detalhe-value"><?php echo isset($agendamento['profissional_nome']) ? $agendamento['profissional_nome'] : 'A definir'; ?></span>
                                </div>
                                <div class="detalhe-item">
                                    <span class="detalhe-label">Unidade</span>
                                    <span class="detalhe-value"><?php echo isset($agendamento['unidade_nome']) ? $agendamento['unidade_nome'] : 'A definir'; ?></span>
                                </div>
                                <div class="detalhe-item">
                                    <span class="detalhe-label">Endereco</span>
                                    <span class="detalhe-value"><?php echo isset($agendamento['unidade_endereco']) ? $agendamento['unidade_endereco'] : '-'; ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Sintomas -->
                        <div class="detalhe-section">
                            <h4>Sintomas / Descricao do Problema</h4>
                            <p><?php echo nl2br($agendamento['sintomas']); ?></p>
                        </div>

                        <!-- Observacoes Medicas -->
                        <?php if ($agendamento['observacoes']): ?>
                        <div class="detalhe-section">
                            <h4>Observacoes Medicas</h4>
                            <p><?php echo nl2br($agendamento['observacoes']); ?></p>
                        </div>
                        <?php endif; ?>

                        <!-- Anexo -->
                        <?php if ($agendamento['arquivo_anexo']): ?>
                        <div class="detalhe-section">
                            <h4>Documento Anexado</h4>
                            <p><a href="uploads/<?php echo $agendamento['arquivo_anexo']; ?>" target="_blank" class="btn btn-outline btn-sm">Visualizar Anexo</a></p>
                        </div>
                        <?php endif; ?>

                        <!-- Acoes -->
                        <?php if ($agendamento['status'] !== 'finalizado' && $agendamento['status'] !== 'cancelado'): ?>
                        <div class="agendamento-actions">
                            <a href="detalhes.php?id=<?php echo $idAgendamento; ?>&cancelar=1"
                               class="btn btn-danger"
                               onclick="return confirm('Tem certeza que deseja cancelar este agendamento?');">
                                Cancelar Agendamento
                            </a>
                            <a href="dashboard.php" class="btn btn-outline">Voltar</a>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Historico de Atualizacoes -->
                    <div class="card full-card">
                        <div class="card-header">
                            <h3>Historico de Atualizacoes</h3>
                        </div>
                        <?php if ($historico && $historico->num_rows > 0): ?>
                            <div class="timeline">
                                <?php while ($hist = $historico->fetch_assoc()): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-marker"></div>
                                        <div class="timeline-content">
                                            <strong><?php echo $hist['acao']; ?></strong>
                                            <p><?php echo $hist['descricao']; ?></p>
                                            <small><?php echo formatarDataHora($hist['created_at']); ?></small>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">Nenhuma atualizacao registrada.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="js/main.js"></script>
</body>
</html>
