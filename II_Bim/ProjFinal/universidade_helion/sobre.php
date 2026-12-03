<?php
/**
 * sobre.php: A Origem de Hélion (página institucional)
 * História, reino, objetivos, missão, visão, valores, Conselho Supremo,
 * estrutura, curiosidades e a linha do tempo dos ciclos (dados do banco).
 */
require_once __DIR__ . '/includes/funcoes.php';
require_once __DIR__ . '/config/conexao.php';

$ciclos = [];
$erroDados = false;

try {
    $st = $pdo->prepare(
        "SELECT nome, data_inicio, data_fim, descricao, status
           FROM ciclos_solares
          ORDER BY data_inicio"
    );
    $st->execute();
    $ciclos = $st->fetchAll();
} catch (PDOException $e) {
    error_log('sobre.php: ' . $e->getMessage());
    $erroDados = true;
}

$tituloPagina = 'A Origem de Hélion';
$paginaAtiva  = 'sobre';
require_once __DIR__ . '/includes/header.php';
?>

<section class="pagina-topo">
  <div class="container">
    <h1>A Origem de Hélion</h1>
    <p class="lead">Como um pacto entre divindades solares deu origem a uma universidade.</p>
  </div>
</section>

<!-- História e reino -->
<section class="secao">
  <div class="container duas-colunas">
    <div>
      <h2>A fundação</h2>
      <p>Antes da universidade, o conhecimento dos deuses vivia espalhado: guardado em templos isolados, transmitido apenas entre iguais e esquecido sempre que um panteão perdia seus fiéis.</p>
      <p>No Ano 0 da Era Solar, as antigas divindades solares de vários panteões cruzaram seus caminhos no horizonte de Hélion e fizeram um pacto: reunir tudo o que sabiam em um só lugar, para que nada se perdesse e tudo pudesse ser ensinado.</p>
      <p>Do pacto nasceu a Universidade Solar de Hélion. Seu primeiro salão foi erguido com a luz do primeiro amanhecer do reino, e dizem que nenhuma de suas lamparinas precisou ser acesa desde então.</p>
    </div>
    <div>
      <h2>O Reino Celestial de Hélion</h2>
      <p>Hélion é uma dimensão iluminada por um sol eterno. Lá não existe noite, apenas horizonte, e o tempo é medido em ciclos solares, não em horas.</p>
      <p>O reino é cercado por três limites que dão nome às Ordens: o Zênite, onde o sol brilha mais forte, o Eclipse, onde a luz encontra a sombra, e o Alvorecer, de onde vem toda renovação.</p>
    </div>
  </div>
</section>

<!-- Objetivos, missão e visão -->
<section class="secao secao-clara">
  <div class="container">
    <div class="duas-colunas">
      <div>
        <h2>Objetivos da instituição</h2>
        <ul class="lista-ornada">
          <li>Preservar os conhecimentos divinos de todos os panteões.</li>
          <li>Formar novas divindades e entidades capazes de proteger seus reinos.</li>
          <li>Manter o equilíbrio entre a luz e a escuridão.</li>
          <li>Acolher mortais escolhidos e prepará-los para o que os aguarda.</li>
        </ul>
      </div>
      <div>
        <h2>Missão e visão</h2>
        <h3>Missão</h3>
        <p>Preservar o saber divino e formar seres capazes de dominar as forças solares com sabedoria, equilíbrio e responsabilidade.</p>
        <h3>Visão</h3>
        <p>Ser a referência de todos os reinos na formação de quem governa, protege e renova o cosmos.</p>
      </div>
    </div>
  </div>
</section>

<!-- Valores -->
<section class="secao">
  <div class="container">
    <h2 class="texto-centro">Valores fundamentais</h2>
    <div class="divisor" role="presentation"></div>
    <div class="valores">
      <div><h3>Sabedoria</h3><p>Conhecer antes de agir.</p></div>
      <div><h3>Equilíbrio</h3><p>A luz e a sombra se completam.</p></div>
      <div><h3>Justiça</h3><p>Poder sem justiça apaga o próprio sol.</p></div>
      <div><h3>Poder</h3><p>Força é responsabilidade, não privilégio.</p></div>
      <div><h3>Iluminação</h3><p>Ensinar é acender uma luz em outro ser.</p></div>
    </div>
  </div>
</section>

<!-- Conselho Supremo Solar -->
<section class="secao secao-escura">
  <div class="container">
    <h2 class="texto-centro">Conselho Supremo Solar</h2>
    <div class="divisor" role="presentation"></div>
    <p class="texto-centro">O Conselho dirige a universidade, aprova as candidaturas e zela pelos ciclos.</p>
    <div class="grade" style="margin-top:2rem">
      <article class="card">
        <h3>Rá</h3>
        <p class="card-meta">Presidente do Conselho</p>
        <p>Criador da Luz Primordial. Preside as decisões e abre cada ciclo solar.</p>
      </article>
      <article class="card">
        <h3>Hélio</h3>
        <p class="card-meta">Guardião dos Ciclos</p>
        <p>Guardião do Sol. Define o início e o encerramento de cada ciclo.</p>
      </article>
      <article class="card">
        <h3>Amaterasu</h3>
        <p class="card-meta">Guardiã do Alvorecer</p>
        <p>Responsável pelas candidaturas e pelo acolhimento dos novos aspirantes.</p>
      </article>
      <article class="card">
        <h3>Sól</h3>
        <p class="card-meta">Condutora do Eclipse</p>
        <p>Cuida do equilíbrio entre as Ordens e da justiça nos casos de disputa.</p>
      </article>
    </div>
  </div>
</section>

<!-- Estrutura e curiosidades -->
<section class="secao">
  <div class="container duas-colunas">
    <div>
      <h2>Estrutura</h2>
      <div class="valores">
        <div><h3>Salão do Zênite</h3><p>Cerimônias e aulas magnas.</p></div>
        <div><h3>Observatório Celestial</h3><p>Estudo dos astros e dos ciclos.</p></div>
        <div><h3>Jardim das Chamas</h3><p>Prática do fogo sagrado.</p></div>
        <div><h3>Biblioteca dos Panteões</h3><p>Arquivo de todos os saberes.</p></div>
      </div>
    </div>
    <div class="moldura">
      <h2>Curiosidades</h2>
      <ul class="lista-ornada">
        <li>Os sinos da universidade não marcam as horas: só tocam durante os eclipses.</li>
        <li>Os livros da biblioteca precisam ser devolvidos antes do próximo alvorecer.</li>
        <li>A Ordem do Eclipse exige que cada aspirante aprenda a conviver com a própria sombra.</li>
      </ul>
    </div>
  </div>
</section>

<!-- Linha do tempo (dados do banco) -->
<section class="secao secao-clara">
  <div class="container">
    <h2 class="texto-centro">Os ciclos da Era Solar</h2>
    <div class="divisor" role="presentation"></div>

<?php if ($erroDados): ?>
    <div class="alerta alerta-aviso">Não foi possível carregar os ciclos agora.</div>
<?php elseif ($ciclos): ?>
    <ol class="linha-tempo" style="max-width:40rem;margin-inline:auto">
<?php foreach ($ciclos as $c): ?>
      <li>
        <strong><?= e($c['nome']) ?></strong>
        <small>
          <?= e(formatar_data($c['data_inicio'])) ?> a <?= e(formatar_data($c['data_fim'])) ?>
          <span class="selo selo-<?= e($c['status']) ?>"><?= e(rotulo(STATUS_CICLO, $c['status'])) ?></span>
        </small>
<?php if (!empty($c['descricao'])): ?>
        <p><?= e($c['descricao']) ?></p>
<?php endif; ?>
      </li>
<?php endforeach; ?>
    </ol>
<?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
