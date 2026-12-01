# Laboratorio2
Projeto para avaliação Laboratório 2, Gonçalo Gonçalves &amp; André &amp; Fábio

## Imagens dos produtos

Na edição do produto, a imagem do catálogo é independente das imagens de destaque: imagens de catálogo não aparecem na galeria, e imagens de destaque não são usadas no catálogo. A galeria aceita até 3 imagens JPG, PNG ou WebP, com um máximo de 5 MB por ficheiro. Os uploads são guardados em `imagens/produtos/uploads/`; o servidor Web precisa de permissão de escrita nessa pasta.

A tabela `ProdutoImagem`, usada para guardar a galeria, é criada automaticamente quando a aplicação a consulta pela primeira vez; o utilizador da base de dados precisa de permissões para criar tabelas.

## Categorias

As categorias são ordenadas automaticamente por nome, por ordem alfabética, sem opção de ordenação manual. Na loja, o menu Produtos permite escolher uma categoria e, quando existem, as respetivas subcategorias para filtrar o catálogo. Uma categoria só pode ser eliminada quando não tem produtos nem subcategorias associados. Reatribua os produtos ou subcategorias antes de tentar eliminá-la.

## Fornecedores

O painel de administração permite criar fornecedores com nome e dados de contacto. Os fornecedores criados ficam disponíveis para associação aos produtos. As listas de produtos e fornecedores no admin têm pesquisa própria e paginação de 10 registos; a pesquisa de fornecedores também encontra os produtos associados e pode usar o NIF, telefone ou número de fornecedor.

## Componentes partilhados

A navegação e o rodapé das páginas da loja são reutilizados a partir de `componentes/navbar.php` e `componentes/footer.php`.

## Estilos CSS

Os ficheiros CSS estão organizados na pasta `css/`, com uma pasta por área ou página, como `css/index/`, `css/produto/`, `css/perfil/` e `css/admin/`. As folhas de cada área importam os estilos comuns de `css/shared/`, evitando duplicar regras partilhadas.

## Convenções de código

- Respeite as definições de codificação e indentação em `.editorconfig`.
- Organize os pedidos PHP por etapas: inicialização e autorização, processamento de formulários, carregamento de dados e apresentação.
- Coloque regras de negócio e funções reutilizáveis em módulos próprios, evitando acrescentar mais lógica a páginas já extensas.
- Use consultas preparadas para valores variáveis e `e()` para texto apresentado em HTML.
- Use `csrf_input()` nos formulários e `csrf_valido()` para validar operações recebidas por POST.
- Comente decisões e regras não óbvias; evite comentários que apenas repetem o código.

## Acompanhamento de gastos

O perfil apresenta o total, as compras recentes e a média mensal ou semanal das encomendas do utilizador que estejam simultaneamente pagas e entregues. O cliente pode definir um limite por encomenda; o carrinho avisa quando o total o ultrapassa, sem impedir a confirmação. O CSV exporta apenas o último mês completo ou a última semana completa selecionada e inclui linhas de resumo e detalhe por artigo, com referência, datas, estados, método de pagamento, subtotal, portes, total, SKU, quantidade, preço unitário e IVA. Só são exportadas encomendas pagas e entregues.

## Encomendas e entregas

O painel lista as encomendas com o número, cliente, artigos, estado e pagamento. Administradores podem gerir a loja e criar contas de funcionário; funcionários entram em `conta/funcionario.php` e só podem consultar encomendas e atualizar entrega/pagamento. Essas contas não podem entrar pelo login normal de cliente, consultar o perfil de cliente ou usar o carrinho. O administrador tem uma secção de histórico paginada, com alterações de estado e confirmações manuais de pagamento. Os clientes consultam os estados na secção “As minhas encomendas” do perfil. Para suportar o papel `funcionario`, execute `migracao_funcionario.sql` na base `o_cantinho` através do separador SQL do phpMyAdmin. Os pagamentos continuam a ser confirmados manualmente, pois não existe integração com gateways de pagamento.

## Listas de compras predefinidas

No checkout, cada utilizador pode guardar a compra como lista predefinida. Na página de um produto, o botão para adicionar a uma lista abre uma janela onde pode escolher uma lista existente ou criar uma nova. Na loja e nos resultados de pesquisa, também pode adicionar o produto ao carrinho e a uma lista no mesmo passo. No carrinho pode ajustar quantidades, remover produtos e adicionar uma lista inteira ao carrinho, com validação do stock. As tabelas `ListaCompra` e `ItemListaCompra` são criadas automaticamente na primeira utilização da funcionalidade; o utilizador da base de dados precisa de permissões para criar tabelas.

## Checkout

O checkout é feito no fim da página do carrinho. Revalida o stock dentro de uma transação, guarda a encomenda e os respetivos itens, regista o movimento de stock e limpa o carrinho. O envio custa 3,99 € em encomendas até 35 € e é gratuito acima desse valor. O método de pagamento fica registado, mas não existe integração com gateways: as encomendas ficam pendentes e não é efetuada qualquer cobrança. O painel de gastos consulta os estados registados diretamente na encomenda.

## Compras agendadas

Os clientes podem escolher uma lista de compras, uma morada guardada, uma primeira data de entrega e uma frequência semanal ou mensal. Ao criar o agendamento, confirmam o conteúdo e os preços atuais da lista e escolhem o método de pagamento num popup; a primeira encomenda é criada para a data indicada e fica disponível aos funcionários, com pagamento pendente e sem cobrança. Nas ocorrências seguintes, o processador cria automaticamente a encomenda quando os produtos, quantidades e preços continuam iguais aos previamente aprovados, há stock suficiente e o total não excede o limite definido pelo cliente. Se a lista ou os preços mudarem, faltar stock, o total ultrapassar o limite ou ainda não existir um conteúdo previamente aprovado, o agendamento aguarda a confirmação do cliente. O cliente também pode ignorar uma ocorrência. A cada cinco encomendas criadas, o agendamento fica à espera de confirmação para continuar por mais cinco, ser alterado ou cancelado. Agendamentos já existentes sem registo do conteúdo anteriormente aprovado pedem confirmação na primeira ocorrência após esta atualização.

As tabelas de agendamento são criadas automaticamente; o utilizador da base de dados precisa de permissões para criar tabelas e alterar as tabelas de agendamento, encomendas e utilizadores durante a configuração inicial. Para executar os agendamentos, configure o Agendador de Tarefas do Windows para correr diariamente o processador PHP pela linha de comandos, por exemplo:

`C:\xampp\php\php.exe C:\caminho\para\DDM_LD_Grupo5\processar_agendamentos.php`

O painel de administração apresenta todos os agendamentos numa tabela ordenada pela proximidade da renovação do ciclo de cinco compras. As encomendas efetivamente criadas aparecem numa tabela separada, identificadas como agendadas, e permitem atualizar entrega e pagamento. O caminho de `php.exe` e o da aplicação devem ser ajustados à instalação local. O perfil apresenta avisos de aprovação pendente e o resultado da última renovação; não existe envio de email ou notificação push.
