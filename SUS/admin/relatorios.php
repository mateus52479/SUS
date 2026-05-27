<?php
// ============================================================
// RELATORIOS - ADMIN
// ============================================================
// Exibe relatorios simples e permite exportacao em PDF.
// ============================================================

require_once __DIR__ . '/../php/session.php';
requireAdminLogin();

$conn = getConnection();

// Estatisticas gerais
$stats = array();

// Total por status
$sql = "SELECT status, COUNT(*) as total FROM agendamentos GROUP BY status";
$result = $conn->query($sql);
while ($row = $result->fetch_assoc()) {
    $stats[$row['status']] = $row['total'];
}

// Total por especialidade
$sqlEsp = "SELECT e.nome, COUNT(a.id) as total
           FROM especialidades e
           LEFT JOIN agendamentos a ON a.id_especialidade = e.id
           GROUP BY e.id, e.nome
           ORDER BY total DESC";
$especialidades = $conn->query($sqlEsp);

// Total por unidade
$sqlUnid = "SELECT u.nome, COUNT(a.id) as total
            FROM unidades_saude u
            LEFT JOIN agendamentos a ON a.id_unidade = u.id
            GROUP BY u.id, u.nome
            ORDER BY total DESC";
$unidades = $conn->query($sqlUnid);

// Total por mes (ultimos 6 meses)
$sqlMes = "SELECT DATE_FORMAT(created_at, '%Y-%m') as mes, COUNT(*) as total
           FROM agendamentos
           WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
           GROUP BY mes ORDER BY mes";
$porMes = $conn->query($sqlMes);

// Exportar PDF
if (isset($_GET['exportar'])) {
    $tipo = $_GET['exportar'];
    $conteudoTabela = '';

    if ($tipo === 'solicitacoes') {
        $sql = "SELECT a.numero_protocolo, p.nome_completo, a.status, a.created_at
                FROM agendamentos a JOIN pacientes p ON a.id_paciente = p.id
                ORDER BY a.created_at DESC LIMIT 100";
        $result = $conn->query($sql);
        $conteudoTabela = '<table>
            <tr><th>Protocolo</th><th>Paciente</th><th>Status</th><th>Data</th></tr>';
        while ($row = $result->fetch_assoc()) {
            $st = getStatusInfo($row['status']);
            $conteudoTabela .= "<tr><td>{$row['numero_protocolo']}</td><td>{$row['nome_completo']}</td><td>{$st['label']}</td><td>" . formatarDataHora($row['created_at']) . "</td></tr>";
        }
        $conteudoTabela .= '</table>';
        $html = gerarRelatorioHTML('Relatorio de Solicitacoes - SUS', $conteudoTabela);
    } else {
        $conteudoTabela = '<table>
            <tr><th>Status</th><th>Quantidade</th></tr>';
        foreach ($stats as $status => $total) {
            $st = getStatusInfo($status);
            $conteudoTabela .= "<tr><td>{$st['label']}</td><td>{$total}</td></tr>";
        }
        $conteudoTabela .= '</table>';
        $html = gerarRelatorioHTML('Relatorio Estatistico - SUS', $conteudoTabela);
    }

    echo $html;
    echo '<br><button onclick="window.print()" style="padding:10px 20px;background:#003366;color:white;border:none;border-radius:5px;cursor:pointer;">Imprimir / Salvar PDF</button>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatorios - Admin SUS</title>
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
                <a href="index.php" class="nav-item"><span class="nav-icon">&#9679;</span><span>Dashboard</span></a>
                <a href="solicitacoes.php" class="nav-item"><span class="nav-icon">&#9679;</span><span>Solicitacoes</span></a>
                <a href="fila.php" class="nav-item"><span class="nav-icon">&#9679;</span><span>Gerenciar Fila</span></a>
                <a href="gerenciar_pacientes.php" class="nav-item"><span class="nav-icon">&#9679;</span><span>Pacientes</span></a>
                <a href="relatorios.php" class="nav-item active"><span class="nav-icon">&#9679;</span><span>Relatorios</span></a>
            </nav>
            <div class="sidebar-footer">
                <span class="user-name"><?php echo $_SESSION['admin_nome']; ?></span>
                <a href="../php/logout.php" class="btn-logout">Sair</a>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <button class="menu-toggle" id="menuToggle">&#9776;</button>
                <h2>Relatorios</h2>
                <span class="topbar-data"><?php echo date('d/m/Y'); ?></span>
            </header>

            <div class="content">
                <div class="cards-row">
                    <div class="card full-card">
                        <div class="card-header">
                            <h3>Resumo por Status</h3>
                            <a href="relatorios.php?exportar=estatisticas" class="btn btn-outline btn-sm" target="_blank">Exportar PDF</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr><th>Status</th><th>Quantidade</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($stats as $status => $total): ?>
                                        <?php $st = getStatusInfo($status); ?>
                                        <tr>
                                            <td><span class="status-tag" style="background: <?php echo $st['cor']; ?>;"><?php echo $st['label']; ?></span></td>
                                            <td><strong><?php echo $total; ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr class="table-total">
                                        <td><strong>Total</strong></td>
                                        <td><strong><?php echo array_sum($stats); ?></strong></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card full-card">
                        <div class="card-header">
                            <h3>Atendimentos por Especialidade</h3>
                            <a href="relatorios.php?exportar=solicitacoes" class="btn btn-outline btn-sm" target="_blank">Exportar PDF</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr><th>Especialidade</th><th>Quantidade</th></tr>
                                </thead>
                                <tbody>
                                    <?php while ($esp = $especialidades->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $esp['nome']; ?></td>
                                            <td><?php echo $esp['total']; ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="cards-row">
                    <div class="card full-card">
                        <div class="card-header">
                            <h3>Atendimentos por Unidade</h3>
                        </div>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr><th>Unidade</th><th>Quantidade</th></tr>
                                </thead>
                                <tbody>
                                    <?php while ($unid = $unidades->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $unid['nome']; ?></td>
                                            <td><?php echo $unid['total']; ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card full-card">
                        <div class="card-header">
                            <h3>Atendimentos por Mes</h3>
                        </div>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr><th>Mes</th><th>Quantidade</th></tr>
                                </thead>
                                <tbody>
                                    <?php while ($mes = $porMes->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $mes['mes']; ?></td>
                                            <td><?php echo $mes['total']; ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="../js/main.js"></script>
</body>
</html>

