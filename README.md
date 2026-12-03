# O Cantinho

Aplicação web de uma loja online, desenvolvida em PHP e MySQL/MariaDB.

## Requisitos

- Servidor web Apache com PHP 8.2 ou superior.
- MySQL ou MariaDB (o ficheiro de base de dados foi exportado de MariaDB 10.4).
- Extensão PDO para MySQL ativa no PHP.
- XAMPP é uma opção simples para instalar estes componentes localmente.

## Instalação e configuração

1. Instale e inicie o Apache e o MySQL/MariaDB. Com XAMPP, coloque a pasta do projeto em `C:\xampp\htdocs\DDM_LD_Grupo5`.
2. No phpMyAdmin, crie uma base de dados chamada `o_cantinho`, com codificação `utf8mb4`.
3. Selecione essa base de dados e importe o ficheiro `o_cantinho.sql`.
4. Abra `conta/ligacao.php` e configure `$host`, `$bd`, `$user` e `$pass` de acordo com o servidor e a conta da base de dados. Os valores iniciais correspondem à configuração comum do XAMPP (`localhost`, `o_cantinho`, `root` e palavra-passe vazia); altere-os se a sua instalação usar outros dados.
5. Para ativar as contas e permissões de funcionário, selecione `o_cantinho` no phpMyAdmin e execute `migracao_funcionario.sql`.
6. Opcionalmente, execute `importar_produtos.sql` na base de dados para importar ou atualizar os produtos de demonstração e respetivas imagens. Este ficheiro pressupõe que o esquema inicial já foi importado.

As funcionalidades de galeria de imagens, listas de compras, gastos e agendamentos criam ou atualizam tabelas durante a utilização. A conta da base de dados configurada na aplicação precisa de permissões para essas operações. O servidor web também precisa de permissão de escrita em `imagens/produtos/uploads/` para guardar imagens carregadas na administração.

## Execução

Com Apache e MySQL/MariaDB em execução, abra `http://localhost/DDM_LD_Grupo5/` no navegador. Se tiver instalado o projeto noutra pasta ou servidor, ajuste o endereço ao caminho configurado.

Os agendamentos de compras podem ser processados diariamente pelo Agendador de Tarefas do Windows. Crie uma tarefa que execute o PHP CLI com o ficheiro `processar_agendamentos.php`, ajustando os caminhos à instalação:

```text
C:\xampp\php\php.exe C:\xampp\htdocs\DDM_LD_Grupo5\processar_agendamentos.php
```

## Elementos do grupo

- Gonçalo Gonçalves
- André Carvalho
- Fábio Miguel
