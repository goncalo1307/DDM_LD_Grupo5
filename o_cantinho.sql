-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 26-Nov-2026 às 15:35
-- Versão do servidor: 10.4.32-MariaDB
-- versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `o_cantinho`
--

-- --------------------------------------------------------

--
-- Estrutura da tabela `agendamentocompra`
-- Guarda a frequência, a próxima data e o estado de cada compra recorrente.
--

CREATE TABLE `agendamentocompra` (
  `IDAgendamento` int(10) UNSIGNED NOT NULL,
  `IDUtilizador` int(10) UNSIGNED NOT NULL,
  `IDListaCompra` int(10) UNSIGNED NOT NULL,
  `IDMorada` int(10) UNSIGNED DEFAULT NULL,
  `Frequencia` enum('semanal','mensal') NOT NULL,
  `DataProxima` date NOT NULL,
  `DiaDoMes` tinyint(3) UNSIGNED NOT NULL,
  `NomeDestinatario` varchar(100) NOT NULL,
  `Telemovel` varchar(20) DEFAULT NULL,
  `Morada` varchar(255) NOT NULL,
  `CodigoPostal` char(8) NOT NULL,
  `Localidade` varchar(80) NOT NULL,
  `ConcelhoRegiao` varchar(60) NOT NULL,
  `Distrito` varchar(60) NOT NULL,
  `Pais` varchar(60) NOT NULL,
  `NifFatura` char(9) DEFAULT NULL,
  `MetodoPagamento` enum('mbway','multibanco','cartao','paypal','pagamento_entrega') NOT NULL,
  `Estado` enum('ativo','aguardar_aprovacao','aguardar_confirmacao','cancelado') NOT NULL DEFAULT 'ativo',
  `ComprasDesdeConfirmacao` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `HashUltimaAprovacao` char(64) DEFAULT NULL,
  `NumeroUltimaEncomenda` varchar(20) DEFAULT NULL,
  `UltimoResultado` varchar(500) DEFAULT NULL,
  `DataUltimaExecucao` datetime DEFAULT NULL,
  `DataCriacao` datetime NOT NULL DEFAULT current_timestamp(),
  `DataAlterado` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Registos de demonstração dos agendamentos e das respetivas moradas.
--

INSERT INTO `agendamentocompra` (`IDAgendamento`, `IDUtilizador`, `IDListaCompra`, `IDMorada`, `Frequencia`, `DataProxima`, `DiaDoMes`, `NomeDestinatario`, `Telemovel`, `Morada`, `CodigoPostal`, `Localidade`, `ConcelhoRegiao`, `Distrito`, `Pais`, `NifFatura`, `MetodoPagamento`, `Estado`, `ComprasDesdeConfirmacao`, `NumeroUltimaEncomenda`, `UltimoResultado`, `DataUltimaExecucao`, `DataCriacao`, `DataAlterado`) VALUES
(1, 4, 4, 3, 'mensal', '2026-11-26', 26, 'Gonçalo Gonçalves', '+351932326789', 'rua da minha casa, -1, 67', '8888-888', 'ali', 'aqui', 'por aí', 'Portugal', '378942165', 'mbway', 'cancelado', 0, NULL, NULL, NULL, '2026-11-19 15:00:46', '2026-11-26 14:34:21'),
(2, 4, 4, 3, 'mensal', '2026-11-26', 26, 'Gonçalo Gonçalves', '+351932326789', 'rua da minha casa, -1, 67', '8888-888', 'ali', 'aqui', 'por aí', 'Portugal', '378942165', 'mbway', 'ativo', 0, NULL, NULL, NULL, '2026-11-26 14:34:47', '2026-11-26 14:34:47');

-- --------------------------------------------------------

--
-- Estrutura da tabela `carrinho`
-- Mantém um carrinho por utilizador e as datas da sua criação e atualização.
--

CREATE TABLE `carrinho` (
  `IDCarrinho` int(10) UNSIGNED NOT NULL,
  `IDUtilizador` int(10) UNSIGNED NOT NULL,
  `DataCriacao` datetime NOT NULL DEFAULT current_timestamp(),
  `DataAlterado` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Carrinhos de demonstração associados às contas existentes.
--

INSERT INTO `carrinho` (`IDCarrinho`, `IDUtilizador`, `DataCriacao`, `DataAlterado`) VALUES
(1, 3, '2026-10-21 10:49:49', '2026-10-21 10:49:49'),
(2, 4, '2026-10-24 09:29:06', '2026-11-05 15:17:12'),
(3, 5, '2026-11-05 15:18:00', '2026-11-05 15:18:00');

-- --------------------------------------------------------

--
-- Estrutura da tabela `categoria`
-- Organiza o catálogo em categorias principais e subcategorias ativas.
--

CREATE TABLE `categoria` (
  `IDCategoria` int(10) UNSIGNED NOT NULL,
  `IDCategoriaPai` int(10) UNSIGNED DEFAULT NULL,
  `Nome` varchar(80) NOT NULL,
  `Slug` varchar(100) NOT NULL,
  `Ativo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Categorias iniciais usadas para classificar os produtos da loja.
--

INSERT INTO `categoria` (`IDCategoria`, `IDCategoriaPai`, `Nome`, `Slug`, `Ativo`) VALUES
(1, NULL, 'Frutas e Legumes', 'frutas-e-legumes', 1),
(2, NULL, 'Padaria e Pastelaria', 'padaria-e-pastelaria', 1),
(3, NULL, 'Talho', 'talho', 1),
(4, NULL, 'Peixaria', 'peixaria', 1),
(5, NULL, 'Laticínios e Ovos', 'laticinios-e-ovos', 1),
(6, NULL, 'Mercearia', 'mercearia', 1),
(7, NULL, 'Bebidas', 'bebidas', 1),
(8, NULL, 'Congelados', 'congelados', 1),
(9, 1, 'Frutas', 'frutas', 1),
(10, 1, 'Legumes', 'legumes', 1),
(11, 6, 'Massas e Arroz', 'massas-e-arroz', 1),
(12, 6, 'Azeite e Óleos', 'azeite-e-oleos', 1),
(13, 7, 'Águas', 'aguas', 1),
(14, 7, 'Vinhos', 'vinhos', 1);

-- --------------------------------------------------------

--
-- Estrutura da tabela `encomenda`
-- Regista o estado, os valores, a entrega e o pagamento de cada encomenda.
--

CREATE TABLE `encomenda` (
  `IDEncomenda` int(10) UNSIGNED NOT NULL,
  `NumeroEncomenda` varchar(20) NOT NULL,
  `IDUtilizador` int(10) UNSIGNED NOT NULL,
  `Estado` enum('pedido','em_preparacao','a_entregar','entregue','cancelada') NOT NULL DEFAULT 'pedido',
  `EntregaNome` varchar(100) NOT NULL,
  `EntregaTelemovel` varchar(20) DEFAULT NULL,
  `EntregaMorada` varchar(255) NOT NULL,
  `EntregaCodigoPostal` char(8) NOT NULL,
  `EntregaLocalidade` varchar(80) NOT NULL,
  `EntregaConcelhoRegiao` varchar(60) NOT NULL,
  `EntregaDistrito` varchar(60) NOT NULL,
  `EntregaPais` varchar(60) NOT NULL DEFAULT 'Portugal',
  `NifFatura` char(9) DEFAULT NULL,
  `Subtotal` decimal(10,2) NOT NULL,
  `CustoEnvio` decimal(10,2) NOT NULL DEFAULT 0.00,
  `Total` decimal(10,2) NOT NULL,
  `MetodoPagamento` enum('mbway','multibanco','cartao','paypal','pagamento_entrega') NOT NULL,
  `EstadoPagamento` enum('pendente','pago','falhado','reembolsado') NOT NULL DEFAULT 'pendente',
  `DataPagamento` datetime DEFAULT NULL,
  `NotasCliente` varchar(500) DEFAULT NULL,
  `NotasInternas` varchar(500) DEFAULT NULL,
  `DataEntregaPrevista` date DEFAULT NULL,
  `DataEntrega` datetime DEFAULT NULL,
  `DataCriacao` datetime NOT NULL DEFAULT current_timestamp(),
  `IDAlteradoPor` int(10) UNSIGNED DEFAULT NULL,
  `DataAlterado` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `IDAgendamento` int(10) UNSIGNED DEFAULT NULL,
  `NumeroCompraAgendada` tinyint(3) UNSIGNED DEFAULT NULL
) ;

--
-- Encomendas de demonstração com os respetivos dados de entrega e pagamento.
--

INSERT INTO `encomenda` (`IDEncomenda`, `NumeroEncomenda`, `IDUtilizador`, `Estado`, `EntregaNome`, `EntregaTelemovel`, `EntregaMorada`, `EntregaCodigoPostal`, `EntregaLocalidade`, `EntregaConcelhoRegiao`, `EntregaDistrito`, `EntregaPais`, `NifFatura`, `Subtotal`, `CustoEnvio`, `Total`, `MetodoPagamento`, `EstadoPagamento`, `DataPagamento`, `NotasCliente`, `NotasInternas`, `DataEntregaPrevista`, `DataEntrega`, `DataCriacao`, `IDAlteradoPor`, `DataAlterado`, `IDAgendamento`, `NumeroCompraAgendada`) VALUES
(1, 'OC-2026-000001', 2, 'pedido', 'Cliente Teste', '910000002', 'Rua das Flores, 25, 3º Esq', '1200-195', 'Lisboa', 'Lisboa', 'Lisboa', 'Portugal', NULL, 5.82, 3.99, 9.81, 'mbway', 'pendente', NULL, 'Tocar duas vezes.', NULL, '2026-10-22', NULL, '2026-10-21 08:10:00', NULL, '2026-10-21 08:50:08', NULL, NULL),
(2, 'OC-2026-000002', 2, 'a_entregar', 'Cliente Teste', '910000002', 'Rua das Flores, 25, 3º Esq', '1200-195', 'Lisboa', 'Lisboa', 'Lisboa', 'Portugal', NULL, 13.16, 3.99, 17.15, 'multibanco', 'pago', '2026-10-20 10:30:00', NULL, NULL, '2026-10-21', NULL, '2026-10-20 09:45:00', 1, '2026-10-21 08:50:08', NULL, NULL),
(3, 'OC-2026-000003', 2, 'entregue', 'Cliente Teste', '910000002', 'Rua das Flores, 25, 3º Esq', '1200-195', 'Lisboa', 'Lisboa', 'Lisboa', 'Portugal', NULL, 20.64, 3.99, 24.63, 'cartao', 'pago', '2026-10-17 18:20:00', NULL, NULL, '2026-10-19', '2026-10-19 11:40:00', '2026-10-17 18:15:00', 1, '2026-10-21 08:50:08', NULL, NULL),
(4, 'OC-2026-8766EF15EC61', 4, 'entregue', 'Gonçalo Gonçalves', '+351961161087', 'RUA DOS NIGGAS, 69, 67', '3434-344', 'O CARALHO', 'PUTAS', 'CU DE JDAS', 'Portugal', '123213311', 6.00, 3.99, 9.99, 'mbway', 'pago', '2026-11-05 14:35:38', NULL, NULL, NULL, '2026-11-05 14:35:40', '2026-10-26 23:09:36', 4, '2026-11-05 14:35:40', NULL, NULL),
(5, 'OC-2026-E1386D4E305E', 4, 'entregue', 'Gonçalo Gonçalves', '+351696969696', 'aquela rua, -1, 1', '2222-222', 'cu de judas', 'ali', 'aqui', 'Portugal', NULL, 3.00, 3.99, 6.99, 'mbway', 'pago', '2026-11-05 14:35:36', 'a', NULL, NULL, '2026-11-05 14:35:41', '2026-10-29 10:08:44', 4, '2026-11-05 14:35:41', NULL, NULL),
(6, 'OC-2026-13BAD98A7454', 4, 'entregue', 'Gonçalo Gonçalves', '+351932326789', 'rua da minha casa, -1, 67', '8888-888', 'ali', 'aqui', 'por aí', 'Portugal', NULL, 4.00, 3.99, 7.99, 'pagamento_entrega', 'pago', '2026-11-05 14:35:34', NULL, NULL, NULL, '2026-11-05 14:35:41', '2026-10-29 15:15:53', 4, '2026-11-05 14:35:41', NULL, NULL),
(7, 'OC-2026-E0944E46A47D', 4, 'entregue', 'Gonçalo Gonçalves', '+351932326789', 'rua da minha casa, -1, 67', '8888-888', 'ali', 'aqui', 'por aí', 'Portugal', NULL, 4.00, 3.99, 7.99, 'pagamento_entrega', 'pago', '2026-11-05 14:35:31', NULL, NULL, NULL, '2026-11-05 14:35:42', '2026-10-29 15:16:24', 4, '2026-11-05 14:35:42', NULL, NULL),
(8, 'OC-2026-6112E172D652', 4, 'entregue', 'Gonçalo Gonçalves', '+351932326789', 'rua da minha casa, -1, 67', '8888-888', 'ali', 'aqui', 'por aí', 'Portugal', NULL, 55.28, 0.00, 55.28, 'pagamento_entrega', 'pago', '2026-11-05 14:44:29', NULL, NULL, NULL, '2026-11-05 14:44:31', '2026-11-05 14:43:29', 4, '2026-11-05 14:44:31', NULL, NULL);

-- --------------------------------------------------------

--
-- Estrutura da tabela `fornecedor`
-- Guarda os contactos e as notas dos fornecedores associados ao catálogo.
--

CREATE TABLE `fornecedor` (
  `IDFornecedor` int(10) UNSIGNED NOT NULL,
  `Nome` varchar(120) NOT NULL,
  `NIF` char(9) DEFAULT NULL,
  `Email` varchar(255) DEFAULT NULL,
  `Telefone` varchar(20) DEFAULT NULL,
  `Endereco` varchar(200) DEFAULT NULL,
  `CodigoPostal` char(8) DEFAULT NULL,
  `Localidade` varchar(80) DEFAULT NULL,
  `Pais` varchar(60) NOT NULL DEFAULT 'Portugal',
  `Notas` varchar(500) DEFAULT NULL,
  `Ativo` tinyint(1) NOT NULL DEFAULT 1,
  `DataCriacao` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Fornecedores de demonstração disponíveis para associação a produtos.
--

INSERT INTO `fornecedor` (`IDFornecedor`, `Nome`, `NIF`, `Email`, `Telefone`, `Endereco`, `CodigoPostal`, `Localidade`, `Pais`, `Notas`, `Ativo`, `DataCriacao`) VALUES
(1, 'Hortas do Vale, Lda.', NULL, 'comercial@hortasdovale.local', '210000001', NULL, NULL, 'Torres Vedras', 'Portugal', NULL, 1, '2026-10-21 08:50:07'),
(2, 'Lacticínios da Serra, Lda.', NULL, 'encomendas@laticiniosserra.local', '210000002', NULL, NULL, 'Seia', 'Portugal', NULL, 1, '2026-10-21 08:50:07'),
(3, 'Mercearia Atlântico, S.A.', NULL, 'vendas@merceariaatlantico.local', '210000003', NULL, NULL, 'Setúbal', 'Portugal', NULL, 1, '2026-10-21 08:50:07');

-- --------------------------------------------------------

--
-- Estrutura da tabela `gastocompra`
-- Regista despesas introduzidas pelo utilizador para consulta no perfil.
--

CREATE TABLE `gastocompra` (
  `IDGastoCompra` int(11) NOT NULL,
  `IDUtilizador` int(11) NOT NULL,
  `ReferenciaCompra` varchar(100) DEFAULT NULL,
  `ValorTotal` decimal(10,2) UNSIGNED NOT NULL,
  `DataCompra` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despesas de exemplo usadas na área de controlo de gastos.
--

INSERT INTO `gastocompra` (`IDGastoCompra`, `IDUtilizador`, `ReferenciaCompra`, `ValorTotal`, `DataCompra`) VALUES
(1, 4, 'TEST-U4-2026-001', 22.50, '2026-09-01 12:00:00'),
(2, 4, 'TEST-U4-2026-002', 35.90, '2026-09-16 18:30:00'),
(3, 4, 'TEST-U4-2026-003', 18.75, '2026-09-22 11:15:00'),
(4, 4, 'TEST-U4-2026-004', 42.30, '2026-10-03 14:10:00'),
(5, 4, 'TEST-U4-2026-005', 26.40, '2026-10-17 19:45:00'),
(6, 4, 'TEST-U4-2026-006', 31.80, '2026-10-25 10:20:00'),
(8, 4, 'OC-2026-8766EF15EC61', 9.99, '2026-10-26 23:09:36'),
(9, 4, 'OC-2026-E1386D4E305E', 6.99, '2026-10-29 10:08:44'),
(10, 4, 'OC-2026-13BAD98A7454', 7.99, '2026-10-29 15:15:53'),
(11, 4, 'OC-2026-E0944E46A47D', 7.99, '2026-10-29 15:16:24');

-- --------------------------------------------------------

--
-- Estrutura da tabela `historicoestadoencomenda`
-- Mantém o histórico de estados e as notas de cada alteração de encomenda.
--

CREATE TABLE `historicoestadoencomenda` (
  `IDHistorico` int(10) UNSIGNED NOT NULL,
  `IDEncomenda` int(10) UNSIGNED NOT NULL,
  `EstadoAnterior` enum('pedido','em_preparacao','a_entregar','entregue','cancelada') DEFAULT NULL,
  `EstadoNovo` enum('pedido','em_preparacao','a_entregar','entregue','cancelada') NOT NULL,
  `IDUtilizador` int(10) UNSIGNED DEFAULT NULL,
  `Nota` varchar(255) DEFAULT NULL,
  `DataAlteracao` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Alterações de exemplo para ilustrar o histórico administrativo.
--

INSERT INTO `historicoestadoencomenda` (`IDHistorico`, `IDEncomenda`, `EstadoAnterior`, `EstadoNovo`, `IDUtilizador`, `Nota`, `DataAlteracao`) VALUES
(1, 1, NULL, 'pedido', 2, 'Encomenda criada', '2026-10-21 08:10:00'),
(2, 2, NULL, 'pedido', 2, 'Encomenda criada', '2026-10-20 09:45:00'),
(3, 2, 'pedido', 'em_preparacao', 1, 'Pagamento confirmado', '2026-10-20 10:35:00'),
(4, 2, 'em_preparacao', 'a_entregar', 1, 'Saiu para entrega', '2026-10-21 07:50:00'),
(5, 3, NULL, 'pedido', 2, 'Encomenda criada', '2026-10-17 18:15:00'),
(6, 3, 'pedido', 'em_preparacao', 1, NULL, '2026-10-18 09:00:00'),
(7, 3, 'em_preparacao', 'a_entregar', 1, NULL, '2026-10-19 08:30:00'),
(8, 3, 'a_entregar', 'entregue', 4, 'Entregue ao cliente', '2026-10-19 11:40:00'),
(9, 4, NULL, 'pedido', 4, 'Encomenda criada pelo checkout.', '2026-10-26 23:09:36'),
(10, 5, NULL, 'pedido', 4, 'Encomenda criada pelo checkout.', '2026-10-29 10:08:44'),
(11, 6, NULL, 'pedido', 4, 'Encomenda criada pelo checkout.', '2026-10-29 15:15:53'),
(12, 7, NULL, 'pedido', 4, 'Encomenda criada pelo checkout.', '2026-10-29 15:16:24'),
(13, 7, 'pedido', 'pedido', 4, 'Pagamento confirmado manualmente.', '2026-11-05 14:35:31'),
(14, 6, 'pedido', 'pedido', 4, 'Pagamento confirmado manualmente.', '2026-11-05 14:35:34'),
(15, 5, 'pedido', 'pedido', 4, 'Pagamento confirmado manualmente.', '2026-11-05 14:35:36'),
(16, 4, 'pedido', 'pedido', 4, 'Pagamento confirmado manualmente.', '2026-11-05 14:35:38'),
(17, 4, 'pedido', 'entregue', 4, 'Encomenda marcada como entregue no painel de administração.', '2026-11-05 14:35:40'),
(18, 5, 'pedido', 'entregue', 4, 'Encomenda marcada como entregue no painel de administração.', '2026-11-05 14:35:41'),
(19, 6, 'pedido', 'entregue', 4, 'Encomenda marcada como entregue no painel de administração.', '2026-11-05 14:35:41'),
(20, 7, 'pedido', 'entregue', 4, 'Encomenda marcada como entregue no painel de administração.', '2026-11-05 14:35:42'),
(21, 8, NULL, 'pedido', 4, 'Encomenda criada pelo checkout.', '2026-11-05 14:43:29'),
(22, 8, 'pedido', 'pedido', 4, 'Pagamento confirmado manualmente.', '2026-11-05 14:44:29'),
(23, 8, 'pedido', 'entregue', 4, 'Encomenda marcada como entregue no painel de administração.', '2026-11-05 14:44:31');

-- --------------------------------------------------------

--
-- Estrutura da tabela `itemcarrinho`
-- Liga os produtos ao carrinho e guarda a quantidade selecionada.
--

CREATE TABLE `itemcarrinho` (
  `IDItemCarrinho` int(10) UNSIGNED NOT NULL,
  `IDCarrinho` int(10) UNSIGNED NOT NULL,
  `IDProduto` int(10) UNSIGNED NOT NULL,
  `Quantidade` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `DataAdicionado` datetime NOT NULL DEFAULT current_timestamp()
) ;

--
-- Artigos associados aos carrinhos de demonstração.
--

INSERT INTO `itemcarrinho` (`IDItemCarrinho`, `IDCarrinho`, `IDProduto`, `Quantidade`, `DataAdicionado`) VALUES
(20, 2, 19, 1, '2026-11-05 15:17:12');

-- --------------------------------------------------------

--
-- Estrutura da tabela `itemencomenda`
-- Guarda os artigos e os preços aplicados no momento da encomenda.
--

CREATE TABLE `itemencomenda` (
  `IDItemEncomenda` int(10) UNSIGNED NOT NULL,
  `IDEncomenda` int(10) UNSIGNED NOT NULL,
  `IDProduto` int(10) UNSIGNED NOT NULL,
  `SKU` varchar(40) NOT NULL,
  `NomeProduto` varchar(150) NOT NULL,
  `Quantidade` int(10) UNSIGNED NOT NULL,
  `PrecoUnitario` decimal(10,2) NOT NULL,
  `TaxaIVA` decimal(4,2) NOT NULL
) ;

--
-- Linhas de encomenda de demonstração, com quantidades e valores registados.
--

INSERT INTO `itemencomenda` (`IDItemEncomenda`, `IDEncomenda`, `IDProduto`, `SKU`, `NomeProduto`, `Quantidade`, `PrecoUnitario`, `TaxaIVA`) VALUES
(11, 4, 1, 'CAM-AZL-M', 'banana', 2, 3.00, 6.00),
(12, 5, 1, 'CAM-AZL-M', 'banana', 1, 3.00, 6.00),
(13, 6, 1, 'CAM-AZL-M', 'banana', 1, 3.00, 6.00),
(14, 6, 3, 'CAM-LAZ-K', 'agua', 1, 1.00, 6.00),
(15, 7, 1, 'CAM-AZL-M', 'banana', 1, 3.00, 6.00),
(16, 7, 3, 'CAM-LAZ-K', 'agua', 1, 1.00, 6.00),
(17, 8, 1, 'FRU-BAN-001', 'Banana', 1, 3.00, 6.00),
(18, 8, 5, 'LEG-CEB-001', 'Cebola', 1, 1.49, 6.00),
(19, 8, 6, 'LEG-TOM-001', 'Tomate', 1, 2.49, 6.00),
(20, 8, 7, 'MER-ARR-001', 'Arroz', 2, 1.79, 6.00),
(21, 8, 8, 'MER-FAR-001', 'Farinha', 1, 1.09, 6.00),
(22, 8, 10, 'MER-AZE-001', 'Azeite', 2, 6.99, 6.00),
(23, 8, 11, 'MER-OLE-001', 'Óleo', 1, 2.49, 6.00),
(24, 8, 15, 'PEI-DOU-FRE-001', 'Dourada fresca', 2, 12.99, 6.00),
(25, 8, 20, 'BEB-AGS-001', 'Água sem gás', 2, 0.59, 6.00);

-- --------------------------------------------------------

--
-- Estrutura da tabela `itemlistacompra`
-- Liga cada produto e quantidade às listas de compras dos utilizadores.
--

CREATE TABLE `itemlistacompra` (
  `IDItemListaCompra` int(10) UNSIGNED NOT NULL,
  `IDListaCompra` int(10) UNSIGNED NOT NULL,
  `IDProduto` int(10) UNSIGNED NOT NULL,
  `Quantidade` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Artigos de exemplo guardados nas listas de compras.
--

INSERT INTO `itemlistacompra` (`IDItemListaCompra`, `IDListaCompra`, `IDProduto`, `Quantidade`) VALUES
(3, 4, 1, 1),
(4, 4, 3, 1),
(5, 5, 1, 1),
(6, 5, 5, 1),
(7, 5, 6, 1),
(8, 5, 7, 2),
(9, 5, 8, 1),
(10, 5, 10, 2),
(11, 5, 11, 1),
(12, 5, 15, 2);

-- --------------------------------------------------------

--
-- Estrutura da tabela `listacompra`
-- Identifica as listas pessoais e regista quando foram alteradas.
--

CREATE TABLE `listacompra` (
  `IDListaCompra` int(10) UNSIGNED NOT NULL,
  `IDUtilizador` int(10) UNSIGNED NOT NULL,
  `Nome` varchar(80) NOT NULL,
  `DataCriacao` datetime NOT NULL DEFAULT current_timestamp(),
  `DataAlterado` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Listas de demonstração pertencentes aos utilizadores existentes.
--

INSERT INTO `listacompra` (`IDListaCompra`, `IDUtilizador`, `Nome`, `DataCriacao`, `DataAlterado`) VALUES
(4, 4, 'compra pó mês', '2026-10-29 15:15:53', '2026-10-29 15:47:17'),
(5, 4, 'ganda piteu', '2026-11-05 14:43:29', '2026-11-05 14:43:47');

-- --------------------------------------------------------

--
-- Estrutura da tabela `morada`
-- Guarda moradas de entrega e a indicação da morada predefinida de cada conta.
--

CREATE TABLE `morada` (
  `IDMorada` int(10) UNSIGNED NOT NULL,
  `IDUtilizador` int(10) UNSIGNED NOT NULL,
  `Designacao` varchar(50) NOT NULL DEFAULT 'Casa',
  `NomeDestinatario` varchar(100) NOT NULL,
  `Telemovel` varchar(20) DEFAULT NULL,
  `Pais` varchar(60) NOT NULL DEFAULT 'Portugal',
  `Distrito` varchar(60) NOT NULL,
  `ConcelhoRegiao` varchar(60) NOT NULL,
  `Rua` varchar(150) NOT NULL,
  `NumeroPorta` varchar(10) NOT NULL,
  `NumeroLote` varchar(30) DEFAULT NULL,
  `CodigoPostal` char(8) NOT NULL,
  `Localidade` varchar(80) NOT NULL,
  `Predefinida` tinyint(1) NOT NULL DEFAULT 0,
  `DataCriacao` datetime NOT NULL DEFAULT current_timestamp(),
  `DataAlterado` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Moradas de exemplo usadas pelas encomendas e pelos agendamentos.
--

INSERT INTO `morada` (`IDMorada`, `IDUtilizador`, `Designacao`, `NomeDestinatario`, `Telemovel`, `Pais`, `Distrito`, `ConcelhoRegiao`, `Rua`, `NumeroPorta`, `NumeroLote`, `CodigoPostal`, `Localidade`, `Predefinida`, `DataCriacao`, `DataAlterado`) VALUES
(1, 2, 'Casa', 'Cliente Teste', '910000002', 'Portugal', 'Lisboa', 'Lisboa', 'Rua das Flores', '25', '3º Esq', '1200-195', 'Lisboa', 1, '2026-10-21 08:50:07', '2026-10-21 08:50:07'),
(2, 3, 'CASA', 'NOME', '123456789', 'Portugal', 'lisboa', 'lisboa', 'rua da minha casa', '69', '1', '8273-123', 'lumiar', 1, '2026-10-21 11:14:40', '2026-10-21 11:14:40'),
(3, 4, 'CASA', 'Gonçalo Gonçalves', '+351932326789', 'Portugal', 'por aí', 'aqui', 'rua da minha casa', '-1', '67', '8888-888', 'ali', 1, '2026-10-29 10:14:36', '2026-10-29 10:14:36');

-- --------------------------------------------------------

--
-- Estrutura da tabela `movimentostock`
-- Regista entradas e saídas de stock, incluindo a origem de cada movimento.
--

CREATE TABLE `movimentostock` (
  `IDMovimento` int(10) UNSIGNED NOT NULL,
  `IDProduto` int(10) UNSIGNED NOT NULL,
  `Tipo` enum('entrada','venda','cancelamento','ajuste','perda') NOT NULL,
  `Quantidade` int(11) NOT NULL,
  `StockApos` int(11) NOT NULL,
  `IDEncomenda` int(10) UNSIGNED DEFAULT NULL,
  `IDUtilizador` int(10) UNSIGNED DEFAULT NULL,
  `Nota` varchar(255) DEFAULT NULL,
  `DataMovimento` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Movimentos de stock de demonstração associados a produtos e encomendas.
--

INSERT INTO `movimentostock` (`IDMovimento`, `IDProduto`, `Tipo`, `Quantidade`, `StockApos`, `IDEncomenda`, `IDUtilizador`, `Nota`, `DataMovimento`) VALUES
(13, 1, 'venda', -2, 11, 4, 4, 'Venda na encomenda OC-2026-8766EF15EC61', '2026-10-26 23:09:36'),
(14, 1, 'venda', -1, 10, 5, 4, 'Venda na encomenda OC-2026-E1386D4E305E', '2026-10-29 10:08:44'),
(15, 1, 'venda', -1, 9, 6, 4, 'Venda na encomenda OC-2026-13BAD98A7454', '2026-10-29 15:15:53'),
(16, 3, 'venda', -1, 9, 6, 4, 'Venda na encomenda OC-2026-13BAD98A7454', '2026-10-29 15:15:53'),
(17, 1, 'venda', -1, 8, 7, 4, 'Venda na encomenda OC-2026-E0944E46A47D', '2026-10-29 15:16:24'),
(18, 3, 'venda', -1, 8, 7, 4, 'Venda na encomenda OC-2026-E0944E46A47D', '2026-10-29 15:16:24'),
(19, 1, 'venda', -1, 10, 8, 4, 'Venda na encomenda OC-2026-6112E172D652', '2026-11-05 14:43:29'),
(20, 5, 'venda', -1, 19, 8, 4, 'Venda na encomenda OC-2026-6112E172D652', '2026-11-05 14:43:29'),
(21, 6, 'venda', -1, 19, 8, 4, 'Venda na encomenda OC-2026-6112E172D652', '2026-11-05 14:43:29'),
(22, 7, 'venda', -2, 18, 8, 4, 'Venda na encomenda OC-2026-6112E172D652', '2026-11-05 14:43:29'),
(23, 8, 'venda', -1, 19, 8, 4, 'Venda na encomenda OC-2026-6112E172D652', '2026-11-05 14:43:29'),
(24, 10, 'venda', -2, 18, 8, 4, 'Venda na encomenda OC-2026-6112E172D652', '2026-11-05 14:43:29'),
(25, 11, 'venda', -1, 19, 8, 4, 'Venda na encomenda OC-2026-6112E172D652', '2026-11-05 14:43:29'),
(26, 15, 'venda', -2, 18, 8, 4, 'Venda na encomenda OC-2026-6112E172D652', '2026-11-05 14:43:29'),
(27, 20, 'venda', -2, 18, 8, 4, 'Venda na encomenda OC-2026-6112E172D652', '2026-11-05 14:43:29');

-- --------------------------------------------------------

--
-- Estrutura da tabela `produto`
-- Contém os dados comerciais, o preço, o stock e a visibilidade dos produtos.
--

CREATE TABLE `produto` (
  `IDProduto` int(10) UNSIGNED NOT NULL,
  `SKU` varchar(40) NOT NULL,
  `Nome` varchar(150) NOT NULL,
  `Descricao` text DEFAULT NULL,
  `Marca` varchar(80) DEFAULT NULL,
  `IDCategoria` int(10) UNSIGNED NOT NULL,
  `IDFornecedor` int(10) UNSIGNED DEFAULT NULL,
  `Preco` decimal(10,2) NOT NULL,
  `PrecoPromocional` decimal(10,2) DEFAULT NULL,
  `TaxaIVA` decimal(4,2) NOT NULL DEFAULT 6.00,
  `Unidade` varchar(20) NOT NULL DEFAULT 'un',
  `StockQuantidade` int(11) NOT NULL DEFAULT 0,
  `StockMinimo` int(11) NOT NULL DEFAULT 5,
  `Alergenios` varchar(255) DEFAULT NULL,
  `Imagem` varchar(255) DEFAULT NULL,
  `Destaque` tinyint(1) NOT NULL DEFAULT 0,
  `Ativo` tinyint(1) NOT NULL DEFAULT 1,
  `IDCriadoPor` int(10) UNSIGNED DEFAULT NULL,
  `DataCriacao` datetime NOT NULL DEFAULT current_timestamp(),
  `IDAlteradoPor` int(10) UNSIGNED DEFAULT NULL,
  `DataAlterado` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Produtos iniciais que compõem o catálogo da loja.
--

INSERT INTO `produto` (`IDProduto`, `SKU`, `Nome`, `Descricao`, `Marca`, `IDCategoria`, `IDFornecedor`, `Preco`, `PrecoPromocional`, `TaxaIVA`, `Unidade`, `StockQuantidade`, `StockMinimo`, `Alergenios`, `Imagem`, `Destaque`, `Ativo`, `IDCriadoPor`, `DataCriacao`, `IDAlteradoPor`, `DataAlterado`) VALUES
(1, 'FRU-BAN-001', 'Banana', 'Banana fresca.', NULL, 9, 1, 4.00, 3.00, 6.00, 'kg', 10, 5, NULL, 'imagens/produtos/legumes-frutas/frutas/banana/fruta-banana-catalago.jpg', 0, 1, 4, '2026-10-24 21:34:52', 4, '2026-11-05 14:43:29'),
(3, 'CAM-LAZ-K', 'agua', 'qqqqqqq', 'Watah', 13, NULL, 2.00, 1.00, 6.00, 'un', 8, 3, 'aguafobico?', 'imagens/produtos/uploads/produto-3/cartao-286530252e032f6352983cdb.jpg', 0, 0, 4, '2026-10-29 15:08:09', 4, '2026-11-05 14:42:34'),
(4, 'FRU-PER-001', 'Pera', 'Pera fresca.', NULL, 9, 1, 2.49, NULL, 6.00, 'kg', 20, 5, NULL, 'imagens/produtos/legumes-frutas/frutas/pera/fruta-pera-catalago.jpg', 0, 1, NULL, '2026-11-05 14:42:20', NULL, '2026-11-05 14:42:20'),
(5, 'LEG-CEB-001', 'Cebola', 'Cebola fresca.', NULL, 10, 1, 1.49, NULL, 6.00, 'kg', 19, 5, NULL, 'imagens/produtos/legumes-frutas/legumes/legumes-cebola-catalago.jpg', 0, 1, NULL, '2026-11-05 14:42:20', NULL, '2026-11-05 14:43:29'),
(6, 'LEG-TOM-001', 'Tomate', 'Tomate fresco.', NULL, 10, 1, 2.49, NULL, 6.00, 'kg', 19, 5, NULL, 'imagens/produtos/legumes-frutas/legumes/legumes-tomate-catalago.jpg', 0, 1, NULL, '2026-11-05 14:42:20', NULL, '2026-11-05 14:43:29'),
(7, 'MER-ARR-001', 'Arroz', 'Arroz.', NULL, 11, 3, 1.79, NULL, 6.00, '1 kg', 18, 5, NULL, 'imagens/produtos/mercearia/arroz-massa-farinha/arroz/mercearia-arroz-catalago.jpg', 0, 1, NULL, '2026-11-05 14:42:20', NULL, '2026-11-05 14:43:29'),
(8, 'MER-FAR-001', 'Farinha', 'Farinha de trigo.', NULL, 11, 3, 1.09, NULL, 6.00, '1 kg', 19, 5, 'Glúten', 'imagens/produtos/mercearia/arroz-massa-farinha/farinhas/mercearia-farinha-catalago.jpg', 0, 1, NULL, '2026-11-05 14:42:20', NULL, '2026-11-05 14:43:29'),
(9, 'MER-MAS-001', 'Massa', 'Massa seca.', NULL, 11, 3, 0.99, NULL, 6.00, '500 g', 20, 5, 'Glúten', 'imagens/produtos/mercearia/arroz-massa-farinha/massa/mercearia-massa-catalago.jpg', 0, 1, NULL, '2026-11-05 14:42:20', NULL, '2026-11-05 14:42:20'),
(10, 'MER-AZE-001', 'Azeite', 'Azeite.', NULL, 12, 3, 6.99, NULL, 6.00, '750 ml', 18, 5, NULL, 'imagens/produtos/mercearia/azeite-oleo/azeite/mercearia-azeite-catalago.jpg', 0, 1, NULL, '2026-11-05 14:42:20', NULL, '2026-11-05 14:43:29'),
(11, 'MER-OLE-001', 'Óleo', 'Óleo alimentar.', NULL, 12, 3, 2.49, NULL, 6.00, '1 l', 19, 5, NULL, 'imagens/produtos/mercearia/azeite-oleo/oleo/mercearia-oleo-catalago.jpg', 0, 1, NULL, '2026-11-05 14:42:20', NULL, '2026-11-05 14:43:29'),
(12, 'PEI-SAL-CNG-001', 'Salmão congelado', 'Salmão congelado.', NULL, 8, NULL, 9.99, NULL, 6.00, 'kg', 20, 5, NULL, 'imagens/produtos/peixe/peixe congelado/salmao/peixe-salmao_congelado-catalago.jpg', 0, 1, NULL, '2026-11-05 14:42:20', NULL, '2026-11-05 14:42:20'),
(13, 'PEI-DOU-CNG-001', 'Dourada congelada', 'Dourada congelada.', NULL, 8, NULL, 7.99, NULL, 6.00, 'kg', 20, 5, NULL, 'imagens/produtos/peixe/peixe congelado/dourada/peixe-dourada_congelado-catalago.jpg', 0, 1, NULL, '2026-11-05 14:42:20', NULL, '2026-11-05 14:42:20'),
(14, 'PEI-SAL-FRE-001', 'Salmão fresco', 'Salmão fresco.', NULL, 4, NULL, 18.99, NULL, 6.00, 'kg', 20, 5, NULL, 'imagens/produtos/peixe/peixe fresco/salmao/peixe-salmao_fresco-catalago.jpg', 0, 1, NULL, '2026-11-05 14:42:20', NULL, '2026-11-05 14:42:20'),
(15, 'PEI-DOU-FRE-001', 'Dourada fresca', 'Dourada fresca.', NULL, 4, NULL, 12.99, NULL, 6.00, 'kg', 18, 5, NULL, 'imagens/produtos/peixe/peixe fresco/dourada/peixe-dourada_fresco-catalago.jpg', 0, 1, NULL, '2026-11-05 14:42:20', NULL, '2026-11-05 14:43:29'),
(16, 'TAL-FRA-001', 'Frango', 'Frango.', NULL, 3, 1, 5.99, NULL, 6.00, 'kg', 20, 5, NULL, 'imagens/produtos/carne/frango/img-frango-catalago.jpg', 0, 1, NULL, '2026-11-05 14:42:20', NULL, '2026-11-05 14:42:20'),
(17, 'TAL-PER-001', 'Peru', 'Peru.', NULL, 3, 1, 8.49, NULL, 6.00, 'kg', 20, 5, NULL, 'imagens/produtos/carne/peru/img-peru-catalago.jpg', 0, 1, NULL, '2026-11-05 14:42:20', NULL, '2026-11-05 14:42:20'),
(18, 'TAL-POR-001', 'Porco', 'Carne de porco.', NULL, 3, 1, 6.99, NULL, 6.00, 'kg', 20, 5, NULL, 'imagens/produtos/carne/porco/img-porco-catalago.jpg', 0, 1, NULL, '2026-11-05 14:42:20', NULL, '2026-11-05 14:42:20'),
(19, 'BEB-AGC-001', 'Água com gás', 'Água com gás.', NULL, 13, 3, 0.79, NULL, 6.00, '1,5 l', 20, 5, NULL, 'imagens/produtos/bebidas/aguas/agua com gas/bebidas-agua_comgas-catalago.jpg', 0, 1, NULL, '2026-11-05 14:42:20', NULL, '2026-11-05 14:42:20'),
(20, 'BEB-AGS-001', 'Água sem gás', 'Água sem gás.', NULL, 13, 3, 0.57, NULL, 6.00, '1,5 l', 18, 5, NULL, 'imagens/produtos/bebidas/aguas/agua sem gas/bebidas-agua_semgas-catalago.jpg', 0, 1, NULL, '2026-11-05 14:42:20', 4, '2026-11-19 15:01:41');

-- --------------------------------------------------------

--
-- Estrutura da tabela `produtoimagem`
-- Guarda as imagens adicionais de cada produto e a ordem da galeria.
--

CREATE TABLE `produtoimagem` (
  `IDProdutoImagem` int(11) NOT NULL,
  `IDProduto` int(11) NOT NULL,
  `Caminho` varchar(500) NOT NULL,
  `Ordem` tinyint(3) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Imagens de exemplo apresentadas nas galerias dos produtos.
--

INSERT INTO `produtoimagem` (`IDProdutoImagem`, `IDProduto`, `Caminho`, `Ordem`) VALUES
(1, 1, 'imagens/produtos/uploads/produto-1/destaque-1e63558d1a7ffd31a06ca12a.jpg', 0),
(2, 1, 'imagens/produtos/uploads/produto-1/destaque-15e801bdcea75ab68104afb9.jpg', 1),
(3, 3, 'imagens/produtos/uploads/produto-3/destaque-eeaa71d70a0be289176ee981.jpg', 0),
(4, 19, 'imagens/produtos/bebidas/aguas/agua com gas/bebidas-agua_comgas-2.jpg', 1),
(5, 19, 'imagens/produtos/bebidas/aguas/agua com gas/bebidas-agua_comgas-1.jpg', 0),
(6, 20, 'imagens/produtos/bebidas/aguas/agua sem gas/bebidas-agua_semgas-1.jpg', 0),
(7, 1, 'imagens/produtos/legumes-frutas/frutas/banana/fruta-banana-2.jpg', 1),
(8, 1, 'imagens/produtos/legumes-frutas/frutas/banana/fruta-banana-1.jpg', 0),
(9, 4, 'imagens/produtos/legumes-frutas/frutas/pera/fruta-pera-1.jpg', 0),
(10, 5, 'imagens/produtos/legumes-frutas/legumes/legumes-cebola-1.jpg', 0),
(11, 6, 'imagens/produtos/legumes-frutas/legumes/legumes-tomate-2.jpg', 1),
(12, 6, 'imagens/produtos/legumes-frutas/legumes/legumes-tomate-1.jpg', 0),
(13, 7, 'imagens/produtos/mercearia/arroz-massa-farinha/arroz/mercearia-arroz-1.jpg', 0),
(14, 10, 'imagens/produtos/mercearia/azeite-oleo/azeite/mercearia-azeite-1.jpg', 0),
(15, 8, 'imagens/produtos/mercearia/arroz-massa-farinha/farinhas/mercearia-farinha-1.jpg', 0),
(16, 9, 'imagens/produtos/mercearia/arroz-massa-farinha/massa/mercearia-massa-1.jpg', 0),
(17, 11, 'imagens/produtos/mercearia/azeite-oleo/oleo/mercearia-oleo-1.jpg', 0),
(18, 13, 'imagens/produtos/peixe/peixe congelado/dourada/peixe-dourada_congelado-1.jpg', 0),
(19, 15, 'imagens/produtos/peixe/peixe fresco/dourada/peixe-dourada_fresco-1.jpg', 0),
(20, 12, 'imagens/produtos/peixe/peixe congelado/salmao/peixe-salmao_congelado-2.jpg', 1),
(21, 12, 'imagens/produtos/peixe/peixe congelado/salmao/peixe-salmao_congelado-1.jpg', 0),
(22, 14, 'imagens/produtos/peixe/peixe fresco/salmao/peixe-salmao_fresco-1.jpg', 0),
(23, 16, 'imagens/produtos/carne/frango/img-frango-1.jpg', 0),
(24, 17, 'imagens/produtos/carne/peru/img-peru-3.jpg', 2),
(25, 17, 'imagens/produtos/carne/peru/img-peru-2.jpg', 1),
(26, 17, 'imagens/produtos/carne/peru/img-peru-1.jpg', 0),
(27, 18, 'imagens/produtos/carne/porco/img-porco-1.jpg', 0);

-- --------------------------------------------------------

--
-- Estrutura da tabela `tokenutilizador`
-- Armazena tokens de utilização única associados a operações de conta.
--

CREATE TABLE `tokenutilizador` (
  `IDToken` int(10) UNSIGNED NOT NULL,
  `IDUtilizador` int(10) UNSIGNED NOT NULL,
  `Tipo` enum('recuperar_password','verificar_email') NOT NULL,
  `TokenHash` char(64) NOT NULL,
  `ExpiraEm` datetime NOT NULL,
  `UsadoEm` datetime DEFAULT NULL,
  `DataCriacao` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura da tabela `utilizador`
-- Guarda as contas, credenciais e permissões de acesso à aplicação.
--

CREATE TABLE `utilizador` (
  `IDUtilizador` int(10) UNSIGNED NOT NULL,
  `Nome` varchar(100) NOT NULL,
  `Username` varchar(50) NOT NULL,
  `Email` varchar(255) NOT NULL,
  `PasswordHash` varchar(255) NOT NULL,
  `Tipo` enum('cliente','admin','funcionario') NOT NULL DEFAULT 'cliente',
  `Telemovel` varchar(20) DEFAULT NULL,
  `NIF` char(9) DEFAULT NULL,
  `LimiteCompra` decimal(10,2) DEFAULT NULL,
  `DataNascimento` date DEFAULT NULL,
  `EmailVerificado` tinyint(1) NOT NULL DEFAULT 0,
  `Ativo` tinyint(1) NOT NULL DEFAULT 1,
  `UltimoLogin` datetime DEFAULT NULL,
  `DataCriacao` datetime NOT NULL DEFAULT current_timestamp(),
  `DataAlterado` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Contas de demonstração para os diferentes perfis da aplicação.
--

INSERT INTO `utilizador` (`IDUtilizador`, `Nome`, `Username`, `Email`, `PasswordHash`, `Tipo`, `Telemovel`, `NIF`, `DataNascimento`, `EmailVerificado`, `Ativo`, `UltimoLogin`, `DataCriacao`, `DataAlterado`) VALUES
(1, 'Administrador', 'admin', 'admin@ocantinho.local', '$2y$10$OLJTgBnTX1DDidz7AdHk/etaDXZT12qj7t9Ik7B14e.vvbBnYFOWm', 'admin', '910000001', NULL, NULL, 1, 1, NULL, '2026-10-21 08:50:07', '2026-10-21 08:50:07'),
(2, 'Cliente Teste', 'cliente.teste', 'cliente@ocantinho.local', '$2y$10$4hTqe3oAWT3tCMJ8xGVBaewJaYmabqBo3W3WQUyF6slB5OLCAyaMG', 'cliente', '910000002', NULL, NULL, 1, 1, NULL, '2026-10-21 08:50:07', '2026-10-21 08:50:07'),
(3, 'nome', 'testador', 'ola@exemplo.com', '$2y$10$QOuZCOzZliwO6pGv/k8ExugWET2Xok2m2AdfKOly7rDbQgt01hQnm', 'cliente', '123456789', '187267351', '2026-09-30', 0, 1, '2026-10-21 11:12:34', '2026-10-21 10:49:49', '2026-10-21 11:13:39'),
(4, 'Gonçalo Gonçalves', 'gouxalu', 'goncalohero@gmail.com', '$2y$10$4XC/84tQjHHH3mxc7ID2sO4lGzm3Uk.lqjkuZ3D5cRQOY17zfDJ.q', 'admin', '932326789324789', '378942165', '2026-10-23', 1, 1, '2026-11-26 14:34:02', '2026-10-24 09:29:06', '2026-11-26 14:34:02'),
(5, 'aaaaa', 'aaaaa', 'aaa@gmail.com', '$2y$10$0e/ce1SwhQrAjCFV9/4JFeOb8kjc.lU/K7JVBOid.D1bUi8EJB/uO', 'cliente', '89727892131313213', '123131133', NULL, 0, 1, '2026-11-05 15:18:10', '2026-11-05 15:18:00', '2026-11-05 15:18:10');

-- --------------------------------------------------------

--
-- Estrutura temporária criada pelo exportador antes de repor a vista real do carrinho.
-- (Veja abaixo para a view atual)
--
CREATE TABLE `vw_carrinho_detalhe` (
`IDUtilizador` int(10) unsigned
,`IDItemCarrinho` int(10) unsigned
,`IDProduto` int(10) unsigned
,`SKU` varchar(40)
,`Nome` varchar(150)
,`Imagem` varchar(255)
,`Unidade` varchar(20)
,`Quantidade` int(10) unsigned
,`PrecoUnitario` decimal(10,2)
,`TotalLinha` decimal(20,2)
,`StockQuantidade` int(11)
,`Ativo` tinyint(1)
);

-- --------------------------------------------------------

--
-- Estrutura temporária criada pelo exportador antes de repor a vista de administração.
-- (Veja abaixo para a view atual)
--
CREATE TABLE `vw_encomenda_admin` (
`IDEncomenda` int(10) unsigned
,`NumeroEncomenda` varchar(20)
,`Estado` enum('pedido','em_preparacao','a_entregar','entregue','cancelada')
,`EstadoPagamento` enum('pendente','pago','falhado','reembolsado')
,`MetodoPagamento` enum('mbway','multibanco','cartao','paypal','pagamento_entrega')
,`Total` decimal(10,2)
,`DataCriacao` datetime
,`DataEntregaPrevista` date
,`DataEntrega` datetime
,`IDUtilizador` int(10) unsigned
,`Cliente` varchar(100)
,`EmailCliente` varchar(255)
,`TelemovelCliente` varchar(20)
,`EntregaLocalidade` varchar(80)
,`EntregaDistrito` varchar(60)
,`TotalArtigos` decimal(32,0)
);

-- --------------------------------------------------------

--
-- Estrutura temporária criada pelo exportador antes de repor a vista pública de produtos.
-- (Veja abaixo para a view atual)
--
CREATE TABLE `vw_produto_loja` (
`IDProduto` int(10) unsigned
,`SKU` varchar(40)
,`Nome` varchar(150)
,`Descricao` text
,`Marca` varchar(80)
,`IDCategoria` int(10) unsigned
,`Categoria` varchar(80)
,`Preco` decimal(10,2)
,`PrecoPromocional` decimal(10,2)
,`PrecoFinal` decimal(10,2)
,`TaxaIVA` decimal(4,2)
,`Unidade` varchar(20)
,`Alergenios` varchar(255)
,`Imagem` varchar(255)
,`Destaque` tinyint(1)
,`StockQuantidade` int(11)
,`EmStock` int(1)
);

-- --------------------------------------------------------

--
-- Estrutura temporária criada pelo exportador antes de repor a vista de stock baixo.
-- (Veja abaixo para a view atual)
--
CREATE TABLE `vw_produto_stock_baixo` (
`IDProduto` int(10) unsigned
,`SKU` varchar(40)
,`Nome` varchar(150)
,`Categoria` varchar(80)
,`Fornecedor` varchar(120)
,`StockQuantidade` int(11)
,`StockMinimo` int(11)
);

-- --------------------------------------------------------

--
-- Vista que calcula o preço unitário e o total de cada linha do carrinho.
--
DROP TABLE IF EXISTS `vw_carrinho_detalhe`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_carrinho_detalhe`  AS SELECT `ca`.`IDUtilizador` AS `IDUtilizador`, `ic`.`IDItemCarrinho` AS `IDItemCarrinho`, `ic`.`IDProduto` AS `IDProduto`, `p`.`SKU` AS `SKU`, `p`.`Nome` AS `Nome`, `p`.`Imagem` AS `Imagem`, `p`.`Unidade` AS `Unidade`, `ic`.`Quantidade` AS `Quantidade`, coalesce(`p`.`PrecoPromocional`,`p`.`Preco`) AS `PrecoUnitario`, `ic`.`Quantidade`* coalesce(`p`.`PrecoPromocional`,`p`.`Preco`) AS `TotalLinha`, `p`.`StockQuantidade` AS `StockQuantidade`, `p`.`Ativo` AS `Ativo` FROM ((`itemcarrinho` `ic` join `carrinho` `ca` on(`ca`.`IDCarrinho` = `ic`.`IDCarrinho`)) join `produto` `p` on(`p`.`IDProduto` = `ic`.`IDProduto`)) ;

-- --------------------------------------------------------

--
-- Vista que reúne encomendas e dados de cliente usados pela administração.
--
DROP TABLE IF EXISTS `vw_encomenda_admin`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_encomenda_admin`  AS SELECT `e`.`IDEncomenda` AS `IDEncomenda`, `e`.`NumeroEncomenda` AS `NumeroEncomenda`, `e`.`Estado` AS `Estado`, `e`.`EstadoPagamento` AS `EstadoPagamento`, `e`.`MetodoPagamento` AS `MetodoPagamento`, `e`.`Total` AS `Total`, `e`.`DataCriacao` AS `DataCriacao`, `e`.`DataEntregaPrevista` AS `DataEntregaPrevista`, `e`.`DataEntrega` AS `DataEntrega`, `u`.`IDUtilizador` AS `IDUtilizador`, `u`.`Nome` AS `Cliente`, `u`.`Email` AS `EmailCliente`, `u`.`Telemovel` AS `TelemovelCliente`, `e`.`EntregaLocalidade` AS `EntregaLocalidade`, `e`.`EntregaDistrito` AS `EntregaDistrito`, (select coalesce(sum(`i`.`Quantidade`),0) from `itemencomenda` `i` where `i`.`IDEncomenda` = `e`.`IDEncomenda`) AS `TotalArtigos` FROM (`encomenda` `e` join `utilizador` `u` on(`u`.`IDUtilizador` = `e`.`IDUtilizador`)) ;

-- --------------------------------------------------------

--
-- Vista com os produtos ativos, o preço final e a disponibilidade em stock.
--
DROP TABLE IF EXISTS `vw_produto_loja`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_produto_loja`  AS SELECT `p`.`IDProduto` AS `IDProduto`, `p`.`SKU` AS `SKU`, `p`.`Nome` AS `Nome`, `p`.`Descricao` AS `Descricao`, `p`.`Marca` AS `Marca`, `p`.`IDCategoria` AS `IDCategoria`, `c`.`Nome` AS `Categoria`, `p`.`Preco` AS `Preco`, `p`.`PrecoPromocional` AS `PrecoPromocional`, coalesce(`p`.`PrecoPromocional`,`p`.`Preco`) AS `PrecoFinal`, `p`.`TaxaIVA` AS `TaxaIVA`, `p`.`Unidade` AS `Unidade`, `p`.`Alergenios` AS `Alergenios`, `p`.`Imagem` AS `Imagem`, `p`.`Destaque` AS `Destaque`, `p`.`StockQuantidade` AS `StockQuantidade`, `p`.`StockQuantidade`> 0 AS `EmStock` FROM (`produto` `p` join `categoria` `c` on(`c`.`IDCategoria` = `p`.`IDCategoria`)) WHERE `p`.`Ativo` = 1 AND `c`.`Ativo` = 1 ;

-- --------------------------------------------------------

--
-- Vista que identifica produtos ativos cujo stock atingiu o mínimo definido.
--
DROP TABLE IF EXISTS `vw_produto_stock_baixo`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_produto_stock_baixo`  AS SELECT `p`.`IDProduto` AS `IDProduto`, `p`.`SKU` AS `SKU`, `p`.`Nome` AS `Nome`, `c`.`Nome` AS `Categoria`, `f`.`Nome` AS `Fornecedor`, `p`.`StockQuantidade` AS `StockQuantidade`, `p`.`StockMinimo` AS `StockMinimo` FROM ((`produto` `p` join `categoria` `c` on(`c`.`IDCategoria` = `p`.`IDCategoria`)) left join `fornecedor` `f` on(`f`.`IDFornecedor` = `p`.`IDFornecedor`)) WHERE `p`.`Ativo` = 1 AND `p`.`StockQuantidade` <= `p`.`StockMinimo` ;

--
-- Índices para acelerar pesquisas, garantir valores únicos e apoiar as relações.
--

--
-- Índices para tabela `agendamentocompra`
--
ALTER TABLE `agendamentocompra`
  ADD PRIMARY KEY (`IDAgendamento`),
  ADD KEY `idx_agendamento_execucao` (`Estado`,`DataProxima`),
  ADD KEY `idx_agendamento_utilizador` (`IDUtilizador`,`Estado`),
  ADD KEY `fk_agendamento_lista` (`IDListaCompra`),
  ADD KEY `fk_agendamento_morada` (`IDMorada`);

--
-- Índices para tabela `carrinho`
--
ALTER TABLE `carrinho`
  ADD PRIMARY KEY (`IDCarrinho`),
  ADD UNIQUE KEY `uq_carrinho_utilizador` (`IDUtilizador`);

--
-- Índices para tabela `categoria`
--
ALTER TABLE `categoria`
  ADD PRIMARY KEY (`IDCategoria`),
  ADD UNIQUE KEY `uq_categoria_slug` (`Slug`),
  ADD KEY `ix_categoria_pai` (`IDCategoriaPai`);

--
-- Índices para tabela `encomenda`
--
ALTER TABLE `encomenda`
  ADD PRIMARY KEY (`IDEncomenda`),
  ADD UNIQUE KEY `uq_encomenda_numero` (`NumeroEncomenda`),
  ADD KEY `ix_encomenda_utilizador` (`IDUtilizador`,`DataCriacao`),
  ADD KEY `ix_encomenda_estado` (`Estado`,`DataCriacao`),
  ADD KEY `fk_encomenda_alterado_por` (`IDAlteradoPor`),
  ADD KEY `ix_encomenda_gastos` (`IDUtilizador`,`EstadoPagamento`,`DataPagamento`),
  ADD KEY `idx_encomenda_agendamento` (`IDAgendamento`);

--
-- Índices para tabela `fornecedor`
--
ALTER TABLE `fornecedor`
  ADD PRIMARY KEY (`IDFornecedor`),
  ADD KEY `ix_fornecedor_nome` (`Nome`);

--
-- Índices para tabela `gastocompra`
--
ALTER TABLE `gastocompra`
  ADD PRIMARY KEY (`IDGastoCompra`),
  ADD UNIQUE KEY `uq_gasto_compra_referencia` (`IDUtilizador`,`ReferenciaCompra`),
  ADD KEY `idx_gasto_compra_data` (`IDUtilizador`,`DataCompra`);

--
-- Índices para tabela `historicoestadoencomenda`
--
ALTER TABLE `historicoestadoencomenda`
  ADD PRIMARY KEY (`IDHistorico`),
  ADD KEY `ix_historico_encomenda` (`IDEncomenda`,`DataAlteracao`),
  ADD KEY `fk_historico_utilizador` (`IDUtilizador`);

--
-- Índices para tabela `itemcarrinho`
--
ALTER TABLE `itemcarrinho`
  ADD PRIMARY KEY (`IDItemCarrinho`),
  ADD UNIQUE KEY `uq_itemcarrinho_produto` (`IDCarrinho`,`IDProduto`),
  ADD KEY `ix_itemcarrinho_produto` (`IDProduto`);

--
-- Índices para tabela `itemencomenda`
--
ALTER TABLE `itemencomenda`
  ADD PRIMARY KEY (`IDItemEncomenda`),
  ADD UNIQUE KEY `uq_itemencomenda_produto` (`IDEncomenda`,`IDProduto`),
  ADD KEY `ix_itemencomenda_produto` (`IDProduto`);

--
-- Índices para tabela `itemlistacompra`
--
ALTER TABLE `itemlistacompra`
  ADD PRIMARY KEY (`IDItemListaCompra`),
  ADD UNIQUE KEY `uq_item_lista_produto` (`IDListaCompra`,`IDProduto`),
  ADD KEY `fk_item_lista_produto` (`IDProduto`);

--
-- Índices para tabela `listacompra`
--
ALTER TABLE `listacompra`
  ADD PRIMARY KEY (`IDListaCompra`),
  ADD KEY `idx_lista_compra_utilizador` (`IDUtilizador`,`DataAlterado`);

--
-- Índices para tabela `morada`
--
ALTER TABLE `morada`
  ADD PRIMARY KEY (`IDMorada`),
  ADD KEY `ix_morada_utilizador` (`IDUtilizador`);

--
-- Índices para tabela `movimentostock`
--
ALTER TABLE `movimentostock`
  ADD PRIMARY KEY (`IDMovimento`),
  ADD KEY `ix_movimento_produto` (`IDProduto`,`DataMovimento`),
  ADD KEY `ix_movimento_encomenda` (`IDEncomenda`),
  ADD KEY `fk_movimento_utilizador` (`IDUtilizador`);

--
-- Índices para tabela `produto`
--
ALTER TABLE `produto`
  ADD PRIMARY KEY (`IDProduto`),
  ADD UNIQUE KEY `uq_produto_sku` (`SKU`),
  ADD KEY `ix_produto_categoria` (`IDCategoria`),
  ADD KEY `ix_produto_fornecedor` (`IDFornecedor`),
  ADD KEY `ix_produto_loja` (`Ativo`,`Destaque`),
  ADD KEY `fk_produto_criado_por` (`IDCriadoPor`),
  ADD KEY `fk_produto_alterado_por` (`IDAlteradoPor`);
ALTER TABLE `produto` ADD FULLTEXT KEY `ft_produto_pesquisa` (`Nome`,`Descricao`,`Marca`);

--
-- Índices para tabela `produtoimagem`
--
ALTER TABLE `produtoimagem`
  ADD PRIMARY KEY (`IDProdutoImagem`),
  ADD KEY `idx_produto_imagem_ordem` (`IDProduto`,`Ordem`,`IDProdutoImagem`);

--
-- Índices para tabela `tokenutilizador`
--
ALTER TABLE `tokenutilizador`
  ADD PRIMARY KEY (`IDToken`),
  ADD UNIQUE KEY `uq_token_hash` (`TokenHash`),
  ADD KEY `ix_token_utilizador` (`IDUtilizador`,`Tipo`);

--
-- Índices para tabela `utilizador`
--
ALTER TABLE `utilizador`
  ADD PRIMARY KEY (`IDUtilizador`),
  ADD UNIQUE KEY `uq_utilizador_username` (`Username`),
  ADD UNIQUE KEY `uq_utilizador_email` (`Email`),
  ADD KEY `ix_utilizador_tipo` (`Tipo`);

--
-- Definir os próximos identificadores automáticos após importar os registos.
--

--
-- AUTO_INCREMENT de tabela `agendamentocompra`
--
ALTER TABLE `agendamentocompra`
  MODIFY `IDAgendamento` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `carrinho`
--
ALTER TABLE `carrinho`
  MODIFY `IDCarrinho` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `categoria`
--
ALTER TABLE `categoria`
  MODIFY `IDCategoria` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT de tabela `encomenda`
--
ALTER TABLE `encomenda`
  MODIFY `IDEncomenda` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `fornecedor`
--
ALTER TABLE `fornecedor`
  MODIFY `IDFornecedor` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `gastocompra`
--
ALTER TABLE `gastocompra`
  MODIFY `IDGastoCompra` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de tabela `historicoestadoencomenda`
--
ALTER TABLE `historicoestadoencomenda`
  MODIFY `IDHistorico` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT de tabela `itemcarrinho`
--
ALTER TABLE `itemcarrinho`
  MODIFY `IDItemCarrinho` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `itemencomenda`
--
ALTER TABLE `itemencomenda`
  MODIFY `IDItemEncomenda` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `itemlistacompra`
--
ALTER TABLE `itemlistacompra`
  MODIFY `IDItemListaCompra` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT de tabela `listacompra`
--
ALTER TABLE `listacompra`
  MODIFY `IDListaCompra` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `morada`
--
ALTER TABLE `morada`
  MODIFY `IDMorada` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `movimentostock`
--
ALTER TABLE `movimentostock`
  MODIFY `IDMovimento` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT de tabela `produto`
--
ALTER TABLE `produto`
  MODIFY `IDProduto` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `produtoimagem`
--
ALTER TABLE `produtoimagem`
  MODIFY `IDProdutoImagem` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT de tabela `tokenutilizador`
--
ALTER TABLE `tokenutilizador`
  MODIFY `IDToken` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `utilizador`
--
ALTER TABLE `utilizador`
  MODIFY `IDUtilizador` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Restrições que preservam as ligações e a integridade entre os registos.
--

--
-- Limitadores para a tabela `agendamentocompra`
--
ALTER TABLE `agendamentocompra`
  ADD CONSTRAINT `fk_agendamento_lista` FOREIGN KEY (`IDListaCompra`) REFERENCES `listacompra` (`IDListaCompra`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_agendamento_morada` FOREIGN KEY (`IDMorada`) REFERENCES `morada` (`IDMorada`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_agendamento_utilizador` FOREIGN KEY (`IDUtilizador`) REFERENCES `utilizador` (`IDUtilizador`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Limitadores para a tabela `carrinho`
--
ALTER TABLE `carrinho`
  ADD CONSTRAINT `fk_carrinho_utilizador` FOREIGN KEY (`IDUtilizador`) REFERENCES `utilizador` (`IDUtilizador`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Limitadores para a tabela `categoria`
--
ALTER TABLE `categoria`
  ADD CONSTRAINT `fk_categoria_pai` FOREIGN KEY (`IDCategoriaPai`) REFERENCES `categoria` (`IDCategoria`) ON UPDATE CASCADE;

--
-- Limitadores para a tabela `encomenda`
--
ALTER TABLE `encomenda`
  ADD CONSTRAINT `fk_encomenda_agendamento` FOREIGN KEY (`IDAgendamento`) REFERENCES `agendamentocompra` (`IDAgendamento`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_encomenda_alterado_por` FOREIGN KEY (`IDAlteradoPor`) REFERENCES `utilizador` (`IDUtilizador`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_encomenda_utilizador` FOREIGN KEY (`IDUtilizador`) REFERENCES `utilizador` (`IDUtilizador`) ON UPDATE CASCADE;

--
-- Limitadores para a tabela `historicoestadoencomenda`
--
ALTER TABLE `historicoestadoencomenda`
  ADD CONSTRAINT `fk_historico_encomenda` FOREIGN KEY (`IDEncomenda`) REFERENCES `encomenda` (`IDEncomenda`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_historico_utilizador` FOREIGN KEY (`IDUtilizador`) REFERENCES `utilizador` (`IDUtilizador`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Limitadores para a tabela `itemcarrinho`
--
ALTER TABLE `itemcarrinho`
  ADD CONSTRAINT `fk_itemcarrinho_carrinho` FOREIGN KEY (`IDCarrinho`) REFERENCES `carrinho` (`IDCarrinho`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_itemcarrinho_produto` FOREIGN KEY (`IDProduto`) REFERENCES `produto` (`IDProduto`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Limitadores para a tabela `itemencomenda`
--
ALTER TABLE `itemencomenda`
  ADD CONSTRAINT `fk_itemencomenda_encomenda` FOREIGN KEY (`IDEncomenda`) REFERENCES `encomenda` (`IDEncomenda`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_itemencomenda_produto` FOREIGN KEY (`IDProduto`) REFERENCES `produto` (`IDProduto`) ON UPDATE CASCADE;

--
-- Limitadores para a tabela `itemlistacompra`
--
ALTER TABLE `itemlistacompra`
  ADD CONSTRAINT `fk_item_lista_lista` FOREIGN KEY (`IDListaCompra`) REFERENCES `listacompra` (`IDListaCompra`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_item_lista_produto` FOREIGN KEY (`IDProduto`) REFERENCES `produto` (`IDProduto`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Limitadores para a tabela `listacompra`
--
ALTER TABLE `listacompra`
  ADD CONSTRAINT `fk_lista_compra_utilizador` FOREIGN KEY (`IDUtilizador`) REFERENCES `utilizador` (`IDUtilizador`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Limitadores para a tabela `morada`
--
ALTER TABLE `morada`
  ADD CONSTRAINT `fk_morada_utilizador` FOREIGN KEY (`IDUtilizador`) REFERENCES `utilizador` (`IDUtilizador`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Limitadores para a tabela `movimentostock`
--
ALTER TABLE `movimentostock`
  ADD CONSTRAINT `fk_movimento_encomenda` FOREIGN KEY (`IDEncomenda`) REFERENCES `encomenda` (`IDEncomenda`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_movimento_produto` FOREIGN KEY (`IDProduto`) REFERENCES `produto` (`IDProduto`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_movimento_utilizador` FOREIGN KEY (`IDUtilizador`) REFERENCES `utilizador` (`IDUtilizador`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Limitadores para a tabela `produto`
--
ALTER TABLE `produto`
  ADD CONSTRAINT `fk_produto_alterado_por` FOREIGN KEY (`IDAlteradoPor`) REFERENCES `utilizador` (`IDUtilizador`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_produto_categoria` FOREIGN KEY (`IDCategoria`) REFERENCES `categoria` (`IDCategoria`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_produto_criado_por` FOREIGN KEY (`IDCriadoPor`) REFERENCES `utilizador` (`IDUtilizador`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_produto_fornecedor` FOREIGN KEY (`IDFornecedor`) REFERENCES `fornecedor` (`IDFornecedor`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Limitadores para a tabela `tokenutilizador`
--
ALTER TABLE `tokenutilizador`
  ADD CONSTRAINT `fk_token_utilizador` FOREIGN KEY (`IDUtilizador`) REFERENCES `utilizador` (`IDUtilizador`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
