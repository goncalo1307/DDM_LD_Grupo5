<?php
require __DIR__ . '/ligacao.php';
require __DIR__ . '/gastos.php';
require __DIR__ . '/listas_compras.php';
require __DIR__ . '/agendamento_compras.php';
$indicativosTelefone = require __DIR__ . '/indicativos.php';

// Restringe a página a utilizadores com uma sessão autenticada.
if (empty($_SESSION['utilizador_id'])) {
    header('Location: conta.php');
    exit;
}

gastos_limite_preparar($pdo);
$id = (int) $_SESSION['utilizador_id'];

// Carrega os dados da conta e termina a sessão se o utilizador já não estiver ativo.
$stmt = $pdo->prepare('SELECT * FROM Utilizador WHERE IDUtilizador = ? AND Ativo = 1');
$stmt->execute([$id]);
$u = $stmt->fetch();
if (!$u) {
    header('Location: logout.php');
    exit;
}
if ($u['Tipo'] === 'funcionario') {
    header('Location: ../admin.php#encomendas');
    exit;
}

agendamentos_compras_preparar($pdo);
// Reúne alertas e estados das compras agendadas apresentados no perfil.
$stmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM AgendamentoCompra
     WHERE IDUtilizador = ? AND Estado = \'aguardar_confirmacao\''
);
$stmt->execute([$id]);
$agendamentosAConfirmar = (int) $stmt->fetchColumn();
$stmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM AgendamentoCompra
     WHERE IDUtilizador = ? AND Estado = \'aguardar_aprovacao\''
);
$stmt->execute([$id]);
$agendamentosAprovar = (int) $stmt->fetchColumn();
$stmt = $pdo->prepare(
    'SELECT l.Nome, a.UltimoResultado
     FROM AgendamentoCompra a
     JOIN ListaCompra l ON l.IDListaCompra = a.IDListaCompra
     WHERE a.IDUtilizador = ? AND a.Estado = \'ativo\'
       AND a.NumeroUltimaEncomenda IS NULL AND a.UltimoResultado IS NOT NULL
       AND a.UltimoResultado <> \'Agendamento atualizado.\'
       AND a.UltimoResultado <> \'Cliente optou por não comprar nesta ocorrência.\'
     ORDER BY a.DataUltimaExecucao DESC'
);
$stmt->execute([$id]);
$agendamentosComAviso = $stmt->fetchAll();
$stmt = $pdo->prepare(
    'SELECT a.IDAgendamento, a.Frequencia, a.DataProxima, a.Estado, a.UltimoResultado,
            l.Nome AS NomeLista
     FROM AgendamentoCompra a
     JOIN ListaCompra l ON l.IDListaCompra = a.IDListaCompra
     WHERE a.IDUtilizador = ?
     ORDER BY FIELD(a.Estado, \'aguardar_aprovacao\', \'aguardar_confirmacao\', \'ativo\', \'cancelado\'),
              a.DataProxima, a.IDAgendamento DESC'
);
$stmt->execute([$id]);
$agendamentosUtilizador = $stmt->fetchAll();
$agendamentosEmCurso = 0;
// Conta apenas os agendamentos que ainda não foram cancelados.
foreach ($agendamentosUtilizador as $agendamentoUtilizador) {
    if ($agendamentoUtilizador['Estado'] !== 'cancelado') {
        $agendamentosEmCurso++;
    }
}

$periodoGastos = isset($_GET['periodo']) && $_GET['periodo'] === 'semanal' ? 'semanal' : 'mensal';
// Quando pedido, envia um CSV com o resumo e as linhas das compras do período anterior.
if (isset($_GET['exportar_gastos']) && $_GET['exportar_gastos'] === '1') {
    $intervaloExportacao = gastos_intervalo_anterior($periodoGastos);
    $periodosGastos = gastos_compras_periodos(
        $pdo,
        $id,
        $periodoGastos,
        $intervaloExportacao['inicio'],
        $intervaloExportacao['fim']
    );
    $detalhesGastos = gastos_compras_detalhe(
        $pdo,
        $id,
        $periodoGastos,
        $intervaloExportacao['inicio'],
        $intervaloExportacao['fim']
    );
    $nomePeriodo = $periodoGastos === 'semanal' ? 'semanais' : 'mensais';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="gastos-' . $nomePeriodo . '-detalhados.csv"');

    $ficheiro = fopen('php://output', 'w');
    if ($ficheiro === false) {
        throw new RuntimeException('Não foi possível gerar o ficheiro CSV.');
    }

    fwrite($ficheiro, "\xEF\xBB\xBF");
    fputcsv($ficheiro, [
        'Tipo de registo',
        'Período',
        'Número de compras no período',
        'Total gasto no período (€)',
        'Referência',
        'Data da encomenda',
        'Data do pagamento',
        'Estado da encomenda',
        'Estado do pagamento',
        'Método de pagamento',
        'Entrega prevista',
        'Data da entrega',
        'Subtotal (€)',
        'Portes (€)',
        'Total da encomenda (€)',
        'SKU',
        'Produto',
        'Quantidade',
        'Preço unitário (€)',
        'IVA (%)',
        'Total da linha (€)',
    ], ';', '"', '\\');
    // Escreve primeiro os totais por período e depois o detalhe de cada artigo.
    foreach ($periodosGastos as $periodoGasto) {
        $linhaResumo = [
            'Resumo',
            $periodoGasto['Periodo'],
            (int) $periodoGasto['TotalCompras'],
            number_format((float) $periodoGasto['TotalGasto'], 2, '.', ''),
        ];
        fputcsv($ficheiro, array_pad($linhaResumo, 21, ''), ';', '"', '\\');
    }
    foreach ($detalhesGastos as $detalhe) {
        fputcsv($ficheiro, [
            'Artigo',
            $detalhe['Periodo'],
            '',
            '',
            gastos_csv_texto_seguro((string) $detalhe['NumeroEncomenda']),
            $detalhe['DataCriacao'],
            $detalhe['DataPagamento'] ?? '',
            $detalhe['Estado'],
            $detalhe['EstadoPagamento'],
            $detalhe['MetodoPagamento'],
            $detalhe['DataEntregaPrevista'] ?? '',
            $detalhe['DataEntrega'] ?? '',
            number_format((float) $detalhe['Subtotal'], 2, '.', ''),
            number_format((float) $detalhe['CustoEnvio'], 2, '.', ''),
            number_format((float) $detalhe['Total'], 2, '.', ''),
            gastos_csv_texto_seguro((string) ($detalhe['SKU'] ?? '')),
            gastos_csv_texto_seguro((string) ($detalhe['NomeProduto'] ?? '')),
            $detalhe['Quantidade'] ?? '',
            $detalhe['PrecoUnitario'] !== null
                ? number_format((float) $detalhe['PrecoUnitario'], 2, '.', '')
                : '',
            $detalhe['TaxaIVA'] ?? '',
            $detalhe['TotalLinha'] !== null
                ? number_format((float) $detalhe['TotalLinha'], 2, '.', '')
                : '',
        ], ';', '"', '\\');
    }
    fclose($ficheiro);
    exit;
}
$resumoGastos = gastos_compras_resumo($pdo, $id, $periodoGastos);

// Prepara erros e valores iniciais para os formulários do perfil.
$erros = ['dados' => [], 'password' => [], 'morada' => []];

// Preenche os formulários com os dados guardados, prontos a serem substituídos após validação.
$v = [
    'nome'           => $u['Nome'],
    'username'       => $u['Username'],
    'email'          => $u['Email'],
    'telemovel'      => $u['Telemovel'] ?? '',
    'nif'            => $u['NIF'] ?? '',
    'dataNascimento' => $u['DataNascimento'] ?? '',
];

$m = [
    'designacao' => '', 'destinatario' => $u['Nome'], 'telemovel' => $u['Telemovel'] ?? '',
    'pais' => 'Portugal', 'distrito' => '', 'concelho' => '', 'rua' => '',
    'numero_porta' => '', 'numero_lote' => '', 'codigo_postal' => '', 'localidade' => '',
    'predefinida' => false,
];
$indicativoMorada = 'pt';

$mensagens = [
    'dados'           => 'Dados atualizados com sucesso.',
    'password'        => 'Password alterada com sucesso.',
    'morada'          => 'Morada adicionada com sucesso.',
    'morada_default'  => 'Morada predefinida atualizada.',
    'morada_removida' => 'Morada removida.',
    'limite_compra'   => 'Limite de despesa por encomenda atualizado.',
];
$ok = $mensagens[$_GET['ok'] ?? ''] ?? '';
$erroLimiteCompra = '';
$limiteCompraForm = $u['LimiteCompra'] === null ? '' : (string) $u['LimiteCompra'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    // Verifica o token antes de executar qualquer alteração à conta.
    if (!csrf_valido()) {
        if ($acao === 'limite_compra') {
            $erroLimiteCompra = 'Pedido inválido. Atualize a página e tente novamente.';
        } else {
            $erros['dados'][] = 'Pedido inválido. Atualize a página e tente novamente.';
        }
        $acao = '';
    }

    // Guarda ou desativa o limite de despesa por encomenda.
    if ($acao === 'limite_compra') {
        $limiteSubmetido = isset($_POST['limite_compra']) && is_string($_POST['limite_compra'])
            ? trim($_POST['limite_compra'])
            : '';
        $limiteCompraForm = $limiteSubmetido;
        if ($limiteSubmetido !== '' && !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $limiteSubmetido)) {
            $erroLimiteCompra = 'Indique um valor entre 0 e 99 999 999,99 €, com no máximo duas casas decimais.';
        } else {
            $pdo->prepare(
                'UPDATE Utilizador SET LimiteCompra = ?, DataAlterado = NOW() WHERE IDUtilizador = ?'
            )->execute([
                $limiteSubmetido !== '' ? number_format((float) $limiteSubmetido, 2, '.', '') : null,
                $id,
            ]);
            header('Location: perfil.php?ok=limite_compra#gastos');
            exit;
        }
    }

    /* ---------- Atualizar dados pessoais ---------- */
    if ($acao === 'dados') {
        $v['nome']           = trim($_POST['nome'] ?? '');
        $v['username']       = trim($_POST['username'] ?? '');
        $v['email']          = mb_strtolower(trim($_POST['email'] ?? ''));
        $v['telemovel']      = trim($_POST['telemovel'] ?? '');
        $v['nif']            = trim($_POST['nif'] ?? '');
        $v['dataNascimento'] = trim($_POST['dataNascimento'] ?? '');
        $e = &$erros['dados'];

        if ($v['nome'] === '' || mb_strlen($v['nome']) > 100) $e[] = 'Indique um nome válido (máx. 100 caracteres).';
        if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $v['username'])) $e[] = 'O username deve ter 3 a 50 caracteres (letras, números, _ e .).';
        if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($v['email']) > 255) $e[] = 'Indique um email válido.';
        if ($v['telemovel'] !== '' && !preg_match('/^\+?[0-9 ]{9,20}$/', $v['telemovel'])) $e[] = 'Telemóvel inválido.';
        if ($v['nif'] !== '' && !preg_match('/^\d{9}$/', $v['nif'])) $e[] = 'O NIF deve ter 9 dígitos.';
        if ($v['dataNascimento'] !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $v['dataNascimento']);
            if (!$d || $d->format('Y-m-d') !== $v['dataNascimento'] || $d > new DateTime('today')) $e[] = 'Data de nascimento inválida.';
        }

        // Confirma que o nome de utilizador e o email não pertencem a outra conta.
        if (!$e) {
            $stmt = $pdo->prepare('SELECT Username, Email FROM Utilizador WHERE (Username = ? OR Email = ?) AND IDUtilizador <> ?');
            $stmt->execute([$v['username'], $v['email'], $id]);
            foreach ($stmt->fetchAll() as $linha) {
                if (strcasecmp($linha['Username'], $v['username']) === 0) $e[] = 'Esse username já está em uso.';
                if (strcasecmp($linha['Email'], $v['email']) === 0)       $e[] = 'Esse email já tem conta.';
            }
            $e = array_values(array_unique($e));
        }

        // Atualiza a conta e a sessão apenas depois de todas as validações passarem.
        if (!$e) {
            // Se o email mudar, a verificação deixa de ser válida.
            $emailVerificado = strcasecmp($v['email'], $u['Email']) === 0 ? (int) $u['EmailVerificado'] : 0;

            try {
                $pdo->prepare(
                    'UPDATE Utilizador
                     SET Nome = ?, Username = ?, Email = ?, Telemovel = ?, NIF = ?, DataNascimento = ?,
                         EmailVerificado = ?, DataAlterado = NOW()
                     WHERE IDUtilizador = ?'
                )->execute([
                    $v['nome'], $v['username'], $v['email'],
                    $v['telemovel']      !== '' ? $v['telemovel']      : null,
                    $v['nif']            !== '' ? $v['nif']            : null,
                    $v['dataNascimento'] !== '' ? $v['dataNascimento'] : null,
                    $emailVerificado, $id,
                ]);

                $_SESSION['utilizador_nome']     = $v['nome'];
                $_SESSION['utilizador_username'] = $v['username'];

                header('Location: perfil.php?ok=dados');
                exit;
            } catch (PDOException $ex) {
                $e[] = $ex->getCode() === '23000' ? 'Username ou email já registado.' : 'Não foi possível guardar. Tente novamente.';
            }
        }
        unset($e);
    }

    /* ---------- Alterar palavra-passe ---------- */
    if ($acao === 'password') {
        $atual    = $_POST['password_atual'] ?? '';
        $nova     = $_POST['password_nova'] ?? '';
        $confirma = $_POST['password_confirma'] ?? '';
        $e = &$erros['password'];

        if (!password_verify($atual, $u['PasswordHash'])) $e[] = 'A password atual está incorreta.';
        if (strlen($nova) < 8)       $e[] = 'A nova password deve ter pelo menos 8 caracteres.';
        elseif (strlen($nova) > 72)  $e[] = 'A nova password não pode ter mais de 72 caracteres.';
        if ($nova !== $confirma)     $e[] = 'As passwords novas não coincidem.';
        if (!$e && $nova === $atual) $e[] = 'A nova password tem de ser diferente da atual.';

        if (!$e) {
            $pdo->prepare('UPDATE Utilizador SET PasswordHash = ?, DataAlterado = NOW() WHERE IDUtilizador = ?')
                ->execute([password_hash($nova, PASSWORD_DEFAULT), $id]);
            session_regenerate_id(true);
            header('Location: perfil.php?ok=password');
            exit;
        }
        unset($e);
    }

    /* ---------- Adicionar morada ---------- */
    if ($acao === 'morada_add') {
        $m = [
            'designacao'    => trim($_POST['designacao'] ?? ''),
            'destinatario'  => trim($_POST['destinatario'] ?? ''),
            'telemovel'     => trim($_POST['m_telemovel'] ?? ''),
            'pais'          => trim($_POST['pais'] ?? ''),
            'distrito'      => trim($_POST['distrito'] ?? ''),
            'concelho'      => trim($_POST['concelho'] ?? ''),
            'rua'           => trim($_POST['rua'] ?? ''),
            'numero_porta'  => trim($_POST['numero_porta'] ?? ''),
            'numero_lote'   => trim($_POST['numero_lote'] ?? ''),
            'codigo_postal' => trim($_POST['codigo_postal'] ?? ''),
            'localidade'    => trim($_POST['localidade'] ?? ''),
            'predefinida'   => !empty($_POST['predefinida']),
        ];
        $e = &$erros['morada'];
        $indicativoMorada = isset($_POST['m_indicativo']) && is_string($_POST['m_indicativo'])
            ? $_POST['m_indicativo']
            : '';
        $telefoneMorada = null;

        // Regras comuns dos campos: chave, etiqueta, tamanho máximo e obrigatoriedade.
        $regras = [
            ['designacao',   'Designação',            50,  true],
            ['destinatario', 'Nome do destinatário',  100, true],
            ['telemovel',    'Telemóvel',             20,  false],
            ['pais',         'País',                  60,  true],
            ['distrito',     'Distrito',              60,  true],
            ['concelho',     'Concelho/Região',       60,  true],
            ['rua',          'Rua',                   150, true],
            ['numero_porta', 'Nº de porta',           10,  true],
            ['numero_lote',  'Lote/Andar',            30,  false],
            ['localidade',   'Localidade',            80,  true],
        ];
        foreach ($regras as [$k, $etiqueta, $max, $obrig]) {
            if ($obrig && $m[$k] === '') $e[] = "$etiqueta é obrigatório.";
            elseif (mb_strlen($m[$k]) > $max) $e[] = "$etiqueta não pode ter mais de $max caracteres.";
        }
        if (!preg_match('/^\d{4}-\d{3}$/', $m['codigo_postal'])) $e[] = 'Código postal inválido (formato 0000-000).';
        $configTelefoneMorada = $indicativosTelefone[$indicativoMorada] ?? null;
        if ($configTelefoneMorada === null) {
            $e[] = 'Selecione um indicativo telefónico válido.';
        } elseif ($m['telemovel'] !== '') {
            if (!preg_match('/^[0-9 ]+$/', $m['telemovel'])) {
                $e[] = 'Telemóvel da morada inválido.';
            } else {
                $digitosTelefoneMorada = preg_replace('/\D/', '', $m['telemovel']);
                $totalDigitosTelefoneMorada = strlen($digitosTelefoneMorada);
                if ($totalDigitosTelefoneMorada < $configTelefoneMorada['min']
                    || $totalDigitosTelefoneMorada > $configTelefoneMorada['max']) {
                    $e[] = 'O número de telemóvel não corresponde ao indicativo selecionado.';
                } else {
                    $telefoneMorada = '+' . $configTelefoneMorada['codigo'] . $digitosTelefoneMorada;
                }
            }
        }

        // Cria a morada numa transação e garante uma única morada predefinida.
        if (!$e) {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare('SELECT COUNT(*) FROM Morada WHERE IDUtilizador = ?');
                $stmt->execute([$id]);
                $primeira = ((int) $stmt->fetchColumn() === 0);
                $predef   = ($primeira || $m['predefinida']) ? 1 : 0;

                if ($predef) {
                    $pdo->prepare('UPDATE Morada SET Predefinida = 0 WHERE IDUtilizador = ?')->execute([$id]);
                }

                $pdo->prepare(
                    'INSERT INTO Morada
                        (IDUtilizador, Designacao, NomeDestinatario, Telemovel, Pais, Distrito, ConcelhoRegiao,
                         Rua, NumeroPorta, NumeroLote, CodigoPostal, Localidade, Predefinida, DataCriacao, DataAlterado)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
                )->execute([
                    $id, $m['designacao'], $m['destinatario'],
                    $telefoneMorada,
                    $m['pais'], $m['distrito'], $m['concelho'], $m['rua'], $m['numero_porta'],
                    $m['numero_lote'] !== '' ? $m['numero_lote'] : null,
                    $m['codigo_postal'], $m['localidade'], $predef,
                ]);

                $pdo->commit();
                header('Location: perfil.php?ok=morada#moradas');
                exit;
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $e[] = 'Não foi possível guardar a morada. Tente novamente.';
            }
        }
        unset($e);
    }

    /* ---------- Definir morada predefinida ---------- */
    if ($acao === 'morada_default') {
        $idMorada = (int) ($_POST['id_morada'] ?? 0);
        $pdo->prepare('UPDATE Morada SET Predefinida = (IDMorada = ?) WHERE IDUtilizador = ?')
            ->execute([$idMorada, $id]);
        header('Location: perfil.php?ok=morada_default#moradas');
        exit;
    }

    /* ---------- Remover morada ---------- */
    if ($acao === 'morada_delete') {
        $idMorada = (int) ($_POST['id_morada'] ?? 0);

        $stmt = $pdo->prepare('SELECT Predefinida FROM Morada WHERE IDMorada = ? AND IDUtilizador = ?');
        $stmt->execute([$idMorada, $id]);
        $linha = $stmt->fetch();

        if ($linha) {
            $pdo->prepare('DELETE FROM Morada WHERE IDMorada = ? AND IDUtilizador = ?')->execute([$idMorada, $id]);
            if ((int) $linha['Predefinida'] === 1) {
                // Define a morada mais recente como predefinida.
                $pdo->prepare('UPDATE Morada SET Predefinida = 1 WHERE IDUtilizador = ? ORDER BY IDMorada DESC LIMIT 1')
                    ->execute([$id]);
            }
        }
        header('Location: perfil.php?ok=morada_removida#moradas');
        exit;
    }
}

// Carrega moradas e encomendas, aplicando paginação ao histórico de compras.
$stmt = $pdo->prepare('SELECT * FROM Morada WHERE IDUtilizador = ? ORDER BY Predefinida DESC, IDMorada DESC');
$stmt->execute([$id]);
$moradas = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT COUNT(*) FROM Encomenda WHERE IDUtilizador = ?'
);
$stmt->execute([$id]);
$totalEncomendasUtilizador = (int) $stmt->fetchColumn();
$encomendasPorPagina = 3;
// Limita a página solicitada ao intervalo disponível e calcula o deslocamento da consulta.
$totalPaginasEncomendas = max(1, (int) ceil($totalEncomendasUtilizador / $encomendasPorPagina));
$paginaEncomendas = isset($_GET['pagina_encomendas']) && is_string($_GET['pagina_encomendas'])
    && ctype_digit($_GET['pagina_encomendas'])
    ? max(1, min((int) $_GET['pagina_encomendas'], $totalPaginasEncomendas))
    : 1;
$offsetEncomendas = ($paginaEncomendas - 1) * $encomendasPorPagina;

$stmt = $pdo->prepare(
    'SELECT e.NumeroEncomenda, e.Estado, e.EstadoPagamento, e.Total, e.DataCriacao,
            e.DataEntregaPrevista, e.DataEntrega,
            (
                SELECT GROUP_CONCAT(CONCAT(ie.NomeProduto, \' x\', ie.Quantidade) SEPARATOR \', \')
                FROM ItemEncomenda ie
                WHERE ie.IDEncomenda = e.IDEncomenda
            ) AS Artigos
     FROM Encomenda e
     WHERE e.IDUtilizador = ?
     ORDER BY e.DataCriacao DESC, e.IDEncomenda DESC
     LIMIT ? OFFSET ?'
);
$stmt->bindValue(1, $id, PDO::PARAM_INT);
$stmt->bindValue(2, $encomendasPorPagina, PDO::PARAM_INT);
$stmt->bindValue(3, $offsetEncomendas, PDO::PARAM_INT);
$stmt->execute();
$encomendasUtilizador = $stmt->fetchAll();

$desde = $u['DataCriacao'] ? date('d/m/Y', strtotime($u['DataCriacao'])) : '';
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>O meu perfil | Cantinho</title>
  <link rel="stylesheet" href="../css/perfil/perfil.css?v=20261104230500">
</head>
<body>
  <!-- Cabeçalho comum do perfil, com acesso à página inicial da loja. -->
  <header class="account-header">
    <a class="brand" href="../index.php" aria-label="Cantinho - página inicial">
      <span class="brand-mark" aria-hidden="true">
        <svg class="svg" viewBox="0 0 24 24"><path d="M20 4C12 4 5 8 5 15c0 2 1 4 3 5 1-5 4-8 9-11-4 4-6 7-7 11 6 0 10-4 10-16Z"/></svg>
      </span>
      <span>Cantinho</span>
    </a>
    <a class="back-link" href="../index.php">Voltar à loja</a>
  </header>

  <!-- Reúne o resumo da conta, compras, gastos, dados pessoais e moradas. -->
  <main class="account-main perfil-main">
    <div class="intro perfil-top">
      <div>
        <p class="eyebrow">O seu Cantinho</p>
        <h1>Olá, <?= e(explode(' ', trim($u['Nome']))[0]) ?></h1>
        <p>@<?= e($u['Username']) ?><?= $desde ? ' · cliente desde ' . e($desde) : '' ?></p>
      </div>
      <div class="perfil-acoes">
        <a class="btn-small btn-secondary" href="carrinho.php">O meu carrinho</a>
        <a class="btn-small btn-secondary" href="agendamentos.php">Compras agendadas</a>
        <a class="btn-small btn-danger" href="logout.php">Terminar sessão</a>
      </div>
    </div>

    <?php if ($ok): ?>
      <div class="alert alert-ok" role="status"><?= e($ok) ?></div>
    <?php endif; ?>

    <?php if ($agendamentosAConfirmar > 0): ?>
      <div class="alert alert-aviso" role="status">
        <?= $agendamentosAConfirmar === 1
            ? 'Uma compra agendada precisa da sua confirmação para continuar.'
            : $agendamentosAConfirmar . ' compras agendadas precisam da sua confirmação para continuar.' ?>
        <a href="agendamentos.php">Rever agendamentos</a>
      </div>
    <?php endif; ?>
    <?php if ($agendamentosAprovar > 0): ?>
      <div class="alert alert-aviso" role="status">
        <?= $agendamentosAprovar === 1
            ? 'Uma compra recorrente aguarda a sua confirmação dos produtos, quantidades e preços.'
            : $agendamentosAprovar . ' compras recorrentes aguardam a sua confirmação dos produtos, quantidades e preços.' ?>
        <a href="agendamentos.php">Rever conteúdo das listas</a>
      </div>
    <?php endif; ?>
    <?php foreach ($agendamentosComAviso as $avisoAgendamento): ?>
      <div class="alert alert-aviso" role="status">
        A compra agendada «<?= e($avisoAgendamento['Nome']) ?>» não foi criada:
        <?= e($avisoAgendamento['UltimoResultado']) ?>
        <a href="agendamentos.php">Ver agendamento</a>
      </div>
    <?php endforeach; ?>

    <?php
      $estadosAgendamento = [
          'ativo' => 'Ativo',
          'aguardar_aprovacao' => 'Aguarda confirmação dos artigos',
          'aguardar_confirmacao' => 'Aguarda renovação',
          'cancelado' => 'Cancelado',
      ];
      $frequenciasAgendamento = [
          'semanal' => 'Semanal',
          'mensal' => 'Mensal',
      ];
    ?>
    <!-- Resume o estado das compras recorrentes e encaminha para a sua gestão. -->
    <section class="account-card" id="compras-agendadas">
      <h2>As minhas compras agendadas</h2>
      <?php if ($agendamentosEmCurso > 0): ?>
        <div class="alert alert-aviso" role="status">
          Tem <?= $agendamentosEmCurso ?> <?= $agendamentosEmCurso === 1 ? 'agendamento em curso' : 'agendamentos em curso' ?>.
          Consulte as próximas datas e confirme as compras que aguardam aprovação.
        </div>
      <?php endif; ?>
      <?php if ($agendamentosUtilizador): ?>
        <div class="orders-list">
          <?php foreach ($agendamentosUtilizador as $agendamentoUtilizador): ?>
            <article class="order-card">
              <div class="order-card-heading">
                <div><strong><?= e($agendamentoUtilizador['NomeLista']) ?></strong></div>
                <span class="order-status schedule-status-<?= e($agendamentoUtilizador['Estado']) ?>">
                  <?= e($estadosAgendamento[$agendamentoUtilizador['Estado']] ?? $agendamentoUtilizador['Estado']) ?>
                </span>
              </div>
              <p class="order-card-items">
                <?= e($frequenciasAgendamento[$agendamentoUtilizador['Frequencia']] ?? $agendamentoUtilizador['Frequencia']) ?>
              </p>
              <?php if ($agendamentoUtilizador['Estado'] !== 'cancelado'): ?>
                <p class="order-card-delivery">Próxima data: <?= e(date('d/m/Y', strtotime($agendamentoUtilizador['DataProxima']))) ?></p>
              <?php endif; ?>
              <?php if (in_array($agendamentoUtilizador['Estado'], ['aguardar_aprovacao', 'aguardar_confirmacao'], true)
                  && !empty($agendamentoUtilizador['UltimoResultado'])): ?>
                <p class="order-card-items"><?= e($agendamentoUtilizador['UltimoResultado']) ?></p>
              <?php elseif ($agendamentoUtilizador['Estado'] === 'ativo'
                  && strpos((string) $agendamentoUtilizador['UltimoResultado'], 'criada automaticamente:') !== false): ?>
                <p class="order-card-items">
                  Última renovação: <?= e($agendamentoUtilizador['UltimoResultado']) ?>
                </p>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p>Ainda não tem compras agendadas.</p>
      <?php endif; ?>
      <a class="btn-small btn-secondary" href="agendamentos.php">Gerir agendamentos</a>
    </section>

    <?php if (!(int) $u['EmailVerificado']): ?>
      <div class="alert alert-aviso">O seu email ainda não está verificado.</div>
    <?php endif; ?>

    <!-- Mostra o histórico de encomendas e permite navegar entre páginas. -->
    <section class="account-card" id="encomendas">
      <h2>As minhas encomendas</h2>
      <p>Acompanhe o estado da entrega e do pagamento das suas encomendas.</p>
      <?php if ($encomendasUtilizador): ?>
        <div class="orders-list">
          <?php foreach ($encomendasUtilizador as $encomenda): ?>
            <?php
              $estadosEncomenda = [
                  'pedido' => 'Encomendado',
                  'em_preparacao' => 'Em preparação',
                  'a_entregar' => 'A entregar',
                  'entregue' => 'Entregue',
                  'cancelada' => 'Cancelada',
              ];
              $estadoPagamento = [
                  'pendente' => 'Pagamento pendente',
                  'pago' => 'Pago',
                  'falhado' => 'Pagamento falhado',
                  'reembolsado' => 'Reembolsado',
              ];
            ?>
            <article class="order-card">
              <div class="order-card-heading">
                <div>
                  <strong><?= e($encomenda['NumeroEncomenda']) ?></strong>
                  <time datetime="<?= e(date('Y-m-d\TH:i:s', strtotime($encomenda['DataCriacao']))) ?>">
                    Encomendada em <?= e(date('d/m/Y', strtotime($encomenda['DataCriacao']))) ?>
                  </time>
                </div>
                <strong><?= number_format((float) $encomenda['Total'], 2, ',', '.') ?> €</strong>
              </div>
              <p class="order-card-items"><?= e($encomenda['Artigos'] ?? 'Artigos não disponíveis') ?></p>
              <div class="order-card-statuses">
                <span class="order-status order-status-<?= e($encomenda['Estado']) ?>">
                  <?= e($estadosEncomenda[$encomenda['Estado']] ?? $encomenda['Estado']) ?>
                </span>
                <span class="payment-status payment-status-<?= e($encomenda['EstadoPagamento']) ?>">
                  <?= e($estadoPagamento[$encomenda['EstadoPagamento']] ?? $encomenda['EstadoPagamento']) ?>
                </span>
              </div>
              <?php if ($encomenda['DataEntregaPrevista']): ?>
                <p class="order-card-delivery">Entrega prevista para <?= e(date('d/m/Y', strtotime($encomenda['DataEntregaPrevista']))) ?></p>
              <?php endif; ?>
              <?php if ($encomenda['DataEntrega']): ?>
                <p class="order-card-delivery">Entregue em <?= e(date('d/m/Y H:i', strtotime($encomenda['DataEntrega']))) ?></p>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
        <?php if ($totalPaginasEncomendas > 1): ?>
          <nav class="orders-pagination" aria-label="Paginação das minhas encomendas">
            <?php if ($paginaEncomendas > 1): ?>
              <a href="perfil.php?periodo=<?= e($periodoGastos) ?>&amp;pagina_encomendas=<?= $paginaEncomendas - 1 ?>#encomendas" aria-label="Página anterior">‹</a>
            <?php endif; ?>
            <?php for ($pagina = max(1, $paginaEncomendas - 2); $pagina <= min($totalPaginasEncomendas, $paginaEncomendas + 2); $pagina++): ?>
              <a href="perfil.php?periodo=<?= e($periodoGastos) ?>&amp;pagina_encomendas=<?= $pagina ?>#encomendas"
                 class="<?= $pagina === $paginaEncomendas ? 'is-current' : '' ?>"
                 <?= $pagina === $paginaEncomendas ? 'aria-current="page"' : '' ?>><?= $pagina ?></a>
            <?php endfor; ?>
            <?php if ($paginaEncomendas < $totalPaginasEncomendas): ?>
              <a href="perfil.php?periodo=<?= e($periodoGastos) ?>&amp;pagina_encomendas=<?= $paginaEncomendas + 1 ?>#encomendas" aria-label="Página seguinte">›</a>
            <?php endif; ?>
            <span>Página <?= $paginaEncomendas ?> de <?= $totalPaginasEncomendas ?></span>
          </nav>
        <?php endif; ?>
      <?php else: ?>
        <p class="gastos-vazio">Ainda não tem encomendas.</p>
      <?php endif; ?>
    </section>

    <!-- ===== Resumo, comparação e exportação dos gastos ===== -->
    <section class="account-card" id="gastos">
      <h2>Os meus gastos</h2>
      <p>Compare os gastos deste período com a média dos períodos anteriores, considerando compras pagas e entregues.</p>

      <!-- Permite definir um limite e escolher a janela temporal do resumo. -->
      <form class="gastos-limite" method="post" action="perfil.php#gastos">
        <?= csrf_input() ?>
        <input type="hidden" name="acao" value="limite_compra">
        <label for="limite-compra">Limite de despesa por encomenda (€)</label>
        <p>O carrinho avisa quando o total ultrapassa este valor; as renovações agendadas acima do limite ficam pendentes da sua confirmação. Deixe vazio para desativar o limite.</p>
        <input id="limite-compra" name="limite_compra" type="number" min="0" max="99999999.99"
               step="0.01" value="<?= e($limiteCompraForm) ?>" placeholder="Ex.: 75.00">
        <?php if ($erroLimiteCompra !== ''): ?>
          <div class="alert alert-error" role="alert"><?= e($erroLimiteCompra) ?></div>
        <?php endif; ?>
        <button type="submit" class="btn-small btn-secondary">Guardar limite</button>
      </form>

      <form class="gastos-periodo" method="get" action="perfil.php#gastos" aria-label="Período da média de gastos">
        <button type="submit" name="periodo" value="mensal" class="<?= $periodoGastos === 'mensal' ? 'ativo' : '' ?>" aria-pressed="<?= $periodoGastos === 'mensal' ? 'true' : 'false' ?>">Ver média mensal</button>
        <button type="submit" name="periodo" value="semanal" class="<?= $periodoGastos === 'semanal' ? 'ativo' : '' ?>" aria-pressed="<?= $periodoGastos === 'semanal' ? 'true' : 'false' ?>">Ver média semanal</button>
      </form>
      <a class="btn-small btn-secondary" href="perfil.php?periodo=<?= e($periodoGastos) ?>&amp;exportar_gastos=1#gastos">
        Exportar gastos <?= $periodoGastos === 'mensal' ? 'do mês passado' : 'da semana passada' ?> (CSV)
      </a>

      <div class="gastos-resumo">
        <div>
          <span>Média <?= $periodoGastos === 'mensal' ? 'mensal' : 'semanal' ?> anterior</span>
          <strong><?= number_format($resumoGastos['media'], 2, ',', '.') ?> €</strong>
        </div>
        <div>
          <span>Total em compras</span>
          <strong><?= number_format($resumoGastos['total'], 2, ',', '.') ?> €</strong>
        </div>
        <div>
          <span>Compras registadas</span>
          <strong><?= $resumoGastos['compras'] ?></strong>
        </div>
      </div>

      <?php if ($resumoGastos['periodos_comparacao'] === 0): ?>
        <div class="alert alert-aviso" role="status">
          Ainda não há períodos anteriores com compras pagas e entregues para calcular uma média de comparação.
        </div>
      <?php elseif ($resumoGastos['total_periodo_atual'] > $resumoGastos['media']): ?>
        <div class="alert alert-aviso" role="status">
          Os gastos de <?= $periodoGastos === 'mensal' ? 'este mês' : 'esta semana' ?> já ultrapassaram a média dos períodos anteriores:
          <?= number_format($resumoGastos['total_periodo_atual'], 2, ',', '.') ?> €
          (<?= number_format($resumoGastos['total_periodo_atual'] - $resumoGastos['media'], 2, ',', '.') ?> €
          acima da média de <?= number_format($resumoGastos['media'], 2, ',', '.') ?> €).
        </div>
      <?php else: ?>
        <div class="alert alert-ok" role="status">
          Os gastos de <?= $periodoGastos === 'mensal' ? 'este mês' : 'esta semana' ?> ainda não ultrapassaram a média dos períodos anteriores.
          Total atual: <?= number_format($resumoGastos['total_periodo_atual'], 2, ',', '.') ?> €;
          média: <?= number_format($resumoGastos['media'], 2, ',', '.') ?> €.
        </div>
      <?php endif; ?>

      <?php if ($resumoGastos['recentes']): ?>
        <h3>Compras recentes</h3>
        <ul class="gastos-lista">
          <?php foreach ($resumoGastos['recentes'] as $compra): ?>
            <li>
              <span>
                <strong><?= e($compra['ReferenciaCompra']) ?></strong>
                <time datetime="<?= e(date('Y-m-d\TH:i:s', strtotime($compra['DataCompra']))) ?>"><?= e(date('d/m/Y', strtotime($compra['DataCompra']))) ?></time>
              </span>
              <strong><?= number_format((float) $compra['ValorTotal'], 2, ',', '.') ?> €</strong>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="gastos-vazio">Ainda não tem compras pagas registadas.</p>
      <?php endif; ?>
    </section>

    <!-- Formulário de atualização dos dados de identificação e contacto. -->
    <section class="account-card" id="dados">
      <h2>Dados pessoais</h2>
      <p>Atualize as suas informações.</p>

      <?php if ($erros['dados']): ?>
        <div class="alert alert-error" role="alert"><ul>
          <?php foreach ($erros['dados'] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?>
        </ul></div>
      <?php endif; ?>

      <form method="post" action="perfil.php#dados" novalidate>
        <?= csrf_input() ?>
        <input type="hidden" name="acao" value="dados">

        <label for="p-nome">Nome *</label>
        <input id="p-nome" name="nome" type="text" maxlength="100" value="<?= e($v['nome']) ?>" required>

        <label for="p-username">Username *</label>
        <input id="p-username" name="username" type="text" maxlength="50" value="<?= e($v['username']) ?>" required>

        <label for="p-email">Email *</label>
        <input id="p-email" name="email" type="email" maxlength="255" value="<?= e($v['email']) ?>" required>

        <label for="p-tel">Telemóvel <span>(opcional)</span></label>
        <input id="p-tel" name="telemovel" type="tel" maxlength="20" value="<?= e($v['telemovel']) ?>">

        <label for="p-nif">NIF <span>(opcional)</span></label>
        <input id="p-nif" name="nif" type="text" inputmode="numeric" maxlength="9" value="<?= e($v['nif']) ?>">

        <label for="p-nasc">Data de nascimento <span>(opcional)</span></label>
        <input id="p-nasc" name="dataNascimento" type="date" value="<?= e($v['dataNascimento']) ?>">

        <button type="submit">Guardar alterações</button>
      </form>
    </section>

    <!-- ===== Alteração da palavra-passe ===== -->
    <section class="account-card" id="password">
      <h2>Alterar password</h2>
      <p>Por segurança, confirme a password atual.</p>

      <?php if ($erros['password']): ?>
        <div class="alert alert-error" role="alert"><ul>
          <?php foreach ($erros['password'] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?>
        </ul></div>
      <?php endif; ?>

      <form method="post" action="perfil.php#password" novalidate>
        <?= csrf_input() ?>
        <input type="hidden" name="acao" value="password">

        <label for="pw-atual">Password atual</label>
        <input id="pw-atual" name="password_atual" type="password" autocomplete="current-password" required>

        <label for="pw-nova">Nova password</label>
        <input id="pw-nova" name="password_nova" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>

        <label for="pw-confirma">Confirmar nova password</label>
        <input id="pw-confirma" name="password_confirma" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>

        <button type="submit">Alterar password</button>
      </form>
    </section>

    <!-- ===== Consulta e gestão de moradas ===== -->
    <section class="account-card" id="moradas">
      <h2>As minhas moradas</h2>
      <p>Moradas de entrega guardadas para as suas compras.</p>

      <?php if (!$moradas): ?>
        <p class="vazio">Ainda não tem nenhuma morada guardada.</p>
      <?php endif; ?>

      <?php foreach ($moradas as $mo): ?>
        <div class="morada-item">
          <div class="morada-texto">
            <strong><?= e($mo['Designacao']) ?></strong>
            <?php if ((int) $mo['Predefinida']): ?><span class="badge">Predefinida</span><?php endif; ?>
            <div><?= e($mo['NomeDestinatario']) ?></div>
            <div>
              <?= e($mo['Rua']) ?>, <?= e($mo['NumeroPorta']) ?><?= $mo['NumeroLote'] ? ', ' . e($mo['NumeroLote']) : '' ?>
            </div>
            <div><?= e($mo['CodigoPostal']) ?> <?= e($mo['Localidade']) ?></div>
            <div><?= e($mo['ConcelhoRegiao']) ?>, <?= e($mo['Distrito']) ?> · <?= e($mo['Pais']) ?></div>
            <?php if ($mo['Telemovel']): ?><div>Tel. <?= e($mo['Telemovel']) ?></div><?php endif; ?>
          </div>
          <div class="morada-acoes">
            <?php if (!(int) $mo['Predefinida']): ?>
              <form method="post" action="perfil.php#moradas">
                <?= csrf_input() ?>
                <input type="hidden" name="acao" value="morada_default">
                <input type="hidden" name="id_morada" value="<?= (int) $mo['IDMorada'] ?>">
                <button type="submit" class="btn-small btn-secondary">Tornar predefinida</button>
              </form>
            <?php endif; ?>
            <form method="post" action="perfil.php#moradas" onsubmit="return confirm('Remover esta morada?');">
              <?= csrf_input() ?>
              <input type="hidden" name="acao" value="morada_delete">
              <input type="hidden" name="id_morada" value="<?= (int) $mo['IDMorada'] ?>">
              <button type="submit" class="btn-small btn-danger">Remover</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>

      <!-- Formulário expansível para guardar uma nova morada de entrega. -->
      <details class="nova-morada" <?= $erros['morada'] ? 'open' : '' ?>>
        <summary>+ Adicionar nova morada</summary>

        <?php if ($erros['morada']): ?>
          <div class="alert alert-error" role="alert"><ul>
            <?php foreach ($erros['morada'] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?>
          </ul></div>
        <?php endif; ?>

        <form method="post" action="perfil.php#moradas" novalidate>
          <?= csrf_input() ?>
          <input type="hidden" name="acao" value="morada_add">

          <label for="m-des">Designação * <span>(ex.: Casa, Trabalho)</span></label>
          <input id="m-des" name="designacao" type="text" maxlength="50" value="<?= e($m['designacao']) ?>" required>

          <label for="m-dest">Nome do destinatário *</label>
          <input id="m-dest" name="destinatario" type="text" maxlength="100" value="<?= e($m['destinatario']) ?>" required>

          <label for="m-tel">Telemóvel <span>(opcional)</span></label>
          <div class="address-phone-fields">
            <select id="m-indicativo" name="m_indicativo" aria-label="Indicativo telefónico">
              <?php foreach ($indicativosTelefone as $codigoPais => $configTelefone): ?>
                <option value="<?= e($codigoPais) ?>"
                        data-min="<?= (int) $configTelefone['min'] ?>"
                        data-max="<?= (int) $configTelefone['max'] ?>"
                        data-grupos="<?= e(implode(',', $configTelefone['grupos'])) ?>"
                        data-aliases="<?= e(implode('|', $configTelefone['aliases'])) ?>"
                        <?= $indicativoMorada === $codigoPais ? 'selected' : '' ?>>
                  +<?= e($configTelefone['codigo']) ?> (<?= e($configTelefone['pais']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
            <input id="m-tel" name="m_telemovel" type="tel" inputmode="numeric" maxlength="20"
                   placeholder="912 345 678" value="<?= e($m['telemovel']) ?>"
                   autocomplete="tel-national" aria-label="Número de telemóvel sem indicativo">
          </div>

          <label for="m-rua">Rua *</label>
          <input id="m-rua" name="rua" type="text" maxlength="150" value="<?= e($m['rua']) ?>" required>

          <div class="grid-2">
            <div>
              <label for="m-porta">Nº de porta *</label>
              <input id="m-porta" name="numero_porta" type="text" maxlength="10" value="<?= e($m['numero_porta']) ?>" required>
            </div>
            <div>
              <label for="m-lote">Lote/Andar <span>(opcional)</span></label>
              <input id="m-lote" name="numero_lote" type="text" maxlength="30" value="<?= e($m['numero_lote']) ?>">
            </div>
            <div>
              <label for="m-cp">Código postal *</label>
              <input id="m-cp" name="codigo_postal" type="text" inputmode="numeric" maxlength="8"
                     placeholder="0000-000" data-mask="codigo-postal" pattern="[0-9]{4}-[0-9]{3}"
                     title="Use o formato 0000-000" value="<?= e($m['codigo_postal']) ?>" required>
            </div>
            <div>
              <label for="m-loc">Localidade *</label>
              <input id="m-loc" name="localidade" type="text" maxlength="80" value="<?= e($m['localidade']) ?>" required>
            </div>
            <div>
              <label for="m-conc">Concelho/Região *</label>
              <input id="m-conc" name="concelho" type="text" maxlength="60" value="<?= e($m['concelho']) ?>" required>
            </div>
            <div>
              <label for="m-dist">Distrito *</label>
              <input id="m-dist" name="distrito" type="text" maxlength="60" value="<?= e($m['distrito']) ?>" required>
            </div>
          </div>

          <label for="m-pais">País *</label>
          <input id="m-pais" name="pais" type="text" maxlength="60" value="<?= e($m['pais']) ?>" required>

          <label class="check">
            <input type="checkbox" name="predefinida" value="1" <?= $m['predefinida'] ? 'checked' : '' ?>>
            Usar como morada predefinida
          </label>

          <button type="submit">Guardar morada</button>
        </form>
      </details>
    </section>
  </main>
  <script>
    // Formata telemóvel e código postal e associa o indicativo ao país introduzido.
    (() => {
      const countryCode = document.getElementById('m-indicativo');
      const phone = document.getElementById('m-tel');
      const country = document.getElementById('m-pais');
      const postalCode = document.getElementById('m-cp');
      if (!countryCode || !phone || !country || !postalCode) return;

      // Normaliza o nome do país para comparar acentos e designações alternativas.
      const normalizeCountry = (value) => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim().toLowerCase();
      // Agrupa os algarismos do telefone e aplica o limite definido para o indicativo escolhido.
      const getFormattedPhone = () => {
        const selected = countryCode.selectedOptions[0];
        const groups = selected.dataset.grupos.split(',').map(Number);
        const digits = phone.value.replace(/\D/g, '').slice(0, Number(selected.dataset.max));
        const parts = [];
        let offset = 0;
        for (const size of groups) {
          if (offset >= digits.length) break;
          parts.push(digits.slice(offset, offset + size));
          offset += size;
        }
        if (offset < digits.length) parts.push(digits.slice(offset));
        return { value: parts.join(' '), digits, min: Number(selected.dataset.min) };
      };

      const formatPhone = () => {
        const formatted = getFormattedPhone();
        phone.value = formatted.value;
        phone.setCustomValidity(formatted.digits && formatted.digits.length < formatted.min
          ? 'O número não corresponde ao indicativo selecionado.'
          : '');
      };

      const formatPhoneAtCursor = () => {
        const cursor = phone.selectionStart ?? phone.value.length;
        const digitsBeforeCursor = phone.value.slice(0, cursor).replace(/\D/g, '').length;
        formatPhone();
        let nextCursor = 0;
        let countedDigits = 0;
        while (nextCursor < phone.value.length && countedDigits < digitsBeforeCursor) {
          if (/\d/.test(phone.value[nextCursor])) countedDigits++;
          nextCursor++;
        }
        if (phone.value[nextCursor] === ' ' && countedDigits > 0) nextCursor++;
        phone.setSelectionRange(nextCursor, nextCursor);
      };

      // Mantém o formato 0000-000 e a posição do cursor durante a edição do código postal.
      const formatPostalCode = () => {
        const cursor = postalCode.selectionStart ?? postalCode.value.length;
        const digitsBeforeCursor = postalCode.value.slice(0, cursor).replace(/\D/g, '').length;
        const digits = postalCode.value.replace(/\D/g, '').slice(0, 7);
        postalCode.value = digits.length > 4 ? digits.slice(0, 4) + '-' + digits.slice(4) : digits;
        let nextCursor = 0;
        let countedDigits = 0;
        while (nextCursor < postalCode.value.length && countedDigits < digitsBeforeCursor) {
          if (/\d/.test(postalCode.value[nextCursor])) countedDigits++;
          nextCursor++;
        }
        if (postalCode.value[nextCursor] === '-' && countedDigits === 4) nextCursor++;
        postalCode.setSelectionRange(nextCursor, nextCursor);
      };

      // Atualiza os campos ao alterar o indicativo, o país, o telefone ou o código postal.
      countryCode.addEventListener('change', formatPhone);
      phone.addEventListener('input', formatPhoneAtCursor);
      country.addEventListener('change', () => {
        const enteredCountry = normalizeCountry(country.value);
        const matchingOption = Array.from(countryCode.options).find((option) =>
          option.dataset.aliases.split('|').some((alias) => normalizeCountry(alias) === enteredCountry)
        );
        if (matchingOption) {
          countryCode.value = matchingOption.value;
          formatPhone();
        }
      });
      postalCode.addEventListener('input', formatPostalCode);
      formatPhone();
      formatPostalCode();
    })();
  </script>
</body>
</html>