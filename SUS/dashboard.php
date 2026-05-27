<?php
// ============================================================
// DASHBOARD PRINCIPAL - SUS AGENDAMENTO
// ============================================================
// Exibe as informacoes principais do paciente apos o login:
// - Proximas visitas/agendamentos
// - Status atual do pedido
// - Posicao na fila de espera
// - Historico de consultas anteriores
// ============================================================

require_once __DIR__ . '/php/session.php';
requirePacienteLogin();

$conn = getConnection();
$paciente = getPacienteDados();
$idPaciente = $_SESSION['paciente_id'];

// Busca agendamento ativo (nao finalizado/cancelado)
$sqlAtivo = "SELECT a.*, e.nome as especialidade_nome, p.nome as profissional_nome,
                    u.nome as unidade_nome, u.endereco as unidade_endereco
             FROM agendamentos a
             LEFT JOIN especialidades e ON a.id_especialidade = e.id
             LEFT JOIN profissionais p ON a.id_profissional = p.id
             LEFT JOIN unidades_saude u ON a.id_unidade = u.id
             WHERE a.id_paciente = ? AND a.status NOT IN ('finalizado', 'cancelado')
             ORDER BY a.created_at DESC LIMIT 1";
$stmt = $conn->prepare($sqlAtivo);
$stmt->bind_param("i", $idPaciente);
$stmt->execute();
$agendamentoAtivo = $stmt->get_result()->fetch_assoc();

// Busca historico de agendamentos
$sqlHistorico = "SELECT a.*, e.nome as especialidade_nome
                 FROM agendamentos a
                 LEFT JOIN especialidades e ON a.id_especialidade = e.id
                 WHERE a.id_paciente = ?
                 ORDER BY a.created_at DESC";
$stmt = $conn->prepare($sqlHistorico);
$stmt->bind_param("i", $idPaciente);
$stmt->execute();
$historico = $stmt->get_result();

// Busca notificacoes
$sqlNotif = "SELECT * FROM notificacoes WHERE id_paciente = ? ORDER BY created_at DESC LIMIT 5";
$stmt = $conn->prepare($sqlNotif);
$stmt->bind_param("i", $idPaciente);
$stmt->execute();
$notificacoes = $stmt->get_result();

$qtdNotif = contarNotificacoes($idPaciente);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SUS Agendamento</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="app-container">
        <!-- Menu Lateral -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="logo-sus small">
                    <img src="img/susradar.jpg" alt="SUS">
                </div>
                <span class="sidebar-title">SUS Agendamento</span>
            </div>

            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item active">
                    <span class="nav-icon">&#9679;</span>
                    <span>Dashboard</span>
                </a>
                <a href="agendar.php" class="nav-item">
                    <span class="nav-icon">&#9679;</span>
                    <span>Agendar Visita</span>
                </a>
                <a href="fila.php" class="nav-item">
                    <span class="nav-icon">&#9679;</span>
                    <span>Fila de Espera</span>
                </a>
                <a href="historico.php" class="nav-item">
                    <span class="nav-icon">&#9679;</span>
                    <span>Historico</span>
                </a>
                <a href="suporte.php" class="nav-item">
                    <span class="nav-icon">&#9679;</span>
                    <span>Suporte</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <div class="user-info-sidebar">
                    <span class="user-name"><?php echo $paciente['nome_completo']; ?></span>
                    <span class="user-role">Paciente</span>
                </div>
                <a href="php/logout.php" class="btn-logout">Sair</a>
            </div>
        </aside>

        <!-- Conteudo Principal -->
        <main class="main-content">
            <header class="topbar">
                <button class="menu-toggle" id="menuToggle">&#9776;</button>
                <h2>Dashboard</h2>
                <div class="topbar-right">
                    <div class="notificacao-badge" id="notifBadge">
                        <span>&#128276;</span>
                        <?php if ($qtdNotif > 0): ?>
                            <span class="badge"><?php echo $qtdNotif; ?></span>
                        <?php endif; ?>
                    </div>
                    <span class="topbar-data"><?php echo date('d/m/Y'); ?></span>
                </div>
            </header>

            <div class="content">
                <!-- Boas-vindas -->
                <div class="welcome-card">
                    <h3>Bem-vindo(a), <?php $nomeParts = explode(' ', $paciente['nome_completo']); echo $nomeParts[0]; ?>!</h3>
                    <p>Gerencie seus agendamentos e acompanhe seu atendimento pelo SUS.</p>
                </div>

                <!-- Cards de Resumo -->
                <div class="cards-row">
                    <div class="card summary-card">
                        <div class="card-icon" style="background: #e8f4fd;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="#003366">
                                <rect x="3" y="4" width="18" height="18" rx="2" stroke="#003366" stroke-width="2" fill="none"/>
                                <line x1="3" y1="10" x2="21" y2="10" stroke="#003366" stroke-width="2"/>
                            </svg>
                        </div>
                        <div class="card-info">
                            <span class="card-value"><?php echo $agendamentoAtivo ? 1 : 0; ?></span>
                            <span class="card-label">Agendamento Ativo</span>
                        </div>
                    </div>

                    <div class="card summary-card">
                        <div class="card-icon" style="background: #e8f8e8;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="12" r="9" stroke="#27ae60" stroke-width="2" fill="none"/>
                                <polyline points="8,12 11,15 16,9" stroke="#27ae60" stroke-width="2" fill="none"/>
                            </svg>
                        </div>
                        <div class="card-info">
                            <span class="card-value"><?php echo $historico->num_rows; ?></span>
                            <span class="card-label">Total de Atendimentos</span>
                        </div>
                    </div>

                    <div class="card summary-card">
                        <div class="card-icon" style="background: #fef8e8;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="12" r="9" stroke="#f39c12" stroke-width="2" fill="none"/>
                                <line x1="12" y1="8" x2="12" y2="13" stroke="#f39c12" stroke-width="2"/>
                                <circle cx="12" cy="16" r="1" fill="#f39c12"/>
                            </svg>
                        </div>
                        <div class="card-info">
                            <span class="card-value"><?php echo $qtdNotif; ?></span>
                            <span class="card-label">Notificacoes</span>
                        </div>
                    </div>
                </div>

                <!-- Agendamento Ativo -->
                <div class="card full-card">
                    <div class="card-header">
                        <h3>Agendamento Ativo</h3>
                        <?php if (!$agendamentoAtivo): ?>
                            <a href="agendar.php" class="btn btn-primary btn-sm">Solicitar Visita</a>
                        <?php endif; ?>
                    </div>

                    <?php if ($agendamentoAtivo): ?>
                        <?php $statusInfo = getStatusInfo($agendamentoAtivo['status']); ?>
                        <div class="agendamento-status">
                            <div class="status-indicator" style="background: <?php echo $statusInfo['cor']; ?>;"></div>
                            <div class="status-content">
                                <span class="status-label" style="color: <?php echo $statusInfo['cor']; ?>;">
                                    <?php echo $statusInfo['label']; ?>
                                </span>
                                <span class="status-protocolo">Protocolo: <?php echo $agendamentoAtivo['numero_protocolo']; ?></span>
                            </div>
                        </div>

                        <div class="agendamento-detalhes">
                            <div class="detalhe-item">
                                <span class="detalhe-label">Especialidade</span>
                                <span class="detalhe-value"><?php echo isset($agendamentoAtivo['especialidade_nome']) ? $agendamentoAtivo['especialidade_nome'] : 'Nao definida'; ?></span>
                            </div>
                            <div class="detalhe-item">
                                <span class="detalhe-label">Unidade</span>
                                <span class="detalhe-value"><?php echo isset($agendamentoAtivo['unidade_nome']) ? $agendamentoAtivo['unidade_nome'] : 'Nao definida'; ?></span>
                            </div>
                            <div class="detalhe-item">
                                <span class="detalhe-label">Data Solicitação</span>
                                <span class="detalhe-value"><?php echo formatarDataHora($agendamentoAtivo['data_solicitacao']); ?></span>
                            </div>
                            <?php if ($agendamentoAtivo['data_agendada']): ?>
                            <div class="detalhe-item">
                                <span class="detalhe-label">Data Agendada</span>
                                <span class="detalhe-value"><?php echo formatarDataHora($agendamentoAtivo['data_agendada']); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if ($agendamentoAtivo['posicao_fila'] > 0): ?>
                            <div class="detalhe-item">
                                <span class="detalhe-label">Posicao na Fila</span>
                                <span class="detalhe-value highlight"><?php echo $agendamentoAtivo['posicao_fila']; ?>o lugar</span>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="agendamento-actions">
                            <a href="detalhes.php?id=<?php echo $agendamentoAtivo['id']; ?>" class="btn btn-outline">Ver Detalhes</a>
                            <a href="fila.php" class="btn btn-outline">Ver Fila</a>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>Voce nao possui agendamentos ativos.</p>
                            <p>Clique em "Solicitar Visita" para agendar um atendimento.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Notificacoes Recentes -->
                <div class="card full-card">
                    <div class="card-header">
                        <h3>Notificacoes Recentes</h3>
                    </div>
                    <?php if ($notificacoes->num_rows > 0): ?>
                        <div class="notificacoes-lista">
                            <?php while ($notif = $notificacoes->fetch_assoc()): ?>
                                <div class="notificacao-item <?php echo $notif['lida'] ? '' : 'nao-lida'; ?>">
                                    <div class="notif-content">
                                        <strong><?php echo $notif['titulo']; ?></strong>
                                        <p><?php echo $notif['mensagem']; ?></p>
                                        <small><?php echo formatarDataHora($notif['created_at']); ?></small>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Nenhuma notificacao recebida.</p>
                    <?php endif; ?>
                </div>

                <!-- Historico Recente -->
                <div class="card full-card">
                    <div class="card-header">
                        <h3>Ultimos Atendimentos</h3>
                        <a href="historico.php" class="btn btn-outline btn-sm">Ver Todos</a>
                    </div>
                    <?php if ($historico->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Protocolo</th>
                                        <th>Especialidade</th>
                                        <th>Data</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($item = $historico->fetch_assoc()): ?>
                                        <?php $st = getStatusInfo($item['status']); ?>
                                        <tr>
                                            <td><?php echo $item['numero_protocolo']; ?></td>
                                            <td><?php echo isset($item['especialidade_nome']) ? $item['especialidade_nome'] : '-'; ?></td>
                                            <td><?php echo formatarDataHora($item['created_at']); ?></td>
                                            <td><span class="status-tag" style="background: <?php echo $st['cor']; ?>;"><?php echo $st['label']; ?></span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">Nenhum atendimento realizado ainda.</p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script src="js/main.js"></script>
    <script src="js/script.js"></script>
</body>
</html>
