-- =====================================================================
--  UNIVERSIDADE SOLAR DE HÉLION (USH)
--  Script de criação do banco de dados e dados de exemplo
--  Projeto: My Crazy University | Autor: Raphael Lucatelli
--
--  COMO USAR: importe este arquivo pelo phpMyAdmin (aba "Importar", sem
--  selecionar nenhum banco). Ele cria o banco, as tabelas e os dados.
--  ATENÇÃO: reimportar apaga e recria as tabelas (os dados voltam ao
--  estado inicial).
--
--  Login de teste: admin@helion.com | senha: Helion@123
-- =====================================================================

CREATE DATABASE IF NOT EXISTS universidade_helion
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE universidade_helion;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS matriculas_celestiais;
DROP TABLE IF EXISTS saberes_solares;
DROP TABLE IF EXISTS ciclos_solares;
DROP TABLE IF EXISTS aspirantes;
DROP TABLE IF EXISTS ordens_solares;
DROP TABLE IF EXISTS divindades;
DROP TABLE IF EXISTS usuarios;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- TABELAS
-- ---------------------------------------------------------------------

-- Autenticação. O e-mail é único.
CREATE TABLE usuarios (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome          VARCHAR(120) NOT NULL,
  email         VARCHAR(150) NOT NULL,
  senha         VARCHAR(255) NOT NULL COMMENT 'hash gerado por password_hash()',
  perfil        ENUM('admin','divindade','aspirante') NOT NULL DEFAULT 'aspirante',
  data_criacao  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_usuarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Professores. Possui e-mail próprio; usuario_id é opcional (só quem tem login).
CREATE TABLE divindades (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id       INT UNSIGNED NULL,
  nome             VARCHAR(120) NOT NULL,
  titulo_divino    VARCHAR(150) NOT NULL,
  panteao_origem   VARCHAR(100) NOT NULL,
  dominio          VARCHAR(150) NOT NULL,
  especialidade    VARCHAR(150) NOT NULL,
  email            VARCHAR(150) NOT NULL,
  data_ingresso    DATE NOT NULL,
  status           ENUM('ativa','inativa') NOT NULL DEFAULT 'ativa',
  PRIMARY KEY (id),
  UNIQUE KEY uk_divindades_email (email),
  KEY idx_divindades_nome (nome),
  CONSTRAINT fk_divindades_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cursos/formações. Cada Ordem tem uma divindade responsável.
CREATE TABLE ordens_solares (
  id                         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome                       VARCHAR(120) NOT NULL,
  especializacao             VARCHAR(150) NOT NULL,
  descricao                  TEXT NOT NULL,
  duracao_ciclos             TINYINT UNSIGNED NOT NULL,
  divindade_responsavel_id   INT UNSIGNED NOT NULL,
  limite_aspirantes          SMALLINT UNSIGNED NOT NULL,
  status                     ENUM('ativa','inativa') NOT NULL DEFAULT 'ativa',
  PRIMARY KEY (id),
  UNIQUE KEY uk_ordens_nome (nome),
  KEY idx_ordens_divindade (divindade_responsavel_id),
  CONSTRAINT fk_ordens_divindade FOREIGN KEY (divindade_responsavel_id)
    REFERENCES divindades (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Estudantes. ordem_solar_id é a Ordem pretendida no cadastro;
-- a situação real do vínculo fica em matriculas_celestiais.
CREATE TABLE aspirantes (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id        INT UNSIGNED NULL,
  nome              VARCHAR(120) NOT NULL,
  data_nascimento   DATE NOT NULL COMMENT 'data de nascimento ou surgimento',
  especie           VARCHAR(80) NOT NULL,
  panteao_origem    VARCHAR(100) NOT NULL,
  email             VARCHAR(150) NOT NULL,
  ordem_solar_id    INT UNSIGNED NOT NULL,
  data_ingresso     DATE NOT NULL,
  status            ENUM('em_formacao','aprovado','suspenso','graduado') NOT NULL DEFAULT 'em_formacao',
  PRIMARY KEY (id),
  UNIQUE KEY uk_aspirantes_email (email),
  KEY idx_aspirantes_nome (nome),
  KEY idx_aspirantes_ordem (ordem_solar_id),
  KEY idx_aspirantes_status (status),
  CONSTRAINT fk_aspirantes_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios (id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_aspirantes_ordem FOREIGN KEY (ordem_solar_id)
    REFERENCES ordens_solares (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Períodos letivos.
CREATE TABLE ciclos_solares (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome          VARCHAR(120) NOT NULL,
  data_inicio   DATE NOT NULL,
  data_fim      DATE NOT NULL,
  descricao     VARCHAR(255) NULL,
  status        ENUM('planejado','ativo','encerrado') NOT NULL DEFAULT 'planejado',
  PRIMARY KEY (id),
  UNIQUE KEY uk_ciclos_nome (nome),
  CONSTRAINT chk_ciclos_datas CHECK (data_fim >= data_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Disciplinas, vinculadas a uma Ordem e a uma divindade docente.
CREATE TABLE saberes_solares (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome                VARCHAR(150) NOT NULL,
  descricao           TEXT NOT NULL,
  carga_horaria       SMALLINT UNSIGNED NOT NULL,
  ordem_solar_id      INT UNSIGNED NOT NULL,
  divindade_id        INT UNSIGNED NOT NULL,
  nivel_dificuldade   ENUM('iniciante','intermediario','avancado') NOT NULL DEFAULT 'iniciante',
  status              ENUM('ativo','inativo') NOT NULL DEFAULT 'ativo',
  PRIMARY KEY (id),
  KEY idx_saberes_nome (nome),
  KEY idx_saberes_ordem (ordem_solar_id),
  KEY idx_saberes_divindade (divindade_id),
  CONSTRAINT fk_saberes_ordem FOREIGN KEY (ordem_solar_id)
    REFERENCES ordens_solares (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_saberes_divindade FOREIGN KEY (divindade_id)
    REFERENCES divindades (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vínculo entre aspirante, Ordem e ciclo.
CREATE TABLE matriculas_celestiais (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  aspirante_id      INT UNSIGNED NOT NULL,
  ordem_solar_id    INT UNSIGNED NOT NULL,
  ciclo_solar_id    INT UNSIGNED NOT NULL,
  data_matricula    DATE NOT NULL,
  status            ENUM('pendente','confirmada','em_andamento','concluida','cancelada') NOT NULL DEFAULT 'pendente',
  PRIMARY KEY (id),
  UNIQUE KEY uk_matricula (aspirante_id, ordem_solar_id, ciclo_solar_id),
  KEY idx_matriculas_ordem (ordem_solar_id),
  KEY idx_matriculas_ciclo (ciclo_solar_id),
  CONSTRAINT fk_matriculas_aspirante FOREIGN KEY (aspirante_id)
    REFERENCES aspirantes (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_matriculas_ordem FOREIGN KEY (ordem_solar_id)
    REFERENCES ordens_solares (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_matriculas_ciclo FOREIGN KEY (ciclo_solar_id)
    REFERENCES ciclos_solares (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- DADOS DE EXEMPLO (ordem respeita as chaves estrangeiras)
-- ---------------------------------------------------------------------

-- Administrador de teste (senha: Helion@123)
INSERT INTO usuarios (id, nome, email, senha, perfil) VALUES
  (1, 'Administrador Supremo', 'admin@helion.com', '$2y$10$VZ19fVXXsKjXnMmLC4UYCuG1l1sXXH2j4uGt0tq3OKY8eQIT40SKq', 'admin');

INSERT INTO divindades
  (id, nome, titulo_divino, panteao_origem, dominio, especialidade, email, data_ingresso, status) VALUES
  (1, 'Apolo', 'Senhor da Luz e das Artes', 'Panteão Grego', 'Luz, música e conhecimento', 'Iluminação celestial e artes divinas', 'apolo@helion.edu', '2025-01-10', 'ativa'),
  (2, 'Hélio', 'Guardião do Sol', 'Panteão Grego', 'Sol e movimento dos astros', 'Astronomia celestial', 'helio@helion.edu', '2025-01-10', 'ativa'),
  (3, 'Rá', 'Criador da Luz Primordial', 'Panteão Egípcio', 'Luz primordial e autoridade', 'Liderança e governo de reinos', 'ra@helion.edu', '2025-01-10', 'ativa'),
  (4, 'Surya', 'Senhor da Energia Solar', 'Panteão Hindu', 'Energia solar e fogo sagrado', 'Energia cósmica e fogo sagrado', 'surya@helion.edu', '2025-01-10', 'ativa'),
  (5, 'Amaterasu', 'Imperatriz do Alvorecer', 'Panteão Xintoísta', 'Alvorecer e renascimento', 'Criação e regeneração cósmica', 'amaterasu@helion.edu', '2025-01-12', 'ativa'),
  (6, 'Inti', 'Pai Dourado dos Andes', 'Panteão Inca', 'Sol, colheita e alquimia', 'Alquimia divina', 'inti@helion.edu', '2025-02-01', 'ativa'),
  (7, 'Sól', 'Condutora da Carruagem Solar', 'Panteão Nórdico', 'Eclipse, dia e noite', 'Equilíbrio entre luz e sombra', 'sol@helion.edu', '2025-02-01', 'ativa'),
  (8, 'Lugh', 'Mestre de Todas as Artes', 'Panteão Celta', 'Habilidade, forja e retórica', 'História dos panteões e retórica', 'lugh@helion.edu', '2025-03-15', 'inativa');

INSERT INTO ordens_solares
  (id, nome, especializacao, descricao, duracao_ciclos, divindade_responsavel_id, limite_aspirantes, status) VALUES
  (1, 'Ordem do Alvorecer', 'Criação e renascimento', 'Estuda a origem da vida, a criação e a regeneração.', 6, 5, 30, 'ativa'),
  (2, 'Ordem da Chama Eterna', 'Energia e fogo', 'Desenvolve o domínio sobre o fogo sagrado e as energias cósmicas.', 8, 4, 25, 'ativa'),
  (3, 'Ordem do Zênite', 'Liderança e autoridade', 'Prepara divindades para governar reinos e liderar panteões.', 10, 3, 20, 'ativa'),
  (4, 'Ordem do Eclipse', 'Equilíbrio e dualidade', 'Estuda a relação entre luz, sombra e equilíbrio universal.', 8, 7, 25, 'ativa'),
  (5, 'Ordem do Sol Dourado', 'Luz e conhecimento', 'Especializa-se em iluminação, sabedoria e manipulação da luz.', 6, 1, 30, 'ativa');

INSERT INTO aspirantes
  (id, nome, data_nascimento, especie, panteao_origem, email, ordem_solar_id, data_ingresso, status) VALUES
  (1, 'Aurora Valente', '1998-03-14', 'Semideusa', 'Panteão Grego', 'aurora.valente@aspirantes.helion.edu', 1, '2025-02-03', 'graduado'),
  (2, 'Caio Solaris', '2001-07-22', 'Mortal escolhido', 'Reino de Hélion', 'caio.solaris@aspirantes.helion.edu', 5, '2026-08-02', 'em_formacao'),
  (3, 'Dara Chamaluz', '1995-11-05', 'Entidade celestial', 'Panteão Hindu', 'dara.chamaluz@aspirantes.helion.edu', 2, '2026-02-02', 'graduado'),
  (4, 'Evander Lumen', '1999-01-30', 'Semideus', 'Panteão Romano', 'evander.lumen@aspirantes.helion.edu', 3, '2026-08-01', 'em_formacao'),
  (5, 'Freya Albadourada', '2000-09-09', 'Divindade menor', 'Panteão Nórdico', 'freya.albadourada@aspirantes.helion.edu', 4, '2026-08-03', 'aprovado'),
  (6, 'Gael Brasasanta', '1997-05-18', 'Mortal escolhido', 'Panteão Inca', 'gael.brasasanta@aspirantes.helion.edu', 2, '2026-08-02', 'em_formacao'),
  (7, 'Helena Raiodeouro', '2002-12-01', 'Semideusa', 'Panteão Grego', 'helena.raiodeouro@aspirantes.helion.edu', 5, '2026-08-04', 'aprovado'),
  (8, 'Icaro Vento', '1996-04-27', 'Semideus', 'Panteão Grego', 'icaro.vento@aspirantes.helion.edu', 1, '2025-02-05', 'graduado'),
  (9, 'Jasmine Duat', '1999-08-11', 'Entidade celestial', 'Panteão Egípcio', 'jasmine.duat@aspirantes.helion.edu', 3, '2026-08-01', 'em_formacao'),
  (10, 'Kenji Hikari', '2001-02-19', 'Divindade menor', 'Panteão Xintoísta', 'kenji.hikari@aspirantes.helion.edu', 5, '2026-08-05', 'aprovado'),
  (11, 'Layla Nuit', '1998-10-03', 'Entidade celestial', 'Panteão Egípcio', 'layla.nuit@aspirantes.helion.edu', 4, '2026-08-02', 'em_formacao'),
  (12, 'Magnus Eldr', '1994-06-15', 'Semideus', 'Panteão Nórdico', 'magnus.eldr@aspirantes.helion.edu', 2, '2025-08-04', 'suspenso'),
  (13, 'Naia Alvorada', '2003-01-08', 'Mortal escolhido', 'Reino de Hélion', 'naia.alvorada@aspirantes.helion.edu', 1, '2026-08-03', 'em_formacao'),
  (14, 'Oriel Zenith', '1997-12-24', 'Divindade menor', 'Panteão Celta', 'oriel.zenith@aspirantes.helion.edu', 3, '2026-02-02', 'graduado'),
  (15, 'Pietra Brasa', '2000-03-30', 'Semideusa', 'Panteão Romano', 'pietra.brasa@aspirantes.helion.edu', 2, '2026-08-04', 'aprovado'),
  (16, 'Quetzal Sol', '1995-09-21', 'Divindade menor', 'Panteão Asteca', 'quetzal.sol@aspirantes.helion.edu', 5, '2025-02-04', 'graduado'),
  (17, 'Rhea Crepusculo', '2002-05-12', 'Entidade celestial', 'Panteão Grego', 'rhea.crepusculo@aspirantes.helion.edu', 4, '2026-08-06', 'em_formacao'),
  (18, 'Soren Auriga', '1999-11-29', 'Mortal escolhido', 'Reino de Hélion', 'soren.auriga@aspirantes.helion.edu', 3, '2026-08-02', 'em_formacao'),
  (19, 'Tamsin Ember', '2001-08-17', 'Semideusa', 'Panteão Celta', 'tamsin.ember@aspirantes.helion.edu', 2, '2026-08-05', 'em_formacao'),
  (20, 'Ulisses Faetonte', '1996-02-02', 'Semideus', 'Panteão Grego', 'ulisses.faetonte@aspirantes.helion.edu', 5, '2026-02-03', 'suspenso'),
  (21, 'Vesta Cinzas', '2000-10-26', 'Entidade celestial', 'Panteão Romano', 'vesta.cinzas@aspirantes.helion.edu', 1, '2026-08-03', 'aprovado'),
  (22, 'Wanya Tonatiuh', '1998-07-07', 'Divindade menor', 'Panteão Asteca', 'wanya.tonatiuh@aspirantes.helion.edu', 4, '2025-08-05', 'graduado'),
  (23, 'Xavier Candelabro', '2003-04-04', 'Mortal escolhido', 'Reino de Hélion', 'xavier.candelabro@aspirantes.helion.edu', 3, '2026-08-07', 'em_formacao'),
  (24, 'Yara Raiar', '1997-01-16', 'Semideusa', 'Panteão Tupi', 'yara.raiar@aspirantes.helion.edu', 1, '2026-08-04', 'em_formacao'),
  (25, 'Zephyr Lucente', '2002-09-13', 'Semideus', 'Panteão Grego', 'zephyr.lucente@aspirantes.helion.edu', 5, '2026-08-06', 'em_formacao'),
  (26, 'Amon Horizonte', '1999-06-01', 'Divindade menor', 'Panteão Egípcio', 'amon.horizonte@aspirantes.helion.edu', 3, '2026-08-03', 'aprovado'),
  (27, 'Bianca Candeia', '2001-11-11', 'Mortal escolhida', 'Reino de Hélion', 'bianca.candeia@aspirantes.helion.edu', 4, '2026-08-05', 'em_formacao'),
  (28, 'Cassian Brilho', '1995-03-23', 'Semideus', 'Panteão Romano', 'cassian.brilho@aspirantes.helion.edu', 2, '2026-02-04', 'graduado'),
  (29, 'Dalila Meridiana', '2000-12-19', 'Entidade celestial', 'Panteão Hindu', 'dalila.meridiana@aspirantes.helion.edu', 1, '2026-08-07', 'em_formacao'),
  (30, 'Elior Penumbra', '1998-02-25', 'Divindade menor', 'Panteão Nórdico', 'elior.penumbra@aspirantes.helion.edu', 4, '2026-08-04', 'suspenso'),
  (31, 'Fiona Sunniva', '2002-06-06', 'Semideusa', 'Panteão Celta', 'fiona.sunniva@aspirantes.helion.edu', 5, '2026-08-08', 'em_formacao'),
  (32, 'Gideon Oriente', '1996-08-30', 'Mortal escolhido', 'Reino de Hélion', 'gideon.oriente@aspirantes.helion.edu', 2, '2026-08-06', 'em_formacao'),
  (33, 'Hana Amanhecer', '2001-04-14', 'Entidade celestial', 'Panteão Xintoísta', 'hana.amanhecer@aspirantes.helion.edu', 1, '2026-08-08', 'aprovado'),
  (34, 'Iara Reluz', '1999-10-10', 'Semideusa', 'Panteão Tupi', 'iara.reluz@aspirantes.helion.edu', 3, '2026-08-09', 'em_formacao'),
  (35, 'Jonas Eclipsado', '2003-07-28', 'Mortal escolhido', 'Reino de Hélion', 'jonas.eclipsado@aspirantes.helion.edu', 4, '2026-08-09', 'em_formacao'),
  (36, 'Kira Pirilampo', '2000-05-05', 'Divindade menor', 'Panteão Tupi', 'kira.pirilampo@aspirantes.helion.edu', 5, '2026-08-10', 'em_formacao');

INSERT INTO ciclos_solares
  (id, nome, data_inicio, data_fim, descricao, status) VALUES
  (1, 'Primeiro Ciclo da Era Solar', '2025-02-01', '2025-07-31', 'Ciclo inaugural da universidade.', 'encerrado'),
  (2, 'Segundo Ciclo da Era Solar', '2025-08-01', '2025-12-20', 'Consolidação das primeiras Ordens Solares.', 'encerrado'),
  (3, 'Ciclo do Grande Zênite', '2026-02-01', '2026-07-31', 'Ciclo dedicado à autoridade e à liderança.', 'encerrado'),
  (4, 'Ciclo do Eclipse Celestial', '2026-08-01', '2026-12-20', 'Ciclo em andamento, marcado pelo equilíbrio entre luz e sombra.', 'ativo'),
  (5, 'Ciclo do Novo Alvorecer', '2027-02-01', '2027-07-31', 'Próximo ciclo, com inscrições em preparação.', 'planejado');

INSERT INTO saberes_solares
  (id, nome, descricao, carga_horaria, ordem_solar_id, divindade_id, nivel_dificuldade, status) VALUES
  (1, 'Astronomia Celestial', 'Estudo dos astros, órbitas e ciclos do sol eterno.', 60, 5, 2, 'intermediario', 'ativo'),
  (2, 'Manipulação da Luz Primordial', 'Técnicas de condução, foco e refração da luz divina.', 80, 5, 1, 'avancado', 'ativo'),
  (3, 'Música das Esferas', 'Harmonia cósmica aplicada à iluminação e às artes divinas.', 40, 5, 1, 'iniciante', 'ativo'),
  (4, 'História dos Antigos Panteões', 'Origem, rivalidades e alianças entre os panteões.', 40, 3, 8, 'iniciante', 'ativo'),
  (5, 'Retórica e Diplomacia Divina', 'Oratória e negociação entre reinos e panteões.', 40, 3, 3, 'intermediario', 'ativo'),
  (6, 'Governança de Reinos', 'Administração de domínios, leis e conselhos divinos.', 80, 3, 3, 'avancado', 'ativo'),
  (7, 'Controle do Fogo Sagrado', 'Domínio, contenção e canalização das chamas cósmicas.', 80, 2, 4, 'avancado', 'ativo'),
  (8, 'Forja Cósmica', 'Moldagem de artefatos com energia solar.', 60, 2, 4, 'intermediario', 'ativo'),
  (9, 'Alquimia Divina', 'Transmutação de matéria e essências celestiais.', 60, 1, 6, 'intermediario', 'ativo'),
  (10, 'Criação e Regeneração Cósmica', 'Origem da vida e técnicas de renascimento.', 80, 1, 5, 'avancado', 'ativo'),
  (11, 'Rituais do Alvorecer', 'Liturgias de abertura e renovação dos ciclos.', 40, 1, 5, 'iniciante', 'ativo'),
  (12, 'Equilíbrio entre Luz e Sombra', 'Estudo da dualidade e do equilíbrio universal.', 60, 4, 7, 'intermediario', 'ativo'),
  (13, 'Fenômenos de Eclipse', 'Alinhamentos celestes e seus efeitos sobre os reinos.', 40, 4, 2, 'intermediario', 'ativo'),
  (14, 'Cartografia dos Reinos Celestiais', 'Mapeamento das dimensões e rotas entre reinos.', 40, 4, 2, 'iniciante', 'inativo');

INSERT INTO matriculas_celestiais
  (id, aspirante_id, ordem_solar_id, ciclo_solar_id, data_matricula, status) VALUES
  (1, 1, 1, 3, '2025-02-03', 'concluida'),
  (2, 2, 5, 4, '2026-08-02', 'em_andamento'),
  (3, 3, 2, 3, '2026-02-02', 'concluida'),
  (4, 4, 3, 4, '2026-08-01', 'em_andamento'),
  (5, 5, 4, 4, '2026-08-03', 'confirmada'),
  (6, 6, 2, 4, '2026-08-02', 'em_andamento'),
  (7, 7, 5, 4, '2026-08-04', 'confirmada'),
  (8, 8, 1, 3, '2025-02-05', 'concluida'),
  (9, 9, 3, 4, '2026-08-01', 'em_andamento'),
  (10, 10, 5, 4, '2026-08-05', 'pendente'),
  (11, 11, 4, 4, '2026-08-02', 'em_andamento'),
  (12, 12, 2, 4, '2025-08-04', 'cancelada'),
  (13, 13, 1, 4, '2026-08-03', 'em_andamento'),
  (14, 14, 3, 3, '2026-02-02', 'concluida'),
  (15, 15, 2, 4, '2026-08-04', 'confirmada'),
  (16, 16, 5, 3, '2025-02-04', 'concluida'),
  (17, 17, 4, 4, '2026-08-06', 'em_andamento'),
  (18, 18, 3, 4, '2026-08-02', 'em_andamento'),
  (19, 19, 2, 4, '2026-08-05', 'em_andamento'),
  (20, 20, 5, 4, '2026-02-03', 'cancelada'),
  (21, 21, 1, 4, '2026-08-03', 'confirmada'),
  (22, 22, 4, 3, '2025-08-05', 'concluida'),
  (23, 23, 3, 4, '2026-08-07', 'em_andamento'),
  (24, 24, 1, 4, '2026-08-04', 'em_andamento'),
  (25, 25, 5, 4, '2026-08-06', 'em_andamento'),
  (26, 26, 3, 4, '2026-08-03', 'pendente'),
  (27, 27, 4, 4, '2026-08-05', 'em_andamento'),
  (28, 28, 2, 3, '2026-02-04', 'concluida'),
  (29, 29, 1, 4, '2026-08-07', 'em_andamento'),
  (30, 30, 4, 4, '2026-08-04', 'cancelada'),
  (31, 31, 5, 4, '2026-08-08', 'em_andamento'),
  (32, 32, 2, 4, '2026-08-06', 'em_andamento'),
  (33, 33, 1, 4, '2026-08-08', 'confirmada'),
  (34, 34, 3, 4, '2026-08-09', 'em_andamento'),
  (35, 35, 4, 4, '2026-08-09', 'em_andamento'),
  (36, 36, 5, 4, '2026-08-10', 'em_andamento');
