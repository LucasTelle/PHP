# ☀️ Universidade Solar de Hélion

### O conhecimento é a luz que jamais se apaga.

Bem-vindo à **Universidade Solar de Hélion (USH)**, uma instituição acadêmica fictícia dedicada à formação de divindades, semideuses e entidades celestiais.

Fundada no Reino Celestial de Hélion, a universidade tem como propósito preservar os conhecimentos divinos e preparar novas gerações para dominar as forças cósmicas, controlar a energia solar e manter o equilíbrio entre os diferentes reinos.

Este projeto foi desenvolvido como atividade final **"My Crazy University"** da disciplina **Tecnologias para a Internet**, com o objetivo de construir um website acadêmico funcional com PHP e MySQL, aplicando os conceitos de desenvolvimento web e de banco de dados estudados durante o semestre.

---

## 👤 Autor

| | |
|---|---|
| **Projeto** | Universidade Solar de Hélion |
| **Atividade** | My Crazy University (projeto final) |
| **Disciplina** | Tecnologias para a Internet |
| **Instituição** | Faculdade Tecnológica Senac São José dos Pinhais |
| **Curso** | Análise e Desenvolvimento de Sistemas |
| **Professor** | Lucas Misael |
| **Autor** | Raphael Lucatelli |

---

## 🌞 Sobre o projeto

A Universidade Solar de Hélion é um sistema web acadêmico que simula o gerenciamento de uma instituição de ensino divina.

O sistema tem uma **área pública**, que apresenta a universidade, sua história, suas formações e seu corpo docente, e uma **área administrativa (Portal Divino)**, protegida por login, onde as informações acadêmicas são gerenciadas por meio de operações CRUD (Create, Read, Update e Delete).

**Tema:** mitologia solar. Professores são divindades, estudantes são aspirantes à divindade e os cursos são chamados de Ordens Solares.

---

## ✨ Funcionalidades

### Módulos administrativos

| Módulo | Descrição | Status |
|---|---|---|
| Dashboard | Painel com os principais indicadores da universidade (números, gráficos e destaques) | ✅ pronto |
| Aspirantes Solares | Cadastro e gerenciamento dos estudantes | 🚧 em desenvolvimento |
| Ordens Solares | Administração dos cursos e formações | 🚧 em desenvolvimento |
| Divindades Docentes | Gerenciamento dos professores | ⏳ planejado |
| Ciclos Solares | Gerenciamento dos períodos acadêmicos | ⏳ planejado |
| Saberes Solares | Cadastro das disciplinas | ⏳ planejado |
| Matrículas Celestiais | Controle das matrículas dos estudantes | ⏳ planejado |

> Atualize a coluna **Status** conforme o desenvolvimento avança e remova da tabela qualquer módulo que não for entregue.

### Recursos técnicos

- CRUD completo (cadastrar, consultar, editar e excluir) com conexão **PDO** e **prepared statements**.
- **Pesquisa parcial** com `LIKE` (não é necessário digitar o texto completo).
- **Filtros** por status e por Ordem Solar.
- **Ordenação** da listagem (nome A-Z, nome Z-A, mais recentes e mais antigos).
- **Paginação** com `LIMIT` e `OFFSET`, preservando pesquisa, filtro e ordenação ao trocar de página.
- **Validação** dos dados no servidor, com mensagens claras. Dados inválidos não são gravados.
- **Confirmação** antes de excluir e tratamento de registros com vínculos.
- Autenticação com sessões e senhas protegidas por hash.
- Painel administrativo com resumo da universidade e **Dashboard** com indicadores e gráficos (`painel/dashboard.php`, só para o administrador).

### Área pública

- Página inicial (`index.php`) com nome, slogan, tema, principais Ordens Solares, diferenciais e links.
- Página institucional (`sobre.php`) com história, missão, visão, valores e Conselho Supremo Solar.
- Listagem das Ordens Solares e do Panteão Docente.
- Formulário de ingresso para novos aspirantes.

---

## 🛠️ Tecnologias utilizadas

- **PHP 8** (conexão com o banco via **PDO**)
- **MySQL / MariaDB**
- **HTML5**
- **CSS3**
- **JavaScript**
- **XAMPP** (Apache, PHP e MySQL no ambiente local)
- **phpMyAdmin** (administração do banco)
- **Git e GitHub** (versionamento e entrega)

---

## 📁 Estrutura do projeto

```text
universidade_helion/
│
├── index.php
├── sobre.php
├── ordens.php
├── panteao.php
├── ingresso.php
├── cadastro.php
├── login.php
├── logout.php
├── README.md
│
├── banco/
│   └── universidade_helion.sql
│
├── config/
│   └── conexao.php
│
├── includes/
│   ├── header.php
│   ├── menu.php
│   ├── footer.php
│   ├── verificacao.php
│   └── funcoes.php
│
├── painel/
│   ├── index.php
│   ├── dashboard.php
│   ├── aspirantes/     (listar, cadastrar, editar, excluir)
│   ├── ordens/         (listar, cadastrar, editar, excluir)
│   ├── divindades/     (listar, cadastrar, editar, excluir)
│   ├── ciclos/         (listar, cadastrar, editar, excluir)
│   ├── saberes/        (listar, cadastrar, editar, excluir)
│   └── matriculas/     (listar, cadastrar, editar, excluir)
│
├── css/
│   ├── estilo.css
│   ├── painel.css
│   └── formularios.css
│
├── js/
│   └── scripts.js
│
├── img/
│
└── docs/
```

---

## 🗄️ Banco de dados

**Nome do banco:** `universidade_helion` (charset `utf8mb4`)

Tabelas:

| Tabela | Finalidade |
|---|---|
| `usuarios` | Autenticação e perfis de acesso |
| `aspirantes` | Dados dos estudantes |
| `divindades` | Dados dos professores |
| `ordens_solares` | Cursos e formações |
| `saberes_solares` | Disciplinas |
| `ciclos_solares` | Períodos letivos |
| `matriculas_celestiais` | Vínculo entre aspirantes, ordens e ciclos |

As tabelas se relacionam por chaves primárias e estrangeiras. O diagrama e a descrição completa dos campos estão na pasta `docs/`.

---

## 🚀 Como executar o projeto

### 1. Requisitos

- XAMPP (ou outro ambiente com Apache, PHP 8 ou superior e MySQL/MariaDB).
- Navegador web.
- Git.

### 2. Baixar o projeto

Abra o terminal na pasta `htdocs` do XAMPP e clone o repositório **já com o nome correto da pasta**:

```bash
cd C:/xampp/htdocs
git clone URL_DO_REPOSITORIO universidade_helion
```

O projeto deve ficar em:

```text
C:/xampp/htdocs/universidade_helion/
```

### 3. Criar o banco de dados

1. Abra o **XAMPP Control Panel** e inicie **Apache** e **MySQL**.
2. Acesse o phpMyAdmin: `http://localhost/phpmyadmin`.
3. Clique na aba **Importar** (no nível do servidor, sem selecionar nenhum banco).
4. Selecione o arquivo `banco/universidade_helion.sql` e clique em **Importar**.

O script já cria o banco `universidade_helion`, as tabelas e os dados de exemplo. Não é necessário criar o banco manualmente.

### 4. Configurar a conexão

Abra o arquivo `config/conexao.php` e confira os dados. O padrão do XAMPP é:

| Parâmetro | Valor |
|---|---|
| Host | `localhost` |
| Banco | `universidade_helion` |
| Usuário | `root` |
| Senha | *(vazia)* |

Se o seu MySQL usa outra senha ou outra porta, ajuste os valores nesse arquivo.

### 5. Acessar o sistema

| Área | Endereço |
|---|---|
| Site público | `http://localhost/universidade_helion/` |
| Login do painel | `http://localhost/universidade_helion/login.php` |

### 6. Login de teste

| Perfil | E-mail | Senha |
|---|---|---|
| Administrador Supremo | `admin@helion.com` | `Helion@123` |

> Essas credenciais precisam ser as mesmas criadas no script SQL (usuário inserido com a senha gerada por `password_hash()`). São dados de teste, não use em ambiente real.

---

## 🔒 Segurança

- Conexão com o banco via **PDO**, com modo de erros por exceções.
- **Prepared statements** (`prepare()`, `bindValue()` e `execute()`) em toda consulta que recebe dados do usuário. Nenhum SQL é montado concatenando valores externos.
- Campos de ordenação validados por **lista de valores permitidos**.
- **`htmlspecialchars()`** (por meio da função auxiliar `e()`) em todo dado exibido novamente no HTML.
- Senhas armazenadas com **`password_hash()`** e verificadas com **`password_verify()`**.
- **Sessões** com bloqueio de acesso ao painel para usuários não autenticados.
- Exclusões feitas por requisição **POST**, com confirmação.

---

## 🔄 Fluxo geral da aplicação

1. O usuário preenche um formulário e envia os dados.
2. O PHP recebe as informações e as trata.
3. Os dados são validados (campos obrigatórios, números, e-mail, datas e valores permitidos). Se houver erro, o formulário é exibido de novo com mensagens claras e nada é gravado.
4. Com os dados válidos, o PHP executa a operação no MySQL por meio de prepared statements.
5. O sistema responde ao usuário com uma mensagem de sucesso ou erro.

---

## 📚 Documentação

A documentação sistêmica completa (visão geral, estrutura do banco, CRUDs, segurança e fluxo da aplicação) está na pasta [`docs/`](docs/).

---

## 🎨 Identidade visual

A identidade visual foi inspirada na mitologia solar, nas antigas civilizações e na arquitetura de templos celestiais.

**Paleta:**

- Dourado: poder e autoridade divina.
- Amarelo-âmbar: energia e iluminação.
- Branco-marfim: sabedoria e pureza.
- Azul-noite: imensidão cósmica.
- Preto-obsidiana: imponência e equilíbrio.

A área pública tem uma estética mais imersiva e institucional, enquanto o painel administrativo prioriza organização e legibilidade.

---

## 🎓 Objetivo acadêmico

Aplicar, na prática, os conhecimentos adquiridos na disciplina:

- Desenvolvimento de aplicações web com PHP.
- Integração entre PHP e MySQL com PDO.
- Criação e gerenciamento de bancos de dados relacionais.
- Operações CRUD com pesquisa, filtro, ordenação e paginação.
- Validação de dados e segurança básica.
- Organização e estruturação de projetos web.

---

<sub>☀️ Universidade Solar de Hélion — O conhecimento é a luz que jamais se apaga.</sub>
