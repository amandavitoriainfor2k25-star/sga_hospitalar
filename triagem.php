<?php
// Arquivo: triagem.php
// [RF010] Manter Triagem Clínica - 12 campos, IMC automático e grau de risco.
// Ao salvar: guarda o enfermeiro responsável e manda o paciente para a fila da consulta.
require_once 'includes/conexao.php';
require_once 'includes/seguranca.php';
exigir_perfil(['Enfermeiro']);

$mensagem = '';
$tipo = 'sucesso';
$dados = null; // guarda o que foi digitado, caso dê erro

// Troca vírgula por ponto (1,70 -> 1.70)
function numero($texto) {
    return (float) str_replace(',', '.', trim($texto));
}

// 1. SALVAR A TRIAGEM (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'salvar') {
    $atendimento_id = (int) ($_POST['atendimento_id'] ?? 0);
    $dados = $_POST;

    $temperatura = numero($_POST['temperatura'] ?? '');
    $pressao     = trim($_POST['pressao_arterial'] ?? '');
    $freq_card   = (int) ($_POST['frequencia_cardiaca'] ?? 0);
    $freq_resp   = (int) ($_POST['frequencia_respiratoria'] ?? 0);
    $glicemia    = numero($_POST['glicemia'] ?? '');
    $peso        = numero($_POST['peso'] ?? '');
    $altura      = numero($_POST['altura'] ?? '');
    $alergias    = trim($_POST['alergias'] ?? '');
    $comorbid    = trim($_POST['comorbidades'] ?? '');
    $observacoes = trim($_POST['observacoes'] ?? '');
    $risco_id    = (int) ($_POST['risco_id'] ?? 0);

    // Confere se o atendimento realmente está aguardando triagem
    $stmt = $pdo->prepare("SELECT id FROM atendimentos WHERE id = ? AND status = 'Aguardando triagem'");
    $stmt->execute([$atendimento_id]);

    if (!$stmt->fetch()) {
        $mensagem = "Este atendimento não está mais aguardando triagem.";
        $tipo = 'erro';
        $dados = null;
    } elseif ($temperatura <= 0 || $pressao === '' || $freq_card <= 0 || $freq_resp <= 0 || $glicemia <= 0
              || $peso <= 0 || $altura <= 0 || $alergias === '' || $comorbid === '' || $observacoes === '' || $risco_id <= 0) {
        $mensagem = "Preencha todos os campos da triagem (se não houver, escreva 'Nenhuma').";
        $tipo = 'erro';
    } elseif ($altura < 0.3 || $altura > 2.5) {
        $mensagem = "Informe a altura em metros. Exemplo: 1.70";
        $tipo = 'erro';
    } else {
        // IMC = peso / (altura x altura)  -> calculado pelo PHP também, não confia só no navegador
        $imc = round($peso / ($altura * $altura), 2);

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO triagens (atendimento_id, enfermeiro_id, temperatura, pressao_arterial,
                 frequencia_cardiaca, frequencia_respiratoria, glicemia, peso, altura, imc,
                 alergias, comorbidades, observacoes, risco_id, data_triagem)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
            );
            $stmt->execute([$atendimento_id, $_SESSION['funcionario_id'], $temperatura, $pressao, $freq_card,
                            $freq_resp, $glicemia, $peso, $altura, $imc, $alergias, $comorbid, $observacoes, $risco_id]);

            $stmt = $pdo->prepare("UPDATE atendimentos SET status = 'Aguardando consulta' WHERE id = ?");
            $stmt->execute([$atendimento_id]);

            $pdo->commit();
            $mensagem = "Triagem salva! IMC calculado: $imc. O paciente aguarda a consulta médica.";
            $dados = null;
            $_GET = [];
        } catch (PDOException $e) {
            $pdo->rollBack();
            $mensagem = "Erro ao salvar a triagem.";
            $tipo = 'erro';
        }
    }
}

// 2. ATENDIMENTO ESCOLHIDO NA FILA (GET atendimento_id)
$atendimento = null;
$idEscolhido = (int) ($_GET['atendimento_id'] ?? ($dados['atendimento_id'] ?? 0));
if ($idEscolhido > 0) {
    $stmt = $pdo->prepare(
        "SELECT a.id, a.solicitacao, a.data_abertura, p.nome, p.cpf, p.cns, p.data_nascimento
         FROM atendimentos a
         INNER JOIN pacientes p ON p.id = a.paciente_id
         WHERE a.id = ? AND a.status = 'Aguardando triagem'"
    );
    $stmt->execute([$idEscolhido]);
    $atendimento = $stmt->fetch();
}

// 3. FILA DA TRIAGEM
$fila = $pdo->query(
    "SELECT a.id, a.data_abertura, a.solicitacao, p.nome
     FROM atendimentos a
     INNER JOIN pacientes p ON p.id = a.paciente_id
     WHERE a.status = 'Aguardando triagem'
     ORDER BY a.data_abertura ASC"
)->fetchAll();

$riscos = $pdo->query("SELECT id, descricao FROM riscos ORDER BY id ASC")->fetchAll();

function valor($dados, $campo) {
    return $dados ? h($dados[$campo] ?? '') : '';
}

$titulo_pagina = 'Triagem Clínica';
include 'includes/topo.php';
?>

<?php if ($atendimento): ?>
<div class="caixa">
    <h2>Triagem do atendimento #<?= (int) $atendimento['id'] ?></h2>
    <p><strong>Paciente:</strong> <?= h($atendimento['nome']) ?><br>
       <strong>CPF:</strong> <?= h($atendimento['cpf']) ?> |
       <strong>Nascimento:</strong> <?= h(date('d/m/Y', strtotime($atendimento['data_nascimento']))) ?><br>
       <strong>Solicitação:</strong> <?= h($atendimento['solicitacao']) ?></p>

    <form method="POST" action="triagem.php">
        <input type="hidden" name="acao" value="salvar">
        <input type="hidden" name="atendimento_id" value="<?= (int) $atendimento['id'] ?>">

        <div class="grade">
            <label>Temperatura (°C):
                <input type="text" name="temperatura" required placeholder="36.5" value="<?= valor($dados, 'temperatura') ?>">
            </label>
            <label>Pressão arterial:
                <input type="text" name="pressao_arterial" required placeholder="120/80" maxlength="10" value="<?= valor($dados, 'pressao_arterial') ?>">
            </label>
            <label>Frequência cardíaca (bpm):
                <input type="number" name="frequencia_cardiaca" required min="1" max="300" value="<?= valor($dados, 'frequencia_cardiaca') ?>">
            </label>
            <label>Frequência respiratória (irpm):
                <input type="number" name="frequencia_respiratoria" required min="1" max="100" value="<?= valor($dados, 'frequencia_respiratoria') ?>">
            </label>
            <label>Teste de glicemia (mg/dL):
                <input type="text" name="glicemia" required value="<?= valor($dados, 'glicemia') ?>">
            </label>
            <label>Peso (kg):
                <input type="text" name="peso" id="peso" required placeholder="70" value="<?= valor($dados, 'peso') ?>">
            </label>
            <label>Altura (metros):
                <input type="text" name="altura" id="altura" required placeholder="1.70" value="<?= valor($dados, 'altura') ?>">
            </label>
            <label>IMC (calculado automaticamente):
                <input type="text" id="imc" readonly placeholder="Preencha peso e altura">
            </label>
            <label class="inteira">Alergias:
                <textarea name="alergias" required><?= valor($dados, 'alergias') ?></textarea>
            </label>
            <label class="inteira">Comorbidades:
                <textarea name="comorbidades" required><?= valor($dados, 'comorbidades') ?></textarea>
            </label>
            <label class="inteira">Observações:
                <textarea name="observacoes" required><?= valor($dados, 'observacoes') ?></textarea>
            </label>
            <label>Grau de risco:
                <select name="risco_id" required>
                    <option value="">Selecione...</option>
                    <?php foreach ($riscos as $r): ?>
                        <option value="<?= (int) $r['id'] ?>" <?= (($dados['risco_id'] ?? 0) == $r['id']) ? 'selected' : '' ?>><?= h($r['descricao']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <br>
        <button type="submit">Salvar triagem</button>
        <a class="botao cinza" href="triagem.php">Voltar para a fila</a>
    </form>
</div>

<script>
// IMC = peso / (altura x altura): calcula na hora em que a enfermeira digita
var campoPeso = document.getElementById('peso');
var campoAltura = document.getElementById('altura');
var campoImc = document.getElementById('imc');

function calcularImc() {
    var peso = parseFloat(campoPeso.value.replace(',', '.'));
    var altura = parseFloat(campoAltura.value.replace(',', '.'));
    if (peso > 0 && altura > 0) {
        campoImc.value = (peso / (altura * altura)).toFixed(2);
    } else {
        campoImc.value = '';
    }
}
campoPeso.addEventListener('input', calcularImc);
campoAltura.addEventListener('input', calcularImc);
calcularImc();
</script>

<?php else: ?>
<h2>Pacientes aguardando triagem</h2>
<div class="rolagem">
<table>
    <thead><tr><th>Atendimento</th><th>Paciente</th><th>Chegada</th><th>Solicitação</th><th>Ação</th></tr></thead>
    <tbody>
    <?php foreach ($fila as $a): ?>
        <tr>
            <td>#<?= (int) $a['id'] ?></td>
            <td><?= h($a['nome']) ?></td>
            <td><?= h(date('d/m/Y H:i', strtotime($a['data_abertura']))) ?></td>
            <td><?= h($a['solicitacao']) ?></td>
            <td><a class="botao pequeno" href="triagem.php?atendimento_id=<?= (int) $a['id'] ?>">Iniciar triagem</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (count($fila) === 0): ?>
        <tr><td colspan="5">Nenhum paciente aguardando triagem.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php include 'includes/rodape.php'; ?>
