<?php
// ============================================================
// FUNCOES GLOBAIS - SUS AGENDAMENTO
// ============================================================
// Funcoes utilitarias usadas em todo o sistema
// ============================================================

require_once __DIR__ . '/config.php';

// ============================================================
// SANITIZACAO DE DADOS
// ============================================================
function sanitizar($dados) {
    $dados = trim($dados);
    $dados = stripslashes($dados);
    $dados = htmlspecialchars($dados, ENT_QUOTES, 'UTF-8');
    return $dados;
}

function sanitizarArray($array) {
    if (!is_array($array)) return sanitizar($array);
    foreach ($array as $key => $value) {
        $array[$key] = sanitizar($value);
    }
    return $array;
}

// ============================================================
// VALIDACAO DE CPF
// ============================================================
function validarCPF($cpf) {
    $cpf = preg_replace('/[^0-9]/', '', $cpf);
    if (strlen($cpf) != 11) return false;
    if (preg_match('/(\d)\1{10}/', $cpf)) return false;
    for ($t = 9; $t < 11; $t++) {
        $d = 0;
        for ($c = 0; $c < $t; $c++) {
            $d += $cpf[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$c] != $d) return false;
    }
    return true;
}

// ============================================================
// GERAR NUMERO DE PROTOCOLO
// ============================================================
function gerarProtocolo() {
    $conn = getConnection();
    $data = date('Ymd');
    $sql = "SELECT COUNT(*) as total FROM agendamentos WHERE DATE(created_at) = CURDATE()";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    $sequencia = str_pad($row['total'] + 1, 5, '0', STR_PAD_LEFT);
    return "SUS-{$data}-{$sequencia}";
}

// ============================================================
// FORMATAR DATA
// ============================================================
function formatarData($data, $formato = 'd/m/Y') {
    if (empty($data) || $data == '0000-00-00') return '-';
    $date = new DateTime($data);
    return $date->format($formato);
}

function formatarDataHora($data, $formato = 'd/m/Y H:i') {
    if (empty($data)) return '-';
    $date = new DateTime($data);
    return $date->format($formato);
}

// ============================================================
// STATUS DO AGENDAMENTO (cor e texto)
// ============================================================
function getStatusInfo($status) {
    $statusMap = array(
        'em_analise' => array(
            'label' => 'Em Analise',
            'cor' => '#f39c12',
            'classe' => 'status-analise'
        ),
        'aguardando_agendamento' => array(
            'label' => 'Aguardando Agendamento',
            'cor' => '#3498db',
            'classe' => 'status-aguardando'
        ),
        'agendado' => array(
            'label' => 'Agendado',
            'cor' => '#27ae60',
            'classe' => 'status-agendado'
        ),
        'finalizado' => array(
            'label' => 'Finalizado',
            'cor' => '#2c3e50',
            'classe' => 'status-finalizado'
        ),
        'cancelado' => array(
            'label' => 'Cancelado',
            'cor' => '#e74c3c',
            'classe' => 'status-cancelado'
        )
    );
    return isset($statusMap[$status]) ? $statusMap[$status] : array('label' => 'Desconhecido', 'cor' => '#95a5a6', 'classe' => '');
}

// ============================================================
// TIPO DE URGENCIA
// ============================================================
function getUrgenciaInfo($urgencia) {
    $urgenciaMap = array(
        'baixa' => array('label' => 'Baixa', 'cor' => '#27ae60'),
        'media' => array('label' => 'Media', 'cor' => '#f39c12'),
        'alta' => array('label' => 'Alta', 'cor' => '#e67e22'),
        'emergencia' => array('label' => 'Emergencia', 'cor' => '#e74c3c')
    );
    return isset($urgenciaMap[$urgencia]) ? $urgenciaMap[$urgencia] : array('label' => 'Nao definido', 'cor' => '#95a5a6');
}

// ============================================================
// NOTIFICACOES NAO LIDAS
// ============================================================
function contarNotificacoes($idPaciente) {
    $conn = getConnection();
    $sql = "SELECT COUNT(*) as total FROM notificacoes WHERE id_paciente = ? AND lida = 0";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $idPaciente);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['total'];
}

// ============================================================
// REDIRECIONAMENTO SEGURO
// ============================================================
function redirecionar($url) {
    header("Location: $url");
    exit;
}

// ============================================================
// UPLOAD DE ARQUIVO
// ============================================================
function uploadArquivo($arquivo, $pasta = null) {
    if (!isset($arquivo) || $arquivo['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $targetDir = $pasta ?: UPLOAD_DIR;
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
    $extPermitidas = array('pdf', 'jpg', 'jpeg', 'png', 'gif', 'doc', 'docx');

    if (!in_array($extensao, $extPermitidas)) {
        return array('erro' => 'Tipo de arquivo nao permitido.');
    }

    $nomeArquivo = uniqid('anexo_') . '_' . time() . '.' . $extensao;
    $caminhoCompleto = $targetDir . $nomeArquivo;

    if (move_uploaded_file($arquivo['tmp_name'], $caminhoCompleto)) {
        return array('sucesso' => $nomeArquivo);
    }

    return array('erro' => 'Erro ao fazer upload do arquivo.');
}

// ============================================================
// GERAR RELATORIO EM PDF (usando HTML simples para impressao)
// ============================================================
function gerarRelatorioHTML($titulo, $conteudoTabela) {
    $html = '
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
        <meta charset="UTF-8">
        <title>' . $titulo . '</title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 12px; }
            h1 { color: #003366; text-align: center; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th { background: #003366; color: white; padding: 8px; text-align: left; }
            td { border: 1px solid #ccc; padding: 8px; }
            .footer { text-align: center; margin-top: 20px; color: #666; font-size: 10px; }
        </style>
    </head>
    <body>
        <h1>' . $titulo . '</h1>
        <p>Data de geracao: ' . date('d/m/Y H:i') . '</p>
        ' . $conteudoTabela . '
        <div class="footer">SUS - Sistema Unico de Saude | Relatorio gerado automaticamente</div>
    </body>
    </html>';
    return $html;
}
?>
