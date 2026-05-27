<?php
// ============================================================
// GERENCIAR PACIENTES - ADMIN
// ============================================================

require_once __DIR__ . '/../php/session.php';
requireAdminLogin();

$conn = getConnection();
$erro = '';
$sucesso = '';

// Desativar/ativar paciente
if (isset($_GET['acao']) && isset($_GET['id'])) {
    $idPac = intval($_GET['id']);
    $acao = $_GET['acao'];

    if ($acao === 'desativar') {
        $conn->query("UPDATE pacientes SET ativo = 0 WHERE id = $idPac");
        $sucesso = 'Paciente desativado.';
    } elseif ($acao === 'ativar') {
        $conn->query("UPDATE pacientes SET ativo = 1 WHERE id = $idPac");
        $sucesso = 'Paciente ativado.';
    }
}

// Busca pacientes
$busca = isset($_GET['busca']) ? $_GET['busca'] : '';
$sql = "SELECT * FROM pacientes";
if (!empty($busca)) {
    $buscaLike = "%{$busca}%";
    $sql .= " WHERE nome_completo LIKE ? OR cpf LIKE ? OR email LIKE ?";
    $stmt = $conn->prepare($sql . " ORDER BY nome_completo ASC");
    $stmt->bind_param("sss", $buscaLike, $buscaLike, $buscaLike);
} else {
    $stmt = $conn->prepare($sql . " ORDER BY nome_completo ASC");
}
$stmt->execute();
$pacientes = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pacientes - Admin SUS</title>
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
                <a href="gerenciar_pacientes.php" class="nav-item active"><span class="nav-icon">&#9679;</span><span>Pacientes</span></a>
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
                <h2>Gerenciar Pacientes</h2>
                <span class="topbar-data"><?php echo date('d/m/Y'); ?></span>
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
                        <h3>Pacientes Cadastrados</h3>
                        <form method="GET" class="search-form">
                            <input type="text" name="busca" placeholder="Buscar por nome, CPF ou email..."
                                   value="<?php echo $busca; ?>" class="input-search">
                            <button type="submit" class="btn btn-primary btn-sm">Buscar</button>
                            <?php if (!empty($busca)): ?>
                                <a href="gerenciar_pacientes.php" class="btn btn-outline btn-sm">Limpar</a>
                            <?php endif; ?>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>CPF</th>
                                    <th>Cartao SUS</th>
                                    <th>Telefone</th>
                                    <th>E-mail</th>
                                    <th>Cadastro</th>
                                    <th>Status</th>
                                    <th>Acoes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($pac = $pacientes->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong><?php echo $pac['nome_completo']; ?></strong></td>
                                        <td><?php echo $pac['cpf']; ?></td>
                                        <td><?php echo $pac['cartao_sus']; ?></td>
                                        <td><?php echo isset($pac['telefone']) ? $pac['telefone'] : '-'; ?></td>
                                        <td><?php echo $pac['email']; ?></td>
                                        <td><?php echo formatarData($pac['created_at']); ?></td>
                                        <td>
                                            <?php if ($pac['ativo']): ?>
                                                <span class="status-tag" style="background: #27ae60;">Ativo</span>
                                            <?php else: ?>
                                                <span class="status-tag" style="background: #e74c3c;">Inativo</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($pac['ativo']): ?>
                                                <a href="gerenciar_pacientes.php?acao=desativar&id=<?php echo $pac['id']; ?>"
                                                   class="btn btn-outline btn-sm"
                                                   onclick="return confirm('Desativar este paciente?')">Desativar</a>
                                            <?php else: ?>
                                                <a href="gerenciar_pacientes.php?acao=ativar&id=<?php echo $pac['id']; ?>"
                                                   class="btn btn-outline btn-sm">Ativar</a>
                                            <?php endif; ?>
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

