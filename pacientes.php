<?php
// Arquivo: pacientes.php
// [RF008] Manter Pacientes - 11 campos obrigatórios + 2 opcionais (escolaridade e responsável).
require_once 'includes/conexao.php';
require_once 'includes/seguranca.php';
exigir_perfil(['Recepcionista']);

$mensagem = '';
$tipo = 'sucesso';
$pacienteEdicao = null;

// 1. PROCESSA O FORMULÁRIO (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'excluir') {
        $idExcluir = (int) ($_POST['id'] ?? 0);
        if ($idExcluir > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM pacientes WHERE id = ?");
                $stmt->execute([$idExcluir]);
                $mensagem = "Paciente excluído com sucesso!";
            } catch (PDOException $e) {
                $mensagem = "Não foi possível excluir: o paciente já possui atendimentos registrados.";
                $tipo = 'erro';
            }
        }
    }

    if ($acao === 'salvar') {
        $id                = (int) ($_POST['id'] ?? 0);
        $nome              = trim($_POST['nome'] ?? '');
        $cns               = preg_replace('/\D/', '', $_POST['cns'] ?? '');
        $data_nascimento   = $_POST['data_nascimento'] ?? '';
        $genero            = $_POST['genero'] ?? '';
        $cpf               = preg_replace('/\D/', '', $_POST['cpf'] ?? '');
        $endereco          = trim($_POST['endereco'] ?? '');
        $estado_civil_id   = (int) ($_POST['estado_civil_id'] ?? 0);
        $telefone          = trim($_POST['telefone'] ?? '');
        $email             = trim($_POST['email'] ?? '');
        $cidade_id         = (int) ($_POST['naturalidade_id'] ?? 0);
        $nome_mae          = trim($_POST['nome_mae'] ?? '');
        $escolaridade      = trim($_POST['escolaridade'] ?? '');       // opcional
        $nome_responsavel  = trim($_POST['nome_responsavel'] ?? '');   // opcional

        $faltando = ($nome === '' || $cns === '' || $data_nascimento === '' || $genero === '' || $cpf === ''
                     || $endereco === '' || $estado_civil_id <= 0 || $telefone === '' || $email === ''
                     || $cidade_id <= 0 || $nome_mae === '');

        if ($faltando) {
            $mensagem = "Preencha todos os campos obrigatórios (só escolaridade e responsável são opcionais).";
            $tipo = 'erro';
        } elseif (strlen($cpf) !== 11) {
            $mensagem = "O CPF deve ter 11 números.";
            $tipo = 'erro';
        } else {
            try {
                if ($id > 0) {
                    $stmt = $pdo->prepare(
                        "UPDATE pacientes SET nome = ?, cns = ?, data_nascimento = ?, genero = ?, cpf = ?, endereco = ?,
                         estado_civil_id = ?, telefone = ?, email = ?, naturalidade_id = ?, nome_mae = ?,
                         escolaridade = ?, nome_responsavel = ? WHERE id = ?"
                    );
                    $stmt->execute([$nome, $cns, $data_nascimento, $genero, $cpf, $endereco, $estado_civil_id,
                                    $telefone, $email, $cidade_id, $nome_mae,
                                    ($escolaridade === '' ? null : $escolaridade),
                                    ($nome_responsavel === '' ? null : $nome_responsavel), $id]);
                    $mensagem = "Paciente alterado com sucesso!";
                } else {
                    $stmt = $pdo->prepare(
                        "INSERT INTO pacientes (nome, cns, data_nascimento, genero, cpf, endereco, estado_civil_id,
                         telefone, email, naturalidade_id, nome_mae, escolaridade, nome_responsavel)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                    );
                    $stmt->execute([$nome, $cns, $data_nascimento, $genero, $cpf, $endereco, $estado_civil_id,
                                    $telefone, $email, $cidade_id, $nome_mae,
                                    ($escolaridade === '' ? null : $escolaridade),
                                    ($nome_responsavel === '' ? null : $nome_responsavel)]);
                    $mensagem = "Paciente cadastrado com sucesso! Código #" . $pdo->lastInsertId();
                }
            } catch (PDOException $e) {
                $mensagem = "Erro ao salvar: verifique se o CPF ou o CNS já estão cadastrados.";
                $tipo = 'erro';
                $pacienteEdicao = $_POST;
                $pacienteEdicao['id'] = $id;
            }
        }
    }
}

// 2. SE CLICOU EM "EDITAR" (GET)
if (isset($_GET['editar_id'])) {
    $idEditar = (int) $_GET['editar_id'];
    if ($idEditar > 0) {
        $stmt = $pdo->prepare("SELECT * FROM pacientes WHERE id = ?");
        $stmt->execute([$idEditar]);
        $pacienteEdicao = $stmt->fetch();
    }
}

// 3. DADOS PARA OS CAMPOS DE ESCOLHA E LISTA / PESQUISA
$estadosCivis = $pdo->query("SELECT id, descricao FROM estados_civis ORDER BY descricao ASC")->fetchAll();
$cidades = $pdo->query(
    "SELECT c.id, c.nome, e.nome AS estado FROM cidades c
     INNER JOIN estados e ON e.id = c.estado_id ORDER BY c.nome ASC"
)->fetchAll();

$busca = trim($_GET['busca'] ?? '');
$numeros = preg_replace('/\D/', '', $busca);
$stmt = $pdo->prepare(
    "SELECT id, nome, cpf, cns, data_nascimento, telefone
     FROM pacientes
     WHERE nome LIKE ? OR cpf LIKE ? OR cns LIKE ?
     ORDER BY nome ASC"
);
$buscaNum = '%' . ($numeros !== '' ? $numeros : 'sem-numero') . '%';
$stmt->execute(['%' . $busca . '%', $buscaNum, $buscaNum]);
$lista = $stmt->fetchAll();

function valor($dados, $campo) {
    return $dados ? h($dados[$campo] ?? '') : '';
}

$titulo_pagina = 'Pacientes';
include 'includes/topo.php';
?>

<div class="caixa">
    <h2><?= !empty($pacienteEdicao['id']) ? 'Alterar paciente #' . (int) $pacienteEdicao['id'] : 'Novo paciente' ?></h2>

    <?php if (count($estadosCivis) === 0 || count($cidades) === 0): ?>
        <p class="mensagem erro">Antes de cadastrar pacientes, o administrador precisa cadastrar estados civis, estados e cidades.</p>
    <?php else: ?>
    <form method="POST" action="pacientes.php">
        <input type="hidden" name="acao" value="salvar">
        <input type="hidden" name="id" value="<?= !empty($pacienteEdicao['id']) ? (int) $pacienteEdicao['id'] : '' ?>">

        <div class="grade">
            <label class="inteira">Nome completo:
                <input type="text" name="nome" maxlength="120" required value="<?= valor($pacienteEdicao, 'nome') ?>">
            </label>
            <label>Cartão Nacional de Saúde (CNS):
                <input type="text" name="cns" maxlength="15" required value="<?= valor($pacienteEdicao, 'cns') ?>">
            </label>
            <label>CPF (somente números):
                <input type="text" name="cpf" maxlength="14" required value="<?= valor($pacienteEdicao, 'cpf') ?>">
            </label>
            <label>Data de nascimento:
                <input type="date" name="data_nascimento" required value="<?= valor($pacienteEdicao, 'data_nascimento') ?>">
            </label>
            <label>Gênero:
                <select name="genero" required>
                    <option value="">Selecione...</option>
                    <?php foreach (['Feminino', 'Masculino', 'Outro'] as $g): ?>
                        <option value="<?= $g ?>" <?= (($pacienteEdicao['genero'] ?? '') === $g) ? 'selected' : '' ?>><?= $g ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="inteira">Endereço:
                <input type="text" name="endereco" maxlength="200" required value="<?= valor($pacienteEdicao, 'endereco') ?>">
            </label>
            <label>Estado civil:
                <select name="estado_civil_id" required>
                    <option value="">Selecione...</option>
                    <?php foreach ($estadosCivis as $ec): ?>
                        <option value="<?= (int) $ec['id'] ?>" <?= (($pacienteEdicao['estado_civil_id'] ?? 0) == $ec['id']) ? 'selected' : '' ?>><?= h($ec['descricao']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Naturalidade (cidade):
                <select name="naturalidade_id" required>
                    <option value="">Selecione...</option>
                    <?php foreach ($cidades as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (($pacienteEdicao['naturalidade_id'] ?? 0) == $c['id']) ? 'selected' : '' ?>><?= h($c['nome'] . ' - ' . $c['estado']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Telefone:
                <input type="text" name="telefone" maxlength="20" required value="<?= valor($pacienteEdicao, 'telefone') ?>">
            </label>
            <label>E-mail para contato:
                <input type="email" name="email" maxlength="100" required value="<?= valor($pacienteEdicao, 'email') ?>">
            </label>
            <label class="inteira">Nome da mãe:
                <input type="text" name="nome_mae" maxlength="120" required value="<?= valor($pacienteEdicao, 'nome_mae') ?>">
            </label>
            <label>Escolaridade (opcional):
                <input type="text" name="escolaridade" maxlength="60" value="<?= valor($pacienteEdicao, 'escolaridade') ?>">
            </label>
            <label>Nome do responsável (opcional):
                <input type="text" name="nome_responsavel" maxlength="120" value="<?= valor($pacienteEdicao, 'nome_responsavel') ?>">
            </label>
        </div>
        <br>
        <button type="submit"><?= !empty($pacienteEdicao['id']) ? 'Atualizar' : 'Cadastrar' ?></button>
        <?php if (!empty($pacienteEdicao['id'])): ?>
            <a class="botao cinza" href="pacientes.php">Cancelar edição</a>
        <?php endif; ?>
    </form>
    <?php endif; ?>
</div>

<form class="busca" method="GET" action="pacientes.php">
    <input type="text" name="busca" placeholder="Pesquisar por nome, CPF ou CNS..." value="<?= h($busca) ?>">
    <button type="submit">Pesquisar</button>
    <a class="botao cinza" href="pacientes.php">Limpar</a>
</form>

<div class="rolagem">
<table>
    <thead><tr><th>Código</th><th>Nome</th><th>CPF</th><th>CNS</th><th>Nascimento</th><th>Telefone</th><th>Ações</th></tr></thead>
    <tbody>
    <?php foreach ($lista as $p): ?>
        <tr>
            <td><?= (int) $p['id'] ?></td>
            <td><?= h($p['nome']) ?></td>
            <td><?= h($p['cpf']) ?></td>
            <td><?= h($p['cns']) ?></td>
            <td><?= h(date('d/m/Y', strtotime($p['data_nascimento']))) ?></td>
            <td><?= h($p['telefone']) ?></td>
            <td>
                <a class="botao pequeno" href="pacientes.php?editar_id=<?= (int) $p['id'] ?>">Editar</a>
                <a class="botao pequeno cinza" href="atendimentos.php?paciente_id=<?= (int) $p['id'] ?>">Abrir atendimento</a>
                <form class="em-linha" method="POST" action="pacientes.php"
                      onsubmit="return confirm('Deseja realmente excluir este paciente?');">
                    <input type="hidden" name="acao" value="excluir">
                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <button type="submit" class="vermelho pequeno">Excluir</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (count($lista) === 0): ?>
        <tr><td colspan="7">Nenhum paciente encontrado.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
</div>

<?php include 'includes/rodape.php'; ?>
