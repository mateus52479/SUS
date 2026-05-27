<?php
// ============================================================
// GERENCIAMENTO DE SOLICITACOES - ADMIN
// ============================================================
// Permite aprovar/rejeitar solicitacoes, alterar status,
// definir datas de visitas e atualizar informacoes.
// ============================================================

require_once __DIR__ . '/../php/session.php';
requireAdminLogin();

$conn = getConnection();
$erro = '';
$sucesso = '';

// Acoes de gerenciamento
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idAgendamento = intval(isset($_POST['id_agendamento']) ? $_POST['id_agendamento'] : 0);
    $acao = isset($_POST['acao']) ? $_POST['acao'] : '';

    if ($idAgendamento <= 0) {
        $erro = 'Agendamento invalido.';
    } else {
        switch ($acao) {
            case 'aprovar':
                $sql = "UPDATE agendamentos SET status = 'aguardando_agendamento' WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $idAgendamento);
                $stmt->execute();

                registrarHistorico($idAgendamento, null, $_SESSION['admin_id'], 'Aprovado', 'Solicitacao aprovada pelo administrador.');
                $sucesso = 'Solicitacao aprovada com sucesso.';
                break;

            case 'agendar':
                $dataAgendada = isset($_POST['data_agendada']) ? $_POST['data_agendada'] : '';
                $idProfissional = intval(isset($_POST['id_profissional']) ? $_POST['id_profissional'] : 0);
                $idUnidade = intval(isset($_POST['id_unidade']) ? $_POST['id_unidade'] : 0);

                if (empty($dataAgendada)) {
                    $erro = 'Informe a data do agendamento.';
                } else {
                    $sql = "UPDATE agendamentos SET status = 'agendado', data_agendada = ?, id_profissional = ?, id_unidade = ? WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("siii", $dataAgendada, $idProfissional, $idUnidade, $idAgendamento);
                    $stmt->execute();

                    // Notifica paciente
                    $sqlAg = $conn->query("SELECT id_paciente, numero_protocolo FROM agendamentos WHERE id = $idAgendamento");
                    $ag = $sqlAg->fetch_assoc();
                    $dataFormatada = date('d/m/Y H:i', strtotime($dataAgendada));
                    $msgNotif = "Sua consulta foi agendada para {$dataFormatada}. Protocolo: {$ag['numero_protocolo']}";
                    $sqlNotif = "INSERT INTO notificacoes (id_paciente, titulo, mensagem) VALUES (?, 'Consulta Agendada', ?)";
                    $stmt = $conn->prepare($sqlNotif);
                    $stmt->bind_param("is", $ag['id_paciente'], $msgNotif);
                    $stmt->execute();

                    registrarHistorico($idAgendamento, null, $_SESSION['admin_id'], 'Agendado', "Visita agendada para {$dataFormatada}.");
                    $sucesso = 'Visita agendada com sucesso.';
                }
                break;

            case 'finalizar':
                $sql = "UPDATE agendamentos SET status = 'finalizado' WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $idAgendamento);
                $stmt->execute();

                $sqlFil = "UPDATE fila_espera SET status_fila = 'finalizado' WHERE id_agendamento = ?";
                $stmt = $conn->prepare($sqlFil);
                $stmt->bind_param("i", $idAgendamento);
                $stmt->execute();

                registrarHistorico($idAgendamento, null, $_SESSION['admin_id'], 'Finalizado', 'Atendimento finalizado.');
                $sucesso = 'Atendimento finalizado.';
                break;

            case 'cancelar':
                $sql = "UPDATE agendamentos SET status = 'cancelado' WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $idAgendamento);
                $stmt->execute();

                registrarHistorico($idAgendamento, null, $_SESSION['admin_id'], 'Cancelado', 'Solicitacao cancelada pelo administrador.');
                $sucesso = 'Solicitacao cancelada.';
                break;

            case 'adicionar_fila':
                $posicao = intval(isset($_POST['posicao']) ? $_POST['posicao'] : 0);
                $estimativa = intval(isset($_POST['estimativa']) ? $_POST['estimativa'] : 30);

                if ($posicao <= 0) {
                    $erro = 'Informe a posicao na fila.';
                } else {
                    $sqlAg = $conn->query("SELECT id_paciente FROM agendamentos WHERE id = $idAgendamento");
                    $ag = $sqlAg->fetch_assoc();
                    $idPaciente = $ag['id_paciente'];

                    $sql = "INSERT INTO fila_espera (id_agendamento, id_paciente, posicao, estimativa_minutos)
                            VALUES (?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("iiii", $idAgendamento, $idPaciente, $posicao, $estimativa);
                    $stmt->execute();

                    $sqlUpd = "UPDATE agendamentos SET posicao_fila = ?, status = 'agendado' WHERE id = ?";
                    $stmt = $conn->prepare($sqlUpd);
                    $stmt->bind_param("ii", $posicao, $idAgendamento);
                    $stmt->execute();

                    $sqlNotif = "INSERT INTO notificacoes (id_paciente, titulo, mensagem)
                                 VALUES (?, 'Posicao na Fila', ?)";
                    $msg = "Voce foi posicionado na fila de espera. Sua posicao: {$posicao}o lugar.";
                    $stmt = $conn->prepare($sqlNotif);
                    $stmt->bind_param("is", $idPaciente, $msg);
                    $stmt->execute();

                    registrarHistorico($idAgendamento, null, $_SESSION['admin_id'], 'Adicionado a Fila', "Posicionado em {$posicao}o lugar na fila.");
                    $sucesso = 'Paciente adicionado a fila de espera.';
                }
                break;
        }
    }
}

function registrarHistorico($idAgendamento, $idPaciente, $idAdmin, $acao, $descricao) {
    $conn = getConnection();
    $sql = "INSERT INTO historico_atualizacoes (id_agendamento, id_paciente, id_administrador, acao, descricao)
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiiss", $idAgendamento, $idPaciente, $idAdmin, $acao, $descricao);
    $stmt->execute();
}

// Busca solicitacoes
$statusFiltro = isset($_GET['status']) ? $_GET['status'] : '';
$where = "1=1";
$params = array();
$types = "";

if (!empty($statusFiltro)) {
    $where .= " AND a.status = ?";
    $params[] = $statusFiltro;
    $types .= "s";
}

$sql = "SELECT a.*, p.nome_completo, p.cpf, p.telefone, e.nome as especialidade_nome
        FROM agendamentos a
        JOIN pacientes p ON a.id_paciente = p.id
        LEFT JOIN especialidades e ON a.id_especialidade = e.id
        WHERE $where
        ORDER BY a.created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $bindParams = array($types);
    foreach ($params as $key => $value) {
        $bindParams[] = &$params[$key];
    }
    call_user_func_array(array($stmt, 'bind_param'), $bindParams);
}
$stmt->execute();
$solicitacoes = $stmt->get_result();

// Busca dados para formularios
$profissionais = $conn->query("SELECT id, nome, especialidade FROM profissionais WHERE ativo = 1");
$unidades = $conn->query("SELECT id, nome FROM unidades_saude WHERE ativo = 1");

// Visualizar detalhes
$detalhesAgendamento = null;
if (isset($_GET['acao']) && $_GET['acao'] === 'visualizar' && isset($_GET['id'])) {
    $idVer = intval($_GET['id']);
    $sqlDet = "SELECT a.*, p.nome_completo, p.cpf, p.cartao_sus, p.telefone, p.email, p.data_nascimento,
                      e.nome as especialidade_nome, pr.nome as profissional_nome, u.nome as unidade_nome
               FROM agendamentos a
               JOIN pacientes p ON a.id_paciente = p.id
               LEFT JOIN especialidades e ON a.id_especialidade = e.id
               LEFT JOIN profissionais pr ON a.id_profissional = pr.id
               LEFT JOIN unidades_saude u ON a.id_unidade = u.id
               WHERE a.id = ?";
    $stmt = $conn->prepare($sqlDet);
    $stmt->bind_param("i", $idVer);
    $stmt->execute();
    $detalhesAgendamento = $stmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitacoes - Admin SUS</title>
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
                <a href="solicitacoes.php" class="nav-item active"><span class="nav-icon">&#9679;</span><span>Solicitacoes</span></a>
                <a href="fila.php" class="nav-item"><span class="nav-icon">&#9679;</span><span>Gerenciar Fila</span></a>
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
                <h2>Gerenciar Solicitacoes</h2>
                <span class="topbar-data"><?php echo date('d/m/Y'); ?></span>
            </header>

            <div class="content">
                <?php if ($erro): ?>
                    <div class="alert alert-erro"><?php echo $erro; ?></div>
                <?php endif; ?>
                <?php if ($sucesso): ?>
                    <div class="alert alert-sucesso"><?php echo $sucesso; ?></div>
                <?php endif; ?>

                <?php if ($detalhesAgendamento): ?>
                    <!-- Detalhes do agendamento -->
                    <div class="card full-card">
                        <div class="card-header">
                            <h3>Detalhes da Solicitacao</h3>
                            <a href="solicitacoes.php" class="btn btn-outline btn-sm">Voltar</a>
                        </div>
                        <div class="detalhes-grid">
                            <div class="detalhe-card">
                                <h4>Dados do Paciente</h4>
                                <p><strong>Nome:</strong> <?php echo $detalhesAgendamento['nome_completo']; ?></p>
                                <p><strong>CPF:</strong> <?php echo $detalhesAgendamento['cpf']; ?></p>
                                <p><strong>Cartao SUS:</strong> <?php echo $detalhesAgendamento['cartao_sus']; ?></p>
                                <p><strong>Telefone:</strong> <?php echo $detalhesAgendamento['telefone']; ?></p>
                                <p><strong>E-mail:</strong> <?php echo $detalhesAgendamento['email']; ?></p>
                            </div>
                            <div class="detalhe-card">
                                <h4>Dados da Solicitacao</h4>
                                <p><strong>Protocolo:</strong> <?php echo $detalhesAgendamento['numero_protocolo']; ?></p>
                                <p><strong>Especialidade:</strong> <?php echo isset($detalhesAgendamento['especialidade_nome']) ? $detalhesAgendamento['especialidade_nome'] : '-'; ?></p>
                                <p><strong>Urgencia:</strong> <?php echo $detalhesAgendamento['tipo_urgencia']; ?></p>
                                <p><strong>Data Solicitacao:</strong> <?php echo formatarDataHora($detalhesAgendamento['created_at']); ?></p>
                                <?php $st = getStatusInfo($detalhesAgendamento['status']); ?>
                                <p><strong>Status:</strong> <span class="status-tag" style="background: <?php echo $st['cor']; ?>;"><?php echo $st['label']; ?></span></p>
                            </div>
                        </div>
                        <div class="detalhe-section">
                            <h4>Sintomas</h4>
                            <p><?php echo nl2br($detalhesAgendamento['sintomas']); ?></p>
                        </div>

                        <!-- Acoes -->
                        <div class="admin-actions">
                            <?php if ($detalhesAgendamento['status'] === 'em_analise'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="id_agendamento" value="<?php echo $detalhesAgendamento['id']; ?>">
                                <input type="hidden" name="acao" value="aprovar">
                                <button type="submit" class="btn btn-success">Aprovar Solicitacao</button>
                            </form>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="id_agendamento" value="<?php echo $detalhesAgendamento['id']; ?>">
                                <input type="hidden" name="acao" value="cancelar">
                                <button type="submit" class="btn btn-danger" onclick="return confirm('Cancelar esta solicitacao?')">Rejeitar</button>
                            </form>
                            <?php endif; ?>

                            <?php if ($detalhesAgendamento['status'] === 'aguardando_agendamento' || $detalhesAgendamento['status'] === 'em_analise'): ?>
                            <form method="POST" class="agendar-form-inline">
                                <input type="hidden" name="id_agendamento" value="<?php echo $detalhesAgendamento['id']; ?>">
                                <input type="hidden" name="acao" value="agendar">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Data da Visita</label>
                                        <input type="datetime-local" name="data_agendada" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Profissional</label>
                                        <select name="id_profissional">
                                            <option value="">Selecione...</option>
                                            <?php while ($prof = $profissionais->fetch_assoc()): ?>
                                                <option value="<?php echo $prof['id']; ?>"><?php echo $prof['nome']; ?> (<?php echo $prof['especialidade']; ?>)</option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Unidade</label>
                                        <select name="id_unidade">
                                            <option value="">Selecione...</option>
                                            <?php while ($unid = $unidades->fetch_assoc()): ?>
                                                <option value="<?php echo $unid['id']; ?>"><?php echo $unid['nome']; ?></option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Agendar</button>
                                </div>
                            </form>
                            <?php endif; ?>

                            <?php if ($detalhesAgendamento['status'] === 'agendado'): ?>
                            <form method="POST" class="fila-form-inline">
                                <input type="hidden" name="id_agendamento" value="<?php echo $detalhesAgendamento['id']; ?>">
                                <input type="hidden" name="acao" value="adicionar_fila">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Posicao na Fila</label>
                                        <input type="number" name="posicao" min="1" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Estimativa (min)</label>
                                        <input type="number" name="estimativa" min="1" value="30">
                                    </div>
                                    <button type="submit" class="btn btn-primary">Adicionar a Fila</button>
                                </div>
                            </form>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="id_agendamento" value="<?php echo $detalhesAgendamento['id']; ?>">
                                <input type="hidden" name="acao" value="finalizar">
                                <button type="submit" class="btn btn-success">Finalizar Atendimento</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Lista de Solicitacoes -->
                <div class="card full-card">
                    <div class="card-header">
                        <h3>Todas as Solicitacoes</h3>
                        <div class="filter-group">
                            <form method="GET">
                                <select name="status" onchange="this.form.submit()">
                                    <option value="">Todos os status</option>
                                    <option value="em_analise" <?php echo $statusFiltro === 'em_analise' ? 'selected' : ''; ?>>Em Analise</option>
                                    <option value="aguardando_agendamento" <?php echo $statusFiltro === 'aguardando_agendamento' ? 'selected' : ''; ?>>Aguardando Agendamento</option>
                                    <option value="agendado" <?php echo $statusFiltro === 'agendado' ? 'selected' : ''; ?>>Agendado</option>
                                    <option value="finalizado" <?php echo $statusFiltro === 'finalizado' ? 'selected' : ''; ?>>Finalizado</option>
                                    <option value="cancelado" <?php echo $statusFiltro === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                                </select>
                            </form>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Protocolo</th>
                                    <th>Paciente</th>
                                    <th>CPF</th>
                                    <th>Especialidade</th>
                                    <th>Data Sol.</th>
                                    <th>Urgencia</th>
                                    <th>Status</th>
                                    <th>Acoes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($sol = $solicitacoes->fetch_assoc()): ?>
                                    <?php $st = getStatusInfo($sol['status']); ?>
                                    <?php $urg = getUrgenciaInfo($sol['tipo_urgencia']); ?>
                                    <tr>
                                        <td><?php echo $sol['numero_protocolo']; ?></td>
                                        <td><?php echo $sol['nome_completo']; ?></td>
                                        <td><?php echo $sol['cpf']; ?></td>
                                        <td><?php echo isset($sol['especialidade_nome']) ? $sol['especialidade_nome'] : '-'; ?></td>
                                        <td><?php echo formatarData($sol['created_at']); ?></td>
                                        <td><span style="color: <?php echo $urg['cor']; ?>;"><?php echo $urg['label']; ?></span></td>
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

