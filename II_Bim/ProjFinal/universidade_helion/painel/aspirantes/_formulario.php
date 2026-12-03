<?php
/**
 * painel/aspirantes/_formulario.php
 * Funções usadas por cadastrar.php e editar.php, para não repetir código.
 * Este arquivo só DEFINE funções: não imprime nada quando é incluído.
 *
 * Os campos do formulário ficam em um array chamado $d (de "dados"):
 *   nome, data_nascimento, especie, panteao_origem, email,
 *   ordem_solar_id, data_ingresso, status
 */

/** Lê os campos do formulário a partir do POST. */
function dados_aspirante_do_post(): array
{
    return [
        'nome'            => post('nome'),
        'data_nascimento' => post('data_nascimento'),
        'especie'         => post('especie'),
        'panteao_origem'  => post('panteao_origem'),
        'email'           => post('email'),
        'ordem_solar_id'  => post('ordem_solar_id'),
        'data_ingresso'   => post('data_ingresso'),
        'status'          => post('status'),
    ];
}

/** Todas as Ordens Solares (para o campo de escolha do formulário). */
function carregar_ordens(PDO $pdo): array
{
    $st = $pdo->prepare("SELECT id, nome, status FROM ordens_solares ORDER BY nome");
    $st->execute();
    return $st->fetchAll();
}

/**
 * O e-mail já pertence a outro aspirante ou a outra conta de acesso?
 * Na edição, passe o id do aspirante e o do usuário dele para ignorar o próprio registro.
 */
function email_em_uso(PDO $pdo, string $email, int $aspiranteId = 0, int $usuarioId = 0): bool
{
    $st = $pdo->prepare(
        "SELECT (SELECT COUNT(*) FROM aspirantes WHERE email = :email_aspirante AND id <> :aspirante_id)
              + (SELECT COUNT(*) FROM usuarios   WHERE email = :email_usuario   AND id <> :usuario_id)"
    );
    $st->bindValue(':email_aspirante', $email);
    $st->bindValue(':aspirante_id', $aspiranteId, PDO::PARAM_INT);
    $st->bindValue(':email_usuario', $email);
    $st->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
    $st->execute();
    return (int) $st->fetchColumn() > 0;
}

/**
 * Valida os dados do formulário. Devolve um array de erros (vazio = tudo certo).
 * $atual é o registro como está no banco na edição (vazio no cadastro).
 */
function validar_aspirante(PDO $pdo, array $d, array $ordens, array $atual = []): array
{
    $erros = [];
    $hoje  = date('Y-m-d');

    if (!validar_obrigatorio($d['nome'])) {
        $erros['nome'] = 'Informe o nome completo.';
    } elseif (!validar_tamanho($d['nome'], 3, 120)) {
        $erros['nome'] = 'O nome deve ter entre 3 e 120 caracteres.';
    } elseif (!validar_contem_letra($d['nome'])) {
        $erros['nome'] = 'O nome deve conter letras.';
    }

    if (!validar_data($d['data_nascimento'])) {
        $erros['data_nascimento'] = 'Informe uma data válida.';
    } elseif ($d['data_nascimento'] < '1000-01-01' || $d['data_nascimento'] > $hoje) {
        $erros['data_nascimento'] = 'A data deve estar entre 01/01/1000 e hoje.';
    }

    if (!validar_obrigatorio($d['especie'])) {
        $erros['especie'] = 'Informe a espécie ou natureza celestial.';
    } elseif (!validar_tamanho($d['especie'], 2, 80)) {
        $erros['especie'] = 'A espécie deve ter entre 2 e 80 caracteres.';
    } elseif (!validar_contem_letra($d['especie'])) {
        $erros['especie'] = 'A espécie deve conter letras.';
    }

    if (!validar_obrigatorio($d['panteao_origem'])) {
        $erros['panteao_origem'] = 'Informe o panteão ou reino de origem.';
    } elseif (!validar_tamanho($d['panteao_origem'], 2, 100)) {
        $erros['panteao_origem'] = 'O panteão ou reino deve ter entre 2 e 100 caracteres.';
    } elseif (!validar_contem_letra($d['panteao_origem'])) {
        $erros['panteao_origem'] = 'O panteão ou reino deve conter letras.';
    }

    if (!validar_obrigatorio($d['email'])) {
        $erros['email'] = 'Informe o e-mail.';
    } elseif (!validar_email($d['email']) || !validar_tamanho($d['email'], 5, 150)) {
        $erros['email'] = 'Informe um e-mail válido.';
    } elseif (email_em_uso($pdo, $d['email'], (int) ($atual['id'] ?? 0), (int) ($atual['usuario_id'] ?? 0))) {
        $erros['email'] = 'Este e-mail já está cadastrado.';
    }

    // A Ordem precisa existir; uma Ordem inativa só vale se já era a do aspirante
    $statusDasOrdens = array_column($ordens, 'status', 'id');
    if (!validar_inteiro($d['ordem_solar_id'], 1) || !isset($statusDasOrdens[(int) $d['ordem_solar_id']])) {
        $erros['ordem_solar_id'] = 'Escolha uma Ordem Solar da lista.';
    } elseif ($statusDasOrdens[(int) $d['ordem_solar_id']] !== 'ativa'
              && (int) $d['ordem_solar_id'] !== (int) ($atual['ordem_solar_id'] ?? 0)) {
        $erros['ordem_solar_id'] = 'Esta Ordem Solar está inativa e não aceita novos aspirantes.';
    }

    if (!validar_data($d['data_ingresso'])) {
        $erros['data_ingresso'] = 'Informe uma data de ingresso válida.';
    } elseif (!isset($erros['data_nascimento']) && $d['data_ingresso'] < $d['data_nascimento']) {
        $erros['data_ingresso'] = 'O ingresso não pode ser anterior ao nascimento.';
    }

    if (!validar_opcao($d['status'], STATUS_ASPIRANTE)) {
        $erros['status'] = 'Escolha um status da lista.';
    }

    return $erros;
}

/** Imprime o formulário. $textoBotao: 'Cadastrar aspirante' ou 'Salvar alterações'. */
function formulario_aspirante(array $d, array $erros, array $ordens, string $textoBotao): void
{
    ?>
    <form class="formulario" method="post" novalidate>
      <?= csrf_campo() ?>

      <div class="campo<?= classe_erro($erros, 'nome') ?>">
        <label class="obrigatorio" for="nome">Nome completo</label>
        <input type="text" id="nome" name="nome" maxlength="120" value="<?= e($d['nome']) ?>">
        <?php erro_campo($erros, 'nome'); ?>
      </div>

      <div class="linha-campos">
        <div class="campo<?= classe_erro($erros, 'data_nascimento') ?>">
          <label class="obrigatorio" for="data_nascimento">Nascimento ou surgimento</label>
          <input type="date" id="data_nascimento" name="data_nascimento" min="1000-01-01" max="<?= e(date('Y-m-d')) ?>" value="<?= e($d['data_nascimento']) ?>">
          <?php erro_campo($erros, 'data_nascimento'); ?>
        </div>

        <div class="campo<?= classe_erro($erros, 'especie') ?>">
          <label class="obrigatorio" for="especie">Espécie ou natureza celestial</label>
          <input type="text" id="especie" name="especie" maxlength="80" list="lista-especies" value="<?= e($d['especie']) ?>">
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
          <input type="text" id="panteao_origem" name="panteao_origem" maxlength="100" list="lista-panteoes" value="<?= e($d['panteao_origem']) ?>">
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

        <div class="campo<?= classe_erro($erros, 'email') ?>">
          <label class="obrigatorio" for="email">E-mail</label>
          <input type="email" id="email" name="email" maxlength="150" value="<?= e($d['email']) ?>">
          <?php erro_campo($erros, 'email'); ?>
        </div>
      </div>

      <div class="linha-campos">
        <div class="campo<?= classe_erro($erros, 'ordem_solar_id') ?>">
          <label class="obrigatorio" for="ordem_solar_id">Ordem Solar</label>
          <select id="ordem_solar_id" name="ordem_solar_id">
            <option value="">Escolha uma Ordem</option>
            <?php foreach ($ordens as $o): ?>
              <option value="<?= (int) $o['id'] ?>"<?= (string) $d['ordem_solar_id'] === (string) $o['id'] ? ' selected' : '' ?>>
                <?= e($o['nome']) ?><?= $o['status'] !== 'ativa' ? ' (inativa)' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php erro_campo($erros, 'ordem_solar_id'); ?>
        </div>

        <div class="campo<?= classe_erro($erros, 'data_ingresso') ?>">
          <label class="obrigatorio" for="data_ingresso">Data de ingresso</label>
          <input type="date" id="data_ingresso" name="data_ingresso" value="<?= e($d['data_ingresso']) ?>">
          <?php erro_campo($erros, 'data_ingresso'); ?>
        </div>
      </div>

      <div class="campo<?= classe_erro($erros, 'status') ?>">
        <label class="obrigatorio" for="status">Status acadêmico</label>
        <select id="status" name="status">
          <?php foreach (STATUS_ASPIRANTE as $valor => $texto): ?>
            <option value="<?= e($valor) ?>"<?= $d['status'] === $valor ? ' selected' : '' ?>><?= e($texto) ?></option>
          <?php endforeach; ?>
        </select>
        <?php erro_campo($erros, 'status'); ?>
      </div>

      <div class="formulario-acoes">
        <button class="btn btn-ouro" type="submit"><?= e($textoBotao) ?></button>
        <a class="btn" href="<?= e(url('painel/aspirantes/listar.php')) ?>">Cancelar</a>
      </div>
    </form>
    <?php
}
