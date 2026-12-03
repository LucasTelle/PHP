<?php
/**
 * painel/ordens/_formulario.php
 * Funções usadas por cadastrar.php e editar.php, para não repetir código.
 * Este arquivo só DEFINE funções: não imprime nada quando é incluído.
 *
 * Os campos do formulário ficam em um array chamado $d (de "dados"):
 *   nome, especializacao, descricao, duracao_ciclos,
 *   divindade_responsavel_id, limite_aspirantes, status
 */

/** Lê os campos do formulário a partir do POST. */
function dados_ordem_do_post(): array
{
    return [
        'nome'                     => post('nome'),
        'especializacao'           => post('especializacao'),
        'descricao'                => post('descricao'),
        'duracao_ciclos'           => post('duracao_ciclos'),
        'divindade_responsavel_id' => post('divindade_responsavel_id'),
        'limite_aspirantes'        => post('limite_aspirantes'),
        'status'                   => post('status'),
    ];
}

/** Todas as divindades (para o campo "Divindade responsável"). */
function carregar_divindades(PDO $pdo): array
{
    $st = $pdo->prepare("SELECT id, nome, titulo_divino, status FROM divindades ORDER BY nome");
    $st->execute();
    return $st->fetchAll();
}

/** Já existe outra Ordem com este nome? (na edição, ignora a própria Ordem) */
function nome_ordem_em_uso(PDO $pdo, string $nome, int $ordemId = 0): bool
{
    $st = $pdo->prepare("SELECT COUNT(*) FROM ordens_solares WHERE nome = :nome AND id <> :id");
    $st->bindValue(':nome', $nome);
    $st->bindValue(':id', $ordemId, PDO::PARAM_INT);
    $st->execute();
    return (int) $st->fetchColumn() > 0;
}

/** Matrículas ativas (pendente, confirmada ou em andamento) de uma Ordem. */
function ocupacao_da_ordem(PDO $pdo, int $ordemId): int
{
    $st = $pdo->prepare(
        "SELECT COUNT(*)
           FROM matriculas_celestiais
          WHERE ordem_solar_id = :id
            AND status IN ('pendente', 'confirmada', 'em_andamento')"
    );
    $st->bindValue(':id', $ordemId, PDO::PARAM_INT);
    $st->execute();
    return (int) $st->fetchColumn();
}

/**
 * Valida os dados do formulário. Devolve um array de erros (vazio = tudo certo).
 * $atual é o registro como está no banco na edição (vazio no cadastro).
 * $ocupacao é quantas matrículas ativas a Ordem já tem (0 no cadastro).
 */
function validar_ordem(PDO $pdo, array $d, array $divindades, array $atual = [], int $ocupacao = 0): array
{
    $erros = [];

    if (!validar_obrigatorio($d['nome'])) {
        $erros['nome'] = 'Informe o nome da Ordem.';
    } elseif (!validar_tamanho($d['nome'], 3, 120)) {
        $erros['nome'] = 'O nome deve ter entre 3 e 120 caracteres.';
    } elseif (!validar_contem_letra($d['nome'])) {
        $erros['nome'] = 'O nome deve conter letras.';
    } elseif (nome_ordem_em_uso($pdo, $d['nome'], (int) ($atual['id'] ?? 0))) {
        $erros['nome'] = 'Já existe uma Ordem com este nome.';
    }

    if (!validar_obrigatorio($d['especializacao'])) {
        $erros['especializacao'] = 'Informe a área de especialização.';
    } elseif (!validar_tamanho($d['especializacao'], 3, 150)) {
        $erros['especializacao'] = 'A especialização deve ter entre 3 e 150 caracteres.';
    } elseif (!validar_contem_letra($d['especializacao'])) {
        $erros['especializacao'] = 'A especialização deve conter letras.';
    }

    if (!validar_obrigatorio($d['descricao'])) {
        $erros['descricao'] = 'Informe a descrição.';
    } elseif (!validar_tamanho($d['descricao'], 10, 1000)) {
        $erros['descricao'] = 'A descrição deve ter entre 10 e 1000 caracteres.';
    } elseif (!validar_contem_letra($d['descricao'])) {
        $erros['descricao'] = 'A descrição deve conter letras.';
    }

    if (!validar_inteiro($d['duracao_ciclos'], 1, 20)) {
        $erros['duracao_ciclos'] = 'A duração deve ser um número inteiro de 1 a 20 ciclos.';
    }

    // A divindade precisa existir; uma divindade inativa só vale se já era a responsável
    $statusDasDivindades = array_column($divindades, 'status', 'id');
    if (!validar_inteiro($d['divindade_responsavel_id'], 1) || !isset($statusDasDivindades[(int) $d['divindade_responsavel_id']])) {
        $erros['divindade_responsavel_id'] = 'Escolha uma divindade da lista.';
    } elseif ($statusDasDivindades[(int) $d['divindade_responsavel_id']] !== 'ativa'
              && (int) $d['divindade_responsavel_id'] !== (int) ($atual['divindade_responsavel_id'] ?? 0)) {
        $erros['divindade_responsavel_id'] = 'Esta divindade está inativa e não pode assumir novas Ordens.';
    }

    if (!validar_inteiro($d['limite_aspirantes'], 1, 500)) {
        $erros['limite_aspirantes'] = 'O limite deve ser um número inteiro de 1 a 500.';
    } elseif ((int) $d['limite_aspirantes'] < $ocupacao) {
        // Regra de negócio: o limite não pode ficar abaixo de quem já está matriculado
        $erros['limite_aspirantes'] = 'O limite não pode ser menor que as matrículas ativas da Ordem (' . $ocupacao . ').';
    }

    if (!validar_opcao($d['status'], STATUS_ORDEM)) {
        $erros['status'] = 'Escolha um status da lista.';
    }

    return $erros;
}

/** Imprime o formulário. $textoBotao: 'Cadastrar Ordem' ou 'Salvar alterações'. */
function formulario_ordem(array $d, array $erros, array $divindades, string $textoBotao): void
{
    ?>
    <form class="formulario" method="post" novalidate>
      <?= csrf_campo() ?>

      <div class="linha-campos">
        <div class="campo<?= classe_erro($erros, 'nome') ?>">
          <label class="obrigatorio" for="nome">Nome da Ordem</label>
          <input type="text" id="nome" name="nome" maxlength="120" value="<?= e($d['nome']) ?>">
          <?php erro_campo($erros, 'nome'); ?>
        </div>

        <div class="campo<?= classe_erro($erros, 'especializacao') ?>">
          <label class="obrigatorio" for="especializacao">Área de especialização</label>
          <input type="text" id="especializacao" name="especializacao" maxlength="150" value="<?= e($d['especializacao']) ?>">
          <?php erro_campo($erros, 'especializacao'); ?>
        </div>
      </div>

      <div class="campo<?= classe_erro($erros, 'descricao') ?>">
        <label class="obrigatorio" for="descricao">Descrição</label>
        <textarea id="descricao" name="descricao" maxlength="1000"><?= e($d['descricao']) ?></textarea>
        <?php erro_campo($erros, 'descricao'); ?>
      </div>

      <div class="linha-campos">
        <div class="campo<?= classe_erro($erros, 'duracao_ciclos') ?>">
          <label class="obrigatorio" for="duracao_ciclos">Duração em ciclos solares</label>
          <input type="number" id="duracao_ciclos" name="duracao_ciclos" min="1" max="20" value="<?= e($d['duracao_ciclos']) ?>">
          <?php erro_campo($erros, 'duracao_ciclos'); ?>
        </div>

        <div class="campo<?= classe_erro($erros, 'limite_aspirantes') ?>">
          <label class="obrigatorio" for="limite_aspirantes">Limite de aspirantes</label>
          <input type="number" id="limite_aspirantes" name="limite_aspirantes" min="1" max="500" value="<?= e($d['limite_aspirantes']) ?>">
          <?php erro_campo($erros, 'limite_aspirantes'); ?>
        </div>
      </div>

      <div class="linha-campos">
        <div class="campo<?= classe_erro($erros, 'divindade_responsavel_id') ?>">
          <label class="obrigatorio" for="divindade_responsavel_id">Divindade responsável</label>
          <select id="divindade_responsavel_id" name="divindade_responsavel_id">
            <option value="">Escolha uma divindade</option>
            <?php foreach ($divindades as $div): ?>
              <option value="<?= (int) $div['id'] ?>"<?= (string) $d['divindade_responsavel_id'] === (string) $div['id'] ? ' selected' : '' ?>>
                <?= e($div['nome']) ?><?= $div['status'] !== 'ativa' ? ' (inativa)' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php erro_campo($erros, 'divindade_responsavel_id'); ?>
        </div>

        <div class="campo<?= classe_erro($erros, 'status') ?>">
          <label class="obrigatorio" for="status">Status</label>
          <select id="status" name="status">
            <?php foreach (STATUS_ORDEM as $valor => $texto): ?>
              <option value="<?= e($valor) ?>"<?= $d['status'] === $valor ? ' selected' : '' ?>><?= e($texto) ?></option>
            <?php endforeach; ?>
          </select>
          <?php erro_campo($erros, 'status'); ?>
        </div>
      </div>

      <div class="formulario-acoes">
        <button class="btn btn-ouro" type="submit"><?= e($textoBotao) ?></button>
        <a class="btn" href="<?= e(url('painel/ordens/listar.php')) ?>">Cancelar</a>
      </div>
    </form>
    <?php
}
