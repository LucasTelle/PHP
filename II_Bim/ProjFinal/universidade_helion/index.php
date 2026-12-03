<?php
/**
 * index.php: Portal Solar (página inicial)
 * Apresenta a universidade: nome, slogan, tema, principais Ordens (do banco),
 * diferenciais, divindades docentes (do banco) e informações de inscrição.
 */
require_once __DIR__ . '/includes/funcoes.php';
require_once __DIR__ . '/config/conexao.php';

$ordens = [];
$divindades = [];
$cicloInscricao = null;
$erroDados = false;

try {
    // Três Ordens Solares ativas, com o nome da divindade responsável
    $st = $pdo->prepare(
        "SELECT o.id, o.nome, o.especializacao, o.descricao, o.duracao_ciclos, d.nome AS divindade
           FROM ordens_solares o
           JOIN divindades d ON d.id = o.divindade_responsavel_id
          WHERE o.status = :status
          ORDER BY o.id
          LIMIT 3"
    );
    $st->bindValue(':status', 'ativa');
    $st->execute();
    $ordens = $st->fetchAll();

    // Quatro divindades docentes ativas
    $st = $pdo->prepare(
        "SELECT nome, titulo_divino, panteao_origem, dominio
           FROM divindades
          WHERE status = :status
          ORDER BY id
          LIMIT 4"
    );
    $st->bindValue(':status', 'ativa');
    $st->execute();
    $divindades = $st->fetchAll();

    // Próximo ciclo com inscrições (o primeiro ciclo planejado)
    $st = $pdo->prepare(
        "SELECT nome, data_inicio
           FROM ciclos_solares
          WHERE status = :status
          ORDER BY data_inicio
          LIMIT 1"
    );
    $st->bindValue(':status', 'planejado');
    $st->execute();
    $cicloInscricao = $st->fetch() ?: null;
} catch (PDOException $e) {
    error_log('index.php: ' . $e->getMessage());
    $erroDados = true;
}

$tituloPagina = '';
$paginaAtiva  = 'inicio';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="container">
    <h1>Universidade Solar de Hélion</h1>
    <p class="hero-slogan">O conhecimento é a luz que jamais se apaga.</p>
    <p>Uma universidade celestial, iluminada por um sol eterno, onde divindades, semideuses e mortais escolhidos aprendem a conduzir as forças do cosmos.</p>
    <div class="hero-acoes">
      <a class="btn btn-ouro" href="<?= e(url('ingresso.php')) ?>">Ingressar como aspirante</a>
      <a class="btn btn-claro" href="<?= e(url('ordens.php')) ?>">Conhecer as Ordens</a>
    </div>
  </div>
</section>

<!-- Tema e identidade -->
<section class="secao">
  <div class="container duas-colunas">
    <div>
      <h2>Mitologia solar, ensinada por quem a viveu</h2>
      <p>O tema da Universidade Solar de Hélion é a mitologia solar. Aqui, o Sol deixou de ser apenas um símbolo: é o centro de um reino inteiro, o Reino Celestial de Hélion, e a fonte de todo o conhecimento ensinado.</p>
      <p>Seus professores são deuses milenares de vários panteões. Seus estudantes são aspirantes à divindade. E o objetivo é um só: formar quem seja capaz de proteger seus reinos e manter o equilíbrio entre a luz e a escuridão.</p>
      <p><a href="<?= e(url('sobre.php')) ?>">Conheça a origem de Hélion</a></p>
    </div>
    <div class="moldura">
      <h3>Ficha da instituição</h3>
      <dl class="ficha">
        <dt>Nome</dt><dd>Universidade Solar de Hélion</dd>
        <dt>Sigla</dt><dd>USH</dd>
        <dt>Lema</dt><dd>O conhecimento é a luz que jamais se apaga.</dd>
        <dt>Fundação</dt><dd>Ano 0 da Era Solar</dd>
        <dt>Localização</dt><dd>Reino Celestial de Hélion</dd>
        <dt>Direção</dt><dd>Conselho Supremo Solar</dd>
      </dl>
    </div>
  </div>
</section>

<!-- Principais Ordens (dados do banco) -->
<section class="secao secao-clara">
  <div class="container">
    <h2 class="texto-centro">Principais Ordens Solares</h2>
    <div class="divisor" role="presentation"></div>

<?php if ($erroDados): ?>
    <div class="alerta alerta-aviso">Não foi possível carregar as Ordens Solares agora. Tente novamente em instantes.</div>
<?php elseif (!$ordens): ?>
    <div class="alerta alerta-aviso">Nenhuma Ordem Solar está disponível no momento.</div>
<?php else: ?>
    <div class="grade grade-3">
<?php foreach ($ordens as $o): ?>
      <article class="card">
        <h3><?= e($o['nome']) ?></h3>
        <p class="card-meta"><?= e($o['especializacao']) ?>, <?= e(plural((int) $o['duracao_ciclos'], 'ciclo solar', 'ciclos solares')) ?></p>
        <p><?= e($o['descricao']) ?></p>
        <div class="card-rodape">
          <p class="card-meta">Responsável: <?= e($o['divindade']) ?></p>
          <a href="<?= e(url('ordens.php#ordem-' . (int) $o['id'])) ?>">Ver a Ordem</a>
        </div>
      </article>
<?php endforeach; ?>
    </div>
    <p class="texto-centro" style="margin-top:2rem">
      <a class="btn" href="<?= e(url('ordens.php')) ?>">Ver todas as Ordens</a>
    </p>
<?php endif; ?>
  </div>
</section>

<!-- Diferenciais -->
<section class="secao secao-escura">
  <div class="container">
    <h2 class="texto-centro">Por que estudar em Hélion</h2>
    <div class="divisor" role="presentation"></div>
    <div class="grade grade-3">
      <article class="card">
        <h3>Professores que são deuses</h3>
        <p>As aulas são conduzidas por divindades milenares, que ensinam o que viveram e não apenas o que leram.</p>
      </article>
      <article class="card">
        <h3>Panteões em diálogo</h3>
        <p>Gregos, egípcios, hindus, nórdicos e outros ensinam lado a lado, e cada saber é visto por mais de uma tradição.</p>
      </article>
      <article class="card">
        <h3>Formações por vocação</h3>
        <p>Cada Ordem Solar reúne os saberes de um domínio da luz, do fogo sagrado à arte de governar reinos.</p>
      </article>
      <article class="card">
        <h3>Um sol que não se põe</h3>
        <p>Em Hélion não há noite. O tempo é contado em ciclos solares, e o estudo acompanha o ritmo do sol.</p>
      </article>
      <article class="card">
        <h3>Mortais escolhidos são bem-vindos</h3>
        <p>Ser divino não é pré-requisito. Quem foi escolhido pelos deuses encontra aqui o preparo para o que vem pela frente.</p>
      </article>
      <article class="card">
        <h3>Uma história que não se apaga</h3>
        <p>Cada matrícula e cada ciclo ficam registrados, para que a trajetória de cada aspirante seja preservada.</p>
      </article>
    </div>
  </div>
</section>

<!-- Corpo docente em destaque (dados do banco) -->
<section class="secao">
  <div class="container">
    <h2 class="texto-centro">Divindades Docentes</h2>
    <div class="divisor" role="presentation"></div>

<?php if ($erroDados): ?>
    <div class="alerta alerta-aviso">Não foi possível carregar o corpo docente agora.</div>
<?php elseif ($divindades): ?>
    <div class="grade">
<?php foreach ($divindades as $d): ?>
      <article class="card">
        <h3><?= e($d['nome']) ?></h3>
        <p class="card-meta"><?= e($d['titulo_divino']) ?></p>
        <p>Domínio: <?= e($d['dominio']) ?></p>
        <div class="card-rodape"><p class="card-meta"><?= e($d['panteao_origem']) ?></p></div>
      </article>
<?php endforeach; ?>
    </div>
    <p class="texto-centro" style="margin-top:2rem">
      <a class="btn" href="<?= e(url('panteao.php')) ?>">Conhecer o Panteão Docente</a>
    </p>
<?php endif; ?>
  </div>
</section>

<!-- Conselho e inscrições -->
<section class="secao secao-clara">
  <div class="container duas-colunas">
    <div class="moldura">
      <h2>Mensagem do Conselho Supremo Solar</h2>
      <p>Aspirantes, a luz que vocês procuram não pertence a um único panteão, nem a um único reino. Ela pertence a quem se dispõe a carregá-la com responsabilidade.</p>
      <p>Entrem em Hélion com humildade e saiam dela com sabedoria. O sol espera por vocês.</p>
      <p class="card-meta">Conselho Supremo Solar</p>
    </div>
    <div class="moldura">
      <h2>Inscrições</h2>
<?php if ($cicloInscricao): ?>
      <p><strong>Inscrições abertas</strong> para o <?= e($cicloInscricao['nome']) ?>, com início em <?= e(formatar_data($cicloInscricao['data_inicio'])) ?>.</p>
<?php else: ?>
      <p>No momento não há um novo ciclo com inscrições abertas. Acompanhe esta página para saber quando elas começam.</p>
<?php endif; ?>
      <p>A candidatura leva poucos minutos e é analisada pelo Conselho Supremo.</p>
      <div class="grupo-botoes">
        <a class="btn btn-ouro" href="<?= e(url('cadastro.php')) ?>">Candidatar-me</a>
        <a class="btn" href="<?= e(url('ingresso.php')) ?>">Como funciona</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
