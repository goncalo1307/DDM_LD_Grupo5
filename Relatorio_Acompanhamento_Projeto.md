# Relatório de Acompanhamento do Projeto
## O Cantinho — DDM_LD_Grupo5

**Grupo:** 5  
**Elementos:** Gonçalo Gonçalves, André Carvalho e Fábio Miguel  
**Data de atualização:** 3 de dezembro de 2026  
**Repositório:** https://github.com/goncalo1307/DDM_LD_Grupo5

---

## 1. Introdução

Este relatório apresenta o acompanhamento do desenvolvimento do projeto **O Cantinho**, uma aplicação web que simula uma loja de supermercado online. O objetivo é disponibilizar uma plataforma onde os clientes possam consultar produtos, organizar compras, efetuar encomendas e acompanhar as respetivas despesas. A aplicação inclui também áreas reservadas para funcionários e administradores, permitindo gerir encomendas, produtos e outros elementos da loja.

O relatório foi elaborado com base na estrutura, nos ficheiros e na documentação existentes no repositório na data indicada. Não foram inventadas datas de reuniões, tarefas individuais ou resultados de testes que não estejam registados no projeto.

## 2. Objetivos do projeto

Os principais objetivos definidos e refletidos na aplicação são:

- Criar uma loja online simples e intuitiva, em português.
- Apresentar produtos organizados por categorias, com informação de preço, stock e imagens.
- Permitir que os clientes criem uma conta e iniciem sessão.
- Disponibilizar um carrinho de compras e a possibilidade de criar listas de compras.
- Permitir a finalização de encomendas com dados de entrega e escolha de método de pagamento.
- Disponibilizar funcionalidades de compras recorrentes e acompanhamento de despesas.
- Criar uma área de gestão para funcionários e administradores.

## 3. Tecnologias e ferramentas utilizadas

| Tecnologia/ferramenta | Utilização |
|---|---|
| PHP 8.2 ou superior | Lógica da aplicação, sessões, formulários e comunicação com a base de dados |
| MySQL / MariaDB | Armazenamento de utilizadores, produtos, listas, carrinhos e encomendas |
| PDO | Ligação à base de dados e execução de consultas preparadas |
| HTML | Estrutura das páginas |
| CSS | Apresentação visual e estilos das diferentes áreas |
| JavaScript | Interações no lado do cliente |
| XAMPP | Ambiente local de desenvolvimento com Apache, PHP e MariaDB |
| phpMyAdmin | Criação e importação da base de dados |
| Git e GitHub | Controlo de versões e partilha do código |

A ligação à base de dados está centralizada em `conta/ligacao.php`. O projeto utiliza sessões PHP e configurações PDO com exceções, resultados associativos e prepared statements.

## 4. Opções tomadas e respetiva justificação

### 4.1 Tipo de aplicação

Foi escolhida uma aplicação web de supermercado online, em vez de uma aplicação móvel ou de um programa de ambiente de trabalho. Esta opção permite aceder à loja através de um navegador e organizar as funcionalidades em páginas distintas.

### 4.2 Tecnologias

Foi utilizada a combinação PHP, MySQL/MariaDB, HTML, CSS e JavaScript. Esta escolha permite desenvolver a aplicação com tecnologias adequadas a um projeto web académico e executar o sistema localmente através do XAMPP.

### 4.3 Base de dados

Foi adotada uma base de dados relacional chamada `o_cantinho`, com codificação `utf8mb4`. A estrutura é fornecida pelo ficheiro `o_cantinho.sql`. Foram ainda criados scripts complementares:
- `migracao_funcionario.sql`: acrescenta o tipo de conta funcionário ao campo de permissões.
- `importar_produtos.sql`: permite importar ou atualizar produtos de demonstração e respetivas imagens.

### 4.4 Tipos de utilizador

A aplicação distingue três tipos de conta: **cliente**, **funcionário** e **administrador**. Esta separação permite limitar as operações disponíveis de acordo com as responsabilidades de cada utilizador.

### 4.5 Organização visual e navegação

As páginas estão separadas por áreas funcionais e os estilos CSS encontram-se organizados em pastas próprias. Existem componentes partilhados para a barra de navegação e o rodapé, reduzindo a repetição de código.

### 4.6 Funcionalidades adicionais

Para além do fluxo normal de compra, foram incluídas listas de compras, agendamentos recorrentes e acompanhamento de despesas. Estas funcionalidades tornam a aplicação mais completa e permitem simular diferentes necessidades de utilização de um supermercado online.

**Nota sobre alternativas:** o repositório documenta as tecnologias e soluções escolhidas, mas não contém um registo formal de comparação entre todas as alternativas consideradas. Por esse motivo, este relatório explica as decisões identificáveis no projeto sem atribuir ao grupo comparações ou votações que não estejam documentadas.

## 5. Funcionalidades desenvolvidas

### 5.1 Área pública e catálogo

- Página inicial com apresentação e listagem de produtos.
- Organização dos produtos por categorias.
- Pesquisa de produtos.
- Página de detalhe de cada produto.
- Apresentação de preços, preços promocionais, unidades, stock, descrição e imagens, quando disponíveis.
- Informação institucional e página de ajuda, perguntas frequentes e termos.

### 5.2 Área de cliente

- Criação de conta e início de sessão.
- Terminar sessão.
- Consulta e edição dos dados pessoais.
- Alteração da palavra-passe.
- Gestão de moradas de entrega e seleção de morada predefinida.
- Consulta e gestão do carrinho.
- Criação e gestão de listas de compras.
- Adição de produtos a listas e carregamento de uma lista para o carrinho.
- Finalização de encomendas com dados de entrega, notas e método de pagamento.
- Consulta das encomendas e dos respetivos estados.
- Definição de um limite de despesa por encomenda.
- Consulta de despesas e médias semanais ou mensais.
- Criação e gestão de compras agendadas, com frequência semanal ou mensal.

### 5.3 Área de funcionário

Existe uma página de autenticação própria para funcionários. Após iniciarem sessão com uma conta ativa do tipo funcionário, estes podem aceder à gestão de encomendas, consultar os registos e atualizar estados relacionados com a entrega e o pagamento.

### 5.4 Área de administração

A área de administração disponibiliza funcionalidades de gestão, incluindo:

- Consulta e gestão de encomendas.
- Atualização do estado de pagamento e entrega.
- Consulta do histórico de encomendas.
- Gestão de produtos, incluindo preços, promoções, IVA, stock, descrição, alergénios e imagens.
- Gestão de categorias.
- Gestão de fornecedores.
- Gestão de funcionários.

O acesso às operações é condicionado pelo tipo de conta.

## 6. Acompanhamento do desenvolvimento

A estrutura atual do repositório demonstra que foram desenvolvidos os principais componentes da aplicação: páginas públicas, autenticação, área de cliente, carrinho, listas, encomendas, agendamentos, gestão administrativa, estilos e scripts SQL.

O histórico do GitHub também demonstra a utilização de commits e pull requests para integrar alterações na branch principal. No entanto, o repositório não contém um plano de trabalho com datas, atas de reuniões ou uma distribuição formal das tarefas por elemento. Assim, não é possível apresentar uma cronologia detalhada nem atribuir cada funcionalidade a um membro específico sem informação adicional.

### Estado observado

| Área | Estado observado no repositório |
|---|---|
| Catálogo, categorias e pesquisa | Implementado |
| Registo e autenticação de clientes | Implementado |
| Perfil e moradas | Implementado |
| Carrinho e listas de compras | Implementado |
| Finalização e consulta de encomendas | Implementado |
| Compras recorrentes | Implementado |
| Acompanhamento de despesas | Implementado |
| Acesso e gestão de funcionários | Implementado |
| Administração de produtos, categorias e fornecedores | Implementado |

O estado «Implementado» indica que existem páginas e lógica correspondentes no código. Não significa, por si só, que todas as funcionalidades tenham sido submetidas a testes completos em todos os cenários.

## 7. Testes e validação

A documentação e o código incluem mecanismos que contribuem para a validação e segurança das operações, como validação de formulários, consultas preparadas através de PDO, verificação de palavras-passe, controlo de sessões e tokens CSRF em operações com formulários.

Para uma validação final, recomenda-se executar testes funcionais aos seguintes percursos:

1. Criar uma conta de cliente e iniciar sessão.
2. Pesquisar um produto e consultar os seus detalhes.
3. Adicionar produtos ao carrinho, alterar quantidades e remover artigos.
4. Criar uma lista de compras e carregá-la para o carrinho.
5. Finalizar uma encomenda e confirmar que fica registada.
6. Consultar a encomenda na área de cliente e atualizar o seu estado através da área autorizada.
7. Criar e gerir um agendamento semanal e outro mensal.
8. Consultar as despesas e alterar o limite de despesa.
9. Testar o acesso de funcionário e administrador com contas dos respetivos tipos.
10. Adicionar e editar produtos, categorias e fornecedores na administração.

**Limitação:** este relatório não declara que estes testes foram todos executados. A sua execução e o registo dos resultados devem ser feitos durante a validação final do projeto.

## 8. Dificuldades e aspetos a acompanhar

Os principais aspetos técnicos que exigem atenção na instalação e utilização são:

- Configurar corretamente as credenciais da base de dados em `conta/ligacao.php`.
- Importar primeiro a estrutura principal e executar depois os scripts complementares pela ordem indicada.
- Garantir permissões de escrita na pasta `imagens/produtos/uploads/` para o envio de imagens na administração.
- Configurar o processamento diário das compras agendadas, caso se pretenda utilizar essa funcionalidade de forma automática.
- Confirmar que as contas de funcionário e administrador têm o tipo e o estado corretos na base de dados.

Os métodos de pagamento apresentados no checkout representam opções registadas pela aplicação. A presença dessas opções no código não comprova a existência de integração com gateways bancários ou processamento real de pagamentos.

## 9. Trabalho futuro

Como continuação do projeto, recomenda-se:

- Realizar e documentar testes funcionais e de permissões.
- Testar a aplicação em diferentes navegadores e tamanhos de ecrã.
- Rever mensagens de erro e estados vazios para facilitar a utilização.
- Validar o processamento automático dos agendamentos através do Agendador de Tarefas do Windows.
- Rever as permissões e credenciais antes de qualquer publicação num servidor acessível ao público.
- Atualizar este relatório sempre que forem adicionadas ou alteradas funcionalidades.

## 10. Conclusão

O projeto O Cantinho apresenta uma aplicação web de supermercado online com funcionalidades para clientes, funcionários e administradores. A solução utiliza PHP e MySQL/MariaDB e inclui operações de catálogo, compras, encomendas, listas, agendamentos e acompanhamento de despesas.

A análise do repositório permite identificar uma implementação alargada das funcionalidades previstas. Para concluir o acompanhamento, falta sobretudo consolidar a validação através de testes registados e completar eventuais informações de gestão do projeto que não estejam guardadas no repositório.

---

**Documento elaborado com base no código e nos ficheiros existentes no repositório DDM_LD_Grupo5 em 03/12/2026.**
