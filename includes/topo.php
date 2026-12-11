<?php
// Arquivo: includes/topo.php
// Cabeçalho + menu fixo à esquerda. Cada perfil vê só o seu menu [NF006].
// A página que inclui este arquivo deve definir a variável $titulo_pagina.
$perfil = $_SESSION['perfil'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="305;url=index.php?erro=tempo">
    <title><?= h($titulo_pagina) ?> - SGA Hospitalar</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body class="sistema">

<header class="cabecalho">
    <div class="cabecalho-nome">
        <strong>Hospital e Maternidade</strong>
        <span>Antonina Aderaldo Castelo</span>
    </div>
    <div class="cabecalho-usuario">
        <?= h($_SESSION['nome']) ?> (<?= h($perfil) ?>) |
        <a href="sair.php">Sair</a>
    </div>
</header>

<nav class="menu">
    <a href="painel.php">Início</a>

    <?php if ($perfil === 'Administrador'): ?>
        <a href="funcionarios.php">Funcionários</a>
        <a href="cargos.php">Cargos</a>
        <a href="riscos.php">Riscos</a>
        <a href="estados_civis.php">Estados Civis</a>
        <a href="estados.php">Estados (UF)</a>
        <a href="cidades.php">Cidades</a>
    <?php endif; ?>

    <?php if ($perfil === 'Recepcionista'): ?>
        <a href="pacientes.php">Pacientes</a>
        <a href="atendimentos.php">Abrir Atendimento</a>
    <?php endif; ?>

    <?php if ($perfil === 'Enfermeiro'): ?>
        <a href="triagem.php">Fila da Triagem</a>
        <a href="historico.php">Histórico do Paciente</a>
    <?php endif; ?>

    <?php if ($perfil === 'Médico'): ?>
        <a href="consulta.php">Fila da Consulta</a>
        <a href="historico.php">Histórico do Paciente</a>
    <?php endif; ?>

    <a href="sair.php">Sair</a>
</nav>

<main class="conteudo">
    <h1><?= h($titulo_pagina) ?></h1>
    <?php if (!empty($mensagem)): ?>
        <p class="mensagem <?= ($tipo ?? 'sucesso') === 'erro' ? 'erro' : 'sucesso' ?>"><?= h($mensagem) ?></p>
    <?php endif; ?>
