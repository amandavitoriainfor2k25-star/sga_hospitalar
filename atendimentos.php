<?php
// Arquivo: atendimentos.php
// [RF009] Manter Atendimento: pesquisar paciente -> selecionar -> confirmar -> vai para a fila da triagem.
require_once 'includes/conexao.php';
require_once 'includes/seguranca.php';
exigir_perfil(['Recepcionista']);

$mensagem = '';
$tipo = 'sucesso';

// 1. CONFIRMAR A ABERTURA (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'abrir') {
    $paciente_id = (int) ($_POST['paciente_id'] ?? 0);
    $solicitacao = trim($_POST['solicitacao'] ?? '');

    if ($paciente_id <= 0 || $solicitacao === '') {
        $mensagem = "Selecione o paciente e escreva a solicitação do atendimento.";
        $tipo = 'erro';
    } else {
        // Não deixa abrir dois atendimentos ao mesmo tempo para o mesmo paciente
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM atendimentos WHERE paciente_id = ? AND status <> 'Finalizado'");
        $stmt->execute([$paciente_id]);
        if ($stmt->fetchColumn() > 0) {
            $mensagem = "Este paciente já possui um atendimento em andamento.";
            $tipo = 'erro';
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO atendimentos (paciente_id, recepcionista_id, solicitacao, status, data_abertura)
                 VALUES (?, ?, ?, 'Aguardando triagem', NOW())"
            );
            $stmt->execute([$paciente_id, $_SESSION['funcionario_id'], $solicitacao]);
            $mensagem = "Atendimento #" . $pdo->lastInsertId() . " aberto! O paciente está na fila da triagem.";
            $_GET = []; // volta para a tela de pesquisa
        }
    }
}

// 2. PACIENTE SELECIONADO (GET paciente_id)
$pacienteSelecionado = null;
if (isset($_GET['paciente_id'])) {
    $stmt = $pdo->prepare("SELECT id, nome, cpf, cns, data_nascimento FROM pacientes WHERE id = ?");
    $stmt->execute([(int) $_GET['paciente_id']]);
    $pacienteSelecionado = $stmt->fetch();
}

// 3. PESQUISA DE PACIENTE
$busca = trim($_GET['busca'] ?? '');
$resultados = [];
if ($busca !== '') {
    $numeros = preg_replace('/\D/', '', $busca);
    $buscaNum = '%' . ($numeros !== '' ? $numeros : 'sem-numero') . '%';
    $stmt = $pdo->prepare(
        "SELECT id, nome, cpf, cns, data_nascimento FROM pacientes
         WHERE nome LIKE ? OR cpf LIKE ? OR cns LIKE ? ORDER BY nome ASC"
    );
    $stmt->execute(['%' . $busca . '%', $buscaNum, $buscaNum]);
    $resultados = $stmt->fetchAll();
}

// 4. FILA DE ATENDIMENTOS EM ANDAMENTO
$fila = $pdo->query(
    "SELECT a.id, a.data_abertura, a.status, p.nome
     FROM atendimentos a
     INNER JOIN pacientes p ON p.id = a.paciente_id
     WHERE a.status <> 'Finalizado'
     ORDER BY a.data_abertura ASC"
)->fetchAll();

$titulo_pagina = 'Abrir Atendimento';
include 'includes/topo.php';
?>

<?php if ($pacienteSelecionado): ?>
    <div class="caixa">
        <h2>Passo 2: confirmar atendimento</h2>
        <p><strong>Paciente:</strong> <?= h($pacienteSelecionado['nome']) ?><br>
           <strong>CPF:</strong> <?= h($pacienteSelecionado['cpf']) ?> |
           <strong>CNS:</strong> <?= h($pacienteSelecionado['cns']) ?> |
           <strong>Nascimento:</strong> <?= h(date('d/m/Y', strtotime($pacienteSelecionado['data_nascimento']))) ?></p>

        <form method="POST" action="atendimentos.php">
            <input type="hidden" name="acao" value="abrir">
            <input type="hidden" name="paciente_id" value="<?= (int) $pacienteSelecionado['id'] ?>">
            <label>Solicitação (motivo do atendimento):
                <textarea name="solicitacao" required></textarea>
            </label>
            <br>
            <button type="submit">Confirmar abertura do atendimento</button>
            <a class="botao cinza" href="atendimentos.php">Escolher outro paciente</a>
        </form>
    </div>
<?php else: ?>
    <div class="caixa">
        <h2>Passo 1: pesquisar o paciente</h2>
        <form class="busca" method="GET" action="atendimentos.php">
            <input type="text" name="busca" placeholder="Nome, CPF ou CNS do paciente..." value="<?= h($busca) ?>" required>
            <button type="submit">Pesquisar</button>
        </form>

        <?php if ($busca !== ''): ?>
            <div class="rolagem">
            <table>
                <thead><tr><th>Nome</th><th>CPF</th><th>CNS</th><th>Nascimento</th><th>Ação</th></tr></thead>
                <tbody>
                <?php foreach ($resultados as $p): ?>
                    <tr>
                        <td><?= h($p['nome']) ?></td>
                        <td><?= h($p['cpf']) ?></td>
                        <td><?= h($p['cns']) ?></td>
                        <td><?= h(date('d/m/Y', strtotime($p['data_nascimento']))) ?></td>
                        <td><a class="botao pequeno" href="atendimentos.php?paciente_id=<?= (int) $p['id'] ?>">Selecionar</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($resultados) === 0): ?>
                    <tr><td colspan="5">Nenhum paciente encontrado. <a href="pacientes.php">Cadastrar paciente</a></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<h2>Atendimentos em andamento</h2>
<div class="rolagem">
<table>
    <thead><tr><th>Nº</th><th>Paciente</th><th>Abertura</th><th>Situação</th></tr></thead>
    <tbody>
    <?php foreach ($fila as $a): ?>
        <tr>
            <td><?= (int) $a['id'] ?></td>
            <td><?= h($a['nome']) ?></td>
            <td><?= h(date('d/m/Y H:i', strtotime($a['data_abertura']))) ?></td>
            <td><?= h($a['status']) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (count($fila) === 0): ?>
        <tr><td colspan="4">Nenhum atendimento em andamento.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
</div>

<?php include 'includes/rodape.php'; ?>
