<?php
// ============================================================
// PAINEL ADMINISTRATIVO - DASHBOARD
// ============================================================

require_once __DIR__ . '/../php/session.php';
requireAdminLogin();

$conn = getConnection();

// Estatisticas
$rowPacientes = $conn->query("SELECT COUNT(*) as total FROM pacientes")->fetch_assoc();
$totalPacientes = $rowPacientes['total'];
$rowSolicitacoes = $conn->query("SELECT COUNT(*) as total FROM agendamentos")->fetch_assoc();
$totalSolicitacoes = $rowSolicitacoes['total'];
$rowAnalise = $conn->query("SELECT COUNT(*) as total FROM agendamentos WHERE status = 'em_analise'")->fetch_assoc();
$totalAnalise = $rowAnalise['total'];
$rowAgendados = $conn->query("SELECT COUNT(*) as total FROM agendamentos WHERE status = 'agendado'")->fetch_assoc();
$totalAgendados = $rowAgendados['total'];
$rowFila = $conn->query("SELECT COUNT(*) as total FROM fila_espera WHERE status_fila = 'aguardando'")->fetch_assoc();
$totalFila = $rowFila['total'];

// Ultimas solicitacoes
$sql = "SELECT a.*, p.nome_completo, p.cpf
        FROM agendamentos a
        JOIN pacientes p ON a.id_paciente = p.id
        ORDER BY a.created_at DESC LIMIT 10";
$solicitacoes = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SUS Agendamento</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="app-container">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="logo-sus small">
                    <img src="../img/susradar.jpg" alt="SUS">
                </div>
                <span class="sidebar-title">Admin SUS</span>
            </div>
            <nav class="sidebar-nav">
                <a href="index.php" class="nav-item active"><span class="nav-icon">&#9679;</span><span>Dashboard</span></a>
                <a href="solicitacoes.php" class="nav-item"><span class="nav-icon">&#9679;</span><span>Solicitacoes</span></a>
                <a href="fila.php" class="nav-item"><span class="nav-icon">&#9679;</span><span>Gerenciar Fila</span></a>
                <a href="gerenciar_pacientes.php" class="nav-item"><span class="nav-icon">&#9679;</span><span>Pacientes</span></a>
                <a href="relatorios.php" class="nav-item"><span class="nav-icon">&#9679;</span><span>Relatorios</span></a>
            </nav>
            <div class="sidebar-footer">
                <span class="user-name"><?php echo $_SESSION['admin_nome']; ?></span>
                <span class="user-role"><?php echo $_SESSION['admin_cargo']; ?></span>
                <a href="../php/logout.php" class="btn-logout">Sair</a>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <button class="menu-toggle" id="menuToggle">&#9776;</button>
                <h2>Painel Administrativo</h2>
                <span class="topbar-data"><?php echo date('d/m/Y H:i'); ?></span>
            </header>

            <div class="content">
                <div class="cards-row">
                    <div class="card summary-card">
                        <div class="card-icon" style="background: #e8f4fd;">
                            <span style="font-size: 24px; color: #003366;">&#9679;</span>
                        </div>
                        <div class="card-info">
                            <span class="card-value"><?php echo $totalPacientes; ?></span>
                            <span class="card-label">Pacientes</span>
                        </div>
                    </div>
                    <div class="card summary-card">
                        <div class="card-icon" style="background: #e8f8e8;">
                            <span style="font-size: 24px; color: #27ae60;">&#9679;</span>
                        </div>
                        <div class="card-info">
                            <span class="card-value"><?php echo $totalSolicitacoes; ?></span>
                            <span class="card-label">Total Solicitacoes</span>
                        </div>
                    </div>
                    <div class="card summary-card">
                        <div class="card-icon" style="background: #fef8e8;">
                            <span style="font-size: 24px; color: #f39c12;">&#9679;</span>
                        </div>
                        <div class="card-info">
                            <span class="card-value"><?php echo $totalAnalise; ?></span>
                            <span class="card-label">Em Analise</span>
                        </div>
                    </div>
                    <div class="card summary-card">
                        <div class="card-icon" style="background: #f0e8fe;">
                            <span style="font-size: 24px; color: #8e44ad;">&#9679;</span>
                        </div>
                        <div class="card-info">
                            <span class="card-value"><?php echo $totalFila; ?></span>
                            <span class="card-label">Na Fila</span>
                        </div>
                    </div>
                </div>

                <div class="card full-card">
                    <div class="card-header">
                        <h3>Ultimas Solicitacoes</h3>
                        <a href="solicitacoes.php" class="btn btn-outline btn-sm">Ver Todas</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Protocolo</th>
                                    <th>Paciente</th>
                                    <th>CPF</th>
                                    <th>Data</th>
                                    <th>Status</th>
                                    <th>Acoes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($sol = $solicitacoes->fetch_assoc()): ?>
                                    <?php $st = getStatusInfo($sol['status']); ?>
                                    <tr>
                                        <td><?php echo $sol['numero_protocolo']; ?></td>
                                        <td><?php echo $sol['nome_completo']; ?></td>
                                        <td><?php echo $sol['cpf']; ?></td>
                                        <td><?php echo formatarDataHora($sol['created_at']); ?></td>
                                        <td><span class="status-tag" style="background: <?php echo $st['cor']; ?>;"><?php echo $st['label']; ?></span></td>
                                        <td>
                                            <a href="solicitacoes.php?acao=visualizar&id=<?php echo $sol['id']; ?>" class="btn btn-outline btn-sm">Gerenciar</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="../js/main.js"></script>
</body>
</html>

