# Documentação do Sistema: Universidade Solar de Hélion (USH)

> Documento complementar ao [`README.md`](../README.md). O README apresenta o projeto e ensina a executá-lo; este arquivo descreve **como o sistema é construído**: estrutura, banco de dados, regras de negócio, segurança e fluxo da aplicação.
>
> Atualizado em 03/12/2026.

## Sumário

1. [Visão geral](#1-visão-geral)
2. [Arquitetura e estrutura de pastas](#2-arquitetura-e-estrutura-de-pastas)
3. [Banco de dados](#3-banco-de-dados)
4. [Autenticação, perfis e sessão](#4-autenticação-perfis-e-sessão)
5. [Área pública](#5-área-pública)
6. [Portal Divino (área administrativa)](#6-portal-divino-área-administrativa)
7. [Regras de negócio](#7-regras-de-negócio)
8. [Segurança](#8-segurança)
9. [Funções auxiliares](#9-funções-auxiliares)
10. [Fluxo geral da aplicação](#10-fluxo-geral-da-aplicação)
11. [Execução e solução de problemas](#11-execução-e-solução-de-problemas)
12. [Pontos de atenção e próximos passos](#12-pontos-de-atenção-e-próximos-passos)
13. [Identidade visual](#13-identidade-visual)

---

## 1. Visão geral

A **Universidade Solar de Hélion** é um sistema web acadêmico (fictício) que simula a gestão de uma universidade de divindades. Foi desenvolvido como projeto final **"My Crazy University"** da disciplina **Tecnologias para a Internet** (Análise e Desenvolvimento de Sistemas, Faculdade Tecnológica Senac São José dos Pinhais), por Raphael Lucatelli, com orientação do professor Lucas Misael.

O sistema tem duas áreas:

- **Área pública:** apresenta a universidade, as Ordens Solares, o Panteão Docente e recebe candidaturas de novos aspirantes.
- **Portal Divino:** área administrativa protegida por login, onde o Administrador Supremo gerencia os dados (CRUD), acompanha a Visão Geral e consulta o Dashboard.

### 1.1 Glossário do tema

| Termo do sistema | Significado acadêmico | Tabela |
|---|---|---|
| Aspirante Solar | Estudante | `aspirantes` |
| Divindade Docente | Professor | `divindades` |
| Ordem Solar | Curso / formação | `ordens_solares` |
| Saber Solar | Disciplina | `saberes_solares` |
| Ciclo Solar | Período letivo | `ciclos_solares` |
| Matrícula Celestial | Vínculo entre aspirante, Ordem e ciclo | `matriculas_celestiais` |
| Portal Divino | Painel administrativo | `painel/` |
| Administrador Supremo | Usuário com perfil `admin` | `usuarios` |
| Conselho Supremo Solar | Órgão que analisa as candidaturas (texto institucional) | n/a |

### 1.2 Tecnologias

PHP 8 (PDO), MySQL/MariaDB, HTML5, CSS3, JavaScript (arquivo `js/scripts.js` ainda vazio), XAMPP, phpMyAdmin, Git e GitHub. Não há framework nem biblioteca externa: os gráficos do Dashboard usam apenas HTML, CSS e SVG. A única dependência externa é a fonte do Google Fonts (Marcellus e Figtree), com alternativas locais caso não carregue.

### 1.3 Estado atual dos módulos

| Módulo | Situação |
|---|---|
| Área pública (início, origem, Ordens, Panteão, ingresso, candidatura) | Pronta |
| Login e logout | Pronto |
| Visão Geral do painel | Pronta |
| **Dashboard** | Pronto |
| CRUD de **Aspirantes Solares** | Completo (listar, cadastrar, editar, excluir) |
| CRUD de **Ordens Solares** | Completo (listar, cadastrar, editar, excluir) |
| CRUD de Divindades, Saberes, Matrículas e Ciclos | Planejado: os arquivos existem, mas estão vazios (os itens já aparecem no menu) |

---

## 2. Arquitetura e estrutura de pastas

O sistema é feito de **páginas PHP renderizadas no servidor**, sem framework. Cada página segue a mesma ordem:

1. inclui `includes/funcoes.php` (sessão, constantes e funções);
2. nas páginas do painel, inclui `includes/verificacao.php` (bloqueia quem não é admin);
3. inclui `config/conexao.php` (cria a variável `$pdo`);
4. processa a requisição (GET ou POST), consulta o banco e valida os dados;
5. define as variáveis da página e inclui `includes/header.php`;
6. imprime o HTML da página;
7. inclui `includes/footer.php`.

### 2.1 Estrutura

```text
universidade_helion/
├── index.php            Portal Solar (página inicial)
├── sobre.php            A Origem de Hélion (institucional)
├── ordens.php           Ordens Solares ativas e seus saberes
├── panteao.php          Panteão Docente
├── ingresso.php         Como ingressar e período de inscrições
├── cadastro.php         Candidatura de novo aspirante (formulário público)
├── login.php            Entrada no Portal Divino
├── logout.php           Encerra a sessão
├── README.md
│
├── banco/universidade_helion.sql   Criação do banco, tabelas e dados de exemplo
├── config/conexao.php              Conexão PDO
├── includes/                       Cabeçalho, menu, rodapé, proteção e funções
├── css/                            estilo.css, formularios.css, painel.css
├── js/scripts.js                   (vazio)
├── img/                            (vazia)
├── docs/                           Esta documentação e o guia de estilo (HTML)
│
└── painel/                         Portal Divino (somente admin)
    ├── index.php                   Visão Geral
    ├── dashboard.php               Dashboard
    ├── aspirantes/                 listar, cadastrar, editar, excluir, _formulario
    ├── ordens/                     listar, cadastrar, editar, excluir, _formulario
    └── divindades/ ciclos/ saberes/ matriculas/   (arquivos vazios, planejados)
```

### 2.2 Arquivos de apoio (`includes/` e `config/`)

| Arquivo | Função |
|---|---|
| `config/conexao.php` | Cria a conexão `$pdo` (host, banco, usuário e senha ficam nele). Em caso de falha, registra o erro no log e mostra mensagem genérica. |
| `includes/funcoes.php` | Inicia a sessão, define os cabeçalhos de segurança, as listas de valores permitidos (ENUMs) e todas as funções auxiliares (ver [seção 9](#9-funções-auxiliares)). |
| `includes/verificacao.php` | Protege as páginas do painel (ver [seção 4](#4-autenticação-perfis-e-sessão)). |
| `includes/header.php` | Abre o HTML (`<head>`, cabeçalho público ou menu lateral do painel). |
| `includes/menu.php` | Monta o menu público ou o do painel, destacando a página atual. |
| `includes/footer.php` | Fecha o layout e carrega `js/scripts.js`. |

O `header.php` aceita estas variáveis, definidas pela página **antes** de incluí-lo:

| Variável | Uso |
|---|---|
| `$tituloPagina` | Título da aba |
| `$descricaoPagina` | Descrição para buscadores |
| `$paginaAtiva` | Chave do item de menu a destacar (ex.: `'ordens'`, `'dashboard'`) |
| `$areaPainel` | `true` nas páginas do painel (layout com menu lateral e `painel.css`) |

`menu.php` e `footer.php` recusam ser abertos diretamente: só funcionam se a constante `USH_APP` (definida em `funcoes.php`) existir.

---

## 3. Banco de dados

**Banco:** `universidade_helion` · **Charset:** `utf8mb4` (`utf8mb4_unicode_ci`) · **Engine:** InnoDB.
O script `banco/universidade_helion.sql` cria o banco, as tabelas e os dados de exemplo. **Reimportar apaga e recria as tabelas** (os dados voltam ao estado inicial).

### 3.1 Diagrama de relacionamentos

```mermaid
erDiagram
    USUARIOS ||--o| DIVINDADES : "usuario_id (opcional)"
    USUARIOS ||--o| ASPIRANTES : "usuario_id (opcional)"
    DIVINDADES ||--o{ ORDENS_SOLARES : "divindade responsavel"
    DIVINDADES ||--o{ SABERES_SOLARES : "ministra"
    ORDENS_SOLARES ||--o{ ASPIRANTES : "Ordem pretendida"
    ORDENS_SOLARES ||--o{ SABERES_SOLARES : "possui"
    ORDENS_SOLARES ||--o{ MATRICULAS_CELESTIAIS : "recebe"
    ASPIRANTES ||--o{ MATRICULAS_CELESTIAIS : "faz"
    CICLOS_SOLARES ||--o{ MATRICULAS_CELESTIAIS : "periodo"
```

### 3.2 Tabelas e campos

**`usuarios`**: contas de acesso.

| Campo | Tipo | Observações |
|---|---|---|
| `id` | INT UNSIGNED, PK | Auto incremento |
| `nome` | VARCHAR(120) | |
| `email` | VARCHAR(150) | **Único** |
| `senha` | VARCHAR(255) | Hash gerado por `password_hash()` |
| `perfil` | ENUM | `admin`, `divindade`, `aspirante` (padrão `aspirante`) |
| `data_criacao` | DATETIME | Padrão: data e hora atuais |

**`divindades`**: professores.

| Campo | Tipo | Observações |
|---|---|---|
| `id` | INT UNSIGNED, PK | |
| `usuario_id` | INT UNSIGNED, NULL | FK para `usuarios` (só quem tem login) |
| `nome`, `titulo_divino` | VARCHAR(120 / 150) | |
| `panteao_origem`, `dominio`, `especialidade` | VARCHAR(100 / 150 / 150) | |
| `email` | VARCHAR(150) | **Único** |
| `data_ingresso` | DATE | |
| `status` | ENUM | `ativa` (padrão), `inativa` |

**`ordens_solares`**: cursos e formações.

| Campo | Tipo | Observações |
|---|---|---|
| `id` | INT UNSIGNED, PK | |
| `nome` | VARCHAR(120) | **Único** |
| `especializacao` | VARCHAR(150) | |
| `descricao` | TEXT | |
| `duracao_ciclos` | TINYINT UNSIGNED | Duração em ciclos |
| `divindade_responsavel_id` | INT UNSIGNED | FK para `divindades` |
| `limite_aspirantes` | SMALLINT UNSIGNED | Número de vagas |
| `status` | ENUM | `ativa` (padrão), `inativa` |

**`aspirantes`**: estudantes.

| Campo | Tipo | Observações |
|---|---|---|
| `id` | INT UNSIGNED, PK | |
| `usuario_id` | INT UNSIGNED, NULL | FK para `usuarios` (preenchido quando o aspirante se candidata pelo site) |
| `nome` | VARCHAR(120) | |
| `data_nascimento` | DATE | Nascimento ou "surgimento" |
| `especie` | VARCHAR(80) | Ex.: Semideus, Mortal escolhido |
| `panteao_origem` | VARCHAR(100) | |
| `email` | VARCHAR(150) | **Único** |
| `ordem_solar_id` | INT UNSIGNED | FK: Ordem **pretendida** no cadastro |
| `data_ingresso` | DATE | |
| `status` | ENUM | `em_formacao` (padrão), `aprovado`, `suspenso`, `graduado` |

**`ciclos_solares`**: períodos letivos.

| Campo | Tipo | Observações |
|---|---|---|
| `id` | INT UNSIGNED, PK | |
| `nome` | VARCHAR(120) | **Único** |
| `data_inicio`, `data_fim` | DATE | `CHECK (data_fim >= data_inicio)` |
| `descricao` | VARCHAR(255), NULL | |
| `status` | ENUM | `planejado` (padrão), `ativo`, `encerrado` |

**`saberes_solares`**: disciplinas.

| Campo | Tipo | Observações |
|---|---|---|
| `id` | INT UNSIGNED, PK | |
| `nome` | VARCHAR(150) | |
| `descricao` | TEXT | |
| `carga_horaria` | SMALLINT UNSIGNED | Em horas |
| `ordem_solar_id` | INT UNSIGNED | FK para `ordens_solares` |
| `divindade_id` | INT UNSIGNED | FK para `divindades` (docente) |
| `nivel_dificuldade` | ENUM | `iniciante` (padrão), `intermediario`, `avancado` |
| `status` | ENUM | `ativo` (padrão), `inativo` |

**`matriculas_celestiais`**: vínculo entre aspirante, Ordem e ciclo.

| Campo | Tipo | Observações |
|---|---|---|
| `id` | INT UNSIGNED, PK | |
| `aspirante_id` | INT UNSIGNED | FK para `aspirantes` |
| `ordem_solar_id` | INT UNSIGNED | FK para `ordens_solares` |
| `ciclo_solar_id` | INT UNSIGNED | FK para `ciclos_solares` |
| `data_matricula` | DATE | |
| `status` | ENUM | `pendente` (padrão), `confirmada`, `em_andamento`, `concluida`, `cancelada` |

Há uma restrição única em (`aspirante_id`, `ordem_solar_id`, `ciclo_solar_id`): o mesmo aspirante não se matricula duas vezes na mesma Ordem e ciclo.

### 3.3 Integridade referencial

- As chaves `usuario_id` (em `divindades` e `aspirantes`) usam `ON DELETE SET NULL`: apagar o usuário não apaga o registro acadêmico.
- Todas as demais chaves estrangeiras usam `ON DELETE RESTRICT`: **não é possível apagar** uma divindade, Ordem, aspirante ou ciclo que ainda tenha registros ligados. O sistema trata esse erro e mostra uma mensagem clara (ver [seção 7](#7-regras-de-negócio)).
- Todas usam `ON UPDATE CASCADE`.

### 3.4 Valores permitidos (ENUMs)

Os mesmos valores dos ENUMs do banco estão em constantes de `includes/funcoes.php` (`STATUS_ASPIRANTE`, `STATUS_ORDEM`, `STATUS_DIVINDADE`, `STATUS_SABER`, `STATUS_CICLO`, `STATUS_MATRICULA`, `NIVEIS_SABER`). Elas servem para validar a entrada e para exibir o texto correto (ex.: `em_formacao` vira "Em formação"). **Se um ENUM mudar no banco, a constante correspondente também precisa mudar.**

### 3.5 Dados de exemplo

| Tabela | Registros | Observação |
|---|---|---|
| `usuarios` | 1 | Administrador Supremo |
| `divindades` | 8 | 7 ativas e 1 inativa (Lugh) |
| `ordens_solares` | 5 | Todas ativas, de 20 a 30 vagas (130 no total) |
| `aspirantes` | 36 | 19 em formação, 7 aprovados, 7 graduados, 3 suspensos |
| `ciclos_solares` | 5 | 3 encerrados, 1 ativo, 1 planejado |
| `saberes_solares` | 14 | 13 ativos e 1 inativo |
| `matriculas_celestiais` | 36 | Uma por aspirante |

Os aspirantes de exemplo não têm conta de login (`usuario_id` nulo).

---

## 4. Autenticação, perfis e sessão

### 4.1 Perfis

A coluna `usuarios.perfil` aceita `admin`, `divindade` e `aspirante`. Hoje **só o perfil `admin` acessa o painel**. Os outros perfis fazem login, mas são levados ao site público (a área de acompanhamento para aspirantes ainda será liberada).

### 4.2 Login (`login.php`)

1. Quem já está logado é redirecionado para a página inicial do seu perfil (`painel/index.php` para admin, `index.php` para os demais).
2. No envio do formulário: valida o token CSRF, o e-mail (obrigatório e válido) e a senha (obrigatória).
3. Busca o usuário por e-mail (prepared statement) e confere a senha com `password_verify()`.
4. Se estiver correto: `session_regenerate_id(true)` (evita fixação de sessão), grava `usuario_id`, `usuario_nome` e `perfil` na sessão e redireciona.
5. Se estiver errado: mostra sempre a mesma mensagem ("E-mail ou senha incorretos."). Quando o e-mail não existe, o sistema confere a senha contra um hash falso, para que o tempo de resposta seja parecido e não revele quais e-mails têm conta.

### 4.3 Proteção do painel (`includes/verificacao.php`)

Incluído no topo de **toda** página do painel, antes de qualquer HTML:

- Envia `Cache-Control: no-store`, para que o botão "voltar" do navegador não mostre uma tela do painel após o logout.
- Sem login: guarda a mensagem "Faça login para acessar o Portal Divino." e redireciona para `login.php`.
- Logado sem perfil `admin`: mensagem "Acesso restrito ao Administrador Supremo." e redirecionamento para o site público.

### 4.4 Logout (`logout.php`)

Esvazia `$_SESSION`, apaga o cookie de sessão, destrói a sessão no servidor, abre uma sessão nova (com outro id) só para guardar a mensagem de despedida e redireciona para a página inicial.

### 4.5 Candidatura pública (`cadastro.php`)

Formulário aberto a qualquer visitante. Em **uma única transação** grava:

1. a conta de acesso em `usuarios` (perfil `aspirante`, senha com `password_hash()`);
2. o registro acadêmico em `aspirantes` (`status = em_formacao`, `data_ingresso` = hoje, `usuario_id` apontando para a conta criada).

Se qualquer etapa falhar, o `rollBack()` desfaz tudo. Um e-mail já existente é recusado (tanto em `usuarios` quanto em `aspirantes`), inclusive no caso de dois cadastros simultâneos (erro 1062 do MySQL tratado). A candidatura **não cria matrícula**: o vínculo com uma Ordem e um ciclo é feito depois, pelo módulo de matrículas (planejado).

---

## 5. Área pública

| Página | O que mostra | Dados do banco |
|---|---|---|
| `index.php` | Nome, slogan, tema, 3 Ordens ativas, 4 divindades ativas, diferenciais e chamada para inscrição | `ordens_solares` + `divindades`; próximo ciclo `planejado` |
| `sobre.php` | História, missão, visão, valores, Conselho Supremo Solar e linha do tempo | Todos os `ciclos_solares` |
| `ordens.php` | Ordens **ativas** com divindade responsável, duração, vagas e saberes **ativos** (com docente, carga horária e nível) | `ordens_solares`, `divindades`, `saberes_solares` |
| `panteao.php` | Divindades **ativas** com título, panteão, domínio, especialidade e os saberes que ministram | `divindades`, `saberes_solares` |
| `ingresso.php` | Quem pode ingressar, etapas do processo e se há inscrições abertas | Primeiro ciclo `planejado` |
| `cadastro.php` | Formulário de candidatura (ver [seção 4.5](#45-candidatura-pública-cadastrophp)) | Ordens ativas; grava em `usuarios` e `aspirantes` |
| `login.php` | Formulário de login | `usuarios` |

Se uma consulta falhar, cada página mostra uma mensagem amigável em vez de erro técnico.

---

## 6. Portal Divino (área administrativa)

### 6.1 Acesso e navegação

Endereço do login: `login.php`. Depois de autenticado como admin, o painel tem menu lateral com: **Visão Geral**, **Dashboard**, Aspirantes Solares, Divindades Docentes, Ordens Solares, Saberes Solares, Matrículas Celestiais, Ciclos Solares, além de "Ver o site" e "Sair". Em telas estreitas o menu lateral vira uma faixa no topo.

Para esconder um módulo que não será entregue, basta apagar ou comentar a linha dele em `includes/menu.php`.

### 6.2 Visão Geral (`painel/index.php`)

- Cinco contadores: aspirantes, divindades, Ordens, saberes e matrículas.
- Ciclo Solar ativo (nome e datas).
- Tabela de **ocupação das Ordens** (matrículas ativas em relação ao limite de vagas).
- Atalhos para cadastrar e listar aspirantes e Ordens, e botão **Abrir dashboard**.

### 6.3 Dashboard (`painel/dashboard.php`)

Panorama geral para entender a universidade de relance. **Não tem filtros nem atualização ao vivo:** os dados são lidos do banco quando a página é aberta (para atualizar, basta recarregar). Todas as consultas são fixas e usam prepared statements; os gráficos são HTML, CSS e SVG.

**Indicadores (linha de cartões)**

| Indicador | Como é calculado |
|---|---|
| Aspirantes Solares | Total de `aspirantes`; abaixo, quantos estão em formação |
| Graduados | Aspirantes com status `graduado` e o percentual sobre o total |
| Divindades ativas | Divindades `ativa` em relação ao total cadastrado |
| Ordens ativas | Ordens `ativa` em relação ao total cadastrado |
| Saberes ativos | Saberes `ativo` em relação ao total cadastrado |
| Ocupação das vagas | Matrículas ativas ÷ soma dos limites de vagas das Ordens **ativas** |

**Ciclo Solar ativo:** nome, datas, barra de progresso (dia atual em relação à duração total), dias restantes e o próximo ciclo planejado.

**Destaques em texto** (gerados a partir dos dados; os que pedem atenção aparecem com marcação âmbar):

- Ordem mais procurada (mais matrículas ativas; desempate pelo maior percentual de ocupação).
- Vagas livres e ocupação geral.
- Origem (panteão) predominante entre os aspirantes.
- Aspirantes suspensos, se houver.
- Matrículas pendentes, se houver.
- Divindade **inativa** que ainda é responsável por saber ativo, se houver.
- Ciclo ativo cuja data final já passou, se houver.

**Gráficos**

| Gráfico | Tipo |
|---|---|
| Situação dos aspirantes | Rosca com legenda |
| Origem dos aspirantes | Barras (6 maiores panteões e "Outros") |
| Espécie dos aspirantes | Barras (variações de gênero agrupadas: "Semideus(a)" e "Mortal escolhido(a)") |
| Ocupação das Ordens | Barras (matrículas ativas em relação ao limite) |
| Matrículas por situação | Barras |
| Matrículas por Ciclo Solar | Barras (inclui ciclos sem matrículas) |

**Como acessar:** item **Dashboard** no menu lateral ou botão **Abrir dashboard** na Visão Geral. Como qualquer página do painel, exige login de administrador.

### 6.4 CRUD de Aspirantes (`painel/aspirantes/`)

| Arquivo | Função |
|---|---|
| `listar.php` | Consulta com pesquisa, filtros, ordenação e paginação |
| `cadastrar.php` | Novo aspirante (INSERT) |
| `editar.php` | Alteração de um aspirante (UPDATE) |
| `excluir.php` | Confirmação e exclusão (DELETE) |
| `_formulario.php` | Funções compartilhadas: ler o POST, validar e imprimir o formulário |

**Listagem**

- **Pesquisa parcial** pelo nome (`LIKE`); os caracteres `%` e `_` digitados são tratados como texto comum.
- **Filtros:** status e Ordem Solar. Valores desconhecidos na URL são ignorados.
- **Ordenação:** Nome A-Z, Nome Z-A, Mais recentes e Mais antigos (lista fechada de valores permitidos).
- **Paginação:** 10 por página, com `LIMIT` e `OFFSET`. Pesquisa, filtros e ordenação são mantidos ao trocar de página; uma página fora do limite vira a última.

**Validação (painel e candidatura pública)**

| Campo | Regra |
|---|---|
| Nome | Obrigatório, 3 a 120 caracteres, com pelo menos uma letra |
| Nascimento ou surgimento | Data válida entre 01/01/1000 e hoje |
| Espécie | Obrigatória, 2 a 80 caracteres, com letra |
| Panteão ou reino | Obrigatório, 2 a 100 caracteres, com letra |
| E-mail | Obrigatório, válido, 5 a 150 caracteres e **único** entre aspirantes e usuários (na edição, o próprio registro é ignorado) |
| Ordem Solar | Precisa existir. Na candidatura pública, só Ordens ativas. No painel, uma Ordem inativa só é aceita se já for a do aspirante |
| Data de ingresso | Data válida e **não anterior** ao nascimento |
| Status | Um dos valores de `STATUS_ASPIRANTE` |
| Senha (só candidatura) | 8 a 72 caracteres e confirmação igual |

**Comportamentos importantes**

- Cadastrar pelo painel cria **apenas o registro acadêmico**, sem conta de login. Quem quer acesso se candidata em `cadastro.php`.
- Editar, quando o aspirante tem conta de acesso, atualiza também o nome e o e-mail em `usuarios` (na mesma transação), mantendo os dois iguais.
- Excluir é uma **confirmação em duas etapas:** abrir a página (GET) só mostra os dados; o DELETE acontece apenas no envio do formulário (POST). Se o aspirante tiver matrículas, a exclusão é bloqueada. Quando é possível excluir, a conta de acesso vinculada (perfil `aspirante`) também é removida, na mesma transação.

### 6.5 CRUD de Ordens (`painel/ordens/`)

Mesma organização do CRUD de aspirantes (`listar`, `cadastrar`, `editar`, `excluir` e `_formulario`).

**Listagem:** pesquisa parcial pelo nome; filtros por **status** e por **divindade responsável**; ordenação por nome (A-Z e Z-A), mais recentes e mais antigos; 10 registros por página.

**Validação**

| Campo | Regra |
|---|---|
| Nome | Obrigatório, 3 a 120 caracteres, com letra e **único** |
| Especialização | Obrigatória, 3 a 150 caracteres, com letra |
| Descrição | Obrigatória, 10 a 1000 caracteres, com letra |
| Duração em ciclos | Inteiro de 1 a 20 |
| Divindade responsável | Precisa existir. Uma divindade inativa só vale se já era a responsável da Ordem |
| Limite de aspirantes | Inteiro de 1 a 500 e **não menor** que as matrículas ativas que a Ordem já tem |
| Status | `ativa` ou `inativa` |

**Exclusão:** uma Ordem com aspirantes, saberes ou matrículas **não pode ser excluída**. A tela mostra quantos registros estão ligados a ela e sugere mudar o status para **Inativa** (retira a Ordem de circulação e preserva o histórico).

### 6.6 Módulos planejados

Divindades Docentes, Ciclos Solares, Saberes Solares e Matrículas Celestiais já têm pasta, arquivos (`listar`, `cadastrar`, `editar`, `excluir`) e item no menu, mas os arquivos ainda estão vazios. A tendência é repetir o padrão dos CRUDs de aspirantes e Ordens.

---

## 7. Regras de negócio

1. **Matrícula ativa** é a que está `pendente`, `confirmada` ou `em_andamento`. Concluídas e canceladas não ocupam vaga. Essa regra vale na Visão Geral, no Dashboard e na validação do limite de vagas.
2. **Ocupação de uma Ordem** = matrículas ativas ÷ `limite_aspirantes`.
3. O limite de vagas de uma Ordem **não pode ser reduzido abaixo** do número de matrículas ativas dela.
4. **Ordem inativa** não aceita novos aspirantes. **Divindade inativa** não pode assumir novas Ordens. Quem já estava vinculado antes pode permanecer.
5. **Ordens** e **aspirantes** com registros ligados não podem ser excluídos. Para tirar uma Ordem de circulação, use o status Inativa.
6. **E-mail único:** um e-mail não pode repetir entre `aspirantes` e `usuarios`.
7. A **data de ingresso** de um aspirante não pode ser anterior à data de nascimento.
8. Excluir um aspirante com conta de acesso remove também a conta de perfil `aspirante`.
9. A Ordem escolhida no cadastro do aspirante é a **pretendida**; a situação real do vínculo fica em `matriculas_celestiais`.
10. As **inscrições** são consideradas abertas quando existe um ciclo com status `planejado`.

---

## 8. Segurança

| Proteção | Como é feita |
|---|---|
| **SQL Injection** | Conexão PDO com `ERRMODE_EXCEPTION` e prepared statements reais (`ATTR_EMULATE_PREPARES => false`). Nenhum SQL é montado com valores externos. |
| **`ORDER BY` seguro** | O campo de ordenação não aceita parâmetro, então só valores de uma lista fechada são usados. |
| **`LIKE` seguro** | `%` e `_` digitados pelo usuário são escapados (`addcslashes`). |
| **XSS** | Toda saída passa por `e()` (`htmlspecialchars` com `ENT_QUOTES` e UTF-8). |
| **Senhas** | Armazenadas com `password_hash()` e conferidas com `password_verify()`. |
| **CSRF** | Todo formulário POST leva um token secreto da sessão (`csrf_campo()`), conferido com `hash_equals()`. Token inválido: nada é processado. |
| **Exclusões** | Feitas apenas por POST, depois de uma tela de confirmação. |
| **Sessão** | Cookie `httponly` e `samesite=Lax`; `session_regenerate_id(true)` no login; sessão destruída no logout. |
| **Controle de acesso** | `verificacao.php` em todas as páginas do painel, exigindo perfil `admin`. |
| **Cache** | `Cache-Control: no-store` nas páginas do painel. |
| **Cabeçalhos HTTP** | `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN` e `Referrer-Policy: same-origin`. |
| **Erros** | Detalhes técnicos vão para o log do servidor (`error_log`); o usuário vê apenas mensagens genéricas. |
| **Login** | Mesma mensagem para e-mail inexistente e senha errada, com tempo de resposta equivalente. |
| **Arquivos de apoio** | `menu.php` e `footer.php` exigem a constante `USH_APP`; arquivos `.htaccess` bloqueiam o acesso direto a `banco/`, `config/`, `includes/` e a arquivos começados por `_` em `painel/` (ver [seção 12](#12-pontos-de-atenção-e-próximos-passos)). |

> As credenciais de teste e a conexão com usuário `root` sem senha são adequadas **apenas ao ambiente local**. Em um servidor real, crie um usuário próprio do MySQL, troque a senha do administrador e use HTTPS.

---

## 9. Funções auxiliares

Todas ficam em `includes/funcoes.php`.

| Grupo | Funções |
|---|---|
| **Saída segura** | `e()`, `rotulo()`, `formatar_data()`, `plural()` |
| **Entrada** | `post()`, `post_sem_trim()` (senhas), `get()`, `antigo()` (reexibir valor após erro) |
| **Validação** (devolvem `true` se válido) | `validar_obrigatorio()`, `validar_contem_letra()`, `validar_tamanho()`, `validar_email()`, `validar_inteiro()`, `validar_data()`, `validar_opcao()` |
| **Mensagens** | `definir_mensagem()`, `exibir_mensagem()`, `classe_erro()`, `erro_campo()`, `exibir_erros()`, `exibir_erros_formulario()` |
| **CSRF** | `csrf_token()`, `csrf_campo()`, `csrf_valido()`, `verificar_csrf()` |
| **Navegação** | `url_base()`, `url()`, `redirecionar()`, `url_inicial_do_perfil()` |
| **Paginação** | `pagina_atual()`, `exibir_paginacao()`, `url_com()` |

`url()` calcula o endereço a partir da pasta onde o projeto está instalada, então o sistema funciona tanto em `http://localhost/universidade_helion/` quanto na raiz do servidor embutido do PHP.

---

## 10. Fluxo geral da aplicação

1. O usuário preenche um formulário e envia os dados.
2. O PHP recebe as informações e as trata (`post()`, `get()`, remoção de espaços).
3. Os dados são **validados** (obrigatórios, tamanhos, números, e-mail, datas, valores permitidos, regras de negócio). Se houver erro, o formulário volta com os valores digitados e mensagens claras, e **nada é gravado**.
4. Com os dados válidos, o PHP executa a operação no MySQL por meio de prepared statements (em transação quando mais de uma tabela é alterada).
5. O sistema redireciona com uma mensagem de sucesso, ou exibe a mensagem de erro.

Esse padrão de **redirecionar depois de gravar** evita reenvio do formulário ao recarregar a página.

---

## 11. Execução e solução de problemas

O passo a passo completo está no [README](../README.md#-como-executar-o-projeto). Resumo:

1. Instale o XAMPP e inicie **Apache** e **MySQL**.
2. Importe `banco/universidade_helion.sql` pelo phpMyAdmin (aba **Importar**, sem selecionar banco).
3. Confira os dados de `config/conexao.php` (padrão do XAMPP: `localhost`, `root`, senha vazia).
4. Acesse `http://localhost/universidade_helion/` (projeto dentro de `htdocs`) ou, para rodar de outra pasta, use o servidor embutido:

   ```powershell
   cd C:\caminho\para\universidade_helion
   C:\xampp\php\php.exe -S localhost:8000
   ```

   e abra `http://localhost:8000/`.

**Login de teste:** `admin@helion.com` / `Helion@123` (dados de teste, nunca use em produção).

| Problema | Causa provável e solução |
|---|---|
| `could not find driver` | O PHP em uso não tem o driver `pdo_mysql`. Rode `php --ini` e `php -m` para ver qual PHP e quais extensões estão ativos; no `php.ini` do XAMPP, tire o `;` de `;extension=pdo_mysql`, ou use o `php.exe` do XAMPP. |
| "Não foi possível conectar ao banco de dados" | MySQL desligado, banco não importado ou dados errados em `config/conexao.php`. |
| `php index.php` só imprime HTML no terminal | Esse comando executa o arquivo uma vez. Para navegar, use o servidor embutido (`php -S`) ou o Apache. |
| Páginas sem estilo | Confira se a pasta `css/` está junto do projeto e se o endereço de acesso inclui o nome correto da pasta. |

---

## 12. Pontos de atenção e próximos passos

- **Arquivos `.htaccess`:** no pacote recebido, os arquivos de bloqueio aparecem como `htaccess` (sem o ponto) em `banco/`, `config/`, `includes/` e `painel/`. O Apache só os aplica se forem renomeados para `.htaccess`. O servidor embutido do PHP (`php -S`) ignora esses arquivos de qualquer forma.
- **Módulos vazios:** os itens do menu de Divindades, Ciclos, Saberes e Matrículas abrem páginas em branco até os CRUDs serem implementados. Se não forem entregues, remova-os de `includes/menu.php`, como orienta o README.
- **Dados de exemplo:** as matrículas de aspirantes que ingressaram em 2025 estão ligadas ao *Ciclo do Grande Zênite* (2026), por isso o Dashboard mostra zero matrículas nos dois primeiros ciclos. Ajustar o `ciclo_solar_id` desses registros no SQL corrige o gráfico.
- **Candidatura sem matrícula:** quem se candidata pelo site vira aspirante `em_formacao`, mas só passa a ocupar vaga quando existir uma matrícula (módulo planejado). Até lá, esses aspirantes não entram na ocupação das Ordens.
- **Área do aspirante:** o login de aspirantes funciona, mas a página de acompanhamento ainda não existe.
- **Próximos passos naturais:** CRUDs de divindades, ciclos, saberes e matrículas; página de acompanhamento do aspirante; conteúdo de `js/scripts.js` e imagens em `img/`.

---

## 13. Identidade visual

Inspirada na mitologia solar e na arquitetura de templos celestiais. A área pública é mais imersiva e institucional; o painel prioriza organização e leitura.

| Elemento | Definição |
|---|---|
| Paleta | Dourado (poder), âmbar (energia), marfim (sabedoria), azul-noite (cosmos) e obsidiana (contraste). Os valores ficam como variáveis CSS em `css/estilo.css` (`--ouro`, `--marfim`, `--noite` etc.). |
| Tipografia | **Marcellus** nos títulos (peso único, sem negrito) e **Figtree** nos textos. |
| Princípio | O dourado é raro e fino: aparece em filetes, no botão principal e no sol do herói. |
| Componentes | Botões (`.btn`, `.btn-ouro`, `.btn-perigo`), selos de status (`.selo-<valor do ENUM>`), alertas, tabelas, formulários, paginação e cartões de indicadores. |
| Arquivos CSS | `estilo.css` (base e componentes comuns), `formularios.css` (formulários) e `painel.css` (somente o painel, incluindo o Dashboard). |

O catálogo visual de componentes está em [`guia-de-estilo.html`](guia-de-estilo.html), nesta mesma pasta.

---

<sub>Universidade Solar de Hélion: o conhecimento é a luz que jamais se apaga.</sub>
