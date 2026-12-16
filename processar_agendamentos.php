<?php
// Este processo é uma tarefa de linha de comandos e não pode ser executado pelo navegador.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/conta/ligacao.php';
require __DIR__ . '/conta/listas_compras.php';
require __DIR__ . '/conta/agendamento_compras.php';

agendamentos_compras_preparar($pdo);

// Processar os agendamentos do dia e mostrar um resumo adequado ao registo da tarefa.
try {
    $resultado = agendamentos_processar($pdo, date('Y-m-d'));
    printf(
        "Agendamentos processados. Renovadas automaticamente: %d; a aguardar aprovacao: %d; ignoradas: %d.%s",
        $resultado['renovadas_automaticamente'],
        $resultado['aguardam_aprovacao'],
        $resultado['ignoradas'],
        PHP_EOL
    );
} catch (Throwable $erro) {
    fwrite(STDERR, $erro->getMessage() . PHP_EOL);
    exit(1);
}
