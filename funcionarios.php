<?php
// Arquivo: funcionarios.php
// [RF001] Manter Funcionários (13 campos) e [RF007] Alterar Status (Ativo/Inativo).
// [NF005] A senha é guardada criptografada com password_hash().
require_once 'includes/conexao.php';
require_once 'includes/seguranca.php';
exigir_perfil(['Administrador']);

$mensagem = '';
$tipo = 'sucesso';
$funcionarioEdicao = null;

// 1. PROCESSA O FORMULÁRIO (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    // ----- EXCLUIR -----
    if ($acao === 'excluir') {
        $idExcluir = (int) ($_POST['id'] ?? 0);
        if ($idExcluir === (int) $_SESSION['funcionario_id']) {
            $mensagem = "Você não pode excluir o seu próprio usuário.";
            $tipo = 'erro';
        } elseif ($idExcluir > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM funcionarios WHERE id = ?");
                $stmt->execute([$idExcluir]);
                $mensagem = "Funcionário excluído com sucesso!";
            } catch (PDOException $e) {
                $mensagem = "Não foi possível excluir: o funcionário já participou de atendimentos. Altere o status para Inativo.";
                $tipo = 'erro';
            }
        }
    }

    // ----- ALTERAR STATUS [RF007] -----
    if ($acao === 'status') {
        $idStatus = (int) ($_POST['id'] ?? 0);
        $statusAtual = $_POST['status_atual'] ?? '';
        $novoStatus = ($statusAtual === 'Ativo') ? 'Inativo' : 'Ativo';

        if ($idStatus === (int) $_SESSION['funcionario_id']) {
            $mensagem = "Você não pode inativar o seu próprio usuário.";
            $tipo = 'erro';
        } elseif ($idStatus > 0) {
            $stmt = $pdo->prepare("UPDATE funcionarios SET status = ? WHERE id = ?");
            $stmt->execute([$novoStatus, $idStatus]);
            $mensagem = "Status alterado para $novoStatus.";
        }
    }

    // ----- SALVAR (INSERT ou UPDATE) -----
    if ($acao === 'salvar') {
        $id              = (int) ($_POST['id'] ?? 0);
        $nome            = trim($_POST['nome'] ?? '');
        $sobrenome       = trim($_POST['sobrenome'] ?? '');
        $data_nascimento = $_POST['data_nascimento'] ?? '';
        $genero          = $_POST['genero'] ?? '';
        $cpf             = preg_replace('/\D/', '', $_POST['cpf'] ?? '');
        $cargo_id        = (int) ($_POST['cargo_id'] ?? 0);
        $numero_conselho = trim($_POST['numero_conselho'] ?? '');
        $cns             = preg_replace('/\D/', '', $_POST['cns'] ?? '');
        $celular         = trim($_POST['celular'] ?? '');
        $email           = trim($_POST['email'] ?? '');
        $senha           = $_POST['senha'] ?? '';
        $status          = $_POST['status'] ?? 'Ativo';

        $faltando = ($nome === '' || $sobrenome === '' || $data_nascimento === '' || $genero === ''
                     || $cpf === '' || $cargo_id <= 0 || $numero_conselho === '' || $cns === ''
                     || $celular === '' || $email === '');

        if ($faltando || ($id === 0 && $senha === '')) {
            $mensagem = "Preencha todos os campos obrigatórios.";
            $tipo = 'erro';
        } elseif (strlen($cpf) !== 11) {
            $mensagem = "O CPF deve ter 11 números.";
            $tipo = 'erro';
        } else {
            try {
                if ($id > 0) {
                    if ($senha !== '') { // só troca a senha se digitou uma nova
                        $senhaCriptografada = password_hash($senha, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare(
                            "UPDATE funcionarios SET nome = ?, sobrenome = ?, data_nascimento = ?, genero = ?, cpf = ?,
                             cargo_id = ?, numero_conselho = ?, cns = ?, celular = ?, email = ?, senha = ?, status = ?
                             WHERE id = ?"
                        );
                        $stmt->execute([$nome, $sobrenome, $data_nascimento, $genero, $cpf, $cargo_id,
                                        $numero_conselho, $cns, $celular, $email, $senhaCriptografada, $status, $id]);
                    } else {
                        $stmt = $pdo->prepare(
                            "UPDATE funcionarios SET nome = ?, sobrenome = ?, data_nascimento = ?, genero = ?, cpf = ?,
                             cargo_id = ?, numero_conselho = ?, cns = ?, celular = ?, email = ?, status = ?
                             WHERE id = ?"
                        );
                        $stmt->execute([$nome, $sobrenome, $data_nascimento, $genero, $cpf, $cargo_id,
                                        $numero_conselho, $cns, $celular, $email, $status, $id]);
                    }
                    $mensagem = "Funcionário alterado com sucesso!";
                } else {
                    $senhaCriptografada = password_hash($senha, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare(
                        "INSERT INTO funcionarios (nome, sobrenome, data_nascimento, genero, cpf, cargo_id,
                         numero_conselho, cns, celular, email, senha, status, data_cadastro)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE())"
                    );
                    $stmt->execute([$nome, $sobrenome, $data_nascimento, $genero, $cpf, $cargo_id,
                                    $numero_conselho, $cns, $celular, $email, $senhaCriptografada, $status]);
                    $mensagem = "Funcionário cadastrado com sucesso!";
                }
            } catch (PDOException $e) {
                $mensagem = "Erro ao salvar: verifique se o CPF ou o e-mail já estão cadastrados.";
                $tipo = 'erro';
                $funcionarioEdicao = $_POST; // mantém o que foi digitado
                $funcionarioEdicao['id'] = $id;
            }
        }
    }
}

// 2. SE CLICOU EM "EDITAR" (GET)
if (isset($_GET['editar_id'])) {
    $idEditar = (int) $_GET['editar_id'];
    if ($idEditar > 0) {
        $stmt = $pdo->prepare("SELECT * FROM funcionarios WHERE id = ?");
        $stmt->execute([$idEditar]);
        $funcionarioEdicao = $stmt->fetch();
    }
}

// 3. LISTA / PESQUISA
$cargos = $pdo->query("SELECT id, nome FROM cargos ORDER BY nome ASC")->fetchAll();

$busca = trim($_GET['busca'] ?? '');
$cpfBusca = preg_replace('/\D/', '', $busca);
$stmt = $pdo->prepare(
    "SELECT f.id, f.nome, f.sobrenome, f.cpf, f.email, f.status, c.nome AS cargo
     FROM funcionarios f
     INNER JOIN cargos c ON c.id = f.cargo_id
     WHERE f.nome LIKE ? OR f.sobrenome LIKE ? OR f.email LIKE ? OR f.cpf LIKE ?
     ORDER BY f.nome ASC"
);
$stmt->execute(['%' . $busca . '%', '%' . $busca . '%', '%' . $busca . '%',
                '%' . ($cpfBusca !== '' ? $cpfBusca : 'sem-cpf') . '%']);
$lista = $stmt->fetchAll();

// pequena função para não repetir código na hora de preencher os campos
function valor($dados, $campo) {
    return $dados ? h($dados[$campo] ?? '') : '';
}

$titulo_pagina = 'Funcionários';
include 'includes/topo.php';
?>

<div class="caixa">
    <h2><?= (!empty($funcionarioEdicao['id'])) ? 'Alterar funcionário #' . (int) $funcionarioEdicao['id'] : 'Novo funcionário' ?></h2>
    <form method="POST" action="funcionarios.php">
        <input type="hidden" name="acao" value="salvar">
        <input type="hidden" name="id" value="<?= !empty($funcionarioEdicao['id']) ? (int) $funcionarioEdicao['id'] : '' ?>">

        <div class="grade">
            <label>Nome:
                <input type="text" name="nome" maxlength="50" required value="<?= valor($funcionarioEdicao, 'nome') ?>">
            </label>
            <label>Sobrenome:
                <input type="text" name="sobrenome" maxlength="80" required value="<?= valor($funcionarioEdicao, 'sobrenome') ?>">
            </label>
            <label>Data de nascimento:
                <input type="date" name="data_nascimento" required value="<?= valor($funcionarioEdicao, 'data_nascimento') ?>">
            </label>
            <label>Gênero:
                <select name="genero" required>
                    <option value="">Selecione...</option>
                    <?php foreach (['Feminino', 'Masculino', 'Outro'] as $g): ?>
                        <option value="<?= $g ?>" <?= (($funcionarioEdicao['genero'] ?? '') === $g) ? 'selected' : '' ?>><?= $g ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>CPF (somente números):
                <input type="text" name="cpf" maxlength="14" required value="<?= valor($funcionarioEdicao, 'cpf') ?>">
            </label>
            <label>Cargo:
                <select name="cargo_id" required>
                    <option value="">Selecione...</option>
                    <?php foreach ($cargos as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (($funcionarioEdicao['cargo_id'] ?? 0) == $c['id']) ? 'selected' : '' ?>><?= h($c['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Número do conselho (COREN, CRM...):
                <input type="text" name="numero_conselho" maxlength="30" required value="<?= valor($funcionarioEdicao, 'numero_conselho') ?>">
            </label>
            <label>Cartão Nacional de Saúde (CNS):
                <input type="text" name="cns" maxlength="15" required value="<?= valor($funcionarioEdicao, 'cns') ?>">
            </label>
            <label>Celular:
                <input type="text" name="celular" maxlength="20" required value="<?= valor($funcionarioEdicao, 'celular') ?>">
            </label>
            <label>E-mail (será o login, até 32 caracteres):
                <input type="email" name="email" maxlength="32" required value="<?= valor($funcionarioEdicao, 'email') ?>">
            </label>
            <label>Senha <?= !empty($funcionarioEdicao['id']) ? '(deixe em branco para manter a atual)' : '' ?>:
                <input type="password" name="senha" maxlength="32" <?= empty($funcionarioEdicao['id']) ? 'required' : '' ?>>
            </label>
            <label>Status:
                <select name="status">
                    <?php foreach (['Ativo', 'Inativo'] as $s): ?>
                        <option value="<?= $s ?>" <?= (($funcionarioEdicao['status'] ?? 'Ativo') === $s) ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Data de cadastro:
                <input type="text" readonly value="<?= !empty($funcionarioEdicao['data_cadastro']) ? h(date('d/m/Y', strtotime($funcionarioEdicao['data_cadastro']))) : date('d/m/Y') . ' (automática)' ?>">
            </label>
        </div>
        <br>
        <button type="submit"><?= !empty($funcionarioEdicao['id']) ? 'Atualizar' : 'Cadastrar' ?></button>
        <?php if (!empty($funcionarioEdicao['id'])): ?>
            <a class="botao cinza" href="funcionarios.php">Cancelar edição</a>
        <?php endif; ?>
    </form>
</div>

<form class="busca" method="GET" action="funcionarios.php">
    <input type="text" name="busca" placeholder="Pesquisar por nome, e-mail ou CPF..." value="<?= h($busca) ?>">
    <button type="submit">Pesquisar</button>
    <a class="botao cinza" href="funcionarios.php">Limpar</a>
</form>

<div class="rolagem">
<table>
    <thead><tr><th>Código</th><th>Nome</th><th>CPF</th><th>Cargo</th><th>E-mail</th><th>Status</th><th>Ações</th></tr></thead>
    <tbody>
    <?php foreach ($lista as $f): ?>
        <tr>
            <td><?= (int) $f['id'] ?></td>
            <td><?= h($f['nome'] . ' ' . $f['sobrenome']) ?></td>
            <td><?= h($f['cpf']) ?></td>
            <td><?= h($f['cargo']) ?></td>
            <td><?= h($f['email']) ?></td>
            <td><?= h($f['status']) ?></td>
            <td>
                <a class="botao pequeno" href="funcionarios.php?editar_id=<?= (int) $f['id'] ?>">Editar</a>

                <form class="em-linha" method="POST" action="funcionarios.php">
                    <input type="hidden" name="acao" value="status">
                    <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                    <input type="hidden" name="status_atual" value="<?= h($f['status']) ?>">
                    <button type="submit" class="cinza pequeno"><?= $f['status'] === 'Ativo' ? 'Inativar' : 'Ativar' ?></button>
                </form>

                <form class="em-linha" method="POST" action="funcionarios.php"
                      onsubmit="return confirm('Deseja realmente excluir este funcionário?');">
                    <input type="hidden" name="acao" value="excluir">
                    <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                    <button type="submit" class="vermelho pequeno">Excluir</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (count($lista) === 0): ?>
        <tr><td colspan="7">Nenhum funcionário encontrado.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
</div>

<?php include 'includes/rodape.php'; ?>
