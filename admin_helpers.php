<?php

// Escapar um valor de formulário ao apresentá-lo no painel de administração.
function admin_campo(array $dados, string $campo): string {
    return e((string) ($dados[$campo] ?? ''));
}

// Manter os filtros ativos quando se muda de página numa lista do painel.
function admin_url_paginacao(array $parametros, string $parametroPagina, int $pagina): string {
    $parametros[$parametroPagina] = $pagina;
    return 'admin.php?' . http_build_query($parametros);
}

// Ler um campo POST apenas quando o valor recebido é simples e previsível.
function admin_post_campo(string $campo): string {
    $valor = $_POST[$campo] ?? '';
    return is_scalar($valor) ? (string) $valor : '';
}

// Confirmar que uma imagem local está dentro da pasta de produtos e tem formato aceite.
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

// Identificar imagens que pertencem ao cartão do produto, não à galeria de destaque.
function admin_imagem_e_catalogo(
    string $caminho,
    string $imagemAtual,
    string $imagemCatalogoAutomatica
): bool {
    return $caminho === $imagemAtual
        || $caminho === $imagemCatalogoAutomatica
        || strpos(basename(rawurldecode($caminho)), 'cartao-') === 0;
}

// Validar e normalizar os identificadores das imagens selecionadas no formulário.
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

// Normalizar o formato do envio e validar cada imagem antes de a guardar.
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

// Guardar uma imagem enviada numa pasta exclusiva do produto e devolver o seu URL.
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

// Apagar apenas imagens de upload que pertençam à pasta do produto indicado.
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

// Limpar os ficheiros temporários quando uma operação de gravação falha.
function admin_limpar_uploads(array $ficheiros): void {
    foreach ($ficheiros as $ficheiro) {
        if (is_file($ficheiro) && !unlink($ficheiro)) {
            error_log('Não foi possível limpar upload temporário de produto: ' . $ficheiro);
        }
    }
}
