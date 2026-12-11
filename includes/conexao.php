<?php
// Arquivo: includes/conexao.php
// Faz a conexão com o MySQL usando PDO. Todas as páginas usam este arquivo.

$host    = '127.0.0.1';
$banco   = 'sga_hospitalar';
$usuario = 'root';   // usuário padrão do XAMPP/Laragon
$senha   = '';       // senha padrão vazia no XAMPP

$dsn = "mysql:host=$host;dbname=$banco;charset=utf8mb4";

$opcoes = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $usuario, $senha, $opcoes);
} catch (PDOException $e) {
    error_log("Erro na conexão: " . $e->getMessage());
    die("Falha ao conectar ao banco de dados. Verifique se o MySQL está rodando.");
}
