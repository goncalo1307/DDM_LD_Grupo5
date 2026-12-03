# Manual de Utilização
## O Cantinho — DDM_LD_Grupo5

**Grupo:** 5  
**Elementos:** Gonçalo Gonçalves, André Carvalho e Fábio Miguel  
**Versão do documento:** 1.0  
**Data:** 3 de dezembro de 2026

---

## 1. Apresentação

O Cantinho é uma aplicação web que simula um supermercado online. Permite consultar produtos, criar uma conta, organizar listas de compras, adicionar artigos ao carrinho, efetuar encomendas e acompanhar despesas. Existem também áreas reservadas a funcionários e administradores.

Este manual explica como instalar e executar o projeto e como utilizar as principais funcionalidades disponíveis.

## 2. Requisitos

Para executar o projeto localmente, é necessário:

- Windows ou outro sistema operativo compatível com as ferramentas utilizadas.
- XAMPP com Apache e PHP 8.2 ou superior.
- MySQL ou MariaDB (a base de dados foi exportada de MariaDB 10.4).
- Extensão PDO para MySQL ativa no PHP.
- Navegador web atualizado.
- phpMyAdmin, incluído no XAMPP, para importar a base de dados.

## 3. Instalação e configuração

### 3.1 Obter o projeto

1. Abrir o repositório: https://github.com/goncalo1307/DDM_LD_Grupo5
2. Descarregar o projeto através de **Code > Download ZIP**, ou clonar o repositório com Git.
3. Extrair ou colocar a pasta do projeto em:

```text
C:\xampp\htdocs\DDM_LD_Grupo5
```

### 3.2 Iniciar os serviços

1. Abrir o XAMPP Control Panel.
2. Iniciar o serviço **Apache**.
3. Iniciar o serviço **MySQL**.
4. Confirmar que ambos ficam em execução.

### 3.3 Criar e importar a base de dados

1. Abrir o navegador e aceder a `http://localhost/phpmyadmin/`.
2. Criar uma base de dados com o nome `o_cantinho`.
3. Selecionar a codificação `utf8mb4`, se for solicitada.
4. Abrir a base de dados criada.
5. Selecionar **Importar**.
6. Escolher o ficheiro `o_cantinho.sql`, que se encontra na pasta principal do projeto.
7. Executar a importação e confirmar que as tabelas foram criadas.

### 3.4 Configurar a ligação

Abrir o ficheiro:

`conta/ligacao.php`

Confirmar os seguintes valores e alterá-los se a instalação utilizar credenciais diferentes:

```php
$host = 'localhost';
$bd   = 'o_cantinho';
$user = 'root';
$pass = '';
```

Estes são os valores habituais de uma instalação local do XAMPP. Num servidor diferente, devem ser utilizadas as credenciais fornecidas pelo responsável pelo alojamento.

### 3.5 Executar os scripts complementares

Depois de importar `o_cantinho.sql`:

1. No phpMyAdmin, selecionar a base de dados `o_cantinho`.
2. Abrir o separador **Importar** ou **SQL**.
3. Executar o ficheiro `migracao_funcionario.sql`. Este script acrescenta o tipo de conta funcionário às permissões de utilizador.
4. Opcionalmente, executar `importar_produtos.sql` para importar ou atualizar os produtos de demonstração e as respetivas imagens.

A ordem é importante: primeiro a base de dados principal, depois a migração de funcionário e, por fim, opcionalmente, os produtos de demonstração.

### 3.6 Abrir a aplicação

Com Apache e MySQL ativos, abrir:

`http://localhost/DDM_LD_Grupo5/`

Se a pasta tiver outro nome ou estiver noutro servidor, o endereço deverá ser ajustado.

## 4. Utilização da loja

### 4.1 Página inicial

Na página inicial é possível:

- Consultar os produtos disponíveis.
- Explorar as categorias.
- Abrir a página de detalhes de um produto.
- Adicionar diretamente produtos ao carrinho, indicando a quantidade.
- Aceder à pesquisa, à conta e às restantes páginas através da navegação.

### 4.2 Pesquisar produtos

1. Utilizar a opção de pesquisa na navegação.
2. Introduzir o nome ou parte do nome do produto.
3. Consultar os resultados apresentados.
4. Selecionar um produto para abrir a respetiva página de detalhes.

### 4.3 Consultar um produto

Na página de cada produto podem ser apresentados o nome, imagens, descrição, preço, preço promocional, unidade, stock e outras informações disponíveis.

Quando existe stock, é possível selecionar a quantidade e adicionar o produto ao carrinho. Também é possível adicionar o produto a uma lista de compras, quando a sessão iniciada permite essa operação.

## 5. Conta de cliente

### 5.1 Criar uma conta

1. Abrir a opção de conta na navegação.
2. Selecionar a opção para criar conta.
3. Preencher o nome, username, email e palavra-passe.
4. Preencher os campos opcionais, como telemóvel, NIF e data de nascimento, se pretender.
5. Submeter o formulário.

### 5.2 Iniciar e terminar sessão

Para iniciar sessão, abrir a página de conta e preencher o email e a palavra-passe. Para terminar sessão, utilizar a opção de saída disponível na navegação da conta.

### 5.3 Gerir o perfil

Na área **O meu perfil**, o cliente pode:

- Consultar e alterar o nome, username e email.
- Atualizar o telemóvel, NIF e data de nascimento.
- Alterar a palavra-passe, indicando primeiro a palavra-passe atual.
- Consultar as moradas guardadas.
- Adicionar uma nova morada.
- Definir uma morada como predefinida.
- Remover moradas que já não pretende utilizar.

Ao adicionar uma morada, devem ser preenchidos os campos obrigatórios, incluindo destinatário, rua, número de porta, código postal, localidade, concelho/região, distrito e país.

## 6. Carrinho e encomendas

### 6.1 Adicionar produtos ao carrinho

1. Abrir a página inicial, a pesquisa ou os detalhes de um produto.
2. Escolher a quantidade pretendida.
3. Selecionar **Adicionar ao carrinho**.
4. Repetir o processo para os restantes produtos.

A quantidade disponível depende do stock registado para cada produto.

### 6.2 Gerir o carrinho

Abrir **O meu carrinho** para consultar os artigos adicionados. Nesta página é possível:

- Alterar a quantidade de um artigo.
- Atualizar o carrinho.
- Remover um artigo.
- Consultar o resumo e o total da compra.

### 6.3 Criar e utilizar listas de compras

As listas permitem guardar conjuntos de produtos para utilização posterior.

1. Na página de um produto, selecionar a opção para adicionar a uma lista.
2. Escolher uma lista existente ou indicar o nome de uma nova lista.
3. Confirmar a operação.
4. Na página do carrinho, consultar as listas guardadas.
5. Utilizar a opção **Adicionar ao carrinho** para carregar os artigos de uma lista.

Também é possível atualizar quantidades, remover produtos de uma lista ou eliminar uma lista.

### 6.4 Finalizar uma encomenda

1. Abrir o carrinho.
2. Confirmar os produtos e as quantidades.
3. Na secção de finalização, escolher uma morada guardada ou introduzir os dados de uma nova morada.
4. Preencher os dados obrigatórios do destinatário e da entrega.
5. Indicar o NIF, se aplicável.
6. Adicionar notas para a entrega, se necessário.
7. Selecionar um dos métodos de pagamento apresentados.
8. Rever a informação e selecionar **Confirmar encomenda**.

Depois de criada, a encomenda fica associada à conta e pode ser consultada no perfil.

**Nota:** os métodos apresentados são opções disponibilizadas pela aplicação. A seleção de MB Way, Multibanco, cartão, PayPal ou pagamento na entrega não significa, por si só, que exista processamento real através de um prestador de pagamentos.

### 6.5 Consultar encomendas

Na área de perfil, consultar a secção **As minhas encomendas** para acompanhar os registos e os estados apresentados. Os estados de encomenda incluem pedido, em preparação, a entregar, entregue e cancelada.

## 7. Compras agendadas

A aplicação permite criar compras recorrentes a partir de uma lista de compras.

### 7.1 Criar um agendamento

1. Criar previamente uma lista de compras com os produtos pretendidos.
2. Abrir a área **Compras agendadas**.
3. Selecionar a lista que pretende utilizar.
4. Escolher a frequência semanal ou mensal.
5. Indicar a data e os dados de entrega solicitados.
6. Escolher a morada e o método de pagamento.
7. Rever o conteúdo da compra e confirmar a primeira encomenda, seguindo os passos apresentados no ecrã.

### 7.2 Gerir agendamentos

Na lista de agendamentos é possível consultar os registos e, de acordo com o estado apresentado:

- Alterar a lista, frequência, morada ou método de pagamento.
- Cancelar um agendamento.
- Confirmar a primeira encomenda, quando necessário.
- Rever uma ocorrência que aguarda aprovação.
- Aprovar a compra, ignorar essa ocorrência ou continuar o agendamento conforme as opções apresentadas.

Algumas compras recorrentes podem exigir confirmação do cliente antes de serem processadas.

### 7.3 Processamento automático

O projeto inclui o ficheiro `processar_agendamentos.php`, destinado a ser executado pelo PHP CLI. Para automatizar o processamento diário no Windows, pode ser criada uma tarefa no **Agendador de Tarefas** que execute:

```text
C:\xampp\php\php.exe C:\xampp\htdocs\DDM_LD_Grupo5\processar_agendamentos.php
```

Os caminhos devem ser ajustados à localização real do XAMPP e do projeto. A tarefa deve ser configurada para executar diariamente. A conta que executa o processo precisa de conseguir aceder à base de dados.

## 8. Acompanhamento de despesas

Na área de perfil, o cliente pode consultar os gastos registados pela aplicação.

- Selecionar a vista semanal ou mensal para consultar os valores correspondentes.
- Consultar o resumo e as compras recentes.
- Definir um limite de despesa por encomenda, em euros.
- Guardar o limite para que a aplicação o possa utilizar nas validações correspondentes.

O resumo depende dos dados de compras existentes na conta.

## 9. Área de funcionário

A área de funcionário é independente do acesso de cliente.

1. Abrir `conta/funcionario.php`.
2. Introduzir o email e a palavra-passe de uma conta de funcionário ativa.
3. Selecionar **Entrar na área de funcionário**.

Após autenticação, o funcionário é encaminhado para a gestão de encomendas. Nesta área pode consultar encomendas e atualizar os estados de entrega e pagamento, de acordo com as permissões disponibilizadas.

As contas de funcionário são criadas ou autorizadas pela administração. Uma conta de cliente normal não permite entrar nesta área.

## 10. Área de administração

O acesso à administração é reservado a contas com permissões adequadas.

A administração permite gerir diferentes elementos da loja:

### 10.1 Encomendas

- Consultar encomendas.
- Atualizar o estado de pagamento.
- Marcar encomendas como entregues.
- Consultar o histórico de encomendas.
- Consultar encomendas relacionadas com compras agendadas.

### 10.2 Produtos

A secção de produtos permite pesquisar, adicionar e editar produtos. Os campos disponíveis incluem SKU, nome, categoria, fornecedor, marca, preço, preço promocional, IVA, unidade, stock, alergénios e descrição.

Também é possível selecionar imagens existentes ou carregar novas imagens para o cartão do produto e para a galeria. O código da aplicação indica um limite de 5 MB para cada imagem carregada e formatos JPG, PNG ou WebP. Produtos existentes podem ser desativados.

### 10.3 Categorias

É possível adicionar e gerir categorias, definir uma categoria principal e ativar ou desativar categorias.

### 10.4 Fornecedores e funcionários

A administração inclui secções próprias para consultar e gerir fornecedores e funcionários. Estas operações devem ser realizadas apenas por utilizadores autorizados.

## 11. Ajuda e resolução de problemas

| Problema | O que verificar |
|---|---|
| A página não abre | Confirmar que o Apache está ativo e que o endereço local está correto |
| Erro de ligação à base de dados | Confirmar se o MySQL está ativo e rever os dados em `conta/ligacao.php` |
| A página abre, mas não existem produtos | Confirmar se `o_cantinho.sql` foi importado e, se necessário, executar `importar_produtos.sql` |
| Não é possível entrar na área de funcionário | Confirmar que a conta está ativa e tem o tipo `funcionario` |
| Não é possível carregar imagens | Confirmar as permissões de escrita em `imagens/produtos/uploads/` e o formato e tamanho do ficheiro |
| Os agendamentos não são processados automaticamente | Confirmar se a tarefa do Windows está criada, se os caminhos estão corretos e se o PHP CLI consegue aceder à base de dados |

Para dúvidas sobre utilização, consultar também a página **Ajuda** da aplicação.

## 12. Segurança e boas práticas

- Não partilhar palavras-passe.
- Terminar sessão quando utilizar um computador partilhado.
- Utilizar palavras-passe fortes.
- Não alterar diretamente os ficheiros da base de dados sem uma cópia de segurança.
- Antes de utilizar a aplicação num servidor público, substituir as credenciais de demonstração e rever as permissões do servidor.
- Não guardar credenciais reais ou palavras-passe em ficheiros partilhados no repositório.

---

**Manual elaborado com base nas funcionalidades existentes no repositório DDM_LD_Grupo5 em 03/12/2026.**
