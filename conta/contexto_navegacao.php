<?php

/**
 * Reúne os dados de sessão e do carrinho usados na navegação da conta.
 *
 * @return array{
 *     logado: bool,
 *     nomeUtilizador: string,
 *     primeiroNome: string,
 *     inicial: string,
 *     tipoUtilizador: string,
 *     totalCarrinho: int
 * }
 */
function contexto_navegacao(PDO $pdo): array
{
    $logado = !empty($_SESSION['utilizador_id']);
    $nomeUtilizador = (string) ($_SESSION['utilizador_nome'] ?? '');
    $primeiroNome = $nomeUtilizador !== '' ? explode(' ', trim($nomeUtilizador))[0] : '';
    $inicial = $primeiroNome !== '' ? mb_strtoupper(mb_substr($primeiroNome, 0, 1)) : '';
    $tipoUtilizador = (string) ($_SESSION['utilizador_tipo'] ?? 'cliente');
    $totalCarrinho = 0;

    // Só consulta o carrinho quando existe um utilizador autenticado.
    if ($logado) {
        $stmt = $pdo->prepare(
            'SELECT COALESCE(SUM(ic.Quantidade), 0)
             FROM ItemCarrinho ic
             JOIN Carrinho c ON c.IDCarrinho = ic.IDCarrinho
             WHERE c.IDUtilizador = ?'
        );
        $stmt->execute([(int) $_SESSION['utilizador_id']]);
        $totalCarrinho = (int) $stmt->fetchColumn();
    }

    // Devolve um conjunto uniforme, incluindo valores vazios para sessões anónimas.
    return [
        'logado' => $logado,
        'nomeUtilizador' => $nomeUtilizador,
        'primeiroNome' => $primeiroNome,
        'inicial' => $inicial,
        'tipoUtilizador' => $tipoUtilizador,
        'totalCarrinho' => $totalCarrinho,
    ];
}
