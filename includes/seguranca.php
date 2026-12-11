<?php
// Arquivo: includes/seguranca.php
// [NF006] Permissões por perfil e [NF007] logoff automático após 5 minutos.

session_start();

$tempo_limite = 300; // 5 minutos = 300 segundos

if (isset($_SESSION['funcionario_id'])) {
    if (isset($_SESSION['ultimo_acesso']) && (time() - $_SESSION['ultimo_acesso']) > $tempo_limite) {
        session_unset();
        session_destroy();
        header('Location: index.php?erro=tempo');
        exit;
    }
    $_SESSION['ultimo_acesso'] = time(); // renova o relógio a cada página aberta
}

// Escreve texto na tela com segurança (evita XSS)
function h($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

// Só deixa entrar quem fez login
function exigir_login() {
    if (!isset($_SESSION['funcionario_id'])) {
        header('Location: index.php');
        exit;
    }
}

// Só deixa entrar quem tem um dos perfis da lista
// Perfis: Administrador, Recepcionista, Enfermeiro, Médico
function exigir_perfil($perfis_permitidos) {
    exigir_login();
    if (!in_array($_SESSION['perfil'], $perfis_permitidos)) {
        header('Location: painel.php?erro=permissao');
        exit;
    }
}
