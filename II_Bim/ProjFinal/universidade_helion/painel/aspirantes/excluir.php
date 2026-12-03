<?php
/**
 * painel/aspirantes/excluir.php: exclusão de um Aspirante Solar (DELETE)
 * Abrir esta página (GET) apenas MOSTRA a confirmação. O DELETE só acontece
 * quando o formulário de confirmação é enviado (POST).
 */
require_once __DIR__ . '/../../includes/verificacao.php';
require_once __DIR__ . '/../../config/conexao.php';

$urlLista = url('painel/aspirantes/listar.php');

// ---------- 1. Identifica o registro pelo ID ----------
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    definir_mensagem('erro', 'Aspirante inválido.');
    redirecionar($urlLista);
}

$erro = '';

try {
    // ---------- 2. Busca o registro e conta as matrículas dele ----------
    $st = $pdo->prepare(
        "SELECT a.id, a.usuario_id, a.nome, a.email, a.status, o.nome AS ordem_nome
           FROM aspirantes a
           JOIN ordens_solares o ON o.id = a.ordem_solar_id
          WHERE a.id = :id"
    );
    $st->bindValue(':id', $id, PDO::PARAM_INT);
    $st->execute();
    $aspirante = $st->fetch();

    if ($aspirante === false) {
        definir_mensagem('erro', 'Aspirante não encontrado. Ele pode já ter sido excluído.');
        redirecionar($urlLista);
    }

    $st = $pdo->prepare("SELECT COUNT(*) FROM matriculas_celestiais WHERE aspirante_id = :id");
    $st->bindValue(':id', $id, PDO::PARAM_INT);
    $st->execute();
    $totalMatriculas = (int) $st->fetchColumn();
} catch (PDOException $e) {
    error_log('aspirantes/excluir.php: ' . $e->getMessage());
    definir_mensagem('erro', 'Não foi possível carregar o aspirante agora. Tente novamente em instantes.');
    redirecionar($urlLista);
}

// ---------- 3. Confirmado (POST): executa o DELETE ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_valido()) {
    $erro = MSG_CSRF;
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        $st = $pdo->prepare("DELETE FROM aspirantes WHERE id = :id");
        $st->bindValue(':id', $id, PDO::PARAM_INT);
        $st->execute();

        // A conta de acesso criada na candidatura não faz sentido sem o aspirante
        if ($aspirante['usuario_id'] !== null) {
            $st = $pdo->prepare("DELETE FROM usuarios WHERE id = :usuario_id AND perfil = :perfil");
            $st->bindValue(':usuario_id', (int) $aspirante['usuario_id'], PDO::PARAM_INT);
            $st->bindValue(':perfil', 'aspirante');
            $st->execute();
        }

        $pdo->commit();

        definir_mensagem('sucesso', 'Aspirante excluído com sucesso.');
        redirecionar($urlLista);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (($e->errorInfo[1] ?? 0) === 1451) {
            // Chave estrangeira: ainda existem matrículas ligadas a este aspirante
            $erro = 'Este aspirante possui matrículas e não pode ser excluído. Remova ou cancele as matrículas antes.';
        } else {
            error_log('aspirantes/excluir.php: ' . $e->getMessage());
            $erro = 'Não foi possível excluir o aspirante agora. Tente novamente em instantes.';
        }
    }
}

$areaPainel   = true;
$tituloPagina = 'Excluir aspirante';
$paginaAtiva  = 'aspirantes';
require_once __DIR__ . '/../../includes/header.php';
?>

<header class="painel-topo">
  <div>
    <h1>Excluir aspirante</h1>
  </div>
</header>

<?php if ($erro !== ''): ?>
  <div class="alerta alerta-erro"><?= e($erro) ?></div>
<?php endif; ?>

<div class="moldura confirmacao">
  <h2>Excluir este aspirante?</h2>

  <dl>
    <dt>Nome</dt><dd><?= e($aspirante['nome']) ?></dd>
    <dt>E-mail</dt><dd><?= e($aspirante['email']) ?></dd>
    <dt>Ordem Solar</dt><dd><?= e($aspirante['ordem_nome']) ?></dd>
    <dt>Status</dt><dd><?= e(rotulo(STATUS_ASPIRANTE, $aspirante['status'])) ?></dd>
  </dl>

<?php if ($totalMatriculas > 0): ?>
  <div class="alerta alerta-aviso">
    Este aspirante possui <?= e(plural($totalMatriculas, 'matrícula', 'matrículas')) ?> e não pode ser excluído enquanto elas existirem.
  </div>
  <div class="formulario-acoes">
    <a class="btn" href="<?= e($urlLista) ?>">Voltar para a lista</a>
  </div>

<?php else: ?>
  <p>Esta ação não pode ser desfeita.<?= $aspirante['usuario_id'] !== null ? ' A conta de acesso deste aspirante também será removida.' : '' ?></p>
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
