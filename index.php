<?php
// Arquivo: index.php
// Página inicial = tela de login (igual à imagem de referência).
// [NF005] senha conferida com password_verify  [NF002] limite de 32 caracteres e alerta visual de erro

require_once 'includes/conexao.php';
require_once 'includes/seguranca.php';

// Se já está logado, vai direto para o painel
if (isset($_SESSION['funcionario_id'])) {
    header('Location: painel.php');
    exit;
}

$erro = '';

if (isset($_GET['erro']) && $_GET['erro'] === 'tempo') {
    $erro = 'Sua sessão expirou por inatividade. Entre novamente.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($email === '' || $senha === '') {
        $erro = 'Preencha o e-mail e a senha.';
    } else {
        $stmt = $pdo->prepare(
            "SELECT f.id, f.nome, f.senha, f.status, c.nome AS cargo
             FROM funcionarios f
             INNER JOIN cargos c ON c.id = f.cargo_id
             WHERE f.email = ?"
        );
        $stmt->execute([$email]);
        $funcionario = $stmt->fetch();

        if (!$funcionario || !password_verify($senha, $funcionario['senha'])) {
            $erro = 'E-mail ou senha incorretos.';
        } elseif ($funcionario['status'] !== 'Ativo') {
            $erro = 'Funcionário inativo. Procure o administrador.';
        } else {
            session_regenerate_id(true);
            $_SESSION['funcionario_id'] = $funcionario['id'];
            $_SESSION['nome']           = $funcionario['nome'];
            $_SESSION['perfil']         = $funcionario['cargo'];
            $_SESSION['ultimo_acesso']  = time();
            header('Location: painel.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Entrar no sistema - SGA Hospitalar</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body class="pagina-login">

<header class="login-topo">
    <svg class="login-cruz" viewBox="0 0 100 100" aria-hidden="true">
        <path d="M36 6 H64 Q68 6 68 10 V32 H90 Q94 32 94 36 V64 Q94 68 90 68 H68 V90 Q68 94 64 94 H36 Q32 94 32 90 V68 H10 Q6 68 6 64 V36 Q6 32 10 32 H32 V10 Q32 6 36 6 Z"
              fill="none" stroke="#e05cb8" stroke-width="7" stroke-linejoin="round"/>
    </svg>
    <div class="login-nome">
        <h2>Hospital e Maternidade</h2>
        <p>Antonina Aderaldo Castelo</p>
    </div>
</header>

<main class="login-meio">
    <section class="login-caixa">
        <h1>Entrar no sistema</h1>

        <?php if ($erro !== ''): ?>
            <p class="login-erro"><?= h($erro) ?></p>
        <?php endif; ?>

        <form method="POST" action="index.php">
            <label for="email">E-mail</label>
            <div class="login-campo">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="11" fill="none" stroke="#86105e" stroke-width="1"/>
                    <rect x="5" y="8" width="14" height="9" fill="none" stroke="#86105e" stroke-width="1"/>
                    <path d="M5 8 L12 13.5 L19 8 M5 17 L10.5 12 M19 17 L13.5 12" fill="none" stroke="#86105e" stroke-width="1"/>
                </svg>
                <input type="email" id="email" name="email" maxlength="32" required
                       value="<?= h($_POST['email'] ?? '') ?>">
            </div>

            <label for="senha">Senha</label>
            <div class="login-campo">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="11" fill="none" stroke="#a04d82" stroke-width="1.2"/>
                    <path d="M9 11 V9 A3 3 0 0 1 15 9 V11" fill="none" stroke="#a04d82" stroke-width="1.6"/>
                    <rect x="8" y="11" width="8" height="6.5" rx="1" fill="#a04d82"/>
                </svg>
                <input type="password" id="senha" name="senha" maxlength="32" required>
            </div>

            <div class="login-botao">
                <button type="submit">Entrar</button>
            </div>
        </form>
    </section>
</main>

<footer class="login-rodape">Sistema de Gerenciamento de Atendimento</footer>

</body>
</html>
