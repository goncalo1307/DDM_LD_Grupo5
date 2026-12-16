<?php
// Inicia a sessão e cria a ligação partilhada à base de dados.

session_start();

$host = 'localhost';
$bd   = 'o_cantinho';
$user = 'root';
$pass = '';             

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$bd;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    exit('Erro ao ligar à base de dados.');
}

// Centraliza o escape de texto para evitar que conteúdo dinâmico seja interpretado como HTML.
function e(?string $texto): string {
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

// Cria e valida o token CSRF associado à sessão, usado nos formulários enviados por POST.
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valido(): bool {
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

// Gera o campo oculto que transporta o token CSRF nos formulários.
function csrf_input(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}