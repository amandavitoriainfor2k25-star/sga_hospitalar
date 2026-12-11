<?php
// Arquivo: backup.php
// [NF003] Cópia de segurança do banco. Deve ser executado a cada 2 horas pelo agendador do sistema
// (cron no Linux ou Agendador de Tarefas no Windows). Cada cópia fica numa pasta com data e hora.
// Só funciona pelo terminal, nunca pelo navegador.

if (php_sapi_name() !== 'cli') {
    die('Este arquivo só pode ser executado pelo terminal.');
}

$usuario = 'root';
$senha   = '';
$banco   = 'sga_hospitalar';

// No XAMPP/Windows use o caminho completo, por exemplo: 'C:\\xampp\\mysql\\bin\\mysqldump.exe'
$mysqldump = 'mysqldump';

$pasta = __DIR__ . '/backup/' . date('Y-m-d_H-i-s');   // ex: backup/2026-11-08_14-00-00
if (!mkdir($pasta, 0755, true)) {
    die("Não foi possível criar a pasta de backup.\n");
}

$arquivo = $pasta . '/' . $banco . '.sql';
$comando = $mysqldump . ' -u ' . escapeshellarg($usuario)
         . ($senha !== '' ? ' -p' . escapeshellarg($senha) : '')
         . ' ' . escapeshellarg($banco) . ' > ' . escapeshellarg($arquivo);

exec($comando, $saida, $resultado);

if ($resultado === 0) {
    echo "Backup criado em: $arquivo\n";
} else {
    echo "Erro ao criar o backup. Confira o caminho do mysqldump.\n";
}
