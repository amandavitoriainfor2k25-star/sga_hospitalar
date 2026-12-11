<?php
// Arquivo: painel.php
// Tela inicial depois do login. Mostra atalhos de acordo com o perfil.
require_once 'includes/conexao.php';
require_once 'includes/seguranca.php';
exigir_login();

$titulo_pagina = 'Painel Inicial';
$mensagem = '';
$tipo = 'erro';
if (isset($_GET['erro']) && $_GET['erro'] === 'permissao') {
    $mensagem = 'Você não tem permissão para acessar essa página.';
}

include 'includes/topo.php';
?>

<div class="caixa">
    <p>Bem-vindo(a), <strong><?= h($_SESSION['nome']) ?></strong>! Seu perfil é <strong><?= h($_SESSION['perfil']) ?></strong>.</p>
    <p>Por segurança, a sessão é encerrada depois de 5 minutos sem uso.</p>
</div>

<div class="painel-cartoes">
    <?php if ($_SESSION['perfil'] === 'Administrador'): ?>
        <a href="funcionarios.php">Funcionários</a>
        <a href="cargos.php">Cargos</a>
        <a href="riscos.php">Riscos</a>
        <a href="estados_civis.php">Estados Civis</a>
        <a href="estados.php">Estados (UF)</a>
        <a href="cidades.php">Cidades</a>
    <?php elseif ($_SESSION['perfil'] === 'Recepcionista'): ?>
        <a href="pacientes.php">Cadastro de Pacientes</a>
        <a href="atendimentos.php">Abrir Atendimento</a>
    <?php elseif ($_SESSION['perfil'] === 'Enfermeiro'): ?>
        <a href="triagem.php">Pacientes aguardando triagem</a>
        <a href="historico.php">Histórico do Paciente</a>
    <?php elseif ($_SESSION['perfil'] === 'Médico'): ?>
        <a href="consulta.php">Pacientes aguardando consulta</a>
        <a href="historico.php">Histórico do Paciente</a>
    <?php endif; ?>
</div>

<?php include 'includes/rodape.php'; ?>
