<?php
require_once __DIR__ . '/../../includes/verificacao.php';
require_once __DIR__ . '/../../config/conexao.php';
require_once __DIR__ . '/_formulario.php';

$erros      = [];
$divindades = [];

// Valores iniciais do formulário
$dados = [
    'nome' => '', 'especializacao' => '', 'descricao' => '', 'duracao_ciclos' => '',
    'divindade_responsavel_id' => '', 'limite_aspirantes' => '', 'status' => 'ativa',
];

try {
    $divindades = carregar_divindades($pdo);
} catch (PDOException $e) {
    error_log('ordens/cadastrar.php: ' . $e->getMessage());
    $erros['geral'] = 'Não foi possível carregar as divindades agora. Tente novamente em instantes.';
}

verificar_csrf($erros);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($erros['geral'])) {

    $dados = dados_ordem_do_post();

    try {
        $erros = validar_ordem($pdo, $dados, $divindades);

        if (!$erros) {
            $st = $pdo->prepare(
                "INSERT INTO ordens_solares
                    (nome, especializacao, descricao, duracao_ciclos,
                     divindade_responsavel_id, limite_aspirantes, status)
                 VALUES
                    (:nome, :especializacao, :descricao, :duracao_ciclos,
                     :divindade_responsavel_id, :limite_aspirantes, :status)"
            );
            $st->bindValue(':nome', $dados['nome']);
            $st->bindValue(':especializacao', $dados['especializacao']);
            $st->bindValue(':descricao', $dados['descricao']);
            $st->bindValue(':duracao_ciclos', (int) $dados['duracao_ciclos'], PDO::PARAM_INT);
            $st->bindValue(':divindade_responsavel_id', (int) $dados['divindade_responsavel_id'], PDO::PARAM_INT);
            $st->bindValue(':limite_aspirantes', (int) $dados['limite_aspirantes'], PDO::PARAM_INT);
            $st->bindValue(':status', $dados['status']);
            $st->execute();

            definir_mensagem('sucesso', 'Ordem Solar cadastrada com sucesso.');
            redirecionar(url('painel/ordens/listar.php'));
        }
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) === 1062) {
            $erros['nome'] = 'Já existe uma Ordem com este nome.';   // outro cadastro no mesmo instante
        } else {
            error_log('ordens/cadastrar.php: ' . $e->getMessage());
            $erros['geral'] = 'Não foi possível cadastrar a Ordem agora. Tente novamente em instantes.';
        }
    }
}

$areaPainel   = true;
$tituloPagina = 'Cadastrar Ordem';
$paginaAtiva  = 'ordens';
require_once __DIR__ . '/../../includes/header.php';
?>

<header class="painel-topo">
  <div>
    <h1>Cadastrar Ordem Solar</h1>
    <p>Preencha os dados da nova formação.</p>
  </div>
</header>

<?php exibir_erros_formulario($erros); ?>
<?php formulario_ordem($dados, $erros, $divindades, 'Cadastrar Ordem'); ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
