# 3. Metodologia

## 3.1 Tipo de desenvolvimento

O desenvolvimento do FIEC TaskCall foi organizado em etapas: identificação do problema, levantamento de informações, definição de requisitos, modelagem, implementação das interfaces e estruturação do back-end e do banco de dados.

O trabalho teve como referência a necessidade de melhorar a comunicação entre os usuários da FIEC e o setor de Tecnologia da Informação.

## 3.2 Levantamento de informações

Inicialmente, foi analisado o processo de comunicação de problemas de tecnologia na instituição. Também foi utilizado como referência um sistema de chamados já empregado no ambiente administrativo da FIEC.

A análise ajudou a identificar informações importantes para a abertura de uma solicitação, como título, categoria, sala, dispositivo, descrição, prioridade e situação do chamado. Foram observadas também necessidades relacionadas à consulta de chamados anteriores e ao acompanhamento do atendimento.

## 3.3 Definição dos requisitos

Após o levantamento, foram definidos requisitos funcionais e não funcionais.

Entre os requisitos funcionais estão:

- Identificar e autenticar o usuário.
- Abrir um chamado com as informações necessárias.
- Reutilizar informações de um chamado anterior, quando permitido.
- Acompanhar o status dos próprios chamados.
- Permitir que a equipe de TI visualize os detalhes das solicitações.
- Atualizar o status e registrar o atendimento.
- Consultar o histórico.
- Gerenciar usuários e permissões.

Os requisitos não funcionais tratam de características esperadas, como usabilidade, desempenho, segurança, disponibilidade e facilidade de manutenção.

## 3.4 Modelagem do sistema

A modelagem foi utilizada para representar as funcionalidades e a organização dos dados antes e durante a implementação.

Foram elaborados modelos conceituais, lógicos e físicos do banco de dados, além de diagramas UML, incluindo casos de uso, diagramas de sequência e diagrama de classes.

Esses materiais ajudam a visualizar os relacionamentos entre usuários, chamados, equipamentos, salas e demais elementos do sistema.

## 3.5 Desenvolvimento do front-end

O front-end está localizado em `src/frontend`. As interfaces foram desenvolvidas com React e organizadas em páginas e componentes reutilizáveis.

O React Router é utilizado na navegação entre as telas. O Vite fornece o ambiente de desenvolvimento e a compilação, enquanto o Tailwind CSS e os arquivos de estilo definem a apresentação visual.

Entre as áreas presentes no projeto estão login, tela principal, Inbox de chamados, configurações e gerenciamento de usuários. Os componentes de chamados incluem recursos de criação, filtros e apresentação das informações.

## 3.6 Desenvolvimento do back-end

O back-end está localizado em `src/backend` e utiliza PHP com Laravel 12.

A API possui rotas e controladores para autenticação, chamados, notificações e administração de usuários. As regras de acesso são complementadas por middlewares que verificam a autenticação, a situação da conta e os perfis autorizados.

O projeto também contém modelos, migrações e arquivos de dados iniciais para estruturar as informações utilizadas pela aplicação.

## 3.7 Banco de dados

A estrutura do banco de dados é definida por migrações do Laravel. Entre as tabelas contempladas estão usuários, chamados, equipamentos, salas, computadores, tokens de acesso, histórico, atendimentos e notificações.

Os relacionamentos permitem associar os chamados aos usuários e aos equipamentos, além de manter registros das alterações e dos atendimentos.

A configuração de conexão deve ser feita no arquivo `.env` do back-end, conforme o banco de dados disponível no ambiente de execução.

## 3.8 Organização do repositório

O código-fonte está separado em duas partes principais:

```text
FIEC-TaskCall/
└── src/
    ├── frontend/
    │   ├── src/
    │   │   ├── components/
    │   │   ├── context/
    │   │   ├── pages/
    │   │   ├── services/
    │   │   └── utils/
    │   └── package.json
    │
    └── backend/
        ├── app/
        │   ├── Http/
        │   │   ├── Controllers/
        │   │   └── Middleware/
        │   ├── Models/
        │   └── Services/
        ├── database/
        │   ├── migrations/
        │   └── seeders/
        ├── routes/
        └── composer.json
```

Essa separação facilita a manutenção e permite desenvolver a interface e a lógica do servidor em partes distintas.

## 3.9 Verificação e situação da implementação

A verificação do projeto considera a estrutura das telas, os componentes do front-end, as rotas e controladores do back-end e as migrações do banco de dados.

O repositório contém uma estrutura de API Laravel com operações para autenticação, chamados, notificações e gerenciamento de usuários. A presença dessas estruturas no código não significa, por si só, que todos os fluxos estejam validados em um ambiente integrado.

Antes da implantação institucional, é necessário configurar o banco de dados, executar as migrações, configurar o ambiente, conectar e testar o front-end com a API e verificar os fluxos completos com os diferentes perfis de usuário.

## 3.10 Considerações sobre a metodologia

A metodologia permitiu organizar o desenvolvimento em etapas e relacionar os requisitos levantados com as funcionalidades e estruturas presentes no código. A separação entre front-end, back-end e banco de dados também contribui para a organização e a evolução do FIEC TaskCall.
