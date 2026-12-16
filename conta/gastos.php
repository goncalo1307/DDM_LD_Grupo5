<?php

// Garante que a coluna opcional do limite de compra existe antes de ser utilizada.
function gastos_limite_preparar(PDO $pdo): void {
    static $preparada = false;
    if ($preparada) {
        return;
    }

    $stmt = $pdo->query("SHOW COLUMNS FROM Utilizador LIKE 'LimiteCompra'");
    if (!$stmt->fetch()) {
        $pdo->exec('ALTER TABLE Utilizador ADD LimiteCompra DECIMAL(10,2) DEFAULT NULL AFTER NIF');
    }
    $preparada = true;
}

// Compara valores em cêntimos para evitar diferenças de arredondamento em números decimais.
function gastos_limite_excedido(float $total, ?float $limite): bool {
    return $limite !== null
        && (int) round($total * 100) > (int) round($limite * 100);
}

// Evita que valores exportados para CSV sejam interpretados como fórmulas por uma folha de cálculo.
function gastos_csv_texto_seguro(string $valor): string {
    return preg_match('/^[\t\r\n ]*[=+\-@]/', $valor) ? "'" . $valor : $valor;
}

// Calcula os limites do período anterior completo, semanal ou mensal.
function gastos_intervalo_anterior(string $periodo): array {
    $hoje = new DateTimeImmutable('today');
    if ($periodo === 'semanal') {
        $diasDesdeSegunda = (int) $hoje->format('N') - 1;
        $fim = $diasDesdeSegunda === 0
            ? $hoje
            : $hoje->modify('-' . $diasDesdeSegunda . ' days');
        $inicio = $fim->modify('-7 days');
    } else {
        $fim = $hoje->modify('first day of this month');
        $inicio = $fim->modify('-1 month');
    }

    return [
        'inicio' => $inicio->format('Y-m-d'),
        'fim' => $fim->format('Y-m-d'),
    ];
}

// Reúne a média de períodos anteriores, o total atual e as compras recentes do utilizador.
function gastos_compras_resumo(PDO $pdo, int $idUtilizador, string $periodo): array {
    $agrupamento = $periodo === 'semanal'
        ? 'YEARWEEK(DataCriacao, 3)'
        : 'YEAR(DataCriacao), MONTH(DataCriacao)';
    $periodoAnterior = $periodo === 'semanal'
        ? 'YEARWEEK(DataCriacao, 3) < YEARWEEK(CURDATE(), 3)'
        : 'DataCriacao < DATE_FORMAT(CURDATE(), \'%Y-%m-01\')';
    $periodoAtual = $periodo === 'semanal'
        ? 'YEARWEEK(DataCriacao, 3) = YEARWEEK(CURDATE(), 3)'
        : 'YEAR(DataCriacao) = YEAR(CURDATE()) AND MONTH(DataCriacao) = MONTH(CURDATE())';

    // Calcula a média por semana ou mês, excluindo o período em curso.
    $stmt = $pdo->prepare(
        'SELECT COALESCE(AVG(periodos.Total), 0) AS Media, COUNT(*) AS TotalPeriodos
         FROM (
             SELECT SUM(Total) AS Total
             FROM encomenda
             WHERE IDUtilizador = ? AND EstadoPagamento = \'pago\' AND Estado = \'entregue\'
               AND ' . $periodoAnterior . '
             GROUP BY ' . $agrupamento . '
         ) AS periodos'
    );
    $stmt->execute([$idUtilizador]);
    $comparacao = $stmt->fetch();

    // Soma as compras entregues e pagas no período atual.
    $stmt = $pdo->prepare(
        'SELECT COALESCE(SUM(Total), 0)
         FROM encomenda
         WHERE IDUtilizador = ? AND EstadoPagamento = \'pago\' AND Estado = \'entregue\'
           AND ' . $periodoAtual
    );
    $stmt->execute([$idUtilizador]);
    $totalPeriodoAtual = (float) $stmt->fetchColumn();

    // Obtém os totais históricos e as cinco compras mais recentes para o resumo.
    $stmt = $pdo->prepare(
        'SELECT COALESCE(SUM(Total), 0) AS TotalGasto, COUNT(*) AS TotalCompras
         FROM encomenda
         WHERE IDUtilizador = ? AND EstadoPagamento = \'pago\' AND Estado = \'entregue\''
    );
    $stmt->execute([$idUtilizador]);
    $totais = $stmt->fetch();

    $stmt = $pdo->prepare(
        'SELECT NumeroEncomenda AS ReferenciaCompra, Total AS ValorTotal, DataCriacao AS DataCompra
         FROM encomenda
         WHERE IDUtilizador = ? AND EstadoPagamento = \'pago\' AND Estado = \'entregue\'
         ORDER BY DataCriacao DESC, IDEncomenda DESC
         LIMIT 5'
    );
    $stmt->execute([$idUtilizador]);

    return [
        'media' => (float) $comparacao['Media'],
        'periodos_comparacao' => (int) $comparacao['TotalPeriodos'],
        'total_periodo_atual' => $totalPeriodoAtual,
        'total' => (float) $totais['TotalGasto'],
        'compras' => (int) $totais['TotalCompras'],
        'recentes' => $stmt->fetchAll(),
    ];
}

// Agrupa o histórico por semana ou mês dentro do intervalo solicitado.
function gastos_compras_periodos(
    PDO $pdo,
    int $idUtilizador,
    string $periodo,
    string $inicio,
    string $fim
): array {
    if ($periodo === 'semanal') {
        $periodoSql = "CONCAT(FLOOR(YEARWEEK(DataCriacao, 3) / 100), '-W', LPAD(MOD(YEARWEEK(DataCriacao, 3), 100), 2, '0'))";
        $agrupamento = 'YEARWEEK(DataCriacao, 3)';
    } else {
        $periodoSql = "DATE_FORMAT(DataCriacao, '%Y-%m')";
        $agrupamento = 'YEAR(DataCriacao), MONTH(DataCriacao)';
    }

    $stmt = $pdo->prepare(
        'SELECT ' . $periodoSql . ' AS Periodo, SUM(Total) AS TotalGasto, COUNT(*) AS TotalCompras
         FROM encomenda
         WHERE IDUtilizador = ? AND EstadoPagamento = \'pago\' AND Estado = \'entregue\'
           AND DataCriacao >= ? AND DataCriacao < ?
         GROUP BY ' . $agrupamento . '
         ORDER BY MAX(DataCriacao) DESC'
    );
    $stmt->execute([$idUtilizador, $inicio, $fim]);

    return $stmt->fetchAll();
}

// Devolve o detalhe das encomendas e respetivos artigos para consulta ou exportação.
function gastos_compras_detalhe(
    PDO $pdo,
    int $idUtilizador,
    string $periodo,
    string $inicio,
    string $fim
): array {
    if ($periodo === 'semanal') {
        $periodoSql = "CONCAT(FLOOR(YEARWEEK(e.DataCriacao, 3) / 100), '-W', LPAD(MOD(YEARWEEK(e.DataCriacao, 3), 100), 2, '0'))";
    } else {
        $periodoSql = "DATE_FORMAT(e.DataCriacao, '%Y-%m')";
    }

    $stmt = $pdo->prepare(
        'SELECT ' . $periodoSql . ' AS Periodo,
                e.NumeroEncomenda, e.DataCriacao, e.DataPagamento, e.Estado,
                e.EstadoPagamento, e.MetodoPagamento, e.DataEntregaPrevista, e.DataEntrega,
                e.Subtotal, e.CustoEnvio, e.Total,
                ie.SKU, ie.NomeProduto, ie.Quantidade, ie.PrecoUnitario, ie.TaxaIVA,
                ROUND(ie.Quantidade * ie.PrecoUnitario, 2) AS TotalLinha
         FROM Encomenda e
         LEFT JOIN ItemEncomenda ie ON ie.IDEncomenda = e.IDEncomenda
         WHERE e.IDUtilizador = ? AND e.EstadoPagamento = \'pago\' AND e.Estado = \'entregue\'
           AND e.DataCriacao >= ? AND e.DataCriacao < ?
         ORDER BY e.DataCriacao DESC, e.IDEncomenda DESC, ie.IDItemEncomenda'
    );
    $stmt->execute([$idUtilizador, $inicio, $fim]);

    return $stmt->fetchAll();
}
