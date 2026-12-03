<?php
/**
 * ordens.php: Ordens Solares
 * Lista as Ordens ativas, com a divindade responsável, a duração, as vagas
 * e os saberes de cada uma (tudo vindo do banco).
 */
require_once __DIR__ . '/includes/funcoes.php';
require_once __DIR__ . '/config/conexao.php';

$ordens = [];
$saberesPorOrdem = [];
$erroDados = false;

try {
    // Ordens ativas, com a divindade responsável
    $st = $pdo->prepare(
        "SELECT o.id, o.nome, o.especializacao, o.descricao, o.duracao_ciclos,
                o.limite_aspirantes, d.nome AS divindade_nome, d.titulo_divino
           FROM ordens_solares o
           JOIN divindades d ON d.id = o.divindade_responsavel_id
          WHERE o.status = :status
          ORDER BY o.nome"
    );
    $st->bindValue(':status', 'ativa');
    $st->execute();
    $ordens = $st->fetchAll();

    // Saberes ativos de todas as Ordens, com o docente de cada um
    $st = $pdo->prepare(
        "SELECT s.ordem_solar_id, s.nome, s.carga_horaria, s.nivel_dificuldade, d.nome AS docente
           FROM saberes_solares s
           JOIN divindades d ON d.id = s.divindade_id
          WHERE s.status = :status
          ORDER BY s.nome"
    );
    $st->bindValue(':status', 'ativo');
    $st->execute();
    foreach ($st->fetchAll() as $saber) {
        $saberesPorOrdem[(int) $saber['ordem_solar_id']][] = $saber;
    }
} catch (PDOException $e) {
    error_log('ordens.php: ' . $e->getMessage());
    $erroDados = true;
}

$tituloPagina = 'Ordens Solares';
$paginaAtiva  = 'ordens';
require_once __DIR__ . '/includes/header.php';
?>

<section class="pagina-topo">
  <div class="container">
    <h1>Ordens Solares</h1>
    <p class="lead">Cada Ordem é um caminho de formação ligado a um domínio da luz. Escolha o seu.</p>
  </div>
</section>

<section class="secao">
  <div class="container">
<?php if ($erroDados): ?>
    <div class="alerta alerta-aviso">Não foi possível carregar as Ordens Solares agora. Tente novamente em instantes.</div>
<?php elseif (!$ordens): ?>
    <div class="alerta alerta-aviso">Nenhuma Ordem Solar está disponível no momento.</div>
<?php else: ?>
<?php foreach ($ordens as $o): ?>
<?php $saberes = $saberesPorOrdem[(int) $o['id']] ?? []; ?>
    <article class="ordem" id="ordem-<?= (int) $o['id'] ?>">
      <div>
        <h2><?= e($o['nome']) ?></h2>
        <p class="card-meta"><?= e($o['especializacao']) ?></p>
        <p><?= e($o['descricao']) ?></p>
        <dl class="ficha">
          <dt>Duração</dt><dd><?= e(plural((int) $o['duracao_ciclos'], 'ciclo solar', 'ciclos solares')) ?></dd>
          <dt>Responsável</dt><dd><?= e($o['divindade_nome']) ?>, <?= e($o['titulo_divino']) ?></dd>
          <dt>Vagas</dt><dd><?= e(plural((int) $o['limite_aspirantes'], 'aspirante', 'aspirantes')) ?></dd>
          <dt>Saberes</dt><dd><?= e(plural(count($saberes), 'disciplina', 'disciplinas')) ?></dd>
        </dl>
        <a class="btn btn-ouro btn-sm" href="<?= e(url('cadastro.php')) ?>">Candidatar-me</a>
      </div>

      <div>
        <h3>Saberes da Ordem</h3>
<?php if ($saberes): ?>
        <ul class="saberes">
<?php foreach ($saberes as $s): ?>
          <li>
            <strong><?= e($s['nome']) ?></strong>
            <small><?= e(rotulo(NIVEIS_SABER, $s['nivel_dificuldade'])) ?>, <?= (int) $s['carga_horaria'] ?> h, com <?= e($s['docente']) ?></small>
          </li>
<?php endforeach; ?>
        </ul>
<?php else: ?>
        <p>Os saberes desta Ordem ainda serão anunciados.</p>
<?php endif; ?>
      </div>
    </article>
<?php endforeach; ?>
<?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
