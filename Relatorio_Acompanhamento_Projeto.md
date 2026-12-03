# Relatório de Acompanhamento do Projeto
## O Cantinho — Grupo 5

**Unidade Curricular:** Laboratório de Desenvolvimento II (LabDev II)  
**Curso:** CTeSP em Desenvolvimento para Dispositivos Móveis  
**Ano letivo:** 2026/2027 — 2.º ano, 1.º semestre  
**Docente:** Paulo Meira  
**Grupo:** 5  
**Elementos:** Gonçalo Gonçalves (n.º 2025295), André Carvalho (n.º 2025340) e Fábio Miguel (n.º 2025546)  
**Período de desenvolvimento:** 8 de outubro a 3 de dezembro de 2026  
**Repositório:** [DDM_LD_Grupo5](https://github.com/goncalo1307/DDM_LD_Grupo5)

---

## 1. Introdução

O presente relatório documenta o acompanhamento do projeto desenvolvido no âmbito da unidade curricular de Laboratório de Desenvolvimento II. O documento apresenta o sistema desenvolvido, as decisões tomadas durante a sua conceção, a organização da equipa e a execução do trabalho segundo a metodologia Scrum.

O projeto **O Cantinho** consiste num website de supermercado online. À semelhança das plataformas de supermercado já existentes, permite consultar um catálogo de produtos organizado por categorias, pesquisar artigos, adicionar produtos ao carrinho e finalizar encomendas com entrega ao domicílio.

A principal diferença do Cantinho está nas funcionalidades orientadas para a conveniência e para o controlo do orçamento do cliente:

- **Compras automáticas:** o cliente pode definir uma lista/carrinho predefinido e uma periodicidade semanal ou mensal para repetir as compras.
- **Controlo de gastos:** permite consultar os gastos semanais e mensais e o histórico de encomendas.
- **Comparação com a média:** o sistema compara os gastos do período atual com a média dos últimos três meses ou das últimas treze semanas e apresenta um aviso quando o valor está acima ou abaixo dessa média.

O desenvolvimento foi organizado em quatro sprints, entre 8 de outubro e 3 de dezembro de 2026. A equipa utilizou Scrum, adaptado ao contexto académico, com acompanhamento semanal e entregas incrementais.

## 1.1. Sumário executivo

Este relatório encontra-se organizado em quatro partes principais. A primeira apresenta o projeto e os seus objetivos. A segunda descreve a especificação do sistema, incluindo a análise de plataformas concorrentes e os mockups dos principais ecrãs. A terceira explica a aplicação do Scrum, os papéis da equipa, o Product Backlog e o trabalho realizado em cada sprint. A última parte apresenta a retrospetiva global e as conclusões sobre o estado final do projeto.

## 2. Especificação do sistema

O Cantinho foi pensado como uma plataforma de compras de supermercado online, com funcionalidades habituais neste tipo de serviço e ferramentas adicionais para ajudar o cliente a gerir compras recorrentes e despesas.

### 2.1. Análise concorrencial

Foram analisadas três plataformas de supermercado online disponíveis em Portugal: Continente Online, Pingo Doce Online e Auchan Online. A análise teve como objetivo identificar funcionalidades comuns, boas práticas e oportunidades de diferenciação para o Cantinho.

#### 2.1.1. Continente Online

O Continente Online disponibiliza uma loja online e uma aplicação móvel para compras de supermercado e outros artigos. Permite pesquisar produtos por categorias e filtros, criar carrinhos, utilizar listas de compras, gerir substituições de produtos indisponíveis e escolher entre diferentes modalidades de entrega ou recolha. Integra também o Cartão Continente, cupões e várias opções de pagamento.

**Vantagens identificadas:**
- Catálogo alargado de produtos.
- Integração com o Cartão Continente, saldo e cupões.
- Diferentes opções de entrega e recolha.
- Gestão de substituições de produtos indisponíveis.
- Possibilidade de repetir compras anteriores e receber recomendações.

**Desvantagens identificadas:**
- Custos associados à entrega ao domicílio.
- Referências de utilizadores a produtos em falta e limitações da aplicação.
- A repetição de uma compra exige que o utilizador inicie manualmente uma nova encomenda.

**Funcionalidades não identificadas na análise:**
- Compras recorrentes totalmente automáticas, com carrinho predefinido e pagamento automático.
- Painel de gastos semanais e mensais com comparação com médias e alertas.

#### 2.1.2. Pingo Doce Online

O Pingo Doce Online disponibiliza compras através da sua loja online e aplicação, com ligação ao programa de fidelização O Meu Pingo Doce. A aplicação permite consultar promoções, criar listas de compras e comprar online, com opções de entrega ao domicílio ou levantamento em loja, consoante a disponibilidade.

**Vantagens identificadas:**
- Listas de compras colaborativas.
- Promoções e benefícios associados ao programa de fidelização.
- Foco nos produtos frescos.
- Pesquisa por voz e leitura de códigos de barras na aplicação.

**Desvantagens identificadas:**
- Loja online relativamente recente e com cobertura geográfica em expansão.
- Referências públicas a artigos em falta nas entregas.
- As listas servem de apoio, mas a encomenda tem de ser realizada manualmente.

**Funcionalidades não identificadas na análise:**
- Compras recorrentes totalmente automáticas.
- Painel de gastos com comparação com médias e alertas.

#### 2.1.3. Auchan Online

O Auchan Online disponibiliza produtos alimentares e não alimentares, com opções de entrega ao domicílio, recolha em pontos próprios e entregas rápidas através de parceiros. A aplicação permite criar listas de compras, consultar folhetos e cupões e utilizar funcionalidades de apoio às compras em loja.

**Vantagens identificadas:**
- Grande variedade de produtos.
- Várias modalidades de entrega e recolha.
- Cupões e descontos na aplicação.
- Listas de compras partilháveis e funcionalidades de leitura de produtos.

**Desvantagens identificadas:**
- Reclamações públicas relacionadas com cancelamentos por falta de stock e problemas na entrega.
- Referências a dificuldades relacionadas com a validade de cupões.
- Cada encomenda tem de ser iniciada manualmente.

**Funcionalidades não identificadas na análise:**
- Compras recorrentes totalmente automáticas.
- Painel de gastos semanais e mensais com comparação com médias e alertas.

#### 2.1.4. Comparação dos sistemas

| Funcionalidade | Continente | Pingo Doce | Auchan |
|---|:---:|:---:|:---:|
| Compra online com entrega ao domicílio | Sim | Sim | Sim |
| Recolha em loja | Sim | Sim | Sim |
| Listas de compras | Sim | Sim | Sim |
| Programa de fidelização | Sim | Sim | Sim |
| Entrega rápida | Sim | Não identificada | Sim |
| Recomendações ou repetição de compras | Sim | Não identificada | Não identificada |
| Compras recorrentes automáticas | Não identificada | Não identificada | Não identificada |
| Pagamento automático periódico | Não identificado | Não identificado | Não identificado |
| Painel de gastos semanais/mensais | Não identificado | Não identificado | Não identificado |
| Comparação com médias e alertas | Não identificada | Não identificada | Não identificada |

*Nota: “Não identificado” significa que a funcionalidade não foi encontrada nas fontes consultadas durante a análise, não sendo uma afirmação absoluta sobre o funcionamento atual de cada serviço.*

#### 2.1.5. Enquadramento da análise concorrencial no sistema

As três plataformas foram escolhidas pela sua presença no mercado português e pela proximidade das funcionalidades com as pretendidas para o Cantinho. Todas permitem realizar compras online, pesquisar produtos, utilizar listas e finalizar encomendas.

A análise permitiu concluir que estas plataformas respondem sobretudo à compra pontual. Nas fontes consultadas, não foram identificadas funcionalidades que combinem compras recorrentes totalmente automáticas com um painel de despesas que compare os gastos atuais com médias históricas e apresente alertas.

Assim, o Cantinho procura seguir os padrões já conhecidos pelos utilizadores no processo normal de compra, concentrando a diferenciação nas compras automáticas e no controlo de gastos. Foram também consideradas boas práticas observadas nos concorrentes, como a organização do catálogo, as listas de compras e a gestão de produtos indisponíveis.

A análise apresenta algumas limitações: foi realizada com base em informação pública e não permite conhecer o funcionamento interno das plataformas. Além disso, o âmbito académico do projeto não permite reproduzir a dimensão dos catálogos e da logística dos grandes supermercados.

### 2.2. Wireframes e mockups

Foram preparados mockups para orientar a organização visual e funcional dos principais ecrãs do website:

1. **Página inicial:** dá acesso à pesquisa, às categorias e aos produtos mais vendidos. Destaca também a criação de compras automáticas, a próxima compra agendada e um resumo dos gastos do mês em comparação com a média.
2. **Carrinho e checkout:** apresenta os produtos selecionados, quantidades, resumo da compra e os campos necessários para concluir a encomenda.
3. **Gestão de compras automáticas:** permite consultar e configurar compras recorrentes, selecionar a periodicidade e acompanhar as próximas execuções.
4. **Painel de gastos e média:** apresenta os gastos semanais e mensais, a comparação com a média histórica e os avisos correspondentes.

Os mockups serviram como referência durante a implementação das páginas e ajudaram a definir a disposição das funcionalidades antes do desenvolvimento.

## 3. Scrum

O desenvolvimento do Cantinho seguiu o framework Scrum, com entregas incrementais distribuídas por quatro sprints. A metodologia foi adaptada à realidade académica e à necessidade de conciliar o projeto com outras unidades curriculares.

### 3.1. Aplicação do Scrum ao projeto

Foram realizadas reuniões presenciais durante as aulas e reuniões digitais sempre que necessário. A Daily Scrum foi adaptada para uma reunião semanal, na qual cada elemento indicava o trabalho realizado, o que pretendia fazer e as dificuldades previstas.

Os principais eventos utilizados foram:

- **Sprint Planning:** realizado no início de cada sprint, para selecionar e estimar as tarefas a desenvolver.
- **Daily Meeting:** reunião semanal para acompanhar o progresso individual e da equipa.
- **Sprint Retrospective:** realizada no final de cada sprint, para identificar aspetos positivos, dificuldades e melhorias.

Foram realizadas quatro sprints de duas semanas:

| Sprint | Período | Foco principal | Story Points |
|---|---|---|---:|
| Sprint 1 | 8 a 22 de outubro de 2026 | Planeamento, base de dados, análise concorrencial e mockups | 13 |
| Sprint 2 | 22 de outubro a 5 de novembro de 2026 | Login e páginas principais e do utilizador | 19 |
| Sprint 3 | 5 a 19 de novembro de 2026 | Gestão de dados, administração e encomendas | 18 |
| Sprint 4 | 19 de novembro a 3 de dezembro de 2026 | Compras agendadas, testes e finalização | 18 |
| **Total** | **8 de outubro a 3 de dezembro** | | **68** |

Um item era considerado concluído quando cumpria os critérios de aceitação, tinha sido testado sem erros críticos, estava integrado no repositório e revisto por outro elemento da equipa, e a respetiva issue se encontrava no estado Done no Jira.

**Ferramentas utilizadas:** Jira para gestão das tarefas e backlog; Git e GitHub para controlo de versões e partilha de código; Visual Studio Code para desenvolvimento; XAMPP para execução local do website e da base de dados.

### 3.2. Stakeholders e Scrum Team

| Papel | Responsável | Funções |
|---|---|---|
| Cliente | Docente Paulo Meira | Define o âmbito e valida os requisitos; avalia as entregas e fornece feedback no final das sprints. |
| Product Owner | Gonçalo Gonçalves | Gere e prioriza o Product Backlog, escreve as user stories e representa o cliente junto da equipa. Participa também no desenvolvimento. |
| Scrum Master | Docente Paulo Meira | Acompanha a aplicação do Scrum, facilita os eventos e ajuda a remover impedimentos. |
| Development Team | Gonçalo Gonçalves, André Carvalho e Fábio Miguel | Analisa, desenha, implementa e testa as funcionalidades; estima tarefas e atualiza as issues no Jira. |

### 3.3. Product Backlog

O Product Backlog foi organizado por prioridade e dividido em tarefas do tipo Task, Story ou Bug no Jira. Cada item foi estimado em Story Points, utilizando a sequência de Fibonacci como referência.

| ID | Item do backlog | Story Points | Sprint |
|---:|---|---:|---|
| 01 | Criação do repositório GitHub | 1 | 1 |
| 02 | Criação da base de dados | 5 | 1 |
| 03 | Análise concorrencial | 2 | 1 |
| 04 | Desenhar mockups | 4 | 1 |
| 05 | Definir termos gerais da aplicação | 1 | 1 |
| 06 | Criar login | 4 | 2 |
| 07 | Criar páginas principais | 5 | 2 |
| 08 | Inserir dados na base de dados | 3 | 2 |
| 09 | Criar página do utilizador | 4 | 2 |
| 10 | Adaptar design para dispositivos móveis | 3 | 2 |
| 11 | Criar gestão de dados | 3 | 3 |
| 12 | CRUD do administrador | 4 | 3 |
| 13 | Página de administradores | 4 | 3 |
| 14 | Controlo e gestão de encomendas | 5 | 3 |
| 15 | Página Sobre | 2 | 3 |
| 16 | Compras agendadas | 4 | 4 |
| 17 | Bug Testing | 3 | 4 |
| 18 | Acabar aplicação | 5 | 4 |
| 19 | Acabar relatório | 3 | 4 |
| 20 | Acabar base de dados | 3 | 4 |
| | **Total** | **68** | |

O backlog foi distribuído pelas quatro sprints: 13 Story Points na primeira, 19 na segunda, 18 na terceira e 18 na quarta.

### 3.4. Execução do projeto

#### 3.4.1. Sprint 1 — 8 a 22 de outubro de 2026

**Objetivo:** preparar a estrutura inicial do projeto, definir o sistema e planear a sua implementação.

**Sprint Planning — 8/10/2026**

Foram selecionadas as tarefas de criação do repositório, criação da base de dados, análise concorrencial, elaboração dos mockups e definição dos termos gerais da aplicação, num total de 13 Story Points.

**Daily Meetings**

- **8/10/2026**
  - Gonçalo Gonçalves: desenho dos mockups e criação do repositório.
  - André Carvalho: criação da base de dados.
  - Fábio Miguel: desenho dos mockups e definição dos termos gerais da aplicação.
- **15/10/2026**
  - Gonçalo Gonçalves: continuou o trabalho nos mockups e repositório; planeou a análise concorrencial.
  - André Carvalho: continuou a criação da base de dados e participou na análise concorrencial.
  - Fábio Miguel: continuou os mockups e os termos gerais e ficou responsável pela revisão do trabalho realizado.

**Sprint Retrospective — 22/10/2026**

A equipa considerou positiva a organização inicial, a definição do backlog e a comunicação entre os elementos. Como aspeto a melhorar, verificou-se que algumas tarefas tinham sido subestimadas. Ficou definido que as issues maiores deveriam ser divididas em tarefas mais pequenas para facilitar a estimativa e o acompanhamento.

#### 3.4.2. Sprint 2 — 22 de outubro a 5 de novembro de 2026

**Objetivo:** desenvolver a autenticação e as páginas principais da plataforma, incluindo a área do utilizador e a adaptação a dispositivos móveis.

**Sprint Planning — 22/10/2026**

Foram selecionadas as tarefas de criação do login, páginas principais, inserção de dados na base de dados, página do utilizador e adaptação do design para dispositivos móveis, num total de 19 Story Points.

**Daily Meetings**

- **22/10/2026**
  - Gonçalo Gonçalves: criação das páginas principais; identificou possíveis dificuldades com o design.
  - André Carvalho: inserção de dados na base de dados.
  - Fábio Miguel: desenvolvimento do login.
- **29/10/2026**
  - Gonçalo Gonçalves: continuou as páginas principais e planeou a adaptação do design para dispositivos móveis; identificou a consistência visual como aspeto a acompanhar.
  - André Carvalho: terminou a inserção de dados e avançou para as páginas do utilizador; identificou possíveis dificuldades na ligação à base de dados.
  - Fábio Miguel: terminou o login e avançou para as páginas do utilizador; identificou igualmente a ligação à base de dados como possível dificuldade.

**Sprint Retrospective — 5/11/2026**

A equipa considerou que a aplicação se encontrava funcional e sem problemas ou bugs aparentes naquele momento. Como dificuldade, foram identificados problemas pessoais que afetaram o progresso. A experiência também revelou desafios na ligação à base de dados e na consistência visual entre páginas, incluindo a adaptação a dispositivos móveis.

#### 3.4.3. Sprint 3 — 5 a 19 de novembro de 2026

**Objetivo:** implementar as funcionalidades de gestão, a área de administração e o controlo de encomendas.

**Sprint Planning — 5/11/2026**

Foram selecionadas as tarefas de gestão de dados, CRUD do administrador, página de administradores, controlo e gestão de encomendas e página Sobre, num total de 18 Story Points.

**Daily Meetings**

- **5/11/2026**
  - Gonçalo Gonçalves: desenvolvimento da gestão de gastos.
  - André Carvalho: desenvolvimento da página Sobre.
  - Fábio Miguel: desenvolvimento da página de administradores.
- **12/11/2026**
  - Gonçalo Gonçalves: após trabalhar na gestão de gastos, avançou para o controlo e gestão de encomendas.
  - André Carvalho: após desenvolver a página Sobre, ficou responsável por testes gerais e correção de bugs.
  - Fábio Miguel: após desenvolver a página de administradores, avançou para o CRUD do administrador.

**Sprint Retrospective — 19/11/2026**

Como ponto positivo, a equipa destacou que a gestão dos administradores ficou funcional. No entanto, o aparecimento de bugs atrasou o progresso da sprint, demonstrando a necessidade de reservar mais tempo para testes e correções.

#### 3.4.4. Sprint 4 — 19 de novembro a 3 de dezembro de 2026

**Objetivo:** concluir as compras agendadas, finalizar a aplicação e a base de dados, realizar testes e terminar a documentação.

**Sprint Planning — 19/11/2026**

Foram selecionadas as tarefas de compras agendadas, testes de erros, finalização da aplicação, finalização do relatório e conclusão da base de dados, num total de 18 Story Points.

**Daily Meetings**

- **19/11/2026**
  - Gonçalo Gonçalves: desenvolvimento das compras agendadas.
  - André Carvalho: conclusão da base de dados e testes de erros.
  - Fábio Miguel: finalização da aplicação e testes de erros.
- **26/11/2026**
  - Gonçalo Gonçalves: após trabalhar nas compras agendadas, ficou responsável por terminar o relatório.
  - André Carvalho: após concluir a base de dados e iniciar os testes, continuou o Bug Testing.
  - Fábio Miguel: após finalizar a aplicação e iniciar os testes, continuou o Bug Testing.

**Sprint Retrospective — 3/12/2026**

A equipa considerou que a aplicação ficou funcional no geral. Como dificuldade, a época de exames e a realização de outros projetos reduziram o tempo disponível para o desenvolvimento.

### 3.5. Retrospective Summary do projeto

A retrospetiva global permite reunir os principais aspetos que influenciaram o desenvolvimento ao longo das quatro sprints.

**Aspetos que correram bem**
- Boa organização inicial e backlog definido, com distribuição das tarefas pelos três elementos.
- Entrega incremental das funcionalidades: base de dados e mockups na Sprint 1; login e páginas principais na Sprint 2; administração e gestão de encomendas na Sprint 3; compras agendadas na Sprint 4.
- Utilização do Jira para organizar o trabalho e do GitHub para partilhar e versionar o código.
- A aplicação ficou funcional no geral no final da última sprint.

**Aspetos que poderiam ter corrido melhor**
- Algumas tarefas foram subestimadas na primeira sprint.
- O aparecimento de bugs atrasou o progresso durante a terceira sprint.
- Problemas pessoais durante a segunda sprint e a época de exames e outros projetos durante a quarta sprint reduziram o tempo disponível.

**Aspetos que surpreenderam a equipa**
- As dificuldades encontradas na ligação à base de dados durante a segunda sprint.
- O trabalho necessário para manter a consistência visual entre páginas e adaptar o design a dispositivos móveis.

**Lições aprendidas**
- Dividir tarefas grandes em issues mais pequenas facilita a estimativa e o acompanhamento.
- Reservar tempo para testes e correção de bugs em todas as sprints ajuda a evitar atrasos.
- O planeamento deve ter em conta a carga de outras unidades curriculares, exames e projetos.

**Práticas a manter**
- Reuniões semanais curtas e objetivas.
- Backlog priorizado e atualizado no Jira.
- Utilização do GitHub para partilha e controlo de versões.

**Práticas a melhorar**
- Começar os testes mais cedo em cada sprint.
- Ajustar a quantidade de trabalho ao calendário académico.
- Dividir melhor as tarefas maiores para melhorar as estimativas em Story Points.

## 4. Conclusão

O projeto Cantinho teve como objetivo desenvolver um website de supermercado online com compras agendadas e controlo de gastos. O trabalho decorreu ao longo de quatro sprints, entre 8 de outubro e 3 de dezembro de 2026, seguindo uma abordagem Scrum adaptada ao contexto académico.

No final da quarta sprint, a aplicação encontrava-se funcional no geral. O website inclui autenticação, páginas principais, área de utilizador com adaptação a dispositivos móveis, gestão de gastos, área de administração, gestão de encomendas, página Sobre e compras agendadas, apoiadas por uma base de dados concluída durante a última sprint.

### 4.1. Conformidade com os requisitos

| Requisito | Itens do backlog | Estado indicado no relatório |
|---|---|---|
| Registo/login e páginas principais do website | 06, 07 | Cumprido |
| Página do utilizador e adaptação a dispositivos móveis | 09, 10 | Cumprido |
| Gestão de gastos semanais e mensais | 11 | Cumprido |
| Compras automáticas, periodicidade e pagamento automático | 16 | Cumprido |
| Média dos últimos 3 meses/13 semanas e avisos | 19 | Cumprido |
| Gestão de encomendas | 14 | Cumprido |
| Área de administração e gestão de administradores | 12, 13 | Cumprido |

### 4.2. Riscos, problemas e medidas de mitigação

| Risco/problema | Sprint | Medida ou aprendizagem |
|---|---|---|
| Subestimação de tarefas | 1 | Dividir issues maiores em tarefas mais pequenas. |
| Dificuldades de design e consistência visual | 2 | Considerar a adaptação a dispositivos móveis como tarefa específica. |
| Problemas pessoais que afetaram o progresso | 2 | Redistribuir tarefas por outros elementos da equipa. |
| Dificuldades na ligação à base de dados | 2 | Acompanhar a integração entre a aplicação e a base de dados durante o desenvolvimento. |
| Bugs que atrasaram o progresso | 3 | Realizar testes gerais e reservar uma tarefa específica para Bug Testing na Sprint 4. |
| Exames e outros projetos reduziram o tempo disponível | 4 | Considerar a carga das restantes unidades curriculares no planeamento. |

### 4.3. Propostas de continuidade

Como possíveis melhorias futuras, a equipa identificou:

- Colocar o website num ambiente de produção, uma vez que o desenvolvimento foi realizado localmente com XAMPP.
- Integrar um serviço de pagamentos real, por exemplo MB WAY ou cartão, nas compras agendadas, caso o pagamento ainda seja simulado.
- Enviar notificações por email ou através da aplicação antes de cada compra agendada e quando os gastos ficam acima ou abaixo da média.
- Acrescentar testes automáticos e reforçar a segurança da autenticação e dos dados dos utilizadores.
- Evoluir o website para uma aplicação móvel, aproveitando a adaptação a dispositivos móveis já realizada.

### 4.4. Considerações finais

Considera-se que os objetivos gerais do projeto foram atingidos. Foi desenvolvido um website de supermercado online com funcionalidades de compras agendadas e gestão de gastos, recorrendo ao Scrum em quatro sprints, com estimativas em Story Points e acompanhamento do trabalho no Jira.

O projeto permitiu aplicar uma metodologia ágil num contexto prático e mostrou a importância de estimar tarefas com margem, começar os testes mais cedo e planear as sprints tendo em conta as restantes responsabilidades académicas.

---

**Documento atualizado com base no relatório de acompanhamento do Grupo 5 e na informação do projeto O Cantinho.**
