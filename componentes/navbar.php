<?php
// Detectar a página atual para ativar o comportamento de pesquisa adequado.
$paginaPesquisa = basename($_SERVER['SCRIPT_NAME'] ?? '') === 'pesquisa.php';
$classePesquisa = $paginaPesquisa ? '' : ' search-to-page';
$valorPesquisa = $paginaPesquisa && isset($_GET['q']) && is_string($_GET['q'])
    ? trim($_GET['q'])
    : '';
?>
<header>
  <!-- Reunir marca, navegação principal, pesquisa e atalhos da conta. -->
  <div class="header-inner">
    <button class="icon-button mobile-menu" id="menuButton" aria-label="Abrir menu" aria-expanded="false">
      <svg class="svg" viewBox="0 0 24 24">
        <path d="M4 7h16M4 12h16M4 17h16" />
      </svg>
    </button>
    <a href="index.php" class="brand">
      <span class="brand-mark"><svg class="svg" viewBox="0 0 24 24">
          <path d="M20 4C12 4 5 8 5 15c0 2 1 4 3 5 1-5 4-8 9-11-4 4-6 7-7 11 6 0 10-4 10-16Z" />
        </svg></span>
      <span>Cantinho</span>
    </a>
    <nav class="desktop">
      <a href="index.php#ofertas">Ofertas</a>
      <a href="index.php#categorias">Produtos</a>
      <a href="sobre.php">Quem somos</a>
      <a href="ajuda.php">Ajuda</a>
    </nav>
    <form class="search desktop-search<?= $classePesquisa ?>" action="pesquisa.php" method="get">
      <svg class="svg" viewBox="0 0 24 24">
        <circle cx="11" cy="11" r="7" />
        <path d="m20 20-4-4" />
      </svg>
      <input name="q" type="search" value="<?= e($valorPesquisa) ?>" placeholder="O que procura?"
        aria-label="Pesquisar produtos">
    </form>

    <?php if ($contextoNavegacao['logado']): ?>
      <!-- O menu da conta mostra opções diferentes para clientes e funcionários. -->
      <details class="user-menu account-button" id="userMenu">
        <summary class="icon-button" aria-label="Menu da conta de <?= e($contextoNavegacao['nomeUtilizador']) ?>">
          <span class="avatar"><?= e($contextoNavegacao['inicial']) ?></span>
        </summary>
        <div class="user-menu-panel">
          <div class="user-menu-head">Olá, <strong><?= e($contextoNavegacao['primeiroNome']) ?></strong></div>
          <?php if ($contextoNavegacao['tipoUtilizador'] === 'funcionario'): ?>
            <a href="admin.php#encomendas">Gestão de encomendas</a>
          <?php else: ?>
            <a href="conta/perfil.php">O meu perfil</a>
            <a href="conta/perfil.php#encomendas">As minhas encomendas</a>
            <a href="conta/agendamentos.php">Compras agendadas</a>
            <a href="conta/perfil.php#moradas">As minhas moradas</a>
            <a href="conta/carrinho.php">O meu carrinho</a>
          <?php endif; ?>
          <a href="conta/logout.php" class="logout-link">Terminar sessão</a>
        </div>
      </details>
    <?php else: ?>
      <a class="icon-button account-button" href="conta/conta.php" aria-label="Iniciar sessão">
        <svg class="svg" viewBox="0 0 24 24">
          <circle cx="12" cy="8" r="4" />
          <path d="M4 21a8 8 0 0 1 16 0" />
        </svg>
      </a>
    <?php endif; ?>

    <?php if (
      !$contextoNavegacao['logado']
      || $contextoNavegacao['tipoUtilizador'] !== 'funcionario'
    ): ?>
      <a class="icon-button cart-button" href="conta/carrinho.php"
        aria-label="Carrinho com <?= $contextoNavegacao['totalCarrinho'] ?> artigos">
        <svg class="svg" viewBox="0 0 24 24">
          <path d="M3 4h2l2.4 10.4a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.6L21 8H7" />
          <circle cx="10" cy="20" r="1" />
          <circle cx="18" cy="20" r="1" />
        </svg>
        <?php if ($contextoNavegacao['totalCarrinho'] > 0): ?>
          <span class="cart-count" id="cartCount"><?= $contextoNavegacao['totalCarrinho'] ?></span>
        <?php endif; ?>
      </a>
    <?php endif; ?>
    <?php if (
      $contextoNavegacao['logado']
      && $contextoNavegacao['tipoUtilizador'] === 'admin'
    ): ?>
      <a class="admin-access-button" href="admin.php">Admin</a>
    <?php elseif (
      $contextoNavegacao['logado']
      && $contextoNavegacao['tipoUtilizador'] === 'funcionario'
    ): ?>
      <a class="admin-access-button" href="admin.php">Encomendas</a>
    <?php endif; ?>
  </div>
  <!-- Versão compacta da navegação e da pesquisa para ecrãs pequenos. -->
  <nav class="mobile-nav" id="mobileNav">
    <a href="index.php#ofertas">Ofertas</a>
    <a href="index.php#categorias">Produtos</a>
    <a href="sobre.php">Quem somos</a>
    <a href="ajuda.php">Ajuda</a>
    <?php if ($contextoNavegacao['logado']): ?>
      <?php if ($contextoNavegacao['tipoUtilizador'] === 'funcionario'): ?>
        <a href="admin.php">Gestão de encomendas</a>
      <?php else: ?>
        <a href="conta/perfil.php">O meu perfil (<?= e($contextoNavegacao['primeiroNome']) ?>)</a>
        <a href="conta/perfil.php#encomendas">As minhas encomendas</a>
        <a href="conta/agendamentos.php">Compras agendadas</a>
        <a href="conta/carrinho.php">O meu carrinho (<?= $contextoNavegacao['totalCarrinho'] ?>)</a>
      <?php endif; ?>
      <a href="conta/logout.php">Terminar sessão</a>
    <?php else: ?>
      <a href="conta/conta.php">Iniciar sessão</a>
      <a href="conta/criar-conta.php">Criar conta</a>
    <?php endif; ?>
  </nav>
  <form class="search mobile-search<?= $classePesquisa ?>" action="pesquisa.php" method="get">
    <svg class="svg" viewBox="0 0 24 24">
      <circle cx="11" cy="11" r="7" />
      <path d="m20 20-4-4" />
    </svg>
    <input name="q" type="search" value="<?= e($valorPesquisa) ?>" placeholder="Pesquisar produtos"
      aria-label="Pesquisar produtos">
  </form>
</header>