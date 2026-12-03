<?php
/**
 * painel/index.php: Visão Geral do Portal Divino
 * Resumo da universidade: contadores, ciclo ativo e ocupação das Ordens.
 */
require_once __DIR__ . '/../includes/verificacao.php';
require_once __DIR__ . '/../config/conexao.php';

$totais = [];
$cicloAtivo = null;
$ordens = [];
$erroDados = false;

try {
    // Contadores (uma consulta, vários subselects)
    $st = $pdo->prepare(
        "SELECT (SELECT COUNT(*) FROM aspirantes)            AS aspirantes,
                (SELECT COUNT(*) FROM divindades)            AS divindades,
                (SELECT COUNT(*) FROM ordens_solares)        AS ordens,
                (SELECT COUNT(*) FROM saberes_solares)       AS saberes,
                (SELECT COUNT(*) FROM matriculas_celestiais) AS matriculas"
    );
    $st->execute();
    $totais = $st->fetch();

    // Ciclo Solar atualmente ativo
    $st = $pdo->prepare(
        "SELECT nome, data_inicio, data_fim
           FROM ciclos_solares
          WHERE status = :status
          ORDER BY data_inicio DESC
          LIMIT 1"
    );
    $st->bindValue(':status', 'ativo');
    $st->execute();
    $cicloAtivo = $st->fetch() ?: null;

    // Ocupação de cada Ordem: matrículas ativas em relação ao limite
    $st = $pdo->prepare(
        "SELECT o.id, o.nome, o.limite_aspirantes, o.status,
                (SELECT COUNT(*)
                   FROM matriculas_celestiais m
                  WHERE m.ordem_solar_id = o.id
                    AND m.status IN ('pendente', 'confirmada', 'em_andamento')) AS ocupacao
           FROM ordens_solares o
          ORDER BY o.nome"
    );
    $st->execute();
    $ordens = $st->fetchAll();
} catch (PDOException $e) {
    error_log('painel/index.php: ' . $e->getMessage());
    $erroDados = true;
}

$areaPainel   = true;
$tituloPagina = 'Visão Geral';
$paginaAtiva  = 'painel';
require_once __DIR__ . '/../includes/header.php';
?>

<header class="painel-topo">
  <div>
    <h1>Visão Geral</h1>
    <p>Resumo da Universidade Solar de Hélion.</p>
  </div>
  <a class="btn btn-ouro" href="<?= e(url('painel/dashboard.php')) ?>">Abrir dashboard</a>
</header>

<?php if ($erroDados): ?>
  <div class="alerta alerta-erro">Não foi possível carregar o resumo agora. Tente novamente em instantes.</div>

<?php else: ?>
  <div class="contadores">
    <div class="contador"><span class="contador-valor"><?= (int) $totais['aspirantes'] ?></span><span class="contador-rotulo">Aspirantes Solares</span></div>
    <div class="contador"><span class="contador-valor"><?= (int) $totais['divindades'] ?></span><span class="contador-rotulo">Divindades Docentes</span></div>
    <div class="contador"><span class="contador-valor"><?= (int) $totais['ordens'] ?></span><span class="contador-rotulo">Ordens Solares</span></div>
    <div class="contador"><span class="contador-valor"><?= (int) $totais['saberes'] ?></span><span class="contador-rotulo">Saberes Solares</span></div>
    <div class="contador"><span class="contador-valor"><?= (int) $totais['matriculas'] ?></span><span class="contador-rotulo">Matrículas Celestiais</span></div>
  </div>

  <div class="destaque-painel">
    <h2>Ciclo Solar ativo</h2>
<?php if ($cicloAtivo): ?>
    <p><?= e($cicloAtivo['nome']) ?>, de <?= e(formatar_data($cicloAtivo['data_inicio'])) ?> a <?= e(formatar_data($cicloAtivo['data_fim'])) ?>.</p>
<?php else: ?>
    <p>Nenhum ciclo está ativo no momento.</p>
<?php endif; ?>
  </div>

  <h2 class="painel-subtitulo">Ocupação das Ordens</h2>
<?php if (!$ordens): ?>
  <div class="vazio">
    <p>Ainda não há Ordens Solares cadastradas.</p>
    <a class="btn" href="<?= e(url('painel/ordens/cadastrar.php')) ?>">Cadastrar a primeira Ordem</a>
  </div>
<?php else: ?>
  <div class="tabela-envoltorio">
    <table class="tabela">
      <caption class="visualmente-oculto">Ocupação das Ordens Solares</caption>
      <thead>
        <tr>
          <th>Ordem</th>
          <th>Matrículas ativas</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($ordens as $o): ?>
          <?php $percentual = $o['limite_aspirantes'] > 0 ? min(100, (int) round($o['ocupacao'] / $o['limite_aspirantes'] * 100)) : 0; ?>
          <tr>
            <td><?= e($o['nome']) ?></td>
            <td>
              <?= (int) $o['ocupacao'] ?> de <?= (int) $o['limite_aspirantes'] ?>
              <span class="ocupacao" style="--p:<?= $percentual ?>%"><span></span></span>
            </td>
            <td><span class="selo selo-<?= e($o['status']) ?>"><?= e(rotulo(STATUS_ORDEM, $o['status'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

  <h2 class="painel-subtitulo">Atalhos</h2>
  <div class="grupo-botoes">
    <a class="btn btn-ouro" href="<?= e(url('painel/aspirantes/cadastrar.php')) ?>">Cadastrar aspirante</a>
    <a class="btn" href="<?= e(url('painel/ordens/cadastrar.php')) ?>">Cadastrar Ordem</a>
    <a class="btn" href="<?= e(url('painel/aspirantes/listar.php')) ?>">Ver aspirantes</a>
    <a class="btn" href="<?= e(url('painel/ordens/listar.php')) ?>">Ver Ordens</a>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
