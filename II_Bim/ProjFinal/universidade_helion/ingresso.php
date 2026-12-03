<?php
/**
 * ingresso.php: Ingresso na Universidade
 * Explica quem pode ingressar, como funciona o processo e o período de
 * inscrições (vindo do banco). O formulário de candidatura fica em cadastro.php.
 */
require_once __DIR__ . '/includes/funcoes.php';
require_once __DIR__ . '/config/conexao.php';

$cicloInscricao = null;

try {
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
    error_log('ingresso.php: ' . $e->getMessage());
}

$tituloPagina = 'Ingresso';
$paginaAtiva  = 'ingresso';
require_once __DIR__ . '/includes/header.php';
?>

<section class="pagina-topo">
  <div class="container">
    <h1>Ingresso na Universidade</h1>
    <p class="lead">Para ser um Aspirante Solar basta ter sido escolhido pelos deuses, ou ter escolhido a luz.</p>
  </div>
</section>

<section class="secao">
  <div class="container duas-colunas">
    <div>
      <h2>Quem pode ser um Aspirante Solar</h2>
      <p>A universidade recebe quem deseja aprender a conduzir as forças solares, de qualquer origem:</p>
      <ul class="lista-ornada">
        <li>Divindades em formação, de qualquer panteão.</li>
        <li>Semideuses e semideusas.</li>
        <li>Entidades celestiais.</li>
        <li>Mortais escolhidos pelos deuses.</li>
      </ul>
      <p>Você informa seu nome, sua data de nascimento ou surgimento, sua espécie ou natureza celestial, seu panteão ou reino de origem, um e-mail, uma senha e a Ordem Solar que pretende cursar.</p>
    </div>

    <div class="moldura">
      <h2>Inscrições</h2>
<?php if ($cicloInscricao): ?>
      <p><strong>Inscrições abertas</strong> para o <?= e($cicloInscricao['nome']) ?>, com início em <?= e(formatar_data($cicloInscricao['data_inicio'])) ?>.</p>
<?php else: ?>
      <p>No momento não há um novo ciclo com inscrições abertas. Volte em breve para saber quando elas começam.</p>
<?php endif; ?>
      <div class="grupo-botoes">
        <a class="btn btn-ouro" href="<?= e(url('cadastro.php')) ?>">Candidatar-me</a>
        <a class="btn" href="<?= e(url('ordens.php')) ?>">Ver as Ordens</a>
      </div>
    </div>
  </div>
</section>

<section class="secao secao-clara">
  <div class="container">
    <h2 class="texto-centro">Do portal ao primeiro ciclo</h2>
    <div class="divisor" role="presentation"></div>
    <ol class="passos" style="max-width:40rem;margin-inline:auto">
      <li>
        <h3>Candidatura</h3>
        <p>Você preenche o formulário de ingresso e cria sua conta de Aspirante Solar.</p>
      </li>
      <li>
        <h3>Análise do Conselho</h3>
        <p>O Conselho Supremo consulta o seu registro e aprova ou atualiza a sua situação.</p>
      </li>
      <li>
        <h3>Vínculo a uma Ordem Solar</h3>
        <p>Com a aprovação, sua matrícula é registrada na Ordem escolhida, no ciclo correspondente.</p>
      </li>
      <li>
        <h3>Início da formação</h3>
        <p>Você acompanha sua formação, seus saberes e a situação das suas matrículas.</p>
      </li>
    </ol>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
