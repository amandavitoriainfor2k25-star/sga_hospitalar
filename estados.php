<?php
// Arquivo: estados.php
// [RF005] Manter Estados (UF) (cadastrar, pesquisar, alterar e excluir) - só o Administrador.
require_once 'includes/conexao.php';
require_once 'includes/seguranca.php';
exigir_perfil(['Administrador']);

$mensagem = '';
$tipo = 'sucesso';
$registroEdicao = null;

// 1. PROCESSA O FORMULÁRIO (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'excluir') {
        $idExcluir = (int) ($_POST['id'] ?? 0);
        if ($idExcluir > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM estados WHERE id = ?");
                $stmt->execute([$idExcluir]);
                $mensagem = "Registro excluído com sucesso!";
            } catch (PDOException $e) {
                $mensagem = "Não foi possível excluir: este registro está sendo usado em outro cadastro.";
                $tipo = 'erro';
            }
        }
    }

    if ($acao === 'salvar') {
        $id    = (int) ($_POST['id'] ?? 0);
        $valor = trim($_POST['nome'] ?? '');

        if ($valor === '') {
            $mensagem = "Preencha o campo obrigatório: Nome do estado.";
            $tipo = 'erro';
        } else {
            try {
                if ($id > 0) {
                    $stmt = $pdo->prepare("UPDATE estados SET nome = ? WHERE id = ?");
                    $stmt->execute([$valor, $id]);
                    $mensagem = "Registro alterado com sucesso!";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO estados (nome) VALUES (?)");
                    $stmt->execute([$valor]);
                    $mensagem = "Registro cadastrado com sucesso!";
                }
            } catch (PDOException $e) {
                $mensagem = "Erro ao salvar: este registro já existe.";
                $tipo = 'erro';
            }
        }
    }
}

// 2. SE CLICOU EM "EDITAR" (GET)
if (isset($_GET['editar_id'])) {
    $idEditar = (int) $_GET['editar_id'];
    if ($idEditar > 0) {
        $stmt = $pdo->prepare("SELECT id, nome FROM estados WHERE id = ?");
        $stmt->execute([$idEditar]);
        $registroEdicao = $stmt->fetch();
    }
}

// 3. LISTA / PESQUISA
$busca = trim($_GET['busca'] ?? '');
$stmt = $pdo->prepare("SELECT id, nome FROM estados WHERE nome LIKE ? ORDER BY nome ASC");
$stmt->execute(['%' . $busca . '%']);
$lista = $stmt->fetchAll();

$titulo_pagina = 'Estados (UF)';
include 'includes/topo.php';
?>

<div class="caixa">
    <h2><?= $registroEdicao ? 'Alterar registro #' . (int) $registroEdicao['id'] : 'Novo registro' ?></h2>
    <form method="POST" action="estados.php">
        <input type="hidden" name="acao" value="salvar">
        <input type="hidden" name="id" value="<?= $registroEdicao ? (int) $registroEdicao['id'] : '' ?>">

        <label>Nome do estado:
            <input type="text" name="nome" maxlength="100" required
                   value="<?= $registroEdicao ? h($registroEdicao['nome']) : '' ?>">
        </label>
        <br>
        <button type="submit"><?= $registroEdicao ? 'Atualizar' : 'Cadastrar' ?></button>
        <?php if ($registroEdicao): ?>
            <a class="botao cinza" href="estados.php">Cancelar edição</a>
        <?php endif; ?>
    </form>
</div>

<form class="busca" method="GET" action="estados.php">
    <input type="text" name="busca" placeholder="Pesquisar..." value="<?= h($busca) ?>">
    <button type="submit">Pesquisar</button>
    <a class="botao cinza" href="estados.php">Limpar</a>
</form>

<div class="rolagem">
<table>
    <thead><tr><th>Código</th><th>Nome do estado</th><th>Ações</th></tr></thead>
    <tbody>
    <?php foreach ($lista as $linha): ?>
        <tr>
            <td><?= (int) $linha['id'] ?></td>
            <td><?= h($linha['nome']) ?></td>
            <td>
                <a class="botao pequeno" href="estados.php?editar_id=<?= (int) $linha['id'] ?>">Editar</a>
                <form class="em-linha" method="POST" action="estados.php"
                      onsubmit="return confirm('Deseja realmente excluir este registro?');">
                    <input type="hidden" name="acao" value="excluir">
                    <input type="hidden" name="id" value="<?= (int) $linha['id'] ?>">
                    <button type="submit" class="vermelho pequeno">Excluir</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (count($lista) === 0): ?>
        <tr><td colspan="3">Nenhum registro encontrado.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
</div>

<?php include 'includes/rodape.php'; ?>
