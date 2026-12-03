<?php
/**
 * painel/aspirantes/cadastrar.php: novo Aspirante Solar (INSERT)
 * O administrador cadastra o registro acadêmico. Ele não cria conta de login:
 * quem quer acesso se candidata pela página cadastro.php.
 */
require_once __DIR__ . '/../../includes/verificacao.php';
require_once __DIR__ . '/../../config/conexao.php';
require_once __DIR__ . '/_formulario.php';

$erros  = [];
$ordens = [];

// Valores iniciais do formulário
$dados = [
    'nome' => '', 'data_nascimento' => '', 'especie' => '', 'panteao_origem' => '',
    'email' => '', 'ordem_solar_id' => '', 'data_ingresso' => date('Y-m-d'),
    'status' => 'em_formacao',
];

try {
    $ordens = carregar_ordens($pdo);
} catch (PDOException $e) {
    error_log('aspirantes/cadastrar.php: ' . $e->getMessage());
    $erros['geral'] = 'Não foi possível carregar as Ordens Solares agora. Tente novamente em instantes.';
}

verificar_csrf($erros);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($erros['geral'])) {

    $dados = dados_aspirante_do_post();

    try {
        $erros = validar_aspirante($pdo, $dados, $ordens);

        if (!$erros) {
            $st = $pdo->prepare(
                "INSERT INTO aspirantes
                    (nome, data_nascimento, especie, panteao_origem, email,
                     ordem_solar_id, data_ingresso, status)
                 VALUES
                    (:nome, :data_nascimento, :especie, :panteao_origem, :email,
                     :ordem_solar_id, :data_ingresso, :status)"
            );
            $st->bindValue(':nome', $dados['nome']);
            $st->bindValue(':data_nascimento', $dados['data_nascimento']);
            $st->bindValue(':especie', $dados['especie']);
            $st->bindValue(':panteao_origem', $dados['panteao_origem']);
            $st->bindValue(':email', $dados['email']);
            $st->bindValue(':ordem_solar_id', (int) $dados['ordem_solar_id'], PDO::PARAM_INT);
            $st->bindValue(':data_ingresso', $dados['data_ingresso']);
            $st->bindValue(':status', $dados['status']);
            $st->execute();

            definir_mensagem('sucesso', 'Aspirante cadastrado com sucesso.');
            redirecionar(url('painel/aspirantes/listar.php'));
        }
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) === 1062) {
            $erros['email'] = 'Este e-mail já está cadastrado.';   // outro cadastro no mesmo instante
        } else {
            error_log('aspirantes/cadastrar.php: ' . $e->getMessage());
            $erros['geral'] = 'Não foi possível cadastrar o aspirante agora. Tente novamente em instantes.';
        }
    }
}

$areaPainel   = true;
$tituloPagina = 'Cadastrar aspirante';
$paginaAtiva  = 'aspirantes';
require_once __DIR__ . '/../../includes/header.php';
?>

<header class="painel-topo">
  <div>
    <h1>Cadastrar aspirante</h1>
    <p>Preencha os dados do novo Aspirante Solar.</p>
  </div>
</header>

<?php exibir_erros_formulario($erros); ?>
<?php formulario_aspirante($dados, $erros, $ordens, 'Cadastrar aspirante'); ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
