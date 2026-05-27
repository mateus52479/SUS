<?php
// ============================================================
// API AJAX - FILA DE ESPERA
// ============================================================
// Retorna dados atualizados da fila em formato JSON.
// Usado pelo script.js para atualizacao em tempo real.
// ============================================================

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/session.php';

if (!isPacienteLogado()) {
    echo json_encode(array('erro' => 'Nao autenticado'));
    exit;
}

$protocolo = isset($_GET['protocolo']) ? $_GET['protocolo'] : '';

if (empty($protocolo)) {
    echo json_encode(array('erro' => 'Protocolo nao informado'));
    exit;
}

$idPaciente = $_SESSION['paciente_id'];

$sql = "SELECT f.posicao, f.estimativa_minutos, f.status_fila,
               (SELECT COUNT(*) FROM fila_espera WHERE status_fila = 'aguardando' AND posicao < f.posicao) as pessoas_frente,
               (SELECT COUNT(*) FROM fila_espera WHERE status_fila IN ('aguardando', 'em_atendimento')) as total_fila
        FROM fila_espera f
        JOIN agendamentos a ON f.id_agendamento = a.id
        WHERE a.numero_protocolo = ? AND a.id_paciente = ? AND f.status_fila IN ('aguardando', 'em_atendimento')
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $protocolo, $idPaciente);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $dados = $result->fetch_assoc();
    echo json_encode($dados);
} else {
    echo json_encode(array('erro' => 'Nao encontrado na fila'));
}
?>
