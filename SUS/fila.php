<?php
// ============================================================
// FILA DE ESPERA - SUS AGENDAMENTO
// ============================================================
// Exibe a posicao atual do paciente na fila de espera,
// estimativa de atendimento e quantidade de pessoas na frente.
// ============================================================

require_once __DIR__ . '/php/session.php';
requirePacienteLogin();

$conn = getConnection();
$idPaciente = $_SESSION['paciente_id'];

// Busca agendamento ativo com posicao na fila
$sql = "SELECT a.*, e.nome as especialidade_nome, u.nome as unidade_nome,
               f.posicao, f.estimativa_minutos, f.status_fila, f.data_entrada,
               (SELECT COUNT(*) FROM fila_espera WHERE status_fila = 'aguardando' AND posicao < f.posicao) as pessoas_frente
        FROM agendamentos a
        LEFT JOIN especialidades e ON a.id_especialidade = e.id
        LEFT JOIN unidades_saude u ON a.id_unidade = u.id
        LEFT JOIN fila_espera f ON f.id_agendamento = a.id
        WHERE a.id_paciente = ? AND a.status NOT IN ('finalizado', 'cancelado')
        ORDER BY f.data_entrada DESC
        LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $idPaciente);
$stmt->execute();
$fila = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fila de Espera - SUS Agendamento</title>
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
                <a href="fila.php" class="nav-item active"><span class="nav-icon">&#9679;</span><span>Fila de Espera</span></a>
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
                <h2>Fila de Espera</h2>
                <span class="topbar-data"><?php echo date('d/m/Y H:i'); ?></span>
            </header>

            <div class="content">
                <?php if ($fila && $fila['posicao'] > 0 && $fila['status_fila'] === 'aguardando'): ?>
                    <!-- Status da Fila -->
                    <div class="queue-status-card">
                        <div class="queue-position">
                            <span class="position-number"><?php echo $fila['posicao']; ?></span>
                            <span class="position-label">Sua posicao</span>
                        </div>
                        <div class="queue-info">
                            <div class="queue-info-item">
                                <span class="qii-label">Pessoas na frente</span>
                                <span class="qii-value"><?php echo $fila['pessoas_frente']; ?></span>
                            </div>
                            <div class="queue-info-item">
                                <span class="qii-label">Tempo estimado</span>
                                <span class="qii-value"><?php echo $fila['estimativa_minutos'] ? $fila['estimativa_minutos'] . ' min' : 'Calculando...'; ?></span>
                            </div>
                            <div class="queue-info-item">
                                <span class="qii-label">Especialidade</span>
                                <span class="qii-value"><?php echo isset($fila['especialidade_nome']) ? $fila['especialidade_nome'] : '-'; ?></span>
                            </div>
                            <div class="queue-info-item">
                                <span class="qii-label">Unidade</span>
                                <span class="qii-value"><?php echo isset($fila['unidade_nome']) ? $fila['unidade_nome'] : '-'; ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Progresso visual da fila -->
                    <div class="card full-card">
                        <h3>Progresso na Fila</h3>
                        <div class="queue-progress">
                            <?php
                            $totalFila = $fila['posicao'] + $fila['pessoas_frente'];
                            $percentual = $totalFila > 0 ? round(($fila['pessoas_frente'] / $totalFila) * 100) : 0;
                            ?>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $percentual; ?>%;"></div>
                            </div>
                            <div class="progress-labels">
                                <span><?php echo $fila['pessoas_frente']; ?> atendidos</span>
                                <span>Voce</span>
                            </div>
                        </div>
                    </div>

                    <!-- Dados do Agendamento -->
                    <div class="card full-card">
                        <div class="card-header">
                            <h3>Dados da Solicitacao</h3>
                        </div>
                        <div class="agendamento-detalhes">
                            <div class="detalhe-item">
                                <span class="detalhe-label">Protocolo</span>
                                <span class="detalhe-value"><?php echo $fila['numero_protocolo']; ?></span>
                            </div>
                            <div class="detalhe-item">
                                <span class="detalhe-label">Data de Entrada na Fila</span>
                                <span class="detalhe-value"><?php echo formatarDataHora($fila['data_entrada']); ?></span>
                            </div>
                            <div class="detalhe-item">
                                <span class="detalhe-label">Status</span>
                                <?php $st = getStatusInfo($fila['status']); ?>
                                <span class="detalhe-value"><span class="status-tag" style="background: <?php echo $st['cor']; ?>;"><?php echo $st['label']; ?></span></span>
                            </div>
                        </div>
                    </div>

                <?php elseif ($fila && $fila['status_fila'] === 'em_atendimento'): ?>
                    <div class="card full-card atendimento-card">
                        <div class="atendimento-icon">&#9679;</div>
                        <h3>Voce esta sendo atendido(a)!</h3>
                        <p>Dirija-se ao guiche de atendimento informado na recepcao da unidade.</p>
                        <div class="agendamento-detalhes">
                            <div class="detalhe-item">
                                <span class="detalhe-label">Unidade</span>
                                <span class="detalhe-value"><?php echo isset($fila['unidade_nome']) ? $fila['unidade_nome'] : '-'; ?></span>
                            </div>
                            <div class="detalhe-item">
                                <span class="detalhe-label">Protocolo</span>
                                <span class="detalhe-value"><?php echo $fila['numero_protocolo']; ?></span>
                            </div>
                        </div>
                    </div>

                <?php else: ?>
                    <div class="card full-card">
                        <div class="empty-state">
                            <h3>Voce nao esta na fila de espera</h3>
                            <p>No momento voce nao possui solicitacoes em fila de espera.</p>
                            <p>Caso tenha realizado uma solicitacao, aguarde ate que um administrador posicione voce na fila.</p>
                            <a href="agendar.php" class="btn btn-primary">Solicitar Atendimento</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="js/main.js"></script>
    <script src="js/script.js"></script>
</body>
</html>
