<?php
// Arquivo: sair.php - encerra a sessão (logoff)
session_start();
session_unset();
session_destroy();
header('Location: index.php');
exit;
