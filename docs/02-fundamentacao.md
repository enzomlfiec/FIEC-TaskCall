# 2. Fundamentação teórica

## 2.1 Sistemas web

Um sistema web é uma aplicação acessada por meio de um navegador e de uma conexão com uma rede. Esse modelo permite que diferentes usuários utilizem os recursos do sistema sem precisar instalar, individualmente, toda a aplicação em seus computadores.

No FIEC TaskCall, a aplicação web funciona como um canal para registrar solicitações de suporte e consultar informações relacionadas aos chamados.

## 2.2 Sistemas de chamados e suporte de TI

Sistemas de chamados são utilizados para registrar solicitações, organizar filas de atendimento e acompanhar a resolução de problemas. Cada chamado reúne informações que ajudam a identificar a ocorrência e acompanhar suas alterações.

No contexto da FIEC, o registro pode incluir título, descrição, categoria, sala, dispositivo, prioridade e situação do atendimento. A organização dessas informações auxilia a equipe de TI na consulta e na triagem das solicitações.

## 2.3 Front-end

O front-end corresponde à parte da aplicação com a qual o usuário interage. Ele apresenta as telas, formulários, menus, listas e demais elementos visuais.

No FIEC TaskCall, o front-end foi desenvolvido com **React**, biblioteca JavaScript utilizada para construir interfaces por meio de componentes. A navegação entre as páginas utiliza React Router.

O projeto também utiliza **Vite** como ferramenta de desenvolvimento e compilação e **Tailwind CSS** para a estilização das interfaces. A biblioteca Lucide React é utilizada para apresentar ícones.

## 2.4 Back-end

O back-end é responsável pelo processamento das operações, aplicação das regras do sistema, validação das informações e comunicação com o banco de dados.

No projeto, essa parte foi estruturada com **PHP e Laravel 12**. O Laravel organiza rotas, controladores, modelos, validações e migrações. As rotas da API permitem operações relacionadas à autenticação, chamados, notificações e administração de usuários.

## 2.5 API REST

Uma API permite a comunicação entre partes diferentes de um sistema. Em uma arquitetura REST, as operações são disponibilizadas por meio de rotas HTTP, utilizando métodos como GET, POST, PUT e PATCH.

No FIEC TaskCall, o arquivo de rotas da API define operações para autenticação, consulta e criação de chamados, atualização de informações, notificações e gerenciamento de usuários. As respostas são disponibilizadas em formato JSON.

## 2.6 Banco de dados relacional

Um banco de dados relacional organiza as informações em tabelas relacionadas entre si. Essas relações permitem manter os dados estruturados e estabelecer vínculos entre registros.

O projeto utiliza estrutura de banco de dados compatível com **MySQL**. Entre as entidades previstas nas migrações estão usuários, chamados, equipamentos, salas, computadores, histórico de chamados, atendimentos e notificações.

As migrações do Laravel descrevem a estrutura das tabelas e permitem versionar alterações no banco de dados.

## 2.7 Autenticação e controle de acesso

A autenticação é o processo de verificar a identidade de quem acessa o sistema. O controle de acesso define quais operações cada usuário pode realizar.

No back-end do FIEC TaskCall, a autenticação utiliza Laravel Sanctum para emissão e validação de tokens. Também existem middlewares para verificar se a conta está ativa e para restringir determinadas operações conforme o perfil do usuário.

As rotas administrativas possuem proteção específica, e as operações de triagem e atendimento técnico possuem restrições de perfil.

## 2.8 Modelagem UML

A UML (Unified Modeling Language) é uma linguagem de modelagem utilizada para representar a estrutura e o comportamento de sistemas. Diagramas de caso de uso ajudam a apresentar as interações entre os usuários e o sistema; diagramas de sequência representam a ordem das interações; e diagramas de classes apresentam elementos e relacionamentos da estrutura da aplicação.

A documentação do FIEC TaskCall utiliza modelos e diagramas para representar os atores, os processos e as entidades envolvidas no sistema.

## 2.9 Tecnologias utilizadas

| Tecnologia | Utilização no projeto |
|---|---|
| React | Construção das interfaces do front-end |
| JavaScript | Lógica e comportamento da interface |
| React Router | Navegação entre páginas |
| Vite | Ambiente de desenvolvimento e compilação do front-end |
| Tailwind CSS | Estilização das interfaces |
| PHP | Linguagem utilizada no back-end |
| Laravel 12 | Estruturação do back-end e da API |
| Laravel Sanctum | Autenticação por tokens |
| MySQL | Banco de dados relacional previsto para persistência |
| Git e GitHub | Versionamento e hospedagem do código-fonte |
