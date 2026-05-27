<?php
// ============================================================
// GERENCIAR FILA DE ESPERA - ADMIN
// ============================================================
// Permite visualizar e alterar a posicao dos pacientes na fila.
// ============================================================

require_once __DIR__ . '/../php/session.php';
requireAdminLogin();

$conn = getConnection();
$erro = '';
$sucesso = '';

// Alterar posicao na fila
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    $idFila = intval(isset($_POST['id_fila']) ? $_POST['id_fila'] : 0);
    $acao = $_POST['acao'];

    if ($idFila <= 0) {
        $erro = 'Registro de fila invalido.';
    } else {
        switch ($acao) {
            case 'remover':
                $sqlAg = $conn->query("SELECT id_agendamento FROM fila_espera WHERE id = $idFila")->fetch_assoc();
                $idAg = $sqlAg['id_agendamento'];

                $conn->query("UPDATE fila_espera SET status_fila = 'removido' WHERE id = $idFila");
                $conn->query("UPDATE agendamentos SET posicao_fila = 0 WHERE id = $idAg");

                $sql = "INSERT INTO historico_atualizacoes (id_agendamento, id_administrador, acao, descricao)
                        VALUES (?, ?, 'Removido da Fila', 'Paciente removido da fila de espera.')";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ii", $idAg, $_SESSION['admin_id']);
                $stmt->execute();
                $sucesso = 'Paciente removido da fila.';
                break;

            case 'iniciar':
                $conn->query("UPDATE fila_espera SET status_fila = 'em_atendimento' WHERE id = $idFila");
                $sqlAg = $conn->query("SELECT id_agendamento FROM fila_espera WHERE id = $idFila")->fetch_assoc();
                $sql = "INSERT INTO historico_atualizacoes (id_agendamento, id_administrador, acao, descricao)
                        VALUES (?, ?, 'Em Atendimento', 'Paciente em atendimento.')";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ii", $sqlAg['id_agendamento'], $_SESSION['admin_id']);
                $stmt->execute();
                $sucesso = 'Atendimento iniciado.';
                break;

            case 'reordenar':
                $novasPosicoes = isset($_POST['posicao']) ? $_POST['posicao'] : array();
                foreach ($novasPosicoes as $idFilaItem => $novaPosicao) {
                    $idFilaItem = intval($idFilaItem);
                    $novaPosicao = intval($novaPosicao);
                    if ($idFilaItem > 0 && $novaPosicao > 0) {
                        $conn->query("UPDATE fila_espera SET posicao = $novaPosicao WHERE id = $idFilaItem");
                        $sqlAg = $conn->query("SELECT id_agendamento FROM fila_espera WHERE id = $idFilaItem")->fetch_assoc();
                        $conn->query("UPDATE agendamentos SET posicao_fila = $novaPosicao WHERE id = {$sqlAg['id_agendamento']}");
                    }
                }
                $sucesso = 'Fila reordenada com sucesso.';
                break;
        }
    }
}

// Busca fila atual
$sql = "SELECT f.*, p.nome_completo, a.numero_protocolo, a.sintomas, a.tipo_urgencia,
               e.nome as especialidade_nome, u.nome as unidade_nome
        FROM fila_espera f
        JOIN pacientes p ON f.id_paciente = p.id
        JOIN agendamentos a ON f.id_agendamento = a.id
        LEFT JOIN especialidades e ON a.id_especialidade = e.id
        LEFT JOIN unidades_saude u ON a.id_unidade = u.id
        WHERE f.status_fila IN ('aguardando', 'em_atendimento')
        ORDER BY f.posicao ASC";
$fila = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Fila - Admin SUS</title>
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
                <a href="fila.php" class="nav-item active"><span class="nav-icon">&#9679;</span><span>Gerenciar Fila</span></a>
                <a href="gerenciar_pacientes.php" class="nav-item"><span class="nav-icon">&#9679;</span><span>Pacientes</span></a>
                <a href="relatorios.php" class="nav-item"><span class="nav-icon">&#9679;</span><span>Relatorios</span></a>
            </nav>
            <div class="sidebar-footer">
                <span class="user-name"><?php echo $_SESSION['admin_nome']; ?></span>
                <a href="../php/logout.php" class="btn-logout">Sair</a>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <button class="menu-toggle" id="menuToggle">&#9776;</button>
                <h2>Gerenciar Fila de Espera</h2>
                <span class="topbar-data"><?php echo date('d/m/Y H:i'); ?></span>
            </header>

            <div class="content">
                <?php if ($erro): ?>
                    <div class="alert alert-erro"><?php echo $erro; ?></div>
                <?php endif; ?>
                <?php if ($sucesso): ?>
                    <div class="alert alert-sucesso"><?php echo $sucesso; ?></div>
                <?php endif; ?>

                <div class="card full-card">
                    <div class="card-header">
                        <h3>Fila Atual</h3>
                        <span class="badge-info"><?php echo $fila->num_rows; ?> paciente(s) na fila</span>
                    </div>

                    <?php if ($fila->num_rows > 0): ?>
                    <form method="POST">
                        <input type="hidden" name="acao" value="reordenar">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Posicao</th>
                                        <th>Paciente</th>
                                        <th>Protocolo</th>
                                        <th>Especialidade</th>
                                        <th>Unidade</th>
                                        <th>Urgencia</th>
                                        <th>Estimativa</th>
                                        <th>Status</th>
                                        <th>Acoes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($item = $fila->fetch_assoc()): ?>
                                        <?php $urg = getUrgenciaInfo($item['tipo_urgencia']); ?>
                                        <tr class="<?php echo $item['status_fila'] === 'em_atendimento' ? 'table-active' : ''; ?>">
                                            <td>
                                                <input type="number" name="posicao[<?php echo $item['id']; ?>]"
                                                       value="<?php echo $item['posicao']; ?>" min="1"
                                                       style="width: 60px;" class="input-sm">
                                            </td>
                                            <td><strong><?php echo $item['nome_completo']; ?></strong></td>
                                            <td><?php echo $item['numero_protocolo']; ?></td>
                                            <td><?php echo isset($item['especialidade_nome']) ? $item['especialidade_nome'] : '-'; ?></td>
                                            <td><?php echo isset($item['unidade_nome']) ? $item['unidade_nome'] : '-'; ?></td>
                                            <td><span style="color: <?php echo $urg['cor']; ?>;"><?php echo $urg['label']; ?></span></td>
                                            <td><?php echo $item['estimativa_minutos'] ? $item['estimativa_minutos'] . 'min' : '-'; ?></td>
                                            <td>
                                                <?php if ($item['status_fila'] === 'aguardando'): ?>
                                                    <span class="status-tag" style="background: #f39c12;">Aguardando</span>
                                                <?php else: ?>
                                                    <span class="status-tag" style="background: #27ae60;">Atendendo</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group-sm">
                                                    <?php if ($item['status_fila'] === 'aguardando'): ?>
                                                    <a href="?iniciar=<?php echo $item['id']; ?>" class="btn btn-success btn-sm"
                                                       onclick="event.preventDefault(); document.getElementById('iniciar_<?php echo $item['id']; ?>').submit();">Iniciar</a>
                                                    <form id="iniciar_<?php echo $item['id']; ?>" method="POST" style="display:none;">
                                                        <input type="hidden" name="id_fila" value="<?php echo $item['id']; ?>">
                                                        <input type="hidden" name="acao" value="iniciar">
                                                    </form>
                                                    <?php endif; ?>
                                                    <a href="?remover=<?php echo $item['id']; ?>" class="btn btn-danger btn-sm"
                                                       onclick="event.preventDefault(); if(confirm('Remover da fila?')) document.getElementById('remover_<?php echo $item['id']; ?>').submit();">Remover</a>
                                                    <form id="remover_<?php echo $item['id']; ?>" method="POST" style="display:none;">
                                                        <input type="hidden" name="id_fila" value="<?php echo $item['id']; ?>">
                                                        <input type="hidden" name="acao" value="remover">
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <button type="submit" class="btn btn-primary">Reordenar Fila</button>
                    </form>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>Nenhum paciente na fila de espera no momento.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script src="../js/main.js"></script>
</body>
</html>

