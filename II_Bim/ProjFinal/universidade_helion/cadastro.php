<?php
/**
 * cadastro.php: Candidatura de Aspirante Solar
 * Formulário público. Valida os dados no servidor e grava, em uma transação:
 *   1) a conta de acesso (tabela usuarios, senha com password_hash)
 *   2) o registro acadêmico (tabela aspirantes)
 * Se qualquer etapa falhar, nada é gravado.
 */
require_once __DIR__ . '/includes/funcoes.php';
require_once __DIR__ . '/config/conexao.php';

$erros  = [];
$ordens = [];

try {
    // Ordens ativas para o campo de escolha
    $st = $pdo->prepare("SELECT id, nome FROM ordens_solares WHERE status = :status ORDER BY nome");
    $st->bindValue(':status', 'ativa');
    $st->execute();
    $ordens = $st->fetchAll();
} catch (PDOException $e) {
    error_log('cadastro.php: ' . $e->getMessage());
    $erros['geral'] = 'Não foi possível carregar as Ordens Solares agora. Tente novamente em instantes.';
}

verificar_csrf($erros);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($erros['geral'])) {

    // 1) Leitura dos dados (senhas não passam por trim)
    $nome            = post('nome');
    $nascimento      = post('data_nascimento');
    $especie         = post('especie');
    $panteao         = post('panteao_origem');
    $email           = post('email');
    $ordemId         = post('ordem_solar_id');
    $senha           = post_sem_trim('senha');
    $confirmarSenha  = post_sem_trim('confirmar_senha');

    // 2) Validação
    if (!validar_obrigatorio($nome)) {
        $erros['nome'] = 'Informe o nome completo.';
    } elseif (!validar_tamanho($nome, 3, 120)) {
        $erros['nome'] = 'O nome deve ter entre 3 e 120 caracteres.';
    } elseif (!validar_contem_letra($nome)) {
        $erros['nome'] = 'O nome deve conter letras.';
    }

    $hoje = date('Y-m-d');
    if (!validar_data($nascimento)) {
        $erros['data_nascimento'] = 'Informe uma data válida.';
    } elseif ($nascimento < '1000-01-01' || $nascimento > $hoje) {
        $erros['data_nascimento'] = 'A data deve estar entre 01/01/1000 e hoje.';
    }

    if (!validar_obrigatorio($especie)) {
        $erros['especie'] = 'Informe a espécie ou natureza celestial.';
    } elseif (!validar_tamanho($especie, 2, 80)) {
        $erros['especie'] = 'A espécie deve ter entre 2 e 80 caracteres.';
    } elseif (!validar_contem_letra($especie)) {
        $erros['especie'] = 'A espécie deve conter letras.';
    }

    if (!validar_obrigatorio($panteao)) {
        $erros['panteao_origem'] = 'Informe o panteão ou reino de origem.';
    } elseif (!validar_tamanho($panteao, 2, 100)) {
        $erros['panteao_origem'] = 'O panteão ou reino deve ter entre 2 e 100 caracteres.';
    } elseif (!validar_contem_letra($panteao)) {
        $erros['panteao_origem'] = 'O panteão ou reino deve conter letras.';
    }

    if (!validar_obrigatorio($email)) {
        $erros['email'] = 'Informe o e-mail.';
    } elseif (!validar_email($email) || !validar_tamanho($email, 5, 150)) {
        $erros['email'] = 'Informe um e-mail válido.';
    }

    // A Ordem escolhida precisa existir e estar ativa
    $idsOrdens = array_map('intval', array_column($ordens, 'id'));
    if (!validar_inteiro($ordemId, 1) || !in_array((int) $ordemId, $idsOrdens, true)) {
        $erros['ordem_solar_id'] = 'Escolha uma Ordem Solar da lista.';
    }

    if ($senha === '') {
        $erros['senha'] = 'Crie uma senha.';
    } elseif (strlen($senha) < 8) {
        $erros['senha'] = 'A senha deve ter pelo menos 8 caracteres.';
    } elseif (strlen($senha) > 72) {
        $erros['senha'] = 'A senha deve ter no máximo 72 caracteres.';
    } elseif ($senha !== $confirmarSenha) {
        $erros['confirmar_senha'] = 'A confirmação não é igual à senha.';
    }

    // E-mail já usado? (só consulta se o formato estiver correto)
    if (!isset($erros['email']) && !isset($erros['geral'])) {
        try {
            $st = $pdo->prepare(
                "SELECT (SELECT COUNT(*) FROM usuarios   WHERE email = :email_usuario)
                      + (SELECT COUNT(*) FROM aspirantes WHERE email = :email_aspirante)"
            );
            $st->bindValue(':email_usuario', $email);
            $st->bindValue(':email_aspirante', $email);
            $st->execute();
            if ((int) $st->fetchColumn() > 0) {
                $erros['email'] = 'Este e-mail já está cadastrado.';
            }
        } catch (PDOException $e) {
            error_log('cadastro.php: ' . $e->getMessage());
            $erros['geral'] = 'Não foi possível verificar o e-mail agora. Tente novamente em instantes.';
        }
    }

    // 3) Gravação (só se não houve nenhum erro)
    if (!$erros) {
        try {
            $pdo->beginTransaction();

            $st = $pdo->prepare(
                "INSERT INTO usuarios (nome, email, senha, perfil)
                 VALUES (:nome, :email, :senha, :perfil)"
            );
            $st->bindValue(':nome', $nome);
            $st->bindValue(':email', $email);
            $st->bindValue(':senha', password_hash($senha, PASSWORD_DEFAULT));
            $st->bindValue(':perfil', 'aspirante');
            $st->execute();
            $usuarioId = (int) $pdo->lastInsertId();

            $st = $pdo->prepare(
                "INSERT INTO aspirantes
                    (usuario_id, nome, data_nascimento, especie, panteao_origem, email,
                     ordem_solar_id, data_ingresso, status)
                 VALUES
                    (:usuario_id, :nome, :data_nascimento, :especie, :panteao_origem, :email,
                     :ordem_solar_id, :data_ingresso, :status)"
            );
            $st->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
            $st->bindValue(':nome', $nome);
            $st->bindValue(':data_nascimento', $nascimento);
            $st->bindValue(':especie', $especie);
            $st->bindValue(':panteao_origem', $panteao);
            $st->bindValue(':email', $email);
            $st->bindValue(':ordem_solar_id', (int) $ordemId, PDO::PARAM_INT);
            $st->bindValue(':data_ingresso', $hoje);
            $st->bindValue(':status', 'em_formacao');
            $st->execute();

            $pdo->commit();

            definir_mensagem('sucesso', 'Candidatura registrada! O Conselho Supremo vai analisá-la. Entre com seu e-mail e senha para acompanhar.');
            redirecionar(url('login.php'));
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (($e->errorInfo[1] ?? 0) === 1062) {
                // Outro cadastro com o mesmo e-mail foi gravado no meio tempo
                $erros['email'] = 'Este e-mail já está cadastrado.';
            } else {
                error_log('cadastro.php: ' . $e->getMessage());
                $erros['geral'] = 'Não foi possível registrar a candidatura agora. Tente novamente em instantes.';
            }
        }
    }
}

$tituloPagina = 'Candidatura';
$paginaAtiva  = 'ingresso';
require_once __DIR__ . '/includes/header.php';
?>

<section class="pagina-topo">
  <div class="container">
    <h1>Candidatura de Aspirante</h1>
    <p class="lead">Preencha os dados abaixo para pedir ingresso na Universidade Solar de Hélion.</p>
  </div>
</section>

<section class="secao">
  <div class="container">
<?php exibir_erros_formulario($erros); ?>

    <form class="formulario formulario-centro" method="post" action="<?= e(url('cadastro.php')) ?>" novalidate>
      <?= csrf_campo() ?>

      <div class="campo<?= classe_erro($erros, 'nome') ?>">
        <label class="obrigatorio" for="nome">Nome completo</label>
        <input type="text" id="nome" name="nome" maxlength="120" autocomplete="name" value="<?= antigo('nome') ?>">
        <?php erro_campo($erros, 'nome'); ?>
      </div>

      <div class="linha-campos">
        <div class="campo<?= classe_erro($erros, 'data_nascimento') ?>">
          <label class="obrigatorio" for="data_nascimento">Data de nascimento ou surgimento</label>
          <input type="date" id="data_nascimento" name="data_nascimento" min="1000-01-01" max="<?= e(date('Y-m-d')) ?>" value="<?= antigo('data_nascimento') ?>">
          <?php erro_campo($erros, 'data_nascimento'); ?>
        </div>

        <div class="campo<?= classe_erro($erros, 'especie') ?>">
          <label class="obrigatorio" for="especie">Espécie ou natureza celestial</label>
          <input type="text" id="especie" name="especie" maxlength="80" list="lista-especies" value="<?= antigo('especie') ?>">
          <datalist id="lista-especies">
            <option value="Divindade menor">
            <option value="Semideus">
            <option value="Semideusa">
            <option value="Entidade celestial">
            <option value="Mortal escolhido">
          </datalist>
          <?php erro_campo($erros, 'especie'); ?>
        </div>
      </div>

      <div class="linha-campos">
        <div class="campo<?= classe_erro($erros, 'panteao_origem') ?>">
          <label class="obrigatorio" for="panteao_origem">Panteão ou reino de origem</label>
          <input type="text" id="panteao_origem" name="panteao_origem" maxlength="100" list="lista-panteoes" value="<?= antigo('panteao_origem') ?>">
          <datalist id="lista-panteoes">
            <option value="Panteão Grego">
            <option value="Panteão Egípcio">
            <option value="Panteão Hindu">
            <option value="Panteão Nórdico">
            <option value="Panteão Celta">
            <option value="Panteão Romano">
            <option value="Reino de Hélion">
          </datalist>
          <?php erro_campo($erros, 'panteao_origem'); ?>
        </div>

        <div class="campo<?= classe_erro($erros, 'ordem_solar_id') ?>">
          <label class="obrigatorio" for="ordem_solar_id">Ordem Solar pretendida</label>
          <select id="ordem_solar_id" name="ordem_solar_id">
            <option value="">Escolha uma Ordem</option>
<?php foreach ($ordens as $o): ?>
            <option value="<?= (int) $o['id'] ?>"<?= (int) post('ordem_solar_id') === (int) $o['id'] ? ' selected' : '' ?>><?= e($o['nome']) ?></option>
<?php endforeach; ?>
          </select>
          <?php erro_campo($erros, 'ordem_solar_id'); ?>
        </div>
      </div>

      <div class="campo<?= classe_erro($erros, 'email') ?>">
        <label class="obrigatorio" for="email">E-mail</label>
        <input type="email" id="email" name="email" maxlength="150" autocomplete="email" value="<?= antigo('email') ?>">
        <?php erro_campo($erros, 'email'); ?>
      </div>

      <div class="linha-campos">
        <div class="campo<?= classe_erro($erros, 'senha') ?>">
          <label class="obrigatorio" for="senha">Senha</label>
          <input type="password" id="senha" name="senha" maxlength="72" autocomplete="new-password">
          <p class="ajuda">Mínimo de 8 caracteres.</p>
          <?php erro_campo($erros, 'senha'); ?>
        </div>

        <div class="campo<?= classe_erro($erros, 'confirmar_senha') ?>">
          <label class="obrigatorio" for="confirmar_senha">Confirmar senha</label>
          <input type="password" id="confirmar_senha" name="confirmar_senha" maxlength="72" autocomplete="new-password">
          <?php erro_campo($erros, 'confirmar_senha'); ?>
        </div>
      </div>

      <div class="formulario-acoes">
        <button class="btn btn-ouro" type="submit">Enviar candidatura</button>
        <a class="btn" href="<?= e(url('ingresso.php')) ?>">Cancelar</a>
      </div>
    </form>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
