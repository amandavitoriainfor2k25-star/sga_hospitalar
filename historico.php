<?php
// Arquivo: historico.php
// [RF012] Histórico do Paciente - Médicos e Enfermeiros pesquisam por CPF ou nome.
// Enfermeiro vê a triagem; Médico vê a triagem e a consulta (e abre o PDF).
require_once 'includes/conexao.php';
require_once 'includes/seguranca.php';
exigir_perfil(['Enfermeiro', 'Médico']);

$mensagem = '';
$ehMedico = ($_SESSION['perfil'] === 'Médico');

// 1. PESQUISA DE PACIENTES (por nome ou CPF)
$busca = trim($_GET['busca'] ?? '');
$pacientes = [];
if ($busca !== '') {
    $numeros = preg_replace('/\D/', '', $busca);
    $stmt = $pdo->prepare(
        "SELECT id, nome, cpf, data_nascimento FROM pacientes
         WHERE nome LIKE ? OR cpf LIKE ? ORDER BY nome ASC"
    );
    $stmt->execute(['%' . $busca . '%', '%' . ($numeros !== '' ? $numeros : 'sem-numero') . '%']);
    $pacientes = $stmt->fetchAll();
}

// 2. HISTÓRICO DO PACIENTE ESCOLHIDO
$paciente = null;
$atendimentos = [];
if (isset($_GET['paciente_id'])) {
    $stmt = $pdo->prepare("SELECT id, nome, cpf, cns, data_nascimento FROM pacientes WHERE id = ?");
    $stmt->execute([(int) $_GET['paciente_id']]);
    $paciente = $stmt->fetch();

    if ($paciente) {
        $stmt = $pdo->prepare(
            "SELECT a.id, a.data_abertura, a.solicitacao, a.status,
                    t.temperatura, t.pressao_arterial, t.frequencia_cardiaca, t.frequencia_respiratoria,
                    t.glicemia, t.peso, t.altura, t.imc, t.alergias, t.comorbidades, t.observacoes,
                    r.descricao AS risco, fe.nome AS enfermeiro,
                    c.queixa_principal, c.anamnese, c.cid, c.diagnostico, c.relato_diagnostico,
                    c.medicamento, c.data_atendimento, c.horario_final, fm.nome AS medico
             FROM atendimentos a
             LEFT JOIN triagens t ON t.atendimento_id = a.id
             LEFT JOIN riscos r ON r.id = t.risco_id
             LEFT JOIN funcionarios fe ON fe.id = t.enfermeiro_id
             LEFT JOIN consultas c ON c.atendimento_id = a.id
             LEFT JOIN funcionarios fm ON fm.id = c.medico_id
             WHERE a.paciente_id = ?
             ORDER BY a.data_abertura DESC"
        );
        $stmt->execute([$paciente['id']]);
        $atendimentos = $stmt->fetchAll();
    }
}

$titulo_pagina = 'Histórico do Paciente';
include 'includes/topo.php';
?>

<div class="caixa">
    <form class="busca" method="GET" action="historico.php">
        <input type="text" name="busca" placeholder="Digite o CPF ou o nome do paciente..." value="<?= h($busca) ?>" required>
        <button type="submit">Pesquisar</button>
    </form>

    <?php if ($busca !== ''): ?>
    <div class="rolagem">
    <table>
        <thead><tr><th>Nome</th><th>CPF</th><th>Nascimento</th><th>Ação</th></tr></thead>
        <tbody>
        <?php foreach ($pacientes as $p): ?>
            <tr>
                <td><?= h($p['nome']) ?></td>
                <td><?= h($p['cpf']) ?></td>
                <td><?= h(date('d/m/Y', strtotime($p['data_nascimento']))) ?></td>
                <td><a class="botao pequeno" href="historico.php?busca=<?= urlencode($busca) ?>&paciente_id=<?= (int) $p['id'] ?>">Ver histórico</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (count($pacientes) === 0): ?>
            <tr><td colspan="4">Nenhum paciente encontrado.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<?php if ($paciente): ?>
    <h2>Atendimentos de <?= h($paciente['nome']) ?></h2>

    <?php foreach ($atendimentos as $a): ?>
    <div class="caixa">
        <p><strong>Atendimento #<?= (int) $a['id'] ?></strong> -
           <?= h(date('d/m/Y H:i', strtotime($a['data_abertura']))) ?> -
           Situação: <?= h($a['status']) ?><br>
           <strong>Solicitação:</strong> <?= h($a['solicitacao']) ?></p>

        <?php if ($a['temperatura'] !== null): ?>
            <p><strong>Triagem</strong> (<?= h($a['enfermeiro']) ?>) - Risco: <?= h($a['risco']) ?><br>
               Temperatura: <?= h($a['temperatura']) ?> °C |
               Pressão: <?= h($a['pressao_arterial']) ?> |
               FC: <?= h($a['frequencia_cardiaca']) ?> |
               FR: <?= h($a['frequencia_respiratoria']) ?> |
               Glicemia: <?= h($a['glicemia']) ?> |
               Peso: <?= h($a['peso']) ?> kg |
               Altura: <?= h($a['altura']) ?> m |
               IMC: <?= h($a['imc']) ?><br>
               Alergias: <?= h($a['alergias']) ?><br>
               Comorbidades: <?= h($a['comorbidades']) ?><br>
               Observações: <?= h($a['observacoes']) ?></p>
        <?php else: ?>
            <p>Triagem ainda não realizada.</p>
        <?php endif; ?>

        <?php if ($ehMedico && $a['diagnostico'] !== null): ?>
            <p><strong>Consulta</strong> (<?= h($a['medico']) ?>) -
               <?= h(date('d/m/Y', strtotime($a['data_atendimento']))) ?> até
               <?= h(substr($a['horario_final'], 0, 5)) ?><br>
               Queixa principal: <?= h($a['queixa_principal']) ?><br>
               Anamnese: <?= h($a['anamnese']) ?><br>
               CID: <?= h($a['cid']) ?> | Diagnóstico: <?= h($a['diagnostico']) ?><br>
               Relato do diagnóstico: <?= h($a['relato_diagnostico']) ?><br>
               Medicamento: <?= h($a['medicamento']) ?></p>
            <a class="botao pequeno" href="consulta_pdf.php?atendimento_id=<?= (int) $a['id'] ?>" target="_blank">Abrir PDF</a>
        <?php elseif (!$ehMedico && $a['status'] === 'Finalizado'): ?>
            <p><em>Consulta médica realizada (o detalhe da consulta é visível apenas para o médico).</em></p>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <?php if (count($atendimentos) === 0): ?>
        <p>Este paciente ainda não possui atendimentos.</p>
    <?php endif; ?>
<?php endif; ?>

<?php include 'includes/rodape.php'; ?>
