<?php
/**
 * painel/ordens/editar.php: edição de uma Ordem Solar (UPDATE)
 * Fluxo: identifica o registro pelo ID, busca no banco, preenche o formulário,
 * valida os novos dados e executa o UPDATE.
 */
require_once __DIR__ . '/../../includes/verificacao.php';
require_once __DIR__ . '/../../config/conexao.php';
require_once __DIR__ . '/_formulario.php';

$urlLista = url('painel/ordens/listar.php');

// ---------- 1. Identifica o registro pelo ID ----------
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    definir_mensagem('erro', 'Ordem inválida.');
    redirecionar($urlLista);
}

$erros      = [];
$divindades = [];

try {
    // ---------- 2. Busca os dados atuais no banco ----------
    $st = $pdo->prepare(
        "SELECT id, nome, especializacao, descricao, duracao_ciclos,
                divindade_responsavel_id, limite_aspirantes, status
           FROM ordens_solares
          WHERE id = :id"
    );
    $st->bindValue(':id', $id, PDO::PARAM_INT);
    $st->execute();
    $atual = $st->fetch();

    if ($atual === false) {
        definir_mensagem('erro', 'Ordem não encontrada. Ela pode já ter sido excluída.');
        redirecionar($urlLista);
    }

    $divindades = carregar_divindades($pdo);
    $ocupacao   = ocupacao_da_ordem($pdo, $id);
} catch (PDOException $e) {
    error_log('ordens/editar.php: ' . $e->getMessage());
    definir_mensagem('erro', 'Não foi possível carregar a Ordem agora. Tente novamente em instantes.');
    redirecionar($urlLista);
}

// ---------- 3. Preenche o formulário com os dados do banco ----------
$dados = [
    'nome'                     => $atual['nome'],
    'especializacao'           => $atual['especializacao'],
    'descricao'                => $atual['descricao'],
    'duracao_ciclos'           => (string) $atual['duracao_ciclos'],
    'divindade_responsavel_id' => (string) $atual['divindade_responsavel_id'],
    'limite_aspirantes'        => (string) $atual['limite_aspirantes'],
    'status'                   => $atual['status'],
];

// ---------- 4. Ao enviar: valida e atualiza ----------
verificar_csrf($erros);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($erros['geral'])) {

    $dados = dados_ordem_do_post();

    try {
        $erros = validar_ordem($pdo, $dados, $divindades, $atual, $ocupacao);

        if (!$erros) {
            $st = $pdo->prepare(
                "UPDATE ordens_solares
                    SET nome = :nome,
                        especializacao = :especializacao,
                        descricao = :descricao,
                        duracao_ciclos = :duracao_ciclos,
                        divindade_responsavel_id = :divindade_responsavel_id,
                        limite_aspirantes = :limite_aspirantes,
                        status = :status
                  WHERE id = :id"
            );
            $st->bindValue(':nome', $dados['nome']);
            $st->bindValue(':especializacao', $dados['especializacao']);
            $st->bindValue(':descricao', $dados['descricao']);
            $st->bindValue(':duracao_ciclos', (int) $dados['duracao_ciclos'], PDO::PARAM_INT);
            $st->bindValue(':divindade_responsavel_id', (int) $dados['divindade_responsavel_id'], PDO::PARAM_INT);
            $st->bindValue(':limite_aspirantes', (int) $dados['limite_aspirantes'], PDO::PARAM_INT);
            $st->bindValue(':status', $dados['status']);
            $st->bindValue(':id', $id, PDO::PARAM_INT);
            $st->execute();

            definir_mensagem('sucesso', 'Ordem Solar atualizada com sucesso.');
            redirecionar($urlLista);
        }
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) === 1062) {
            $erros['nome'] = 'Já existe uma Ordem com este nome.';
        } else {
            error_log('ordens/editar.php: ' . $e->getMessage());
            $erros['geral'] = 'Não foi possível salvar as alterações agora. Tente novamente em instantes.';
        }
    }
}

$areaPainel   = true;
$tituloPagina = 'Editar Ordem';
$paginaAtiva  = 'ordens';
require_once __DIR__ . '/../../includes/header.php';
?>

<header class="painel-topo">
  <div>
    <h1>Editar Ordem Solar</h1>
    <p>Registro número <?= (int) $id ?>, com <?= e(plural($ocupacao, 'matrícula ativa', 'matrículas ativas')) ?>.</p>
  </div>
</header>

<?php exibir_erros_formulario($erros); ?>
<?php formulario_ordem($dados, $erros, $divindades, 'Salvar alterações'); ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
