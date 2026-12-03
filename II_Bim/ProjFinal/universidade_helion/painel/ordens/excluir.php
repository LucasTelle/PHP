<?php
/**
 * painel/ordens/excluir.php: exclusão de uma Ordem Solar (DELETE)
 * Abrir esta página (GET) apenas MOSTRA a confirmação. O DELETE só acontece
 * quando o formulário de confirmação é enviado (POST).
 *
 * Regra de negócio: uma Ordem com aspirantes, saberes ou matrículas não pode
 * ser excluída. Para sair de circulação sem apagar o histórico, mude o status
 * dela para "Inativa" na edição.
 */
require_once __DIR__ . '/../../includes/verificacao.php';
require_once __DIR__ . '/../../config/conexao.php';

$urlLista = url('painel/ordens/listar.php');

// ---------- 1. Identifica o registro pelo ID ----------
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    definir_mensagem('erro', 'Ordem inválida.');
    redirecionar($urlLista);
}

$erro = '';

try {
    // ---------- 2. Busca a Ordem e conta o que está ligado a ela ----------
    $st = $pdo->prepare(
        "SELECT o.id, o.nome, o.especializacao, o.status, d.nome AS divindade_nome
           FROM ordens_solares o
           JOIN divindades d ON d.id = o.divindade_responsavel_id
          WHERE o.id = :id"
    );
    $st->bindValue(':id', $id, PDO::PARAM_INT);
    $st->execute();
    $ordem = $st->fetch();

    if ($ordem === false) {
        definir_mensagem('erro', 'Ordem não encontrada. Ela pode já ter sido excluída.');
        redirecionar($urlLista);
    }

    $st = $pdo->prepare(
        "SELECT (SELECT COUNT(*) FROM aspirantes            WHERE ordem_solar_id = :id_aspirantes)  AS aspirantes,
                (SELECT COUNT(*) FROM saberes_solares       WHERE ordem_solar_id = :id_saberes)     AS saberes,
                (SELECT COUNT(*) FROM matriculas_celestiais WHERE ordem_solar_id = :id_matriculas)  AS matriculas"
    );
    $st->bindValue(':id_aspirantes', $id, PDO::PARAM_INT);
    $st->bindValue(':id_saberes', $id, PDO::PARAM_INT);
    $st->bindValue(':id_matriculas', $id, PDO::PARAM_INT);
    $st->execute();
    $vinculos = $st->fetch();
} catch (PDOException $e) {
    error_log('ordens/excluir.php: ' . $e->getMessage());
    definir_mensagem('erro', 'Não foi possível carregar a Ordem agora. Tente novamente em instantes.');
    redirecionar($urlLista);
}

$temVinculos = ((int) $vinculos['aspirantes'] + (int) $vinculos['saberes'] + (int) $vinculos['matriculas']) > 0;

// ---------- 3. Confirmado (POST): executa o DELETE ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_valido()) {
    $erro = MSG_CSRF;
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $st = $pdo->prepare("DELETE FROM ordens_solares WHERE id = :id");
        $st->bindValue(':id', $id, PDO::PARAM_INT);
        $st->execute();

        definir_mensagem('sucesso', 'Ordem Solar excluída com sucesso.');
        redirecionar($urlLista);
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) === 1451) {
            // Chave estrangeira: ainda há registros ligados a esta Ordem
            $erro = 'Esta Ordem possui aspirantes, saberes ou matrículas e não pode ser excluída. Para retirá-la de circulação, mude o status dela para Inativa.';
        } else {
            error_log('ordens/excluir.php: ' . $e->getMessage());
            $erro = 'Não foi possível excluir a Ordem agora. Tente novamente em instantes.';
        }
    }
}

$areaPainel   = true;
$tituloPagina = 'Excluir Ordem';
$paginaAtiva  = 'ordens';
require_once __DIR__ . '/../../includes/header.php';
?>

<header class="painel-topo">
  <div>
    <h1>Excluir Ordem Solar</h1>
  </div>
</header>

<?php if ($erro !== ''): ?>
  <div class="alerta alerta-erro"><?= e($erro) ?></div>
<?php endif; ?>

<div class="moldura confirmacao">
  <h2>Excluir esta Ordem?</h2>

  <dl>
    <dt>Nome</dt><dd><?= e($ordem['nome']) ?></dd>
    <dt>Especialização</dt><dd><?= e($ordem['especializacao']) ?></dd>
    <dt>Divindade responsável</dt><dd><?= e($ordem['divindade_nome']) ?></dd>
    <dt>Status</dt><dd><?= e(rotulo(STATUS_ORDEM, $ordem['status'])) ?></dd>
  </dl>

<?php if ($temVinculos): ?>
  <div class="alerta alerta-aviso">
    Esta Ordem não pode ser excluída porque está ligada a
    <?= e(plural((int) $vinculos['aspirantes'], 'aspirante', 'aspirantes')) ?>,
    <?= e(plural((int) $vinculos['saberes'], 'saber', 'saberes')) ?> e
    <?= e(plural((int) $vinculos['matriculas'], 'matrícula', 'matrículas')) ?>.
    Para tirá-la de circulação, mude o status para Inativa na edição.
  </div>
  <div class="formulario-acoes">
    <a class="btn btn-ouro" href="<?= e(url('painel/ordens/editar.php?id=' . (int) $ordem['id'])) ?>">Editar a Ordem</a>
    <a class="btn" href="<?= e($urlLista) ?>">Voltar para a lista</a>
  </div>

<?php else: ?>
  <p>Esta ação não pode ser desfeita.</p>
  <form method="post">
    <?= csrf_campo() ?>
    <div class="formulario-acoes">
      <button class="btn btn-perigo" type="submit">Excluir definitivamente</button>
      <a class="btn" href="<?= e($urlLista) ?>">Cancelar</a>
    </div>
  </form>
<?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
