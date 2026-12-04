<div align="center">
  <img src="src/frontend/public/assets/logo-full.png" alt="FIEC TaskCall" width="340" />

  <p>
    <strong>Sistema web de gestão, triagem e acompanhamento de chamados de suporte técnico</strong><br />
    Desenvolvido para os laboratórios e setores da Fundação Indaiatubana de Educação e Cultura (FIEC).
  </p>

  <p>
    <img src="https://img.shields.io/badge/React-19-20232A?style=for-the-badge&logo=react&logoColor=61DAFB" alt="React 19" />
    <img src="https://img.shields.io/badge/Vite-8-646CFF?style=for-the-badge&logo=vite&logoColor=white" alt="Vite 8" />
    <img src="https://img.shields.io/badge/Tailwind_CSS-4-0F172A?style=for-the-badge&logo=tailwind-css&logoColor=38BDF8" alt="Tailwind CSS 4" />
    <img src="https://img.shields.io/badge/PHP-8.2+-4F5B93?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.2+" />
    <img src="https://img.shields.io/badge/Laravel-12-D9172A?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 12" />
    <img src="https://img.shields.io/badge/MySQL-8-005C84?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL 8" />
  </p>

  <p>
    <a href="#perfis-e-fluxo">Perfis e Fluxo</a> •
    <a href="#arquitetura">Arquitetura</a> •
    <a href="#rotas-da-api">Rotas da API</a> •
    <a href="#como-executar">Como Executar</a> •
    <a href="#contas-de-teste">Contas de Teste</a> •
    <a href="#docs">Docs</a> •
    <a href="#equipe">Equipe</a>
  </p>
</div>

> **Repositório legado:** a versão anterior do projeto pode ser consultada em [enzomlfiec/LEGADO-Fiec-Taskcall](https://github.com/enzomlfiec/LEGADO-Fiec-Taskcall).

---

## Sobre o Projeto

O **FIEC TaskCall** centraliza a comunicação entre docentes, coordenação e equipe de TI no registro de ocorrências de **Hardware**, **Software** e **Rede**. Em vez de deslocamentos ou solicitações informais, cada chamado registra sala, dispositivo, categoria, prioridade (`Regular` ou `URGENTE`) e passa por um fluxo definido de triagem e atendimento.

### Principais recursos

- Autenticação institucional (`@fiec.edu.br` ou RM numérico) com tokens via **Laravel Sanctum** e persistência em `sessionStorage`.
- Controle de acesso por perfil (RBAC) aplicado tanto nas rotas da API quanto na interface.
- Priorização automática de chamados **urgentes ativos** no topo da fila, com destaque visual em `#D9172A`.
- Filtros combináveis por status, prioridade, período (`De:` / `A:`), busca por múltiplos campos, ordenação por colunas e favoritos locais.
- Reutilização de chamados anteriores pelo próprio solicitante sem alterar o registro original.
- Interface responsiva com suporte a temas **Claro / Escuro / Sistema** e controles de acessibilidade (tamanho de fonte, símbolos nos status e redução de animações).

---

## Perfis e Fluxo

| Perfil | Autenticação | Permissões |
| --- | --- | --- |
| **Solicitante (Professores)** | E-mail `@fiec.edu.br` | Abre chamados (`Regular` ou `URGENTE`), acompanha os próprios registros e reutiliza chamados anteriores. |
| **Coordenação** | E-mail `@fiec.edu.br` | Visualiza todos os chamados, aprova ou recusa solicitações pendentes, consulta recusados e abre chamados já aprovados automaticamente. |
| **Equipe de TI** | RM (5 dígitos) ou e-mail com RM | Visualiza chamados aprovados e atualiza o status de atendimento em 1 clique. Não abre chamados nem altera prioridades. |

```mermaid
flowchart LR
    A["Solicitante abre chamado"] --> B["Em Análise"]
    B --> C{"Triagem da Coordenação"}
    C -->|Recusado| D["Recusado (Histórico)"]
    C -->|Aprovado| E["Não Visualizado"]
    F["Coordenação abre chamado"] --> E
    E -->|Equipe de TI| G["Em Progresso"]
    G -->|Equipe de TI| H["Resolvido"]
    H -->|Retomar atendimento| G
```

---

## Arquitetura

```text
Fiec-Taskcall/
├── docs/                  # Documentação textual do projeto
└── src/
    ├── backend/           # API REST em Laravel 12 + Sanctum + FormRequests + MySQL 8
    │   ├── app/           # Controllers, Middlewares, Models e Requests
    │   ├── database/      # Migrations e Seeders (dados institucionais)
    │   └── routes/        # Definição das rotas /api
    └── frontend/          # SPA em React 19 + Vite 8 + Tailwind CSS 4 + React Router
        ├── public/        # Assets estáticos (logo, favicon, ilustrações)
        └── src/           # Páginas, componentes, contexto de auth e cliente HTTP
```

---

## Rotas da API

| Método | Endpoint | Acesso | Descrição |
| --- | --- | --- | --- |
| `GET` | `/api/health` | Público | Verificação de disponibilidade da API |
| `POST` | `/api/registro` | Público | Cadastro institucional (`@fiec.edu.br`) |
| `POST` | `/api/login` | Público | Login por e-mail institucional ou RM |
| `POST` | `/api/logout` | Autenticado | Revogação do token atual |
| `GET` | `/api/me` | Autenticado | Dados do usuário autenticado |
| `GET` | `/api/chamados` | Autenticado | Listagem filtrada conforme perfil e parâmetros |
| `GET` | `/api/chamados/{id}` | Autenticado | Detalhes do chamado (marca visualização pela TI) |
| `POST` | `/api/chamados` | Solicitante / Coord. | Abertura de chamado (com suporte a reutilização) |
| `PATCH` | `/api/chamados/{id}/triagem` | Coordenação | Aprovação ou recusa de chamado na triagem |
| `PATCH` | `/api/chamados/{id}/status` | Equipe de TI | Atualização de status (`emProgresso` / `resolvido`) |

---

## Como Executar

### Pré-requisitos

- PHP `8.2+` e Composer
- Node.js `20+` e npm
- MySQL `8.0+`

### 1. Backend (API Laravel)

```bash
cd src/backend
composer install
cp .env.example .env
php artisan key:generate
```

Ajuste as variáveis `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD` no arquivo `src/backend/.env` e execute:

```bash
php artisan migrate:fresh --seed
php artisan serve
```

API disponível em `http://127.0.0.1:8000`.

### 2. Frontend (React + Vite)

```bash
cd src/frontend
npm install
cp .env.example .env
npm run dev
```

Aplicação web disponível em `http://localhost:5173`.

---

## Contas de Teste

O comando `php artisan migrate:fresh --seed` popula o banco com contas institucionais e 24 chamados distribuídos entre todos os status e categorias:

| Perfil | Nome | Login (E-mail ou RM) | Senha |
| --- | --- | --- | --- |
| Coordenação | Ana Picolomini | `ana.picolomini@fiec.edu.br` | `admin1234` |
| Solicitante | Gustavo Dias | `gustavo.dias@fiec.edu.br` | `prof1234` |
| Solicitante | Tathiana Kokumai | `tathiana.kokumai@fiec.edu.br` | `prof1234` |
| Solicitante | Adileine Carla Ferraz | `adileine.ferraz@fiec.edu.br` | `prof1234` |
| Equipe de TI | Ana Claudia Pereira | `12345` ou `ana12345@fiec.edu.br` | `ti123456` |
| Equipe de TI | Enzo Meneghin Lustosa | `00401` ou `enzo00401@fiec.edu.br` | `ti123456` |
| Equipe de TI | Kauan Akihiro | `00000` ou `kauan00000@fiec.edu.br` | `ti123456` |
| Equipe de TI | Lucas Evangelista Dourado | `10203` ou `lucas10203@fiec.edu.br` | `ti123456` |
| Equipe de TI | Natan da Silva Goldoni | `54321` ou `natan54321@fiec.edu.br` | `ti123456` |

---

## Docs

A documentação do projeto está disponível na pasta [`docs/`](docs/):

- [01 — Introdução](docs/01-introducao.md)
- [02 — Fundamentação Teórica](docs/02-fundamentacao.md)
- [03 — Metodologia](docs/03-metodologia.md)

---

## Equipe

Trabalho de Conclusão de Curso (TCC) — **Técnico em Informática para Internet**  
**Fundação Indaiatubana de Educação e Cultura (FIEC)** • Indaiatuba/SP • 2026

Integrantes:
- Ana Claudia Pereira
- Enzo Meneghin Lustosa
- Kauan Akihiro
- Lucas Evangelista Dourado
- Natan da Silva Goldoni

Orientadora: Prof. Adileine Carla Ferraz

Agradecemos a todos os professores da FIEC que contribuíram direta ou indiretamente para a nossa formação e para a construção do FIEC TaskCall.
Em especial, deixamos nosso obrigado à Prof. Adileine Carla Ferraz pela orientação,
ao Prof. Gustavo Guerreiro Lima Dias da Silva. e à Prof. Tathiana Lacotis Kokumai pelos ensinamentos e feedbacks ao longo do curso, 
e à coordenadora Ana Maria Picolomini pelo suporte durante o projeto.
