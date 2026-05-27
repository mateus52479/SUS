<?php
// ============================================================
// AGENDAMENTO DE VISITA - SUS AGENDAMENTO
// ============================================================
// Permite que o paciente solicite uma visita medica,
// escolhendo especialidade, unidade, data, nivel de urgencia,
// descrevendo sintomas e anexando documentos.
// ============================================================

require_once __DIR__ . '/php/session.php';
requirePacienteLogin();

$conn = getConnection();
$erro = '';
$sucesso = '';

// Busca especialidades para o formulario
$especialidades = $conn->query("SELECT id, nome FROM especialidades WHERE ativo = 1 ORDER BY nome");

// Busca unidades de saude
$unidades = $conn->query("SELECT id, nome, endereco FROM unidades_saude WHERE ativo = 1 ORDER BY nome");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = sanitizarArray($_POST);
    $idPaciente = $_SESSION['paciente_id'];

    $idEspecialidade = intval(isset($dados['especialidade']) ? $dados['especialidade'] : 0);
    $idUnidade = isset($dados['unidade']) && !empty($dados['unidade']) ? intval($dados['unidade']) : null;
    $tipoUrgencia = isset($dados['urgencia']) ? $dados['urgencia'] : 'baixa';
    $sintomas = isset($dados['sintomas']) ? $dados['sintomas'] : '';
    $dataPreferencial = isset($dados['data_preferencial']) ? $dados['data_preferencial'] : '';

    if ($idEspecialidade <= 0) {
        $erro = 'Selecione uma especialidade.';
    } elseif (empty($sintomas)) {
        $erro = 'Descreva seus sintomas ou problemas.';
    } else {
        $protocolo = gerarProtocolo();

        // Processa upload de arquivo
        $arquivoNome = null;
        if (isset($_FILES['anexo']) && $_FILES['anexo']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadArquivo($_FILES['anexo']);
            if (isset($upload['sucesso'])) {
                $arquivoNome = $upload['sucesso'];
            } elseif (isset($upload['erro'])) {
                $erro = $upload['erro'];
            }
        }

        if (empty($erro)) {
            $sql = "INSERT INTO agendamentos (id_paciente, id_especialidade, id_unidade, numero_protocolo,
                    data_preferencial, tipo_urgencia, sintomas, arquivo_anexo, data_solicitacao, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'em_analise')";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiisssss", $idPaciente, $idEspecialidade, $idUnidade, $protocolo,
                              $dataPreferencial, $tipoUrgencia, $sintomas, $arquivoNome);

            if ($stmt->execute()) {
                $idAgendamento = $conn->insert_id;

                // Registra no historico
                $sqlHist = "INSERT INTO historico_atualizacoes (id_agendamento, id_paciente, acao, descricao)
                            VALUES (?, ?, 'Solicitacao Criada', 'Paciente realizou solicitacao de atendimento medico.')";
                $stmt = $conn->prepare($sqlHist);
                $stmt->bind_param("ii", $idAgendamento, $idPaciente);
                $stmt->execute();

                // Cria notificacao
                $sqlNotif = "INSERT INTO notificacoes (id_paciente, titulo, mensagem)
                             VALUES (?, 'Solicitacao Recebida', ?)";
                $msgNotif = "Sua solicitacao foi recebida com sucesso. Protocolo: {$protocolo}";
                $stmt = $conn->prepare($sqlNotif);
                $stmt->bind_param("is", $idPaciente, $msgNotif);
                $stmt->execute();

                $sucesso = "Solicitacao realizada com sucesso! Seu numero de protocolo e: <strong>{$protocolo}</strong>";
            } else {
                $erro = 'Erro ao realizar solicitacao. Tente novamente.';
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
    <title>Agendar Visita - SUS Agendamento</title>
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
                <a href="agendar.php" class="nav-item active"><span class="nav-icon">&#9679;</span><span>Agendar Visita</span></a>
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
                <h2>Agendar Visita</h2>
                <span class="topbar-data"><?php echo date('d/m/Y'); ?></span>
            </header>

            <div class="content">
                <div class="card form-card">
                    <div class="card-header">
                        <h3>Solicitar Atendimento Medico</h3>
                        <p>Preencha o formulario abaixo para solicitar uma visita medica.</p>
                    </div>

                    <?php if ($erro): ?>
                        <div class="alert alert-erro"><?php echo $erro; ?></div>
                    <?php endif; ?>
                    <?php if ($sucesso): ?>
                        <div class="alert alert-sucesso"><?php echo $sucesso; ?></div>
                    <?php endif; ?>

                    <form method="POST" action="" enctype="multipart/form-data" class="agendamento-form">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="especialidade">Especialidade Medica *</label>
                                <select id="especialidade" name="especialidade" required>
                                    <option value="">Selecione...</option>
                                    <?php while ($esp = $especialidades->fetch_assoc()): ?>
                                        <option value="<?php echo $esp['id']; ?>"><?php echo $esp['nome']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="unidade">Unidade de Saude</label>
                                <select id="unidade" name="unidade">
                                    <option value="">Selecione...</option>
                                    <?php while ($unid = $unidades->fetch_assoc()): ?>
                                        <option value="<?php echo $unid['id']; ?>"><?php echo $unid['nome']; ?> - <?php echo $unid['endereco']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="urgencia">Nivel de Urgencia</label>
                                <select id="urgencia" name="urgencia">
                                    <option value="baixa">Baixa - Consulta de rotina</option>
                                    <option value="media">Media - Desconforto moderado</option>
                                    <option value="alta">Alta - Sintomas intensos</option>
                                    <option value="emergencia">Emergencia - Risco imediato</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="data_preferencial">Data Preferencial</label>
                                <input type="date" id="data_preferencial" name="data_preferencial" min="<?php echo date('Y-m-d'); ?>">
                            </div>

                            <div class="form-group full-width">
                                <label for="sintomas">Descreva seus Sintomas / Problemas *</label>
                                <textarea id="sintomas" name="sintomas" rows="5" placeholder="Descreva detalhadamente seus sintomas, quando comecaram, intensidade, etc." required></textarea>
                            </div>

                            <div class="form-group full-width">
                                <label for="anexo">Anexar Documentos (opcional)</label>
                                <input type="file" id="anexo" name="anexo" accept=".pdf,.jpg,.jpeg,.png,.gif,.doc,.docx">
                                <small>Formatos aceitos: PDF, JPG, PNG, DOC. Tamanho max: 5MB</small>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Enviar Solicitacao</button>
                            <a href="dashboard.php" class="btn btn-outline">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script src="js/main.js"></script>
</body>
</html>
