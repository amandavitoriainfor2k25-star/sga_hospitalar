<?php
// Arquivo: estados_civis.php
// [RF004] Manter Estados Civis (cadastrar, pesquisar, alterar e excluir) - só o Administrador.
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
                $stmt = $pdo->prepare("DELETE FROM estados_civis WHERE id = ?");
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
        $valor = trim($_POST['descricao'] ?? '');

        if ($valor === '') {
            $mensagem = "Preencha o campo obrigatório: Descrição do estado civil.";
            $tipo = 'erro';
        } else {
            try {
                if ($id > 0) {
                    $stmt = $pdo->prepare("UPDATE estados_civis SET descricao = ? WHERE id = ?");
                    $stmt->execute([$valor, $id]);
                    $mensagem = "Registro alterado com sucesso!";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO estados_civis (descricao) VALUES (?)");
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
        $stmt = $pdo->prepare("SELECT id, descricao FROM estados_civis WHERE id = ?");
        $stmt->execute([$idEditar]);
        $registroEdicao = $stmt->fetch();
    }
}

// 3. LISTA / PESQUISA
$busca = trim($_GET['busca'] ?? '');
$stmt = $pdo->prepare("SELECT id, descricao FROM estados_civis WHERE descricao LIKE ? ORDER BY descricao ASC");
$stmt->execute(['%' . $busca . '%']);
$lista = $stmt->fetchAll();

$titulo_pagina = 'Estados Civis';
include 'includes/topo.php';
?>

<div class="caixa">
    <h2><?= $registroEdicao ? 'Alterar registro #' . (int) $registroEdicao['id'] : 'Novo registro' ?></h2>
    <form method="POST" action="estados_civis.php">
        <input type="hidden" name="acao" value="salvar">
        <input type="hidden" name="id" value="<?= $registroEdicao ? (int) $registroEdicao['id'] : '' ?>">

        <label>Descrição do estado civil:
            <input type="text" name="descricao" maxlength="100" required
                   value="<?= $registroEdicao ? h($registroEdicao['descricao']) : '' ?>">
        </label>
        <br>
        <button type="submit"><?= $registroEdicao ? 'Atualizar' : 'Cadastrar' ?></button>
        <?php if ($registroEdicao): ?>
            <a class="botao cinza" href="estados_civis.php">Cancelar edição</a>
        <?php endif; ?>
    </form>
</div>

<form class="busca" method="GET" action="estados_civis.php">
    <input type="text" name="busca" placeholder="Pesquisar..." value="<?= h($busca) ?>">
    <button type="submit">Pesquisar</button>
    <a class="botao cinza" href="estados_civis.php">Limpar</a>
</form>

<div class="rolagem">
<table>
    <thead><tr><th>Código</th><th>Descrição do estado civil</th><th>Ações</th></tr></thead>
    <tbody>
    <?php foreach ($lista as $linha): ?>
        <tr>
            <td><?= (int) $linha['id'] ?></td>
            <td><?= h($linha['descricao']) ?></td>
            <td>
                <a class="botao pequeno" href="estados_civis.php?editar_id=<?= (int) $linha['id'] ?>">Editar</a>
                <form class="em-linha" method="POST" action="estados_civis.php"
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
