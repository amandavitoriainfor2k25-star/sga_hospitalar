<?php
// Arquivo: cidades.php
// [RF006] Manter Cidades - cada cidade pertence a um estado (chave estrangeira).
require_once 'includes/conexao.php';
require_once 'includes/seguranca.php';
exigir_perfil(['Administrador']);

$mensagem = '';
$tipo = 'sucesso';
$cidadeEdicao = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'excluir') {
        $idExcluir = (int) ($_POST['id'] ?? 0);
        if ($idExcluir > 0) {
            try {
                $stmt = $pdo->prepare("DELETE FROM cidades WHERE id = ?");
                $stmt->execute([$idExcluir]);
                $mensagem = "Cidade excluída com sucesso!";
            } catch (PDOException $e) {
                $mensagem = "Não foi possível excluir: a cidade está sendo usada no cadastro de pacientes.";
                $tipo = 'erro';
            }
        }
    }

    if ($acao === 'salvar') {
        $id        = (int) ($_POST['id'] ?? 0);
        $nome      = trim($_POST['nome'] ?? '');
        $estado_id = (int) ($_POST['estado_id'] ?? 0);

        if ($nome === '' || $estado_id <= 0) {
            $mensagem = "Preencha o nome da cidade e escolha o estado.";
            $tipo = 'erro';
        } else {
            try {
                if ($id > 0) {
                    $stmt = $pdo->prepare("UPDATE cidades SET nome = ?, estado_id = ? WHERE id = ?");
                    $stmt->execute([$nome, $estado_id, $id]);
                    $mensagem = "Cidade alterada com sucesso!";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO cidades (nome, estado_id) VALUES (?, ?)");
                    $stmt->execute([$nome, $estado_id]);
                    $mensagem = "Cidade cadastrada com sucesso!";
                }
            } catch (PDOException $e) {
                $mensagem = "Erro ao salvar: essa cidade já existe nesse estado.";
                $tipo = 'erro';
            }
        }
    }
}

if (isset($_GET['editar_id'])) {
    $idEditar = (int) $_GET['editar_id'];
    if ($idEditar > 0) {
        $stmt = $pdo->prepare("SELECT id, nome, estado_id FROM cidades WHERE id = ?");
        $stmt->execute([$idEditar]);
        $cidadeEdicao = $stmt->fetch();
    }
}

$estados = $pdo->query("SELECT id, nome FROM estados ORDER BY nome ASC")->fetchAll();

$busca = trim($_GET['busca'] ?? '');
$stmt = $pdo->prepare(
    "SELECT c.id, c.nome, e.nome AS estado
     FROM cidades c
     INNER JOIN estados e ON e.id = c.estado_id
     WHERE c.nome LIKE ? OR e.nome LIKE ?
     ORDER BY c.nome ASC"
);
$stmt->execute(['%' . $busca . '%', '%' . $busca . '%']);
$lista = $stmt->fetchAll();

$titulo_pagina = 'Cidades';
include 'includes/topo.php';
?>

<div class="caixa">
    <h2><?= $cidadeEdicao ? 'Alterar cidade #' . (int) $cidadeEdicao['id'] : 'Nova cidade' ?></h2>
    <?php if (count($estados) === 0): ?>
        <p>Cadastre primeiro um estado em <a href="estados.php">Estados (UF)</a>.</p>
    <?php else: ?>
    <form method="POST" action="cidades.php">
        <input type="hidden" name="acao" value="salvar">
        <input type="hidden" name="id" value="<?= $cidadeEdicao ? (int) $cidadeEdicao['id'] : '' ?>">
        <div class="grade">
            <label>Nome da cidade:
                <input type="text" name="nome" maxlength="100" required
                       value="<?= $cidadeEdicao ? h($cidadeEdicao['nome']) : '' ?>">
            </label>
            <label>Estado:
                <select name="estado_id" required>
                    <option value="">Selecione...</option>
                    <?php foreach ($estados as $e): ?>
                        <option value="<?= (int) $e['id'] ?>"
                            <?= ($cidadeEdicao && $cidadeEdicao['estado_id'] == $e['id']) ? 'selected' : '' ?>>
                            <?= h($e['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <br>
        <button type="submit"><?= $cidadeEdicao ? 'Atualizar' : 'Cadastrar' ?></button>
        <?php if ($cidadeEdicao): ?>
            <a class="botao cinza" href="cidades.php">Cancelar edição</a>
        <?php endif; ?>
    </form>
    <?php endif; ?>
</div>

<form class="busca" method="GET" action="cidades.php">
    <input type="text" name="busca" placeholder="Pesquisar cidade ou estado..." value="<?= h($busca) ?>">
    <button type="submit">Pesquisar</button>
    <a class="botao cinza" href="cidades.php">Limpar</a>
</form>

<div class="rolagem">
<table>
    <thead><tr><th>Código</th><th>Cidade</th><th>Estado</th><th>Ações</th></tr></thead>
    <tbody>
    <?php foreach ($lista as $linha): ?>
        <tr>
            <td><?= (int) $linha['id'] ?></td>
            <td><?= h($linha['nome']) ?></td>
            <td><?= h($linha['estado']) ?></td>
            <td>
                <a class="botao pequeno" href="cidades.php?editar_id=<?= (int) $linha['id'] ?>">Editar</a>
                <form class="em-linha" method="POST" action="cidades.php"
                      onsubmit="return confirm('Deseja realmente excluir esta cidade?');">
                    <input type="hidden" name="acao" value="excluir">
                    <input type="hidden" name="id" value="<?= (int) $linha['id'] ?>">
                    <button type="submit" class="vermelho pequeno">Excluir</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (count($lista) === 0): ?>
        <tr><td colspan="4">Nenhuma cidade encontrada.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
</div>

<?php include 'includes/rodape.php'; ?>
