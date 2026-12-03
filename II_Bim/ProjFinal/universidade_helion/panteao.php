<?php
/**
 * panteao.php: Panteão Docente
 * Lista as divindades docentes ativas e os saberes que cada uma ministra.
 */
require_once __DIR__ . '/includes/funcoes.php';
require_once __DIR__ . '/config/conexao.php';

$divindades = [];
$saberesPorDivindade = [];
$erroDados = false;

try {
    $st = $pdo->prepare(
        "SELECT id, nome, titulo_divino, panteao_origem, dominio, especialidade
           FROM divindades
          WHERE status = :status
          ORDER BY nome"
    );
    $st->bindValue(':status', 'ativa');
    $st->execute();
    $divindades = $st->fetchAll();

    // Saberes ativos, agrupados pela divindade que os ministra
    $st = $pdo->prepare(
        "SELECT divindade_id, nome
           FROM saberes_solares
          WHERE status = :status
          ORDER BY nome"
    );
    $st->bindValue(':status', 'ativo');
    $st->execute();
    foreach ($st->fetchAll() as $saber) {
        $saberesPorDivindade[(int) $saber['divindade_id']][] = $saber['nome'];
    }
} catch (PDOException $e) {
    error_log('panteao.php: ' . $e->getMessage());
    $erroDados = true;
}

$tituloPagina = 'Panteão Docente';
$paginaAtiva  = 'panteao';
require_once __DIR__ . '/includes/header.php';
?>

<section class="pagina-topo">
  <div class="container">
    <h1>Panteão Docente</h1>
    <p class="lead">Divindades de vários panteões que ensinam em Hélion o que viveram.</p>
  </div>
</section>

<section class="secao">
  <div class="container">
    <h2 class="visualmente-oculto">Divindades docentes</h2>

<?php if ($erroDados): ?>
    <div class="alerta alerta-aviso">Não foi possível carregar o corpo docente agora. Tente novamente em instantes.</div>
<?php elseif (!$divindades): ?>
    <div class="alerta alerta-aviso">Nenhuma divindade docente está disponível no momento.</div>
<?php else: ?>
    <div class="grade grade-3">
<?php foreach ($divindades as $d): ?>
<?php $saberes = $saberesPorDivindade[(int) $d['id']] ?? []; ?>
      <article class="card">
        <h3><?= e($d['nome']) ?></h3>
        <p class="card-meta"><?= e($d['titulo_divino']) ?></p>
        <dl class="ficha">
          <dt>Origem</dt><dd><?= e($d['panteao_origem']) ?></dd>
          <dt>Domínio</dt><dd><?= e($d['dominio']) ?></dd>
          <dt>Especialidade</dt><dd><?= e($d['especialidade']) ?></dd>
        </dl>
<?php if ($saberes): ?>
        <h4>Saberes que ministra</h4>
        <ul class="chips">
<?php foreach ($saberes as $nomeSaber): ?>
          <li><?= e($nomeSaber) ?></li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
      </article>
<?php endforeach; ?>
    </div>
<?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
