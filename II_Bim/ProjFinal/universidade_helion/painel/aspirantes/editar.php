<?php
/**
 * painel/aspirantes/editar.php: edição de um Aspirante Solar (UPDATE)
 * Fluxo: identifica o registro pelo ID, busca no banco, preenche o formulário,
 * valida os novos dados e executa o UPDATE.
 */
require_once __DIR__ . '/../../includes/verificacao.php';
require_once __DIR__ . '/../../config/conexao.php';
require_once __DIR__ . '/_formulario.php';

$urlLista = url('painel/aspirantes/listar.php');

// ---------- 1. Identifica o registro pelo ID ----------
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    definir_mensagem('erro', 'Aspirante inválido.');
    redirecionar($urlLista);
}

$erros  = [];
$ordens = [];

try {
    // ---------- 2. Busca os dados atuais no banco ----------
    $st = $pdo->prepare(
        "SELECT id, usuario_id, nome, data_nascimento, especie, panteao_origem, email,
                ordem_solar_id, data_ingresso, status
           FROM aspirantes
          WHERE id = :id"
    );
    $st->bindValue(':id', $id, PDO::PARAM_INT);
    $st->execute();
    $atual = $st->fetch();

    if ($atual === false) {
        definir_mensagem('erro', 'Aspirante não encontrado. Ele pode já ter sido excluído.');
        redirecionar($urlLista);
    }

    $ordens = carregar_ordens($pdo);
} catch (PDOException $e) {
    error_log('aspirantes/editar.php: ' . $e->getMessage());
    definir_mensagem('erro', 'Não foi possível carregar o aspirante agora. Tente novamente em instantes.');
    redirecionar($urlLista);
}

// ---------- 3. Preenche o formulário com os dados do banco ----------
$dados = [
    'nome'            => $atual['nome'],
    'data_nascimento' => $atual['data_nascimento'],
    'especie'         => $atual['especie'],
    'panteao_origem'  => $atual['panteao_origem'],
    'email'           => $atual['email'],
    'ordem_solar_id'  => (string) $atual['ordem_solar_id'],
    'data_ingresso'   => $atual['data_ingresso'],
    'status'          => $atual['status'],
];

// ---------- 4. Ao enviar: valida e atualiza ----------
verificar_csrf($erros);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($erros['geral'])) {

    $dados = dados_aspirante_do_post();

    try {
        $erros = validar_aspirante($pdo, $dados, $ordens, $atual);

        if (!$erros) {
            $pdo->beginTransaction();

            $st = $pdo->prepare(
                "UPDATE aspirantes
                    SET nome = :nome,
                        data_nascimento = :data_nascimento,
                        especie = :especie,
                        panteao_origem = :panteao_origem,
                        email = :email,
                        ordem_solar_id = :ordem_solar_id,
                        data_ingresso = :data_ingresso,
                        status = :status
                  WHERE id = :id"
            );
            $st->bindValue(':nome', $dados['nome']);
            $st->bindValue(':data_nascimento', $dados['data_nascimento']);
            $st->bindValue(':especie', $dados['especie']);
            $st->bindValue(':panteao_origem', $dados['panteao_origem']);
            $st->bindValue(':email', $dados['email']);
            $st->bindValue(':ordem_solar_id', (int) $dados['ordem_solar_id'], PDO::PARAM_INT);
            $st->bindValue(':data_ingresso', $dados['data_ingresso']);
            $st->bindValue(':status', $dados['status']);
            $st->bindValue(':id', $id, PDO::PARAM_INT);
            $st->execute();

            // Se o aspirante tem conta de acesso, mantém nome e e-mail dela iguais
            if ($atual['usuario_id'] !== null) {
                $st = $pdo->prepare("UPDATE usuarios SET nome = :nome, email = :email WHERE id = :usuario_id");
                $st->bindValue(':nome', $dados['nome']);
                $st->bindValue(':email', $dados['email']);
                $st->bindValue(':usuario_id', (int) $atual['usuario_id'], PDO::PARAM_INT);
                $st->execute();
            }

            $pdo->commit();

            definir_mensagem('sucesso', 'Aspirante atualizado com sucesso.');
            redirecionar($urlLista);
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (($e->errorInfo[1] ?? 0) === 1062) {
            $erros['email'] = 'Este e-mail já está cadastrado.';
        } else {
            error_log('aspirantes/editar.php: ' . $e->getMessage());
            $erros['geral'] = 'Não foi possível salvar as alterações agora. Tente novamente em instantes.';
        }
    }
}

$areaPainel   = true;
$tituloPagina = 'Editar aspirante';
$paginaAtiva  = 'aspirantes';
require_once __DIR__ . '/../../includes/header.php';
?>

<header class="painel-topo">
  <div>
    <h1>Editar aspirante</h1>
    <p>Registro número <?= (int) $id ?>.</p>
  </div>
</header>

<?php exibir_erros_formulario($erros); ?>
<?php formulario_aspirante($dados, $erros, $ordens, 'Salvar alterações'); ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
