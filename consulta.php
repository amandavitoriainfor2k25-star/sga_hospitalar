<?php
// Arquivo: consulta.php
// [RF011] Manter Consulta - 8 campos. Depois de salvar, gera o PDF automaticamente.
require_once 'includes/conexao.php';
require_once 'includes/seguranca.php';
exigir_perfil(['Médico']);

$mensagem = '';
$tipo = 'sucesso';
$dados = null;

// 1. SALVAR A CONSULTA (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'salvar') {
    $atendimento_id    = (int) ($_POST['atendimento_id'] ?? 0);
    $queixa_principal  = trim($_POST['queixa_principal'] ?? '');
    $anamnese          = trim($_POST['anamnese'] ?? '');
    $cid               = strtoupper(trim($_POST['cid'] ?? ''));
    $diagnostico       = trim($_POST['diagnostico'] ?? '');
    $relato_diagnostico = trim($_POST['relato_diagnostico'] ?? '');
    $medicamento       = trim($_POST['medicamento'] ?? '');
    $data_atendimento  = $_POST['data_atendimento'] ?? '';
    $horario_final     = $_POST['horario_final'] ?? '';
    $dados = $_POST;

    $stmt = $pdo->prepare("SELECT id FROM atendimentos WHERE id = ? AND status = 'Aguardando consulta'");
    $stmt->execute([$atendimento_id]);

    if (!$stmt->fetch()) {
        $mensagem = "Este atendimento não está aguardando consulta.";
        $tipo = 'erro';
        $dados = null;
    } elseif ($queixa_principal === '' || $anamnese === '' || $cid === '' || $diagnostico === ''
              || $relato_diagnostico === '' || $medicamento === '' || $data_atendimento === '' || $horario_final === '') {
        $mensagem = "Preencha todos os campos da consulta.";
        $tipo = 'erro';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO consultas (atendimento_id, medico_id, queixa_principal, anamnese, cid, diagnostico,
                 relato_diagnostico, medicamento, data_atendimento, horario_final)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$atendimento_id, $_SESSION['funcionario_id'], $queixa_principal, $anamnese, $cid,
                            $diagnostico, $relato_diagnostico, $medicamento, $data_atendimento, $horario_final]);

            $stmt = $pdo->prepare("UPDATE atendimentos SET status = 'Finalizado' WHERE id = ?");
            $stmt->execute([$atendimento_id]);

            $pdo->commit();

            // Consulta confirmada -> abre o PDF automaticamente
            header('Location: consulta_pdf.php?atendimento_id=' . $atendimento_id);
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $mensagem = "Erro ao salvar a consulta.";
            $tipo = 'erro';
        }
    }
}

// 2. ATENDIMENTO ESCOLHIDO NA FILA + DADOS DA TRIAGEM
$atendimento = null;
$idEscolhido = (int) ($_GET['atendimento_id'] ?? ($dados['atendimento_id'] ?? 0));
if ($idEscolhido > 0) {
    $stmt = $pdo->prepare(
        "SELECT a.id, a.solicitacao, p.nome, p.cpf, p.cns, p.data_nascimento,
                t.temperatura, t.pressao_arterial, t.frequencia_cardiaca, t.frequencia_respiratoria,
                t.glicemia, t.peso, t.altura, t.imc, t.alergias, t.comorbidades, t.observacoes,
                r.descricao AS risco, f.nome AS enfermeiro
         FROM atendimentos a
         INNER JOIN pacientes p ON p.id = a.paciente_id
         INNER JOIN triagens t ON t.atendimento_id = a.id
         INNER JOIN riscos r ON r.id = t.risco_id
         INNER JOIN funcionarios f ON f.id = t.enfermeiro_id
         WHERE a.id = ? AND a.status = 'Aguardando consulta'"
    );
    $stmt->execute([$idEscolhido]);
    $atendimento = $stmt->fetch();
}

// 3. FILA DA CONSULTA (os mais graves primeiro: Emergência, Urgente, Pouco urgente)
$fila = $pdo->query(
    "SELECT a.id, p.nome, r.descricao AS risco, t.data_triagem
     FROM atendimentos a
     INNER JOIN pacientes p ON p.id = a.paciente_id
     INNER JOIN triagens t ON t.atendimento_id = a.id
     INNER JOIN riscos r ON r.id = t.risco_id
     WHERE a.status = 'Aguardando consulta'
     ORDER BY r.id ASC, t.data_triagem ASC"
)->fetchAll();

function valor($dados, $campo) {
    return $dados ? h($dados[$campo] ?? '') : '';
}

// Classe de cor para a etiqueta do risco
function classe_risco($risco) {
    if ($risco === 'Emergência') return 'emergencia';
    if ($risco === 'Urgente') return 'urgente';
    return 'pouco-urgente';
}

$titulo_pagina = 'Consulta Médica';
include 'includes/topo.php';
?>

<?php if ($atendimento): ?>
<div class="caixa">
    <h2>Dados da triagem - atendimento #<?= (int) $atendimento['id'] ?></h2>
    <p><strong>Paciente:</strong> <?= h($atendimento['nome']) ?> |
       <strong>CPF:</strong> <?= h($atendimento['cpf']) ?> |
       <strong>Nascimento:</strong> <?= h(date('d/m/Y', strtotime($atendimento['data_nascimento']))) ?><br>
       <strong>Solicitação:</strong> <?= h($atendimento['solicitacao']) ?><br>
       <strong>Grau de risco:</strong> <span class="etiqueta <?= classe_risco($atendimento['risco']) ?>"><?= h($atendimento['risco']) ?></span>
       | <strong>Enfermeiro(a):</strong> <?= h($atendimento['enfermeiro']) ?></p>
    <p><strong>Temperatura:</strong> <?= h($atendimento['temperatura']) ?> °C |
       <strong>Pressão:</strong> <?= h($atendimento['pressao_arterial']) ?> |
       <strong>FC:</strong> <?= h($atendimento['frequencia_cardiaca']) ?> bpm |
       <strong>FR:</strong> <?= h($atendimento['frequencia_respiratoria']) ?> irpm |
       <strong>Glicemia:</strong> <?= h($atendimento['glicemia']) ?> mg/dL<br>
       <strong>Peso:</strong> <?= h($atendimento['peso']) ?> kg |
       <strong>Altura:</strong> <?= h($atendimento['altura']) ?> m |
       <strong>IMC:</strong> <?= h($atendimento['imc']) ?></p>
    <p><strong>Alergias:</strong> <?= h($atendimento['alergias']) ?><br>
       <strong>Comorbidades:</strong> <?= h($atendimento['comorbidades']) ?><br>
       <strong>Observações:</strong> <?= h($atendimento['observacoes']) ?></p>
</div>

<div class="caixa">
    <h2>Registrar consulta</h2>
    <form method="POST" action="consulta.php">
        <input type="hidden" name="acao" value="salvar">
        <input type="hidden" name="atendimento_id" value="<?= (int) $atendimento['id'] ?>">

        <div class="grade">
            <label class="inteira">Queixa principal:
                <textarea name="queixa_principal" required><?= valor($dados, 'queixa_principal') ?></textarea>
            </label>
            <label class="inteira">Relato de anamnese:
                <textarea name="anamnese" required><?= valor($dados, 'anamnese') ?></textarea>
            </label>
            <label>CID (ex: J00):
                <input type="text" name="cid" maxlength="10" required value="<?= valor($dados, 'cid') ?>">
            </label>
            <label>Diagnóstico:
                <input type="text" name="diagnostico" maxlength="150" required value="<?= valor($dados, 'diagnostico') ?>">
            </label>
            <label class="inteira">Relato do diagnóstico:
                <textarea name="relato_diagnostico" required><?= valor($dados, 'relato_diagnostico') ?></textarea>
            </label>
            <label class="inteira">Medicamento para tratamento:
                <textarea name="medicamento" required><?= valor($dados, 'medicamento') ?></textarea>
            </label>
            <label>Data do atendimento:
                <input type="date" name="data_atendimento" required value="<?= $dados ? valor($dados, 'data_atendimento') : date('Y-m-d') ?>">
            </label>
            <label>Horário final do atendimento:
                <input type="time" name="horario_final" required value="<?= $dados ? valor($dados, 'horario_final') : date('H:i') ?>">
            </label>
        </div>
        <br>
        <button type="submit">Confirmar consulta e gerar PDF</button>
        <a class="botao cinza" href="consulta.php">Voltar para a fila</a>
    </form>
</div>

<?php else: ?>
<h2>Pacientes aguardando consulta</h2>
<div class="rolagem">
<table>
    <thead><tr><th>Atendimento</th><th>Paciente</th><th>Grau de risco</th><th>Triagem feita em</th><th>Ação</th></tr></thead>
    <tbody>
    <?php foreach ($fila as $a): ?>
        <tr>
            <td>#<?= (int) $a['id'] ?></td>
            <td><?= h($a['nome']) ?></td>
            <td><span class="etiqueta <?= classe_risco($a['risco']) ?>"><?= h($a['risco']) ?></span></td>
            <td><?= h(date('d/m/Y H:i', strtotime($a['data_triagem']))) ?></td>
            <td><a class="botao pequeno" href="consulta.php?atendimento_id=<?= (int) $a['id'] ?>">Atender</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (count($fila) === 0): ?>
        <tr><td colspan="5">Nenhum paciente aguardando consulta.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php include 'includes/rodape.php'; ?>
