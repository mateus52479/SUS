<?php
// ============================================================
// HISTORICO DE CONSULTAS - SUS AGENDAMENTO
// ============================================================
// Exibe o historico completo de agendamentos do paciente.
// ============================================================

require_once __DIR__ . '/php/session.php';
requirePacienteLogin();

$conn = getConnection();
$idPaciente = $_SESSION['paciente_id'];

// Filtro de status
$filtroStatus = isset($_GET['status']) ? $_GET['status'] : '';
$where = "a.id_paciente = ?";
$params = array($idPaciente);
$types = "i";

if (!empty($filtroStatus) && in_array($filtroStatus, array('em_analise', 'aguardando_agendamento', 'agendado', 'finalizado', 'cancelado'))) {
    $where .= " AND a.status = ?";
    $params[] = $filtroStatus;
    $types .= "s";
}

// Busca historico completo
$sql = "SELECT a.*, e.nome as especialidade_nome, u.nome as unidade_nome
        FROM agendamentos a
        LEFT JOIN especialidades e ON a.id_especialidade = e.id
        LEFT JOIN unidades_saude u ON a.id_unidade = u.id
        WHERE $where
        ORDER BY a.created_at DESC";

$stmt = $conn->prepare($sql);
$bindParams = array($types);
foreach ($params as $key => $value) {
    $bindParams[] = &$params[$key];
}
call_user_func_array(array($stmt, 'bind_param'), $bindParams);
$stmt->execute();
$historico = $stmt->get_result();

$totalRegistros = $historico->num_rows;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historico - SUS Agendamento</title>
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
                <a href="historico.php" class="nav-item active"><span class="nav-icon">&#9679;</span><span>Historico</span></a>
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
                <h2>Historico de Atendimentos</h2>
                <span class="topbar-data"><?php echo date('d/m/Y'); ?></span>
            </header>

            <div class="content">
                <div class="card full-card">
                    <div class="card-header">
                        <h3>Registros Encontrados: <?php echo $totalRegistros; ?></h3>
                        <div class="filter-group">
                            <form method="GET" action="">
                                <select name="status" onchange="this.form.submit()">
                                    <option value="">Todos os status</option>
                                    <option value="em_analise" <?php echo $filtroStatus === 'em_analise' ? 'selected' : ''; ?>>Em Analise</option>
                                    <option value="aguardando_agendamento" <?php echo $filtroStatus === 'aguardando_agendamento' ? 'selected' : ''; ?>>Aguardando Agendamento</option>
                                    <option value="agendado" <?php echo $filtroStatus === 'agendado' ? 'selected' : ''; ?>>Agendado</option>
                                    <option value="finalizado" <?php echo $filtroStatus === 'finalizado' ? 'selected' : ''; ?>>Finalizado</option>
                                    <option value="cancelado" <?php echo $filtroStatus === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                                </select>
                            </form>
                        </div>
                    </div>

                    <?php if ($totalRegistros > 0): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Protocolo</th>
                                        <th>Especialidade</th>
                                        <th>Unidade</th>
                                        <th>Data Solicitacao</th>
                                        <th>Data Agendada</th>
                                        <th>Urgencia</th>
                                        <th>Status</th>
                                        <th>Acoes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($item = $historico->fetch_assoc()): ?>
                                        <?php $st = getStatusInfo($item['status']); ?>
                                        <?php $urg = getUrgenciaInfo($item['tipo_urgencia']); ?>
                                        <tr>
                                            <td><strong><?php echo $item['numero_protocolo']; ?></strong></td>
                                            <td><?php echo isset($item['especialidade_nome']) ? $item['especialidade_nome'] : '-'; ?></td>
                                            <td><?php echo isset($item['unidade_nome']) ? $item['unidade_nome'] : '-'; ?></td>
                                            <td><?php echo formatarDataHora($item['created_at']); ?></td>
                                            <td><?php echo $item['data_agendada'] ? formatarDataHora($item['data_agendada']) : '-'; ?></td>
                                            <td><span style="color: <?php echo $urg['cor']; ?>;"><?php echo $urg['label']; ?></span></td>
                                            <td><span class="status-tag" style="background: <?php echo $st['cor']; ?>;"><?php echo $st['label']; ?></span></td>
                                            <td>
                                                <a href="detalhes.php?id=<?php echo $item['id']; ?>" class="btn btn-outline btn-sm">Detalhes</a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>Nenhum registro encontrado<?php echo $filtroStatus ? ' com este filtro' : ''; ?>.</p>
                            <a href="agendar.php" class="btn btn-primary">Solicitar Atendimento</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script src="js/main.js"></script>
</body>
</html>
