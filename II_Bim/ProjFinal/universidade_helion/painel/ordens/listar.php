<?php
/**
 * painel/ordens/listar.php: consulta de Ordens Solares
 *   - pesquisa parcial pelo nome (LIKE)
 *   - filtros por status e por divindade responsável
 *   - ordenação (lista de valores permitidos)
 *   - paginação (LIMIT e OFFSET), mantendo pesquisa, filtros e ordenação
 */
require_once __DIR__ . '/../../includes/verificacao.php';
require_once __DIR__ . '/../../config/conexao.php';

// ---------- 1. Parâmetros da URL (GET), já validados ----------

// ORDER BY não aceita parâmetro (bindValue), então só valores desta lista são usados
$opcoesOrdem = [
    'nome_asc'  => ['Nome A-Z',      'o.nome ASC'],
    'nome_desc' => ['Nome Z-A',      'o.nome DESC'],
    'recentes'  => ['Mais recentes', 'o.id DESC'],
    'antigos'   => ['Mais antigos',  'o.id ASC'],
];

$busca     = get('busca');
$status    = get('status');
$divindadeF = get('divindade');
$ordenar   = get('ordenar');

if (!validar_opcao($status, STATUS_ORDEM)) {
    $status = '';                       // valor desconhecido: ignora o filtro
}
if (!validar_inteiro($divindadeF, 1)) {
    $divindadeF = '';
}
if (!isset($opcoesOrdem[$ordenar])) {
    $ordenar = 'nome_asc';              // ordenação padrão
}

$porPagina = 10;
$erroDados = false;
$ordens = [];
$divindades = [];
$total = 0;
$totalPaginas = 1;
$pagina = 1;

try {
    // ---------- 2. Monta o WHERE conforme os filtros preenchidos ----------
    $onde = [];
    $params = [];

    if ($busca !== '') {
        // % e _ digitados pelo usuário são tratados como texto comum, não como curingas
        $onde[] = 'o.nome LIKE :busca';
        $params[':busca'] = '%' . addcslashes($busca, '%_\\') . '%';
    }
    if ($status !== '') {
        $onde[] = 'o.status = :status';
        $params[':status'] = $status;
    }
    if ($divindadeF !== '') {
        $onde[] = 'o.divindade_responsavel_id = :divindade';
        $params[':divindade'] = (int) $divindadeF;
    }
    $sqlOnde = $onde ? 'WHERE ' . implode(' AND ', $onde) : '';

    // ---------- 3. Total de registros (para calcular as páginas) ----------
    $st = $pdo->prepare("SELECT COUNT(*) FROM ordens_solares o $sqlOnde");
    foreach ($params as $nome => $valor) {
        $st->bindValue($nome, $valor, is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $st->execute();
    $total = (int) $st->fetchColumn();

    $totalPaginas = max(1, (int) ceil($total / $porPagina));
    $pagina = min(pagina_atual(), $totalPaginas);   // página fora do limite vira a última

    // ---------- 4. Registros da página atual ----------
    // "ocupacao" = matrículas ativas da Ordem, comparadas com o limite de aspirantes
    $orderBy = $opcoesOrdem[$ordenar][1];
    $st = $pdo->prepare(
        "SELECT o.id, o.nome, o.especializacao, o.duracao_ciclos, o.limite_aspirantes, o.status,
                d.nome AS divindade_nome,
                (SELECT COUNT(*)
                   FROM matriculas_celestiais m
                  WHERE m.ordem_solar_id = o.id
                    AND m.status IN ('pendente', 'confirmada', 'em_andamento')) AS ocupacao
           FROM ordens_solares o
           JOIN divindades d ON d.id = o.divindade_responsavel_id
           $sqlOnde
          ORDER BY $orderBy
          LIMIT :limite OFFSET :deslocamento"
    );
    foreach ($params as $nome => $valor) {
        $st->bindValue($nome, $valor, is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $st->bindValue(':limite', $porPagina, PDO::PARAM_INT);
    $st->bindValue(':deslocamento', ($pagina - 1) * $porPagina, PDO::PARAM_INT);
    $st->execute();
    $ordens = $st->fetchAll();

    // ---------- 5. Divindades para o filtro ----------
    $st = $pdo->prepare("SELECT id, nome FROM divindades ORDER BY nome");
    $st->execute();
    $divindades = $st->fetchAll();
} catch (PDOException $e) {
    error_log('ordens/listar.php: ' . $e->getMessage());
    $erroDados = true;
}

$primeiro  = $total ? ($pagina - 1) * $porPagina + 1 : 0;
$ultimo    = min($pagina * $porPagina, $total);
$temFiltro = ($busca !== '' || $status !== '' || $divindadeF !== '');

$areaPainel   = true;
$tituloPagina = 'Ordens Solares';
$paginaAtiva  = 'ordens';
require_once __DIR__ . '/../../includes/header.php';
?>

<header class="painel-topo">
  <div>
    <h1>Ordens Solares</h1>
    <p>Gerencie as formações oferecidas pela universidade.</p>
  </div>
  <a class="btn btn-ouro" href="<?= e(url('painel/ordens/cadastrar.php')) ?>">Cadastrar Ordem</a>
</header>

<form class="barra-filtros" method="get">
  <div class="campo campo-busca">
    <label for="busca">Pesquisar pelo nome</label>
    <input type="search" id="busca" name="busca" maxlength="120" value="<?= e($busca) ?>">
  </div>

  <div class="campo">
    <label for="status">Status</label>
    <select id="status" name="status">
      <option value="">Todos</option>
      <?php foreach (STATUS_ORDEM as $valor => $texto): ?>
        <option value="<?= e($valor) ?>"<?= $status === $valor ? ' selected' : '' ?>><?= e($texto) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="campo">
    <label for="divindade">Divindade responsável</label>
    <select id="divindade" name="divindade">
      <option value="">Todas</option>
      <?php foreach ($divindades as $div): ?>
        <option value="<?= (int) $div['id'] ?>"<?= (string) $divindadeF === (string) $div['id'] ? ' selected' : '' ?>><?= e($div['nome']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="campo">
    <label for="ordenar">Ordenar por</label>
    <select id="ordenar" name="ordenar">
      <?php foreach ($opcoesOrdem as $chave => $opcao): ?>
        <option value="<?= e($chave) ?>"<?= $ordenar === $chave ? ' selected' : '' ?>><?= e($opcao[0]) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="botoes">
    <button class="btn btn-ouro" type="submit">Filtrar</button>
    <a class="btn" href="<?= e(url('painel/ordens/listar.php')) ?>">Limpar</a>
  </div>
</form>

<?php if ($erroDados): ?>
  <div class="alerta alerta-erro">Não foi possível carregar as Ordens Solares agora. Tente novamente em instantes.</div>

<?php elseif ($total === 0): ?>
  <div class="vazio">
    <h2>Nenhuma Ordem encontrada</h2>
    <p><?= $temFiltro ? 'Tente outro nome ou limpe os filtros.' : 'Ainda não há Ordens Solares cadastradas.' ?></p>
    <a class="btn" href="<?= e(url($temFiltro ? 'painel/ordens/listar.php' : 'painel/ordens/cadastrar.php')) ?>"><?= $temFiltro ? 'Limpar filtros' : 'Cadastrar a primeira Ordem' ?></a>
  </div>

<?php else: ?>
  <p class="resumo-lista">Exibindo <?= $primeiro ?> a <?= $ultimo ?> de <?= e(plural($total, 'Ordem', 'Ordens')) ?>.</p>

  <div class="tabela-envoltorio">
    <table class="tabela">
      <caption class="visualmente-oculto">Lista de Ordens Solares</caption>
      <thead>
        <tr>
          <th class="coluna-id">ID</th>
          <th>Ordem</th>
          <th>Responsável</th>
          <th>Duração</th>
          <th>Ocupação</th>
          <th>Status</th>
          <th><span class="visualmente-oculto">Ações</span></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($ordens as $o): ?>
          <?php $percentual = $o['limite_aspirantes'] > 0 ? min(100, (int) round($o['ocupacao'] / $o['limite_aspirantes'] * 100)) : 0; ?>
          <tr>
            <td class="coluna-id"><?= (int) $o['id'] ?></td>
            <td>
              <?= e($o['nome']) ?><br>
              <span class="texto-suave"><?= e($o['especializacao']) ?></span>
            </td>
            <td><?= e($o['divindade_nome']) ?></td>
            <td><?= e(plural((int) $o['duracao_ciclos'], 'ciclo', 'ciclos')) ?></td>
            <td>
              <?= (int) $o['ocupacao'] ?> de <?= (int) $o['limite_aspirantes'] ?>
              <span class="ocupacao" style="--p:<?= $percentual ?>%"><span></span></span>
            </td>
            <td><span class="selo selo-<?= e($o['status']) ?>"><?= e(rotulo(STATUS_ORDEM, $o['status'])) ?></span></td>
            <td>
              <div class="acoes">
                <a class="btn btn-sm" href="<?= e(url('painel/ordens/editar.php?id=' . (int) $o['id'])) ?>">Editar</a>
                <a class="btn btn-sm btn-perigo" href="<?= e(url('painel/ordens/excluir.php?id=' . (int) $o['id'])) ?>">Excluir</a>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php exibir_paginacao($pagina, $totalPaginas); ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
