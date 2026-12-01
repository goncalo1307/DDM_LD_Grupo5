<?php
require __DIR__ . '/conta/ligacao.php';
require __DIR__ . '/conta/listas_compras.php';
require __DIR__ . '/conta/agendamento_compras.php';
require __DIR__ . '/produto_imagens.php';

if (empty($_SESSION['utilizador_id'])) {
    header('Location: conta/conta.php');
    exit;
}

$stmt = $pdo->prepare('SELECT Tipo, Ativo FROM Utilizador WHERE IDUtilizador = ? LIMIT 1');
$stmt->execute([(int) $_SESSION['utilizador_id']]);
$utilizador = $stmt->fetch();
$isAdmin = $utilizador && $utilizador['Tipo'] === 'admin';
$isFuncionario = $utilizador && $utilizador['Tipo'] === 'funcionario';

if (!$utilizador || !(int) $utilizador['Ativo'] || (!$isAdmin && !$isFuncionario)) {
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html lang="pt-PT">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title>Acesso recusado | Cantinho</title>
      <link rel="stylesheet" href="css/admin/admin.css">
    </head>
    <body class="admin-page">
      <main class="admin-shell">
        <h1>Acesso recusado</h1>
        <p>Esta área está disponível apenas para administradores e funcionários autorizados.</p>
        <a class="admin-secondary-button" href="index.php">Voltar à loja</a>
      </main>
    </body>
    </html>
    <?php
    exit;
}

agendamentos_compras_preparar($pdo);

$erro = '';
$mensagem = '';
$ficheirosUploadCriados = [];
$ficheirosRemoverAposCommit = [];
$produtoVazio = [
    'IDProduto' => '',
    'SKU' => '',
    'Nome' => '',
    'Descricao' => '',
    'Marca' => '',
    'IDCategoria' => '',
    'IDFornecedor' => '',
    'Preco' => '',
    'PrecoPromocional' => '',
    'TaxaIVA' => '6.00',
    'Unidade' => '',
    'StockQuantidade' => '0',
    'Alergenios' => '',
    'Imagem' => '',
    'Destaque' => '0',
    'Ativo' => '1',
];
$categoriaVazia = [
    'IDCategoria' => '',
    'IDCategoriaPai' => '',
    'Nome' => '',
    'Slug' => '',
    'Ativo' => '1',
];
$fornecedorEdicao = [
    'Nome' => '',
    'NIF' => '',
    'Email' => '',
    'Telefone' => '',
    'Endereco' => '',
    'CodigoPostal' => '',
    'Localidade' => '',
    'Pais' => 'Portugal',
    'Notas' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        http_response_code(400);
        $erro = 'O pedido expirou ou é inválido. Atualize a página e tente novamente.';
    } else {
        $acao = $_POST['acao'] ?? '';

        try {
            if (!$isAdmin && !in_array($acao, ['marcar_encomenda_entregue', 'marcar_encomenda_paga'], true)) {
                http_response_code(403);
                throw new InvalidArgumentException('A sua conta só pode gerir estados de encomendas.');
            }

            if ($acao === 'guardar_produto') {
                $idProdutoRaw = trim($_POST['idProduto'] ?? '');
                if ($idProdutoRaw === '') {
                    $idProdutoRaw = '0';
                }
                if (!preg_match('/^\d+$/', $idProdutoRaw)) {
                    throw new InvalidArgumentException('Produto inválido.');
                }
                $idProduto = (int) $idProdutoRaw;
                $sku = trim($_POST['sku'] ?? '');
                $nome = trim($_POST['nome'] ?? '');
                $descricao = trim($_POST['descricao'] ?? '');
                $marca = trim($_POST['marca'] ?? '');
                $idCategoriaRaw = trim($_POST['idCategoria'] ?? '0');
                if (!preg_match('/^\d+$/', $idCategoriaRaw)) {
                    throw new InvalidArgumentException('Categoria inválida.');
                }
                $idCategoria = (int) $idCategoriaRaw;
                $idFornecedor = trim($_POST['idFornecedor'] ?? '');
                $preco = trim($_POST['preco'] ?? '');
                $precoPromocional = trim($_POST['precoPromocional'] ?? '');
                $taxaIva = trim($_POST['taxaIva'] ?? '6.00');
                $unidade = trim($_POST['unidade'] ?? '');
                $stockQuantidade = trim($_POST['stockQuantidade'] ?? '');
                $alergenios = trim($_POST['alergenios'] ?? '');
                $imagem = trim($_POST['imagem_card_atual'] ?? '');
                $imagemCardAntiga = '';
                if ($idProduto > 0) {
                    $stmt = $pdo->prepare('SELECT Imagem FROM Produto WHERE IDProduto = ?');
                    $stmt->execute([$idProduto]);
                    $imagemCardAntiga = (string) ($stmt->fetchColumn() ?: '');
                }
                $imagensAutomaticas = produto_imagens($nome);
                $imagemCatalogoAutomatica = $imagensAutomaticas['principal'];
                $destaque = isset($_POST['destaque']) ? 1 : 0;
                $ativo = isset($_POST['ativo']) ? 1 : 0;
                $uploadImagemCard = admin_uploads('imagem_card', 1);
                $uploadsDestaque = admin_uploads('imagens_destaque', 3);
                $idsImagensRemover = admin_ids_post('remover_imagens');

                if ($sku === '' || mb_strlen($sku) > 40) {
                    throw new InvalidArgumentException('Indique um SKU com até 40 caracteres.');
                }
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM Produto WHERE SKU = ? AND IDProduto <> ?');
                $stmt->execute([$sku, $idProduto]);
                if ((int) $stmt->fetchColumn() > 0) {
                    throw new InvalidArgumentException('Já existe um produto com este SKU. Indique um SKU diferente.');
                }
                if ($nome === '' || mb_strlen($nome) > 150) {
                    throw new InvalidArgumentException('Indique um nome com até 150 caracteres.');
                }
                if ($idCategoria < 1 || !preg_match('/^\d+(?:\.\d{1,2})?$/', $preco)) {
                    throw new InvalidArgumentException('Selecione uma categoria e indique preços válidos.');
                }
                if ($precoPromocional !== '' && !preg_match('/^\d+(?:\.\d{1,2})?$/', $precoPromocional)) {
                    throw new InvalidArgumentException('Indique um preço promocional válido ou deixe o campo vazio.');
                }
                if ($precoPromocional !== ''
                    && ((float) $precoPromocional <= 0 || (float) $precoPromocional >= (float) $preco)) {
                    throw new InvalidArgumentException('O preço promocional tem de ser superior a 0 € e inferior ao preço normal.');
                }
                if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $taxaIva) || (float) $taxaIva > 100) {
                    throw new InvalidArgumentException('Indique uma taxa de IVA válida entre 0 e 100.');
                }
                if (!preg_match('/^\d+$/', $stockQuantidade)) {
                    throw new InvalidArgumentException('O stock atual deve ser um número inteiro não negativo.');
                }
                if ($imagem !== '' && !filter_var($imagem, FILTER_VALIDATE_URL) && !admin_imagem_local_valida($imagem)) {
                    throw new InvalidArgumentException('A imagem atual do cartão não é válida.');
                }
                if (mb_strlen($marca) > 80 || mb_strlen($unidade) > 20 || mb_strlen($alergenios) > 255) {
                    throw new InvalidArgumentException('Verifique o tamanho dos campos Marca, Unidade e Alergénios.');
                }

                $galeriaArmazenada = $idProduto > 0 ? produto_galeria_listar($pdo, $idProduto) : [];
                if ($imagem !== '' && (
                    preg_match('~^destaque-~', basename(rawurldecode($imagem)))
                    || in_array($imagem, $imagensAutomaticas['galeria'], true)
                )) {
                    throw new InvalidArgumentException('Uma imagem de destaque não pode ser usada como imagem do catálogo.');
                }
                if ($imagem !== '' && $imagem !== $imagemCatalogoAutomatica) {
                    foreach ($galeriaArmazenada as $imagemGaleria) {
                        if ((string) $imagemGaleria['Caminho'] === $imagem) {
                            throw new InvalidArgumentException('Uma imagem de destaque não pode ser usada como imagem do catálogo.');
                        }
                    }
                }
                $galeriaAtual = array_values(array_filter(
                    $galeriaArmazenada,
                    static function (array $imagemGaleria) use ($imagem, $imagemCatalogoAutomatica, $imagensAutomaticas): bool {
                        return !admin_imagem_e_catalogo(
                            (string) $imagemGaleria['Caminho'],
                            $imagem,
                            $imagemCatalogoAutomatica
                        );
                    }
                ));
                produto_galeria_preparar($pdo);
                $galeriaRestante = array_values(array_filter(
                    $galeriaAtual,
                    static function (array $imagemGaleria) use ($idsImagensRemover): bool {
                        return !in_array((int) $imagemGaleria['IDProdutoImagem'], $idsImagensRemover, true);
                    }
                ));
                if (count($galeriaRestante) + count($uploadsDestaque) > 3) {
                    throw new InvalidArgumentException('A galeria aceita no máximo 3 imagens. Remova uma imagem ou selecione menos ficheiros.');
                }

                $stmt = $pdo->prepare('SELECT COUNT(*) FROM Categoria WHERE IDCategoria = ?');
                $stmt->execute([$idCategoria]);
                if (!(int) $stmt->fetchColumn()) {
                    throw new InvalidArgumentException('A categoria selecionada não existe.');
                }

                if ($idFornecedor !== '') {
                    if (!ctype_digit($idFornecedor)) {
                        throw new InvalidArgumentException('Selecione um fornecedor válido.');
                    }
                    $stmt = $pdo->prepare('SELECT COUNT(*) FROM Fornecedor WHERE IDFornecedor = ?');
                    $stmt->execute([(int) $idFornecedor]);
                    if (!(int) $stmt->fetchColumn()) {
                        throw new InvalidArgumentException('O fornecedor selecionado não existe.');
                    }
                }

                $valores = [
                    $sku,
                    $nome,
                    $descricao !== '' ? $descricao : null,
                    $marca !== '' ? $marca : null,
                    $idCategoria,
                    $idFornecedor !== '' ? (int) $idFornecedor : null,
                    $preco,
                    $precoPromocional !== '' ? $precoPromocional : null,
                    $taxaIva,
                    $unidade !== '' ? $unidade : 'un',
                    (int) $stockQuantidade,
                    $alergenios !== '' ? $alergenios : null,
                    $imagem !== '' ? $imagem : null,
                    $destaque,
                    $ativo,
                ];

                $pdo->beginTransaction();
                if ($idProduto > 0) {
                    $stmt = $pdo->prepare('SELECT COUNT(*) FROM Produto WHERE IDProduto = ?');
                    $stmt->execute([$idProduto]);
                    if (!(int) $stmt->fetchColumn()) {
                        throw new InvalidArgumentException('O produto que pretende editar já não existe.');
                    }
                    $valores[] = (int) $_SESSION['utilizador_id'];
                    $valores[] = $idProduto;
                    $pdo->prepare(
                        'UPDATE Produto
                         SET SKU = ?, Nome = ?, Descricao = ?, Marca = ?, IDCategoria = ?, IDFornecedor = ?,
                             Preco = ?, PrecoPromocional = ?, TaxaIVA = ?, Unidade = ?, StockQuantidade = ?,
                             Alergenios = ?, Imagem = ?, Destaque = ?, Ativo = ?,
                             IDAlteradoPor = ?, DataAlterado = NOW()
                         WHERE IDProduto = ?'
                    )->execute($valores);
                } else {
                    $valores[] = (int) $_SESSION['utilizador_id'];
                    $valores[] = (int) $_SESSION['utilizador_id'];
                    $pdo->prepare(
                        'INSERT INTO Produto
                            (SKU, Nome, Descricao, Marca, IDCategoria, IDFornecedor, Preco, PrecoPromocional,
                             TaxaIVA, Unidade, StockQuantidade, Alergenios, Imagem, Destaque,
                             Ativo, IDCriadoPor, IDAlteradoPor)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    )->execute($valores);
                    $idProduto = (int) $pdo->lastInsertId();
                }

                foreach ($galeriaArmazenada as $imagemGaleria) {
                    $idImagemGaleria = (int) $imagemGaleria['IDProdutoImagem'];
                    if (admin_imagem_e_catalogo(
                        (string) $imagemGaleria['Caminho'],
                        $imagem,
                        $imagemCatalogoAutomatica
                    )) {
                        $pdo->prepare('DELETE FROM ProdutoImagem WHERE IDProdutoImagem = ? AND IDProduto = ?')
                            ->execute([$idImagemGaleria, $idProduto]);
                        continue;
                    }
                    if (in_array($idImagemGaleria, $idsImagensRemover, true)) {
                        $ficheirosRemoverAposCommit[] = (string) $imagemGaleria['Caminho'];
                        $pdo->prepare('DELETE FROM ProdutoImagem WHERE IDProdutoImagem = ? AND IDProduto = ?')
                            ->execute([$idImagemGaleria, $idProduto]);
                    }
                }

                if ($uploadImagemCard) {
                    $imagem = admin_guardar_upload($uploadImagemCard[0], $idProduto, 'cartao', $ficheirosUploadCriados);
                    $pdo->prepare('UPDATE Produto SET Imagem = ? WHERE IDProduto = ?')->execute([$imagem, $idProduto]);
                }

                $ordemImagem = 0;
                foreach ($galeriaRestante as $imagemGaleria) {
                    $pdo->prepare('UPDATE ProdutoImagem SET Ordem = ? WHERE IDProdutoImagem = ?')
                        ->execute([$ordemImagem++, (int) $imagemGaleria['IDProdutoImagem']]);
                }
                foreach ($uploadsDestaque as $uploadDestaque) {
                    $caminhoGaleria = admin_guardar_upload($uploadDestaque, $idProduto, 'destaque', $ficheirosUploadCriados);
                    $pdo->prepare('INSERT INTO ProdutoImagem (IDProduto, Caminho, Ordem) VALUES (?, ?, ?)')
                        ->execute([$idProduto, $caminhoGaleria, $ordemImagem++]);
                }
                $pdo->commit();
                $imagemAntigaContinuaNaGaleria = in_array(
                    $imagemCardAntiga,
                    array_column($galeriaRestante, 'Caminho'),
                    true
                );
                if ($imagemCardAntiga !== '' && $imagemCardAntiga !== $imagem && !$imagemAntigaContinuaNaGaleria) {
                    admin_apagar_imagem_upload($imagemCardAntiga, $idProduto);
                }
                foreach ($ficheirosRemoverAposCommit as $caminhoAntigo) {
                    admin_apagar_imagem_upload($caminhoAntigo, $idProduto);
                }
                header('Location: admin.php?ok=produto');
                exit;
            }

            if ($acao === 'guardar_categoria') {
                $idCategoriaRaw = trim($_POST['idCategoria'] ?? '');
                if ($idCategoriaRaw === '') {
                    $idCategoriaRaw = '0';
                }
                if (!preg_match('/^\d+$/', $idCategoriaRaw)) {
                    throw new InvalidArgumentException('Categoria inválida.');
                }
                $idCategoria = (int) $idCategoriaRaw;
                $idCategoriaPai = trim($_POST['idCategoriaPai'] ?? '');
                $nome = trim($_POST['nome'] ?? '');
                $slug = trim($_POST['slug'] ?? '');
                $ativo = isset($_POST['ativo']) ? 1 : 0;

                if ($nome === '' || mb_strlen($nome) > 80) {
                    throw new InvalidArgumentException('Indique um nome de categoria com até 80 caracteres.');
                }
                if ($slug === '') {
                    $slugBase = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nome);
                    $slug = trim(strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $slugBase ?: $nome)), '-');
                }
                if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || mb_strlen($slug) > 100) {
                    throw new InvalidArgumentException('O slug deve conter letras minúsculas, números e hífen.');
                }
                if ($idCategoriaPai !== '') {
                    if (!ctype_digit($idCategoriaPai) || (int) $idCategoriaPai === $idCategoria) {
                        throw new InvalidArgumentException('Selecione uma categoria principal válida.');
                    }
                    $stmt = $pdo->prepare('SELECT COUNT(*) FROM Categoria WHERE IDCategoria = ?');
                    $stmt->execute([(int) $idCategoriaPai]);
                    if (!(int) $stmt->fetchColumn()) {
                        throw new InvalidArgumentException('A categoria principal selecionada não existe.');
                    }
                }

                if ($idCategoria > 0) {
                    $stmt = $pdo->prepare('SELECT COUNT(*) FROM Categoria WHERE IDCategoria = ?');
                    $stmt->execute([$idCategoria]);
                    if (!(int) $stmt->fetchColumn()) {
                        throw new InvalidArgumentException('A categoria que pretende editar já não existe.');
                    }
                    $pdo->prepare(
                        'UPDATE Categoria
                         SET IDCategoriaPai = ?, Nome = ?, Slug = ?, Ativo = ?
                         WHERE IDCategoria = ?'
                    )->execute([
                        $idCategoriaPai !== '' ? (int) $idCategoriaPai : null,
                        $nome, $slug, $ativo, $idCategoria,
                    ]);
                } else {
                    $pdo->prepare(
                        'INSERT INTO Categoria (IDCategoriaPai, Nome, Slug, Ativo)
                         VALUES (?, ?, ?, ?)'
                    )->execute([
                        $idCategoriaPai !== '' ? (int) $idCategoriaPai : null,
                        $nome, $slug, $ativo,
                    ]);
                }

                header('Location: admin.php?ok=categoria');
                exit;
            }

            if ($acao === 'guardar_fornecedor') {
                $nome = trim(admin_post_campo('nome'));
                $nif = trim(admin_post_campo('nif'));
                $email = trim(admin_post_campo('email'));
                $telefone = trim(admin_post_campo('telefone'));
                $endereco = trim(admin_post_campo('endereco'));
                $codigoPostal = trim(admin_post_campo('codigoPostal'));
                $localidade = trim(admin_post_campo('localidade'));
                $pais = trim(admin_post_campo('pais'));
                $notas = trim(admin_post_campo('notas'));

                if ($nome === '' || mb_strlen($nome) > 120) {
                    throw new InvalidArgumentException('Indique um nome de fornecedor com até 120 caracteres.');
                }
                if ($nif !== '' && !preg_match('/^\d{9}$/', $nif)) {
                    throw new InvalidArgumentException('O NIF deve conter 9 algarismos.');
                }
                if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255)) {
                    throw new InvalidArgumentException('Indique um endereço de email válido.');
                }
                if (mb_strlen($telefone) > 20 || mb_strlen($endereco) > 200
                    || mb_strlen($codigoPostal) > 8 || mb_strlen($localidade) > 80
                    || mb_strlen($pais) > 60 || mb_strlen($notas) > 500) {
                    throw new InvalidArgumentException('Verifique o tamanho dos dados do fornecedor.');
                }
                if ($pais === '') {
                    $pais = 'Portugal';
                }

                $pdo->prepare(
                    'INSERT INTO Fornecedor (Nome, NIF, Email, Telefone, Endereco, CodigoPostal, Localidade, Pais, Notas)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $nome,
                    $nif !== '' ? $nif : null,
                    $email !== '' ? $email : null,
                    $telefone !== '' ? $telefone : null,
                    $endereco !== '' ? $endereco : null,
                    $codigoPostal !== '' ? $codigoPostal : null,
                    $localidade !== '' ? $localidade : null,
                    $pais,
                    $notas !== '' ? $notas : null,
                ]);
                header('Location: admin.php?ok=fornecedor');
                exit;
            }

            if ($acao === 'criar_funcionario') {
                $nome = trim($_POST['nome'] ?? '');
                $username = trim($_POST['username'] ?? '');
                $email = mb_strtolower(trim($_POST['email'] ?? ''));
                $password = $_POST['password'] ?? '';

                if ($nome === '' || mb_strlen($nome) > 100) {
                    throw new InvalidArgumentException('Indique um nome até 100 caracteres.');
                }
                if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
                    throw new InvalidArgumentException('O username deve ter 3 a 50 caracteres (letras, números, _ e .).');
                }
                if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
                    throw new InvalidArgumentException('Indique um email válido.');
                }
                if (strlen($password) < 8 || strlen($password) > 72) {
                    throw new InvalidArgumentException('A palavra-passe deve ter entre 8 e 72 caracteres.');
                }

                $stmt = $pdo->prepare('SELECT COUNT(*) FROM Utilizador WHERE Username = ? OR Email = ?');
                $stmt->execute([$username, $email]);
                if ((int) $stmt->fetchColumn() > 0) {
                    throw new InvalidArgumentException('Esse username ou email já está em uso.');
                }

                $pdo->prepare(
                    'INSERT INTO Utilizador (Nome, Username, Email, PasswordHash, Tipo, Ativo)
                     VALUES (?, ?, ?, ?, \'funcionario\', 1)'
                )->execute([$nome, $username, $email, password_hash($password, PASSWORD_DEFAULT)]);
                header('Location: admin.php?ok=funcionario#funcionarios');
                exit;
            }

            if ($acao === 'desativar_produto') {
                $idProduto = filter_input(INPUT_POST, 'idProduto', FILTER_VALIDATE_INT);
                if (!$idProduto) {
                    throw new InvalidArgumentException('Produto inválido.');
                }
                $pdo->prepare(
                    'UPDATE Produto
                     SET Ativo = 0, IDAlteradoPor = ?, DataAlterado = NOW()
                     WHERE IDProduto = ?'
                )->execute([(int) $_SESSION['utilizador_id'], $idProduto]);
                header('Location: admin.php?ok=desativado');
                exit;
            }

            if ($acao === 'marcar_encomenda_entregue' || $acao === 'marcar_encomenda_paga') {
                $idEncomendaRaw = trim($_POST['idEncomenda'] ?? '');
                if (!ctype_digit($idEncomendaRaw) || (int) $idEncomendaRaw < 1) {
                    throw new InvalidArgumentException('Encomenda inválida.');
                }
                $idEncomenda = (int) $idEncomendaRaw;
                $secaoRetorno = ($_POST['secaoRetorno'] ?? '') === 'encomendas-agendadas'
                    ? '#encomendas-agendadas'
                    : '#encomendas';

                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'SELECT Estado, EstadoPagamento
                     FROM Encomenda
                     WHERE IDEncomenda = ?
                     FOR UPDATE'
                );
                $stmt->execute([$idEncomenda]);
                $encomenda = $stmt->fetch();
                if (!$encomenda) {
                    throw new InvalidArgumentException('A encomenda já não existe.');
                }

                if ($acao === 'marcar_encomenda_entregue') {
                    if ($encomenda['Estado'] === 'cancelada') {
                        throw new InvalidArgumentException('Não é possível marcar uma encomenda cancelada como entregue.');
                    }
                    if ($encomenda['Estado'] === 'entregue') {
                        throw new InvalidArgumentException('Esta encomenda já está marcada como entregue.');
                    }
                    $pdo->prepare(
                        'UPDATE Encomenda
                         SET Estado = \'entregue\', DataEntrega = NOW(), IDAlteradoPor = ?
                         WHERE IDEncomenda = ?'
                    )->execute([(int) $_SESSION['utilizador_id'], $idEncomenda]);
                    $pdo->prepare(
                        'INSERT INTO HistoricoEstadoEncomenda
                            (IDEncomenda, EstadoAnterior, EstadoNovo, IDUtilizador, Nota)
                         VALUES (?, ?, \'entregue\', ?, ?)'
                    )->execute([
                        $idEncomenda,
                        $encomenda['Estado'],
                        (int) $_SESSION['utilizador_id'],
                        'Encomenda marcada como entregue no painel de administração.',
                    ]);
                    $resultadoEncomenda = 'encomenda_entregue';
                } else {
                    if ($encomenda['EstadoPagamento'] !== 'pendente') {
                        throw new InvalidArgumentException('Só é possível marcar como pago um pagamento pendente.');
                    }
                    $pdo->prepare(
                        'UPDATE Encomenda
                         SET EstadoPagamento = \'pago\', DataPagamento = NOW(), IDAlteradoPor = ?
                         WHERE IDEncomenda = ?'
                    )->execute([(int) $_SESSION['utilizador_id'], $idEncomenda]);
                    $pdo->prepare(
                        'INSERT INTO HistoricoEstadoEncomenda
                            (IDEncomenda, EstadoAnterior, EstadoNovo, IDUtilizador, Nota)
                         VALUES (?, ?, ?, ?, ?)'
                    )->execute([
                        $idEncomenda,
                        $encomenda['Estado'],
                        $encomenda['Estado'],
                        (int) $_SESSION['utilizador_id'],
                        'Pagamento confirmado manualmente.',
                    ]);
                    $resultadoEncomenda = 'encomenda_paga';
                }

                $pdo->commit();
                header('Location: admin.php?ok=' . $resultadoEncomenda . $secaoRetorno);
                exit;
            }

            if ($acao === 'eliminar_categoria') {
                $idCategoria = filter_input(INPUT_POST, 'idCategoria', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if (!$idCategoria) {
                    throw new InvalidArgumentException('Categoria inválida.');
                }

                $stmt = $pdo->prepare('SELECT Nome FROM Categoria WHERE IDCategoria = ?');
                $stmt->execute([$idCategoria]);
                $nomeCategoria = $stmt->fetchColumn();
                if ($nomeCategoria === false) {
                    throw new InvalidArgumentException('A categoria já não existe.');
                }
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM Produto WHERE IDCategoria = ?');
                $stmt->execute([$idCategoria]);
                if ((int) $stmt->fetchColumn() > 0) {
                    throw new InvalidArgumentException('Não é possível eliminar esta categoria enquanto tiver produtos associados. Edite primeiro esses produtos.');
                }
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM Categoria WHERE IDCategoriaPai = ?');
                $stmt->execute([$idCategoria]);
                if ((int) $stmt->fetchColumn() > 0) {
                    throw new InvalidArgumentException('Não é possível eliminar esta categoria enquanto tiver subcategorias.');
                }

                $pdo->prepare('DELETE FROM Categoria WHERE IDCategoria = ?')->execute([$idCategoria]);
                header('Location: admin.php?ok=categoria_eliminada');
                exit;
            }

            throw new InvalidArgumentException('Ação de administração inválida.');
        } catch (InvalidArgumentException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            admin_limpar_uploads($ficheirosUploadCriados);
            $erro = $ex->getMessage();
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            admin_limpar_uploads($ficheirosUploadCriados);
            error_log(
                'Falha ao guardar alteração no admin (ação '
                . (isset($acao) && is_string($acao) ? $acao : 'desconhecida')
                . '): ' . $ex->getMessage()
            );
            $erro = strpos($ex->getMessage(), 'ck_produto_promo') !== false
                ? 'O preço promocional tem de ser superior a 0 € e inferior ao preço normal.'
                : 'Não foi possível guardar a alteração. Verifique os dados e as relações da base de dados.';
        }
    }
}

$mensagens = [
    'produto' => 'Produto guardado com sucesso.',
    'categoria' => 'Categoria guardada com sucesso.',
    'categoria_eliminada' => 'Categoria eliminada com sucesso.',
    'fornecedor' => 'Fornecedor criado com sucesso.',
    'desativado' => 'Produto desativado.',
    'encomenda_entregue' => 'Encomenda marcada como entregue.',
    'encomenda_paga' => 'Pagamento da encomenda confirmado.',
    'funcionario' => 'Conta de funcionário criada com sucesso.',
];
$mensagem = $mensagens[$_GET['ok'] ?? ''] ?? '';

$totalEncomendas = (int) $pdo->query('SELECT COUNT(*) FROM Encomenda')->fetchColumn();
$totalAgendamentosCompras = (int) $pdo->query('SELECT COUNT(*) FROM AgendamentoCompra')->fetchColumn();
$encomendasPorPagina = 10;
$totalPaginasEncomendas = max(1, (int) ceil($totalEncomendas / $encomendasPorPagina));
$paginaEncomendas = isset($_GET['pagina_encomendas']) && is_string($_GET['pagina_encomendas'])
    && ctype_digit($_GET['pagina_encomendas'])
    ? max(1, min((int) $_GET['pagina_encomendas'], $totalPaginasEncomendas))
    : 1;
$totalHistorico = $isAdmin
    ? (int) $pdo->query('SELECT COUNT(*) FROM HistoricoEstadoEncomenda')->fetchColumn()
    : 0;
$totalPaginasHistorico = max(1, (int) ceil($totalHistorico / 15));
$paginaHistorico = isset($_GET['pagina_historico']) && is_string($_GET['pagina_historico'])
    && ctype_digit($_GET['pagina_historico'])
    ? max(1, min((int) $_GET['pagina_historico'], $totalPaginasHistorico))
    : 1;
$historicoEncomendas = $isAdmin
    ? $pdo->query(
        'SELECT h.IDHistorico, h.EstadoAnterior, h.EstadoNovo, h.Nota, h.DataAlteracao,
                e.NumeroEncomenda, u.Nome AS NomeResponsavel
         FROM HistoricoEstadoEncomenda h
         INNER JOIN Encomenda e ON e.IDEncomenda = h.IDEncomenda
         LEFT JOIN Utilizador u ON u.IDUtilizador = h.IDUtilizador
         ORDER BY h.DataAlteracao DESC, h.IDHistorico DESC
         LIMIT 15 OFFSET ' . (($paginaHistorico - 1) * 15)
    )->fetchAll()
    : [];
$totalFuncionarios = $isAdmin
    ? (int) $pdo->query("SELECT COUNT(*) FROM Utilizador WHERE Tipo = 'funcionario'")->fetchColumn()
    : 0;
$funcionarios = $isAdmin
    ? $pdo->query(
        "SELECT IDUtilizador, Nome, Username, Email, Ativo
         FROM Utilizador
         WHERE Tipo = 'funcionario'
         ORDER BY Nome, IDUtilizador"
    )->fetchAll()
    : [];
$offsetEncomendas = ($paginaEncomendas - 1) * $encomendasPorPagina;
$encomendas = $pdo->query(
    'SELECT e.IDEncomenda, e.NumeroEncomenda, e.IDAgendamento, e.NotasCliente,
            e.Estado, e.EstadoPagamento, e.MetodoPagamento,
            e.Total, e.DataCriacao, e.DataEntrega, e.EntregaNome, e.EntregaTelemovel,
            e.EntregaMorada, e.EntregaCodigoPostal, e.EntregaLocalidade,
            u.Nome AS NomeUtilizador, u.Email AS EmailUtilizador,
            (
                SELECT GROUP_CONCAT(CONCAT(ie.NomeProduto, \' x\', ie.Quantidade) SEPARATOR \', \')
                FROM ItemEncomenda ie
                WHERE ie.IDEncomenda = e.IDEncomenda
            ) AS Artigos
     FROM Encomenda e
     INNER JOIN Utilizador u ON u.IDUtilizador = e.IDUtilizador
     ORDER BY e.DataCriacao DESC, e.IDEncomenda DESC
     LIMIT ' . $encomendasPorPagina . ' OFFSET ' . $offsetEncomendas
)->fetchAll();
$encomendasAgendadas = $pdo->query(
    'SELECT e.IDEncomenda, e.NumeroEncomenda, e.IDAgendamento, e.NumeroCompraAgendada,
            e.NotasCliente, e.Estado, e.EstadoPagamento, e.MetodoPagamento,
            e.Total, e.DataCriacao, e.DataEntregaPrevista, e.DataEntrega,
            e.EntregaNome, e.EntregaTelemovel, e.EntregaMorada,
            e.EntregaCodigoPostal, e.EntregaLocalidade,
            u.Nome AS NomeUtilizador, u.Email AS EmailUtilizador,
            a.Estado AS EstadoAgendamento, a.ComprasDesdeConfirmacao,
            a.NumeroUltimaEncomenda, l.Nome AS NomeLista,
            COALESCE(
                e.NumeroCompraAgendada,
                CASE WHEN BINARY a.NumeroUltimaEncomenda = BINARY e.NumeroEncomenda
                     THEN a.ComprasDesdeConfirmacao
                     ELSE NULL END
            ) AS CompraNoCiclo,
            (
                SELECT GROUP_CONCAT(CONCAT(ie.NomeProduto, \' x\', ie.Quantidade) SEPARATOR \', \')
                FROM ItemEncomenda ie
                WHERE ie.IDEncomenda = e.IDEncomenda
            ) AS Artigos
     FROM Encomenda e
     INNER JOIN Utilizador u ON u.IDUtilizador = e.IDUtilizador
     LEFT JOIN AgendamentoCompra a ON a.IDAgendamento = e.IDAgendamento
     LEFT JOIN ListaCompra l ON l.IDListaCompra = a.IDListaCompra
     WHERE e.IDAgendamento IS NOT NULL
        OR e.NotasCliente = \'Encomenda recorrente confirmada pelo cliente; pagamento por confirmar.\'
     ORDER BY
        CASE
            WHEN a.Estado = \'aguardar_confirmacao\'
                 AND BINARY a.NumeroUltimaEncomenda = BINARY e.NumeroEncomenda THEN 0
            WHEN a.Estado IN (\'ativo\', \'aguardar_aprovacao\')
                 AND COALESCE(e.NumeroCompraAgendada, a.ComprasDesdeConfirmacao) >= 4 THEN 1
            ELSE 2
        END,
        CompraNoCiclo DESC, e.DataCriacao DESC'
)->fetchAll();
$agendamentosAdmin = $pdo->query(
    'SELECT a.IDAgendamento, a.Frequencia, a.DataProxima, a.Estado,
            a.ComprasDesdeConfirmacao, a.NumeroUltimaEncomenda, a.UltimoResultado,
            l.Nome AS NomeLista, u.Nome AS NomeUtilizador, u.Email AS EmailUtilizador
     FROM AgendamentoCompra a
     INNER JOIN Utilizador u ON u.IDUtilizador = a.IDUtilizador
     INNER JOIN ListaCompra l ON l.IDListaCompra = a.IDListaCompra
     ORDER BY
        CASE
            WHEN a.Estado = \'aguardar_confirmacao\' THEN 0
            WHEN a.Estado IN (\'ativo\', \'aguardar_aprovacao\')
                 AND a.ComprasDesdeConfirmacao >= 4 THEN 1
            WHEN a.Estado = \'cancelado\' THEN 3
            ELSE 2
        END,
        a.ComprasDesdeConfirmacao DESC, a.DataProxima ASC, a.IDAgendamento DESC'
)->fetchAll();

$pesquisaProdutos = isset($_GET['pesquisa_produtos']) && is_string($_GET['pesquisa_produtos'])
    ? trim($_GET['pesquisa_produtos'])
    : '';
$pesquisaFornecedores = isset($_GET['pesquisa_fornecedores']) && is_string($_GET['pesquisa_fornecedores'])
    ? trim($_GET['pesquisa_fornecedores'])
    : '';
$totalProdutos = (int) $pdo->query('SELECT COUNT(*) FROM Produto')->fetchColumn();
$totalFornecedores = (int) $pdo->query('SELECT COUNT(*) FROM Fornecedor')->fetchColumn();

$categorias = $pdo->query('SELECT IDCategoria, IDCategoriaPai, Nome, Slug, Ativo FROM Categoria ORDER BY Nome ASC, IDCategoria ASC')->fetchAll();
$categoriasPorPagina = 10;
$totalPaginasCategorias = max(1, (int) ceil(count($categorias) / $categoriasPorPagina));
$paginaCategorias = isset($_GET['pagina_categorias']) && is_string($_GET['pagina_categorias'])
    && ctype_digit($_GET['pagina_categorias'])
    ? max(1, min((int) $_GET['pagina_categorias'], $totalPaginasCategorias))
    : 1;
$categoriasPagina = array_slice($categorias, ($paginaCategorias - 1) * $categoriasPorPagina, $categoriasPorPagina);
$fornecedores = $pdo->query(
    'SELECT IDFornecedor, Nome FROM Fornecedor ORDER BY Nome'
)->fetchAll();

$filtroProdutos = '';
$parametrosPesquisaProdutos = [];
if ($pesquisaProdutos !== '') {
    $filtroProdutos = ' WHERE p.Nome LIKE ? OR p.SKU LIKE ? OR CAST(p.IDProduto AS CHAR) LIKE ?';
    $termoProduto = '%' . $pesquisaProdutos . '%';
    $parametrosPesquisaProdutos = [$termoProduto, $termoProduto, $termoProduto];
}
$stmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM Produto p' . $filtroProdutos
);
$stmt->execute($parametrosPesquisaProdutos);
$totalProdutosFiltrados = (int) $stmt->fetchColumn();
$totalPaginasProdutos = max(1, (int) ceil($totalProdutosFiltrados / 10));
$paginaProdutos = isset($_GET['pagina_produtos']) && is_string($_GET['pagina_produtos'])
    && ctype_digit($_GET['pagina_produtos'])
    ? max(1, min((int) $_GET['pagina_produtos'], $totalPaginasProdutos))
    : 1;
$stmt = $pdo->prepare(
    'SELECT p.IDProduto, p.SKU, p.Nome, p.Preco, p.StockQuantidade, p.Ativo, p.Imagem,
            c.Nome AS CategoriaNome
     FROM Produto p
     LEFT JOIN Categoria c ON c.IDCategoria = p.IDCategoria'
    . $filtroProdutos
    . ' ORDER BY p.Nome
        LIMIT 10 OFFSET ' . (($paginaProdutos - 1) * 10)
);
$stmt->execute($parametrosPesquisaProdutos);
$produtos = $stmt->fetchAll();

$filtroFornecedores = '';
$parametrosPesquisaFornecedores = [];
if ($pesquisaFornecedores !== '') {
    $filtroFornecedores = '
     WHERE f.Nome LIKE ?
        OR CAST(f.IDFornecedor AS CHAR) LIKE ?
        OR COALESCE(f.NIF, \'\') LIKE ?
        OR COALESCE(f.Telefone, \'\') LIKE ?
        OR EXISTS (
            SELECT 1
            FROM Produto p
            WHERE p.IDFornecedor = f.IDFornecedor
              AND (p.Nome LIKE ? OR p.SKU LIKE ?)
        )';
    $termoFornecedor = '%' . $pesquisaFornecedores . '%';
    $parametrosPesquisaFornecedores = array_fill(0, 6, $termoFornecedor);
}
$stmt = $pdo->prepare('SELECT COUNT(*) FROM Fornecedor f' . $filtroFornecedores);
$stmt->execute($parametrosPesquisaFornecedores);
$totalFornecedoresFiltrados = (int) $stmt->fetchColumn();
$totalPaginasFornecedores = max(1, (int) ceil($totalFornecedoresFiltrados / 10));
$paginaFornecedores = isset($_GET['pagina_fornecedores']) && is_string($_GET['pagina_fornecedores'])
    && ctype_digit($_GET['pagina_fornecedores'])
    ? max(1, min((int) $_GET['pagina_fornecedores'], $totalPaginasFornecedores))
    : 1;
$stmt = $pdo->prepare(
    'SELECT f.IDFornecedor, f.Nome, f.NIF, f.Email, f.Telefone, f.Localidade,
            (
                SELECT GROUP_CONCAT(p.Nome ORDER BY p.Nome SEPARATOR \', \')
                FROM Produto p
                WHERE p.IDFornecedor = f.IDFornecedor
            ) AS Produtos
     FROM Fornecedor f'
    . $filtroFornecedores
    . ' ORDER BY f.Nome
        LIMIT 10 OFFSET ' . (($paginaFornecedores - 1) * 10)
);
$stmt->execute($parametrosPesquisaFornecedores);
$fornecedoresPagina = $stmt->fetchAll();

$parametrosPaginacaoProdutos = [
    'pesquisa_produtos' => $pesquisaProdutos,
    'pesquisa_fornecedores' => $pesquisaFornecedores,
    'pagina_fornecedores' => $paginaFornecedores,
];
$parametrosPaginacaoFornecedores = [
    'pesquisa_produtos' => $pesquisaProdutos,
    'pagina_produtos' => $paginaProdutos,
    'pesquisa_fornecedores' => $pesquisaFornecedores,
];
$parametrosLimparPesquisaProdutos = $parametrosPaginacaoProdutos;
unset($parametrosLimparPesquisaProdutos['pesquisa_produtos']);
$parametrosLimparPesquisaFornecedores = $parametrosPaginacaoFornecedores;
unset($parametrosLimparPesquisaFornecedores['pesquisa_fornecedores']);

$produtoEdicao = $produtoVazio;
$mostrarFormularioProduto = isset($_GET['novo_produto']);
if (isset($_GET['editar_produto']) && is_string($_GET['editar_produto']) && ctype_digit($_GET['editar_produto'])) {
    $stmt = $pdo->prepare('SELECT * FROM Produto WHERE IDProduto = ?');
    $stmt->execute([(int) $_GET['editar_produto']]);
    $produtoEdicao = $stmt->fetch() ?: $produtoVazio;
    $mostrarFormularioProduto = (bool) $produtoEdicao['IDProduto'];
}

$categoriaEdicao = $categoriaVazia;
$mostrarFormularioCategoria = isset($_GET['nova_categoria']);
if (isset($_GET['editar_categoria']) && is_string($_GET['editar_categoria']) && ctype_digit($_GET['editar_categoria'])) {
    $stmt = $pdo->prepare('SELECT * FROM Categoria WHERE IDCategoria = ?');
    $stmt->execute([(int) $_GET['editar_categoria']]);
    $categoriaEdicao = $stmt->fetch() ?: $categoriaVazia;
    $mostrarFormularioCategoria = (bool) $categoriaEdicao['IDCategoria'];
}

if ($erro !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['acao'] ?? '') === 'guardar_produto') {
        $produtoEdicao = array_merge($produtoVazio, [
            'IDProduto' => admin_post_campo('idProduto'),
            'SKU' => admin_post_campo('sku'),
            'Nome' => admin_post_campo('nome'),
            'Descricao' => admin_post_campo('descricao'),
            'Marca' => admin_post_campo('marca'),
            'IDCategoria' => admin_post_campo('idCategoria'),
            'IDFornecedor' => admin_post_campo('idFornecedor'),
            'Preco' => admin_post_campo('preco'),
            'PrecoPromocional' => admin_post_campo('precoPromocional'),
            'TaxaIVA' => admin_post_campo('taxaIva'),
            'Unidade' => admin_post_campo('unidade'),
            'StockQuantidade' => admin_post_campo('stockQuantidade'),
            'Alergenios' => admin_post_campo('alergenios'),
            'Imagem' => admin_post_campo('imagem_card_atual'),
            'Destaque' => isset($_POST['destaque']) ? '1' : '0',
            'Ativo' => isset($_POST['ativo']) ? '1' : '0',
        ]);
        $mostrarFormularioProduto = true;
    } elseif (($_POST['acao'] ?? '') === 'guardar_categoria') {
        $categoriaEdicao = array_merge($categoriaVazia, [
            'IDCategoria' => admin_post_campo('idCategoria'),
            'IDCategoriaPai' => admin_post_campo('idCategoriaPai'),
            'Nome' => admin_post_campo('nome'),
            'Slug' => admin_post_campo('slug'),
            'Ativo' => isset($_POST['ativo']) ? '1' : '0',
        ]);
        $mostrarFormularioCategoria = true;
    } elseif (($_POST['acao'] ?? '') === 'guardar_fornecedor') {
        $fornecedorEdicao = [
            'Nome' => admin_post_campo('nome'),
            'NIF' => admin_post_campo('nif'),
            'Email' => admin_post_campo('email'),
            'Telefone' => admin_post_campo('telefone'),
            'Endereco' => admin_post_campo('endereco'),
            'CodigoPostal' => admin_post_campo('codigoPostal'),
            'Localidade' => admin_post_campo('localidade'),
            'Pais' => admin_post_campo('pais'),
            'Notas' => admin_post_campo('notas'),
        ];
    }
}

function admin_campo(array $dados, string $campo): string {
    return e((string) ($dados[$campo] ?? ''));
}

function admin_url_paginacao(array $parametros, string $parametroPagina, int $pagina): string {
    $parametros[$parametroPagina] = $pagina;
    return 'admin.php?' . http_build_query($parametros);
}

function admin_post_campo(string $campo): string {
    $valor = $_POST[$campo] ?? '';
    return is_scalar($valor) ? (string) $valor : '';
}

function admin_imagem_local_valida(string $imagem): bool {
    $caminhoRelativo = rawurldecode($imagem);
    if (!preg_match('~^imagens[\\\\/]produtos[\\\\/]~i', $caminhoRelativo)) {
        return false;
    }

    $raizImagens = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'imagens' . DIRECTORY_SEPARATOR . 'produtos');
    $caminhoImagem = realpath(__DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $caminhoRelativo));
    $extensao = strtolower(pathinfo($caminhoRelativo, PATHINFO_EXTENSION));
    return $raizImagens !== false
        && $caminhoImagem !== false
        && strpos($caminhoImagem, $raizImagens . DIRECTORY_SEPARATOR) === 0
        && in_array($extensao, ['jpg', 'jpeg', 'png', 'webp'], true)
        && is_file($caminhoImagem);
}

function admin_imagem_e_catalogo(
    string $caminho,
    string $imagemAtual,
    string $imagemCatalogoAutomatica
): bool {
    return $caminho === $imagemAtual
        || $caminho === $imagemCatalogoAutomatica
        || strpos(basename(rawurldecode($caminho)), 'cartao-') === 0;
}

function admin_ids_post(string $campo): array {
    $ids = $_POST[$campo] ?? [];
    if (!is_array($ids)) {
        throw new InvalidArgumentException('Seleção de imagens inválida.');
    }
    $resultado = [];
    foreach ($ids as $id) {
        if (!is_string($id) || !ctype_digit($id) || (int) $id < 1) {
            throw new InvalidArgumentException('Seleção de imagens inválida.');
        }
        $resultado[] = (int) $id;
    }
    return array_values(array_unique($resultado));
}

function admin_uploads(string $campo, int $limite): array {
    if (!isset($_FILES[$campo])) {
        return [];
    }
    $ficheiros = $_FILES[$campo];
    if (!is_array($ficheiros) || !isset($ficheiros['error'])) {
        throw new InvalidArgumentException('O envio de imagens não é válido.');
    }

    $normalizados = [];
    if (is_array($ficheiros['error'])) {
        foreach ($ficheiros['error'] as $indice => $erroUpload) {
            $normalizados[] = [
                'name' => $ficheiros['name'][$indice] ?? '',
                'tmp_name' => $ficheiros['tmp_name'][$indice] ?? '',
                'size' => $ficheiros['size'][$indice] ?? 0,
                'error' => $erroUpload,
            ];
        }
    } else {
        $normalizados[] = $ficheiros;
    }

    $uploads = [];
    foreach ($normalizados as $ficheiro) {
        $erroUpload = (int) $ficheiro['error'];
        if ($erroUpload === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($erroUpload !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Não foi possível enviar uma das imagens. Verifique o tamanho e tente novamente.');
        }
        if (count($uploads) >= $limite) {
            throw new InvalidArgumentException('Selecione no máximo ' . $limite . ' ficheiro(s) de imagem.');
        }
        if ((int) $ficheiro['size'] > 5 * 1024 * 1024 || !is_uploaded_file((string) $ficheiro['tmp_name'])) {
            throw new InvalidArgumentException('Cada imagem deve ter no máximo 5 MB.');
        }
        $informacaoImagem = @getimagesize((string) $ficheiro['tmp_name']);
        $tipoMime = $informacaoImagem['mime'] ?? '';
        $extensoesPermitidas = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($extensoesPermitidas[$tipoMime])) {
            throw new InvalidArgumentException('Use imagens JPG, PNG ou WebP.');
        }
        $uploads[] = ['tmp_name' => (string) $ficheiro['tmp_name'], 'extension' => $extensoesPermitidas[$tipoMime]];
    }
    return $uploads;
}

function admin_guardar_upload(array $upload, int $idProduto, string $tipo, array &$ficheirosCriados): string {
    $pasta = __DIR__ . DIRECTORY_SEPARATOR . 'imagens' . DIRECTORY_SEPARATOR . 'produtos'
        . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'produto-' . $idProduto;
    if (!is_dir($pasta) && !mkdir($pasta, 0755, true) && !is_dir($pasta)) {
        throw new InvalidArgumentException('Não foi possível criar a pasta de imagens do produto.');
    }
    $nomeFicheiro = $tipo . '-' . bin2hex(random_bytes(12)) . '.' . $upload['extension'];
    $caminhoCompleto = $pasta . DIRECTORY_SEPARATOR . $nomeFicheiro;
    if (!move_uploaded_file($upload['tmp_name'], $caminhoCompleto)) {
        throw new InvalidArgumentException('Não foi possível guardar uma das imagens enviadas.');
    }
    $ficheirosCriados[] = $caminhoCompleto;
    return 'imagens/produtos/uploads/produto-' . $idProduto . '/' . rawurlencode($nomeFicheiro);
}

function admin_apagar_imagem_upload(string $caminho, int $idProduto): void {
    $prefixoEsperado = 'imagens/produtos/uploads/produto-' . $idProduto . '/';
    if (strpos($caminho, $prefixoEsperado) !== 0) {
        return;
    }
    $caminhoReal = realpath(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, rawurldecode($caminho)));
    $pastaReal = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'imagens' . DIRECTORY_SEPARATOR . 'produtos'
        . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'produto-' . $idProduto);
    if ($caminhoReal !== false && $pastaReal !== false && strpos($caminhoReal, $pastaReal . DIRECTORY_SEPARATOR) === 0) {
        if (is_file($caminhoReal) && !unlink($caminhoReal)) {
            error_log('Não foi possível remover imagem de produto: ' . $caminhoReal);
        }
    }
}

function admin_limpar_uploads(array $ficheiros): void {
    foreach ($ficheiros as $ficheiro) {
        if (is_file($ficheiro) && !unlink($ficheiro)) {
            error_log('Não foi possível limpar upload temporário de produto: ' . $ficheiro);
        }
    }
}

function admin_csrf(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Administração | Cantinho</title>
  <link rel="stylesheet" href="css/admin/admin.css">
</head>
<body class="admin-page">
  <header class="admin-topbar">
    <a class="brand" href="index.php">
      <span class="brand-mark"><svg class="svg" viewBox="0 0 24 24"><path d="M20 4C12 4 5 8 5 15c0 2 1 4 3 5 1-5 4-8 9-11-4 4-6 7-7 11 6 0 10-4 10-16Z"/></svg></span>
      <span>Cantinho</span>
    </a>
    <div class="admin-topbar-actions">
      <a class="admin-secondary-button" href="index.php">Voltar à loja</a>
      <a class="admin-secondary-button" href="conta/logout.php">Terminar sessão</a>
    </div>
  </header>

  <main class="admin-shell">
    <div class="admin-heading">
      <div>
        <p class="eyebrow">Área reservada</p>
        <h1><?= $isAdmin ? 'Administração' : 'Gestão de encomendas' ?></h1>
        <p><?= $isAdmin ? 'Gerir produtos, categorias, fornecedores e encomendas da loja.' : 'Consultar encomendas e atualizar o estado de entrega e pagamento.' ?></p>
      </div>
    </div>

    <nav class="admin-nav" aria-label="Secções de administração">
      <a href="#encomendas">Encomendas <span><?= $totalEncomendas ?></span></a>
      <a href="#encomendas-agendadas">Agendamentos <span><?= $totalAgendamentosCompras ?></span></a>
      <?php if ($isAdmin): ?>
        <a href="#historico">Histórico <span><?= $totalHistorico ?></span></a>
        <a href="#produtos">Produtos <span><?= $totalProdutos ?></span></a>
        <a href="#categorias">Categorias <span><?= count($categorias) ?></span></a>
        <a href="#fornecedores">Fornecedores <span><?= $totalFornecedores ?></span></a>
        <a href="#funcionarios">Funcionários <span><?= $totalFuncionarios ?></span></a>
      <?php endif; ?>
    </nav>

    <?php if ($mensagem): ?>
      <div class="admin-alert admin-alert-ok" role="status"><?= e($mensagem) ?></div>
    <?php endif; ?>
    <?php if ($erro): ?>
      <div class="admin-alert admin-alert-error" role="alert"><?= e($erro) ?></div>
    <?php endif; ?>

    <section class="admin-section" id="encomendas">
      <div class="admin-section-heading">
        <div>
          <h2>Encomendas</h2>
          <p>Consulte as encomendas dos clientes e atualize a entrega e o pagamento.</p>
        </div>
      </div>
      <div class="admin-table-wrap">
        <table class="admin-table admin-orders-table">
          <thead>
            <tr>
              <th>Encomenda</th>
              <th>Cliente e entrega</th>
              <th>Artigos</th>
              <th>Total</th>
              <th>Estado</th>
              <th>Pagamento</th>
              <th>Ações</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($encomendas as $encomenda): ?>
              <?php
                $estadosEncomenda = [
                    'pedido' => 'Encomendado',
                    'em_preparacao' => 'Em preparação',
                    'a_entregar' => 'A entregar',
                    'entregue' => 'Entregue',
                    'cancelada' => 'Cancelada',
                ];
                $estadoPagamento = [
                    'pendente' => 'Pendente',
                    'pago' => 'Pago',
                    'falhado' => 'Falhado',
                    'reembolsado' => 'Reembolsado',
                ];
              ?>
              <tr>
                <td>
                  <strong><?= e($encomenda['NumeroEncomenda']) ?></strong>
                  <small><?= e(date('d/m/Y H:i', strtotime($encomenda['DataCriacao']))) ?></small>
                  <?php if ($encomenda['IDAgendamento'] || $encomenda['NotasCliente'] === 'Encomenda recorrente confirmada pelo cliente; pagamento por confirmar.'): ?>
                    <small><span class="admin-scheduled-badge">Agendada</span></small>
                  <?php endif; ?>
                </td>
                <td>
                  <strong><?= e($encomenda['EntregaNome']) ?></strong>
                  <small><?= e($encomenda['EmailUtilizador']) ?><?= $encomenda['EntregaTelemovel'] ? ' · ' . e($encomenda['EntregaTelemovel']) : '' ?></small>
                  <small><?= e($encomenda['EntregaMorada']) ?>, <?= e($encomenda['EntregaCodigoPostal']) ?> <?= e($encomenda['EntregaLocalidade']) ?></small>
                </td>
                <td><?= e($encomenda['Artigos'] ?? 'Sem artigos registados') ?></td>
                <td><?= number_format((float) $encomenda['Total'], 2, ',', '.') ?> €</td>
                <td><span class="admin-status admin-order-status is-<?= e($encomenda['Estado']) ?>"><?= e($estadosEncomenda[$encomenda['Estado']] ?? $encomenda['Estado']) ?></span></td>
                <td>
                  <span class="admin-status admin-payment-status is-<?= e($encomenda['EstadoPagamento']) ?>"><?= e($estadoPagamento[$encomenda['EstadoPagamento']] ?? $encomenda['EstadoPagamento']) ?></span>
                  <small><?= e($encomenda['MetodoPagamento']) ?></small>
                </td>
                <td>
                  <div class="admin-order-actions">
                    <?php if ($encomenda['Estado'] !== 'entregue' && $encomenda['Estado'] !== 'cancelada'): ?>
                      <form method="post" action="admin.php#encomendas">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="acao" value="marcar_encomenda_entregue">
                        <input type="hidden" name="idEncomenda" value="<?= (int) $encomenda['IDEncomenda'] ?>">
                        <button class="admin-primary-button" type="submit">Marcar entregue</button>
                      </form>
                    <?php endif; ?>
                    <?php if ($encomenda['EstadoPagamento'] === 'pendente'): ?>
                      <form method="post" action="admin.php#encomendas" onsubmit="return confirm('Confirmar que o pagamento desta encomenda foi recebido?');">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="acao" value="marcar_encomenda_paga">
                        <input type="hidden" name="idEncomenda" value="<?= (int) $encomenda['IDEncomenda'] ?>">
                        <button class="admin-secondary-button" type="submit">Marcar pago</button>
                      </form>
                    <?php endif; ?>
                    <?php if ($encomenda['Estado'] === 'entregue' && $encomenda['EstadoPagamento'] !== 'pendente'): ?>
                      <small><?= $encomenda['DataEntrega'] ? 'Entregue em ' . e(date('d/m/Y H:i', strtotime($encomenda['DataEntrega']))) : 'Estado atualizado' ?></small>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$encomendas): ?>
              <tr><td colspan="7">Ainda não existem encomendas.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php if ($totalPaginasEncomendas > 1): ?>
        <nav class="admin-pagination" aria-label="Paginação das encomendas">
          <?php if ($paginaEncomendas > 1): ?>
            <a href="<?= e(admin_url_paginacao([], 'pagina_encomendas', $paginaEncomendas - 1)) ?>#encomendas" aria-label="Página anterior">‹</a>
          <?php endif; ?>
          <?php for ($pagina = max(1, $paginaEncomendas - 2); $pagina <= min($totalPaginasEncomendas, $paginaEncomendas + 2); $pagina++): ?>
            <a href="<?= e(admin_url_paginacao([], 'pagina_encomendas', $pagina)) ?>#encomendas"
               class="<?= $pagina === $paginaEncomendas ? 'is-current' : '' ?>"
               <?= $pagina === $paginaEncomendas ? 'aria-current="page"' : '' ?>><?= $pagina ?></a>
          <?php endfor; ?>
          <?php if ($paginaEncomendas < $totalPaginasEncomendas): ?>
            <a href="<?= e(admin_url_paginacao([], 'pagina_encomendas', $paginaEncomendas + 1)) ?>#encomendas" aria-label="Página seguinte">›</a>
          <?php endif; ?>
          <span>Página <?= $paginaEncomendas ?> de <?= $totalPaginasEncomendas ?></span>
        </nav>
      <?php endif; ?>
    </section>

    <section class="admin-section" id="encomendas-agendadas">
      <div class="admin-section-heading">
        <div>
          <h2>Agendamentos de compras</h2>
          <p>Os ciclos mais próximos da renovação aparecem primeiro. O cliente é convidado a renovar após cinco compras aprovadas.</p>
        </div>
      </div>

      <h3 id="encomendas-agendadas-lista">Encomendas recorrentes geradas</h3>
      <p>Atualize a entrega e o pagamento das encomendas criadas após aprovação do cliente.</p>
      <div class="admin-table-wrap">
        <table class="admin-table admin-orders-table">
          <thead>
            <tr>
              <th>Encomenda</th>
              <th>Cliente e agendamento</th>
              <th>Artigos</th>
              <th>Total</th>
              <th>Ciclo</th>
              <th>Estado</th>
              <th>Pagamento</th>
              <th>Ações</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($encomendasAgendadas as $encomendaAgendada): ?>
              <?php
                $estadosEncomenda = [
                    'pedido' => 'Encomendado',
                    'em_preparacao' => 'Em preparação',
                    'a_entregar' => 'A entregar',
                    'entregue' => 'Entregue',
                    'cancelada' => 'Cancelada',
                ];
                $estadoPagamento = [
                    'pendente' => 'Pendente',
                    'pago' => 'Pago',
                    'falhado' => 'Falhado',
                    'reembolsado' => 'Reembolsado',
                ];
                $renovacaoPendente = $encomendaAgendada['EstadoAgendamento'] === 'aguardar_confirmacao'
                    && $encomendaAgendada['NumeroUltimaEncomenda'] === $encomendaAgendada['NumeroEncomenda'];
              ?>
              <tr>
                <td>
                  <strong><?= e($encomendaAgendada['NumeroEncomenda']) ?></strong>
                  <small><?= e(date('d/m/Y H:i', strtotime($encomendaAgendada['DataCriacao']))) ?></small>
                  <?php if ($encomendaAgendada['DataEntregaPrevista']): ?>
                    <small>Entrega prevista: <?= e(date('d/m/Y', strtotime($encomendaAgendada['DataEntregaPrevista']))) ?></small>
                  <?php endif; ?>
                </td>
                <td>
                  <strong><?= e($encomendaAgendada['EntregaNome']) ?></strong>
                  <small><?= e($encomendaAgendada['EmailUtilizador']) ?></small>
                  <small><?= e($encomendaAgendada['NomeLista'] ?? 'Lista agendada') ?></small>
                </td>
                <td><?= e($encomendaAgendada['Artigos'] ?? 'Sem artigos registados') ?></td>
                <td><?= number_format((float) $encomendaAgendada['Total'], 2, ',', '.') ?> €</td>
                <td>
                  <?php if ($encomendaAgendada['CompraNoCiclo']): ?>
                    <strong><?= (int) $encomendaAgendada['CompraNoCiclo'] ?>/5</strong>
                    <small><?= $renovacaoPendente ? 'Renovação pendente' : 'compras no ciclo' ?></small>
                  <?php else: ?>
                    <small>Histórico anterior à ligação do agendamento</small>
                  <?php endif; ?>
                </td>
                <td><span class="admin-status admin-order-status is-<?= e($encomendaAgendada['Estado']) ?>"><?= e($estadosEncomenda[$encomendaAgendada['Estado']] ?? $encomendaAgendada['Estado']) ?></span></td>
                <td>
                  <span class="admin-status admin-payment-status is-<?= e($encomendaAgendada['EstadoPagamento']) ?>"><?= e($estadoPagamento[$encomendaAgendada['EstadoPagamento']] ?? $encomendaAgendada['EstadoPagamento']) ?></span>
                  <small><?= e($encomendaAgendada['MetodoPagamento']) ?></small>
                </td>
                <td>
                  <div class="admin-order-actions">
                    <?php if ($encomendaAgendada['Estado'] !== 'entregue' && $encomendaAgendada['Estado'] !== 'cancelada'): ?>
                      <form method="post" action="admin.php#encomendas-agendadas">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="acao" value="marcar_encomenda_entregue">
                        <input type="hidden" name="idEncomenda" value="<?= (int) $encomendaAgendada['IDEncomenda'] ?>">
                        <input type="hidden" name="secaoRetorno" value="encomendas-agendadas">
                        <button class="admin-primary-button" type="submit">Marcar entregue</button>
                      </form>
                    <?php endif; ?>
                    <?php if ($encomendaAgendada['EstadoPagamento'] === 'pendente'): ?>
                      <form method="post" action="admin.php#encomendas-agendadas" onsubmit="return confirm('Confirmar que o pagamento desta encomenda foi recebido?');">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="acao" value="marcar_encomenda_paga">
                        <input type="hidden" name="idEncomenda" value="<?= (int) $encomendaAgendada['IDEncomenda'] ?>">
                        <input type="hidden" name="secaoRetorno" value="encomendas-agendadas">
                        <button class="admin-secondary-button" type="submit">Marcar pago</button>
                      </form>
                    <?php endif; ?>
                    <?php if ($encomendaAgendada['Estado'] === 'entregue' && $encomendaAgendada['EstadoPagamento'] !== 'pendente'): ?>
                      <small><?= $encomendaAgendada['DataEntrega'] ? 'Entregue em ' . e(date('d/m/Y H:i', strtotime($encomendaAgendada['DataEntrega']))) : 'Estado atualizado' ?></small>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$encomendasAgendadas): ?>
              <tr><td colspan="8">Ainda não existem encomendas agendadas.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <?php if ($isAdmin): ?>
    <section class="admin-section" id="historico">
      <div class="admin-section-heading">
        <div>
          <h2>Histórico de encomendas</h2>
          <p>Consulte as alterações de estado e as confirmações de pagamento realizadas pela equipa.</p>
        </div>
      </div>
      <div class="admin-table-wrap">
        <table class="admin-table admin-history-table">
          <thead>
            <tr><th>Data</th><th>Encomenda</th><th>Alteração</th><th>Nota</th><th>Responsável</th></tr>
          </thead>
          <tbody>
            <?php foreach ($historicoEncomendas as $evento): ?>
              <?php
                $nomesEstado = [
                    'pedido' => 'Encomendado',
                    'em_preparacao' => 'Em preparação',
                    'a_entregar' => 'A entregar',
                    'entregue' => 'Entregue',
                    'cancelada' => 'Cancelada',
                ];
                $alteracaoEstado = $evento['EstadoAnterior'] === null
                    ? 'Encomenda criada'
                    : ($nomesEstado[$evento['EstadoAnterior']] ?? $evento['EstadoAnterior'])
                        . ' → ' . ($nomesEstado[$evento['EstadoNovo']] ?? $evento['EstadoNovo']);
              ?>
              <tr>
                <td><?= e(date('d/m/Y H:i', strtotime($evento['DataAlteracao']))) ?></td>
                <td><?= e($evento['NumeroEncomenda']) ?></td>
                <td><?= e($alteracaoEstado) ?></td>
                <td><?= e($evento['Nota'] ?? '') ?></td>
                <td><?= e($evento['NomeResponsavel'] ?? 'Sistema') ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$historicoEncomendas): ?>
              <tr><td colspan="5">Ainda não há alterações registadas.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php if ($totalPaginasHistorico > 1): ?>
        <nav class="admin-pagination" aria-label="Paginação do histórico">
          <?php if ($paginaHistorico > 1): ?>
            <a href="<?= e(admin_url_paginacao([], 'pagina_historico', $paginaHistorico - 1)) ?>#historico" aria-label="Página anterior">‹</a>
          <?php endif; ?>
          <?php for ($pagina = max(1, $paginaHistorico - 2); $pagina <= min($totalPaginasHistorico, $paginaHistorico + 2); $pagina++): ?>
            <a href="<?= e(admin_url_paginacao([], 'pagina_historico', $pagina)) ?>#historico"
               class="<?= $pagina === $paginaHistorico ? 'is-current' : '' ?>"
               <?= $pagina === $paginaHistorico ? 'aria-current="page"' : '' ?>><?= $pagina ?></a>
          <?php endfor; ?>
          <?php if ($paginaHistorico < $totalPaginasHistorico): ?>
            <a href="<?= e(admin_url_paginacao([], 'pagina_historico', $paginaHistorico + 1)) ?>#historico" aria-label="Página seguinte">›</a>
          <?php endif; ?>
          <span>Página <?= $paginaHistorico ?> de <?= $totalPaginasHistorico ?></span>
        </nav>
      <?php endif; ?>
    </section>

    <section class="admin-section" id="produtos">
      <div class="admin-section-heading">
        <div>
          <h2>Produtos</h2>
          <p>Consulte o catálogo e edite cada produto individualmente.</p>
        </div>
        <a class="admin-primary-button" href="admin.php?novo_produto=1#form-produto">+ Adicionar produto</a>
      </div>
      <form class="admin-list-search" method="get" action="admin.php#produtos">
        <label for="pesquisa-produtos">Pesquisar produtos</label>
        <div class="admin-search-control">
          <input id="pesquisa-produtos" name="pesquisa_produtos" type="search" value="<?= e($pesquisaProdutos) ?>" placeholder="Nome, SKU ou número do produto">
          <input type="hidden" name="pesquisa_fornecedores" value="<?= e($pesquisaFornecedores) ?>">
          <input type="hidden" name="pagina_fornecedores" value="<?= $paginaFornecedores ?>">
          <button class="admin-primary-button" type="submit">Pesquisar</button>
          <?php if ($pesquisaProdutos !== ''): ?>
            <a class="admin-secondary-button" href="<?= e(admin_url_paginacao($parametrosLimparPesquisaProdutos, 'pagina_produtos', 1)) ?>#produtos">Limpar</a>
          <?php endif; ?>
        </div>
        <p><?= $totalProdutosFiltrados ?> <?= $totalProdutosFiltrados === 1 ? 'produto encontrado' : 'produtos encontrados' ?></p>
      </form>

      <?php if ($mostrarFormularioProduto): ?>
      <form class="admin-form admin-form-featured" id="form-produto" method="post" enctype="multipart/form-data" action="admin.php#form-produto">
        <?php
          $imagensProduto = produto_imagens((string) ($produtoEdicao['Nome'] ?? ''));
          $imagemCardAtual = (string) ($produtoEdicao['Imagem'] ?? '') ?: $imagensProduto['principal'];
          $galeriaGuardada = !empty($produtoEdicao['IDProduto'])
              ? produto_galeria_listar($pdo, (int) $produtoEdicao['IDProduto'])
              : [];
          if (strpos(basename(rawurldecode($imagemCardAtual)), 'destaque-') === 0
              || in_array($imagemCardAtual, $imagensProduto['galeria'], true)
              || in_array($imagemCardAtual, array_column($galeriaGuardada, 'Caminho'), true)) {
              $imagemCardAtual = $imagensProduto['principal'];
          }
          $galeriaGuardada = array_values(array_filter(
              $galeriaGuardada,
              static function (array $imagemGaleria) use ($imagemCardAtual, $imagensProduto): bool {
                  return !admin_imagem_e_catalogo(
                      (string) $imagemGaleria['Caminho'],
                      $imagemCardAtual,
                      $imagensProduto['principal']
                  );
              }
          ));
        ?>
        <?= admin_csrf() ?>
        <input type="hidden" name="acao" value="guardar_produto">
        <input type="hidden" name="idProduto" value="<?= admin_campo($produtoEdicao, 'IDProduto') ?>">
        <div class="admin-form-heading">
          <div>
            <p class="admin-form-kicker"><?= $produtoEdicao['IDProduto'] ? 'A editar produto' : 'Novo produto' ?></p>
            <h3><?= $produtoEdicao['IDProduto'] ? admin_campo($produtoEdicao, 'Nome') : 'Adicionar produto ao catálogo' ?></h3>
          </div>
          <a class="admin-secondary-button" href="admin.php#produtos">Cancelar</a>
        </div>

        <div class="admin-form-grid">
          <label>SKU *
            <input name="sku" maxlength="40" value="<?= admin_campo($produtoEdicao, 'SKU') ?>" required>
          </label>
          <label>Nome *
            <input name="nome" maxlength="150" value="<?= admin_campo($produtoEdicao, 'Nome') ?>" required>
          </label>
          <label>Categoria *
            <select name="idCategoria" required>
              <option value="">Selecione uma categoria</option>
              <?php foreach ($categorias as $categoria): ?>
                <option value="<?= (int) $categoria['IDCategoria'] ?>" <?= (string) $categoria['IDCategoria'] === (string) ($produtoEdicao['IDCategoria'] ?? '') ? 'selected' : '' ?>>
                  <?= e($categoria['Nome']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Fornecedor
            <select name="idFornecedor">
              <option value="">Sem fornecedor</option>
              <?php foreach ($fornecedores as $fornecedor): ?>
                <option value="<?= (int) $fornecedor['IDFornecedor'] ?>" <?= (string) $fornecedor['IDFornecedor'] === (string) ($produtoEdicao['IDFornecedor'] ?? '') ? 'selected' : '' ?>>
                  <?= e($fornecedor['Nome']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Marca
            <input name="marca" maxlength="80" value="<?= admin_campo($produtoEdicao, 'Marca') ?>">
          </label>
          <label>Preço *
            <input name="preco" type="number" min="0" step="0.01" value="<?= admin_campo($produtoEdicao, 'Preco') ?>" required>
          </label>
          <label>Preço promocional
            <input name="precoPromocional" type="number" min="0.01" step="0.01" value="<?= admin_campo($produtoEdicao, 'PrecoPromocional') ?>">
          </label>
          <label>Taxa de IVA (%) *
            <input name="taxaIva" type="number" min="0" max="100" step="0.01" value="<?= admin_campo($produtoEdicao, 'TaxaIVA') ?>" required>
          </label>
          <label>Unidade
            <input name="unidade" maxlength="20" value="<?= admin_campo($produtoEdicao, 'Unidade') ?: 'un' ?>" placeholder="Ex.: kg, unidade">
          </label>
          <label>Quantidade em stock *
            <input name="stockQuantidade" type="number" min="0" step="1" value="<?= admin_campo($produtoEdicao, 'StockQuantidade') ?>" required>
          </label>
          <div class="admin-image-manager admin-field-wide">
            <h4>Imagem do cartão</h4>
            <p>Esta imagem é usada apenas no catálogo, no cartão do produto e no carrinho.</p>
            <label>Escolher uma imagem existente
              <select name="imagem_card_atual">
                <option value="">Usar imagem automática do produto</option>
                <?php if ($imagensProduto['principal'] !== ''): ?>
                  <option value="<?= e($imagensProduto['principal']) ?>" <?= $imagemCardAtual === $imagensProduto['principal'] ? 'selected' : '' ?>>Imagem de catálogo</option>
                <?php endif; ?>
                <?php if ($imagemCardAtual !== '' && $imagemCardAtual !== $imagensProduto['principal']): ?>
                  <option value="<?= e($imagemCardAtual) ?>" selected>Manter imagem atual</option>
                <?php endif; ?>
              </select>
            </label>
            <div class="admin-image-preview" id="imagem-card-preview" <?= $imagemCardAtual === '' ? 'hidden' : '' ?>>
              <img src="<?= e($imagemCardAtual) ?>" alt="Pré-visualização da imagem do cartão">
            </div>
            <label>Enviar uma imagem para o cartão (JPG, PNG ou WebP; máximo 5 MB)
              <input name="imagem_card" type="file" accept="image/jpeg,image/png,image/webp">
            </label>
          </div>
          <div class="admin-image-manager admin-field-wide">
            <h4>Imagens de destaque</h4>
            <p>Até 3 imagens exclusivas da galeria de destaque na página do produto. A imagem do catálogo não é usada nesta galeria.</p>
            <?php if ($galeriaGuardada): ?>
              <div class="admin-image-gallery">
                <?php foreach ($galeriaGuardada as $imagemGaleria): ?>
                  <label class="admin-image-preview">
                    <img src="<?= e((string) $imagemGaleria['Caminho']) ?>" alt="Imagem de destaque">
                    <span class="admin-checkbox">
                      <input name="remover_imagens[]" type="checkbox" value="<?= (int) $imagemGaleria['IDProdutoImagem'] ?>">
                      Remover imagem
                    </span>
                  </label>
                <?php endforeach; ?>
              </div>
            <?php elseif ($imagensProduto['galeria']): ?>
              <div class="admin-image-gallery">
                <?php foreach ($imagensProduto['galeria'] as $imagemAutomatica): ?>
                  <div class="admin-image-preview">
                    <img src="<?= e($imagemAutomatica) ?>" alt="Imagem de destaque automática">
                    <span>Imagem automática</span>
                  </div>
                <?php endforeach; ?>
              </div>
              <p class="admin-image-note">Ao guardar imagens novas, estas substituem a galeria automática.</p>
            <?php endif; ?>
            <label>Adicionar imagens de destaque (pode selecionar até 3)
              <input name="imagens_destaque[]" type="file" accept="image/jpeg,image/png,image/webp" multiple
                     data-existing-count="<?= count($galeriaGuardada) ?>">
            </label>
          </div>
          <label class="admin-field-wide">Alergénios
            <input name="alergenios" maxlength="255" value="<?= admin_campo($produtoEdicao, 'Alergenios') ?>">
          </label>
          <label class="admin-field-wide">Descrição
            <textarea name="descricao" rows="3"><?= admin_campo($produtoEdicao, 'Descricao') ?></textarea>
          </label>
          <label class="admin-checkbox">
            <input name="destaque" type="checkbox" value="1" <?= (string) ($produtoEdicao['Destaque'] ?? '0') === '1' ? 'checked' : '' ?>>
            Produto em destaque
          </label>
          <label class="admin-checkbox">
            <input name="ativo" type="checkbox" value="1" <?= (string) ($produtoEdicao['Ativo'] ?? '1') === '1' ? 'checked' : '' ?>>
            Produto ativo
          </label>
        </div>
        <div class="admin-form-actions">
          <button class="admin-primary-button" type="submit"><?= $produtoEdicao['IDProduto'] ? 'Guardar alterações' : 'Adicionar produto' ?></button>
        </div>
      </form>
      <?php endif; ?>

      <div class="admin-product-list">
        <?php foreach ($produtos as $produto): ?>
          <article class="admin-product-card <?= (string) $produto['IDProduto'] === (string) ($produtoEdicao['IDProduto'] ?? '') && $mostrarFormularioProduto ? 'is-editing' : '' ?>">
            <div class="admin-product-main">
              <?php $imagemProduto = (string) ($produto['Imagem'] ?? '') ?: produto_imagens((string) $produto['Nome'])['principal']; ?>
              <?php if ($imagemProduto !== ''): ?>
                <img class="admin-product-thumbnail" src="<?= e($imagemProduto) ?>" alt="">
              <?php else: ?>
                <div class="admin-product-icon" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $produto['Nome'], 0, 1))) ?></div>
              <?php endif; ?>
              <div>
                <h3><?= e($produto['Nome']) ?></h3>
                <p><?= e($produto['SKU']) ?> <span aria-hidden="true">·</span> <?= e($produto['CategoriaNome'] ?? 'Sem categoria') ?></p>
              </div>
            </div>
            <div class="admin-product-meta">
              <div><span>Preço</span><strong><?= e(number_format((float) $produto['Preco'], 2, ',', ' ')) ?> €</strong></div>
              <div><span>Stock</span><strong><?= (int) $produto['StockQuantidade'] ?> un.</strong></div>
              <span class="admin-status <?= (int) $produto['Ativo'] ? 'is-active' : 'is-inactive' ?>">
                <?= (int) $produto['Ativo'] ? 'Ativo' : 'Inativo' ?>
              </span>
            </div>
            <div class="admin-product-actions">
              <a class="admin-secondary-button" href="admin.php?editar_produto=<?= (int) $produto['IDProduto'] ?>#form-produto">Editar</a>
              <?php if ((int) $produto['Ativo']): ?>
                <form method="post" action="admin.php#produtos" onsubmit="return confirm('Desativar este produto?');">
                  <?= admin_csrf() ?>
                  <input type="hidden" name="acao" value="desativar_produto">
                  <input type="hidden" name="idProduto" value="<?= (int) $produto['IDProduto'] ?>">
                  <button class="admin-text-button" type="submit">Desativar</button>
                </form>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
        <?php if (!$produtos): ?>
          <div class="admin-empty-state">
            <?= $pesquisaProdutos !== '' ? 'Não foram encontrados produtos para esta pesquisa.' : 'Ainda não há produtos registados. Adicione o primeiro produto ao catálogo.' ?>
          </div>
        <?php endif; ?>
      </div>
      <?php if ($totalPaginasProdutos > 1): ?>
        <nav class="admin-pagination" aria-label="Paginação de produtos">
          <?php if ($paginaProdutos > 1): ?>
            <a href="<?= e(admin_url_paginacao($parametrosPaginacaoProdutos, 'pagina_produtos', $paginaProdutos - 1)) ?>#produtos" aria-label="Página anterior">‹</a>
          <?php endif; ?>
          <?php for ($pagina = max(1, $paginaProdutos - 2); $pagina <= min($totalPaginasProdutos, $paginaProdutos + 2); $pagina++): ?>
            <a href="<?= e(admin_url_paginacao($parametrosPaginacaoProdutos, 'pagina_produtos', $pagina)) ?>#produtos"
               class="<?= $pagina === $paginaProdutos ? 'is-current' : '' ?>"
               <?= $pagina === $paginaProdutos ? 'aria-current="page"' : '' ?>><?= $pagina ?></a>
          <?php endfor; ?>
          <?php if ($paginaProdutos < $totalPaginasProdutos): ?>
            <a href="<?= e(admin_url_paginacao($parametrosPaginacaoProdutos, 'pagina_produtos', $paginaProdutos + 1)) ?>#produtos" aria-label="Página seguinte">›</a>
          <?php endif; ?>
          <span>Página <?= $paginaProdutos ?> de <?= $totalPaginasProdutos ?></span>
        </nav>
      <?php endif; ?>
    </section>

    <section class="admin-section" id="categorias">
      <div class="admin-section-heading">
        <div>
          <h2>Categorias</h2>
          <p>Adicionar ou editar categorias existentes.</p>
        </div>
        <a class="admin-primary-button" href="admin.php?nova_categoria=1#form-categoria">+ Adicionar categoria</a>
      </div>

      <?php if ($mostrarFormularioCategoria): ?>
      <form class="admin-form admin-form-featured" id="form-categoria" method="post" action="admin.php#form-categoria">
        <?= admin_csrf() ?>
        <input type="hidden" name="acao" value="guardar_categoria">
        <input type="hidden" name="idCategoria" value="<?= admin_campo($categoriaEdicao, 'IDCategoria') ?>">
        <div class="admin-form-heading">
          <div>
            <p class="admin-form-kicker"><?= $categoriaEdicao['IDCategoria'] ? 'A editar categoria' : 'Nova categoria' ?></p>
            <h3><?= $categoriaEdicao['IDCategoria'] ? admin_campo($categoriaEdicao, 'Nome') : 'Adicionar categoria' ?></h3>
          </div>
          <a class="admin-secondary-button" href="admin.php#categorias">Cancelar</a>
        </div>
        <div class="admin-form-grid">
          <label>Nome *
            <input name="nome" maxlength="80" value="<?= admin_campo($categoriaEdicao, 'Nome') ?>" required>
          </label>
          <label>Categoria principal
            <select name="idCategoriaPai">
              <option value="">Sem categoria principal</option>
              <?php foreach ($categorias as $categoria): ?>
                <?php if ((string) $categoria['IDCategoria'] !== (string) ($categoriaEdicao['IDCategoria'] ?? '')): ?>
                  <option value="<?= (int) $categoria['IDCategoria'] ?>" <?= (string) $categoria['IDCategoria'] === (string) ($categoriaEdicao['IDCategoriaPai'] ?? '') ? 'selected' : '' ?>>
                    <?= e($categoria['Nome']) ?>
                  </option>
                <?php endif; ?>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Slug
            <input name="slug" maxlength="100" value="<?= admin_campo($categoriaEdicao, 'Slug') ?>" placeholder="gerado-a-partir-do-nome">
          </label>
          <label class="admin-checkbox">
            <input name="ativo" type="checkbox" value="1" <?= (string) ($categoriaEdicao['Ativo'] ?? '1') === '1' ? 'checked' : '' ?>>
            Categoria ativa
          </label>
        </div>
        <div class="admin-form-actions">
          <button class="admin-primary-button" type="submit"><?= $categoriaEdicao['IDCategoria'] ? 'Guardar alterações' : 'Adicionar categoria' ?></button>
        </div>
      </form>
      <?php endif; ?>

      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead><tr><th>Categoria</th><th>Slug</th><th>Estado</th><th>Ações</th></tr></thead>
          <tbody>
            <?php foreach ($categoriasPagina as $categoria): ?>
              <tr class="<?= (string) $categoria['IDCategoria'] === (string) ($categoriaEdicao['IDCategoria'] ?? '') && $mostrarFormularioCategoria ? 'admin-category-editing' : '' ?>">
                <td><?= e($categoria['Nome']) ?></td>
                <td><?= e($categoria['Slug'] ?? '') ?></td>
                <td><span class="admin-status <?= (int) ($categoria['Ativo'] ?? 0) ? 'is-active' : 'is-inactive' ?>"><?= (int) ($categoria['Ativo'] ?? 0) ? 'Ativa' : 'Inativa' ?></span></td>
                <td>
                  <div class="admin-row-actions">
                    <a class="admin-secondary-button" href="admin.php?editar_categoria=<?= (int) $categoria['IDCategoria'] ?>&amp;pagina_categorias=<?= $paginaCategorias ?>#form-categoria">Editar</a>
                    <form method="post" action="admin.php#categorias" onsubmit="return confirm('Eliminar a categoria <?= e($categoria['Nome']) ?>? Só é possível eliminar categorias sem produtos ou subcategorias.');">
                      <?= admin_csrf() ?>
                      <input type="hidden" name="acao" value="eliminar_categoria">
                      <input type="hidden" name="idCategoria" value="<?= (int) $categoria['IDCategoria'] ?>">
                      <button class="admin-danger-button" type="submit">Eliminar</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$categorias): ?>
              <tr><td colspan="4">Ainda não há categorias registadas.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php if ($totalPaginasCategorias > 1): ?>
        <nav class="admin-pagination" aria-label="Paginação de categorias">
          <?php if ($paginaCategorias > 1): ?>
            <a href="<?= e(admin_url_paginacao([], 'pagina_categorias', $paginaCategorias - 1)) ?>#categorias" aria-label="Página anterior">‹</a>
          <?php endif; ?>
          <?php for ($pagina = max(1, $paginaCategorias - 2); $pagina <= min($totalPaginasCategorias, $paginaCategorias + 2); $pagina++): ?>
            <a href="<?= e(admin_url_paginacao([], 'pagina_categorias', $pagina)) ?>#categorias"
               class="<?= $pagina === $paginaCategorias ? 'is-current' : '' ?>"
               <?= $pagina === $paginaCategorias ? 'aria-current="page"' : '' ?>><?= $pagina ?></a>
          <?php endfor; ?>
          <?php if ($paginaCategorias < $totalPaginasCategorias): ?>
            <a href="<?= e(admin_url_paginacao([], 'pagina_categorias', $paginaCategorias + 1)) ?>#categorias" aria-label="Página seguinte">›</a>
          <?php endif; ?>
          <span>Página <?= $paginaCategorias ?> de <?= $totalPaginasCategorias ?></span>
        </nav>
      <?php endif; ?>
    </section>

    <section class="admin-section" id="fornecedores">
      <div class="admin-section-heading">
        <div>
          <h2>Fornecedores</h2>
          <p>Registe fornecedores para os associar aos produtos.</p>
        </div>
      </div>

      <form class="admin-form admin-form-featured" method="post" action="admin.php#fornecedores">
        <?= admin_csrf() ?>
        <input type="hidden" name="acao" value="guardar_fornecedor">
        <div class="admin-form-grid">
          <label>Nome *
            <input name="nome" maxlength="120" value="<?= admin_campo($fornecedorEdicao, 'Nome') ?>" required>
          </label>
          <label>NIF
            <input name="nif" maxlength="9" inputmode="numeric" pattern="[0-9]{9}" value="<?= admin_campo($fornecedorEdicao, 'NIF') ?>">
          </label>
          <label>Email
            <input name="email" type="email" maxlength="255" value="<?= admin_campo($fornecedorEdicao, 'Email') ?>">
          </label>
          <label>Telefone
            <input name="telefone" type="tel" maxlength="20" value="<?= admin_campo($fornecedorEdicao, 'Telefone') ?>">
          </label>
          <label>Morada
            <input name="endereco" maxlength="200" value="<?= admin_campo($fornecedorEdicao, 'Endereco') ?>">
          </label>
          <label>Código postal
            <input name="codigoPostal" maxlength="8" value="<?= admin_campo($fornecedorEdicao, 'CodigoPostal') ?>">
          </label>
          <label>Localidade
            <input name="localidade" maxlength="80" value="<?= admin_campo($fornecedorEdicao, 'Localidade') ?>">
          </label>
          <label>País
            <input name="pais" maxlength="60" value="<?= admin_campo($fornecedorEdicao, 'Pais') ?>">
          </label>
          <label class="admin-field-wide">Notas
            <textarea name="notas" rows="3" maxlength="500"><?= admin_campo($fornecedorEdicao, 'Notas') ?></textarea>
          </label>
        </div>
        <div class="admin-form-actions">
          <button class="admin-primary-button" type="submit">Criar fornecedor</button>
        </div>
      </form>

      <form class="admin-list-search" method="get" action="admin.php#fornecedores">
        <label for="pesquisa-fornecedores">Pesquisar fornecedores</label>
        <div class="admin-search-control">
          <input id="pesquisa-fornecedores" name="pesquisa_fornecedores" type="search" value="<?= e($pesquisaFornecedores) ?>" placeholder="Nome, NIF, telefone, produto ou SKU">
          <input type="hidden" name="pesquisa_produtos" value="<?= e($pesquisaProdutos) ?>">
          <input type="hidden" name="pagina_produtos" value="<?= $paginaProdutos ?>">
          <button class="admin-primary-button" type="submit">Pesquisar</button>
          <?php if ($pesquisaFornecedores !== ''): ?>
            <a class="admin-secondary-button" href="<?= e(admin_url_paginacao($parametrosLimparPesquisaFornecedores, 'pagina_fornecedores', 1)) ?>#fornecedores">Limpar</a>
          <?php endif; ?>
        </div>
        <p><?= $totalFornecedoresFiltrados ?> <?= $totalFornecedoresFiltrados === 1 ? 'fornecedor encontrado' : 'fornecedores encontrados' ?></p>
      </form>

      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead><tr><th>Fornecedor</th><th>NIF / telefone</th><th>Email</th><th>Produtos associados</th></tr></thead>
          <tbody>
            <?php foreach ($fornecedoresPagina as $fornecedor): ?>
              <tr>
                <td><?= e($fornecedor['Nome']) ?></td>
                <td><?= e($fornecedor['NIF'] ?? '') ?><small><?= e($fornecedor['Telefone'] ?? '') ?></small></td>
                <td><?= e($fornecedor['Email'] ?? '') ?></td>
                <td><?= e($fornecedor['Produtos'] ?? 'Sem produtos associados') ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$fornecedoresPagina): ?>
              <tr><td colspan="4"><?= $pesquisaFornecedores !== '' ? 'Não foram encontrados fornecedores para esta pesquisa.' : 'Ainda não há fornecedores registados.' ?></td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php if ($totalPaginasFornecedores > 1): ?>
        <nav class="admin-pagination" aria-label="Paginação de fornecedores">
          <?php if ($paginaFornecedores > 1): ?>
            <a href="<?= e(admin_url_paginacao($parametrosPaginacaoFornecedores, 'pagina_fornecedores', $paginaFornecedores - 1)) ?>#fornecedores" aria-label="Página anterior">‹</a>
          <?php endif; ?>
          <?php for ($pagina = max(1, $paginaFornecedores - 2); $pagina <= min($totalPaginasFornecedores, $paginaFornecedores + 2); $pagina++): ?>
            <a href="<?= e(admin_url_paginacao($parametrosPaginacaoFornecedores, 'pagina_fornecedores', $pagina)) ?>#fornecedores"
               class="<?= $pagina === $paginaFornecedores ? 'is-current' : '' ?>"
               <?= $pagina === $paginaFornecedores ? 'aria-current="page"' : '' ?>><?= $pagina ?></a>
          <?php endfor; ?>
          <?php if ($paginaFornecedores < $totalPaginasFornecedores): ?>
            <a href="<?= e(admin_url_paginacao($parametrosPaginacaoFornecedores, 'pagina_fornecedores', $paginaFornecedores + 1)) ?>#fornecedores" aria-label="Página seguinte">›</a>
          <?php endif; ?>
          <span>Página <?= $paginaFornecedores ?> de <?= $totalPaginasFornecedores ?></span>
        </nav>
      <?php endif; ?>
    </section>

    <section class="admin-section" id="funcionarios">
      <div class="admin-section-heading">
        <div>
          <h2>Funcionários</h2>
          <p>Crie contas que só podem consultar e atualizar encomendas.</p>
        </div>
      </div>
      <form class="admin-form admin-form-featured" method="post" action="admin.php#funcionarios">
        <?= admin_csrf() ?>
        <input type="hidden" name="acao" value="criar_funcionario">
        <div class="admin-form-grid">
          <label>Nome *
            <input name="nome" maxlength="100" required>
          </label>
          <label>Username *
            <input name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9_.]+" required>
          </label>
          <label>Email *
            <input name="email" type="email" maxlength="255" required>
          </label>
          <label>Palavra-passe inicial *
            <input name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
          </label>
        </div>
        <div class="admin-form-actions">
          <button class="admin-primary-button" type="submit">Criar conta de funcionário</button>
        </div>
      </form>

      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead><tr><th>Funcionário</th><th>Username</th><th>Email</th><th>Conta</th></tr></thead>
          <tbody>
            <?php foreach ($funcionarios as $funcionario): ?>
              <tr>
                <td><?= e($funcionario['Nome']) ?></td>
                <td><?= e($funcionario['Username']) ?></td>
                <td><?= e($funcionario['Email']) ?></td>
                <td><span class="admin-status <?= (int) $funcionario['Ativo'] ? 'is-active' : 'is-inactive' ?>"><?= (int) $funcionario['Ativo'] ? 'Ativa' : 'Inativa' ?></span></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$funcionarios): ?>
              <tr><td colspan="4">Ainda não há contas de funcionário.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
    <?php endif; ?>
  </main>
  <script src="javascript.js"></script>
</body>
</html>
