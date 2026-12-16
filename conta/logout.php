<?php
// Inicia a sessão para poder limpar todos os dados de autenticação.
session_start();

// Remove os dados guardados na sessão antes de a encerrar.
$_SESSION = [];

// Invalida também o cookie da sessão no navegador, quando este está ativo.
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

// Termina a sessão e encaminha o utilizador de volta à loja.
session_destroy();

header('Location: ../index.php');
exit;