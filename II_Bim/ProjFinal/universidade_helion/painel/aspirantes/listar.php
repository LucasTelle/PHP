<?php
/**
 * painel/aspirantes/listar.php: consulta de Aspirantes Solares
 *   - pesquisa parcial pelo nome (LIKE)
 *   - filtros por status e por Ordem Solar
 *   - ordenação (lista de valores permitidos)
 *   - paginação (LIMIT e OFFSET), mantendo pesquisa, filtros e ordenação
 */
require_once __DIR__ . '/../../includes/verificacao.php';
require_once __DIR__ . '/../../config/conexao.php';

// ---------- 1. Parâmetros da URL (GET), já validados ----------

// ORDER BY não aceita parâmetro (bindValue), então só valores desta lista são usados
$opcoesOrdem = [
    'nome_asc'  => ['Nome A-Z',        'a.nome ASC'],
    'nome_desc' => ['Nome Z-A',        'a.nome DESC'],
    'recentes'  => ['Mais recentes',   'a.data_ingresso DESC, a.id DESC'],
    'antigos'   => ['Mais antigos',    'a.data_ingresso ASC, a.id ASC'],
];

$busca  = get('busca');
$status = get('status');
$ordemF = get('ordem_solar');
$ordenar = get('ordenar');

if (!validar_opcao($status, STATUS_ASPIRANTE)) {
    $status = '';                       // valor desconhecido: ignora o filtro
}
if (!validar_inteiro($ordemF, 1)) {
    $ordemF = '';
}
if (!isset($opcoesOrdem[$ordenar])) {
    $ordenar = 'nome_asc';              // ordenação padrão
}

$porPagina = 10;
$erroDados = false;
$aspirantes = [];
$ordens = [];
$total = 0;
$totalPaginas = 1;
$pagina = 1;

try {
    // ---------- 2. Monta o WHERE conforme os filtros preenchidos ----------
    $onde = [];
    $params = [];

    if ($busca !== '') {
        // % e _ digitados pelo usuário são tratados como texto comum, não como curingas
        $onde[] = 'a.nome LIKE :busca';
        $params[':busca'] = '%' . addcslashes($busca, '%_\\') . '%';
    }
    if ($status !== '') {
        $onde[] = 'a.status = :status';
        $params[':status'] = $status;
    }
    if ($ordemF !== '') {
        $onde[] = 'a.ordem_solar_id = :ordem_solar';
        $params[':ordem_solar'] = (int) $ordemF;
    }
    $sqlOnde = $onde ? 'WHERE ' . implode(' AND ', $onde) : '';

    // ---------- 3. Total de registros (para calcular as páginas) ----------
    $st = $pdo->prepare("SELECT COUNT(*) FROM aspirantes a $sqlOnde");
    foreach ($params as $nome => $valor) {
        $st->bindValue($nome, $valor, is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $st->execute();
    $total = (int) $st->fetchColumn();

    $totalPaginas = max(1, (int) ceil($total / $porPagina));
    $pagina = min(pagina_atual(), $totalPaginas);   // página fora do limite vira a última

    // ---------- 4. Registros da página atual ----------
    $orderBy = $opcoesOrdem[$ordenar][1];
    $st = $pdo->prepare(
        "SELECT a.id, a.nome, a.email, a.especie, a.panteao_origem, a.data_ingresso, a.status,
                o.nome AS ordem_nome
           FROM aspirantes a
           JOIN ordens_solares o ON o.id = a.ordem_solar_id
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
    $aspirantes = $st->fetchAll();

    // ---------- 5. Ordens para o filtro ----------
    $st = $pdo->prepare("SELECT id, nome FROM ordens_solares ORDER BY nome");
    $st->execute();
    $ordens = $st->fetchAll();
} catch (PDOException $e) {
    error_log('aspirantes/listar.php: ' . $e->getMessage());
    $erroDados = true;
}

$primeiro = $total ? ($pagina - 1) * $porPagina + 1 : 0;
$ultimo   = min($pagina * $porPagina, $total);
$temFiltro = ($busca !== '' || $status !== '' || $ordemF !== '');

$areaPainel   = true;
$tituloPagina = 'Aspirantes Solares';
$paginaAtiva  = 'aspirantes';
require_once __DIR__ . '/../../includes/header.php';
?>

<header class="painel-topo">
  <div>
    <h1>Aspirantes Solares</h1>
    <p>Gerencie os estudantes da universidade.</p>
  </div>
  <a class="btn btn-ouro" href="<?= e(url('painel/aspirantes/cadastrar.php')) ?>">Cadastrar aspirante</a>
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
      <?php foreach (STATUS_ASPIRANTE as $valor => $texto): ?>
        <option value="<?= e($valor) ?>"<?= $status === $valor ? ' selected' : '' ?>><?= e($texto) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="campo">
    <label for="ordem_solar">Ordem Solar</label>
    <select id="ordem_solar" name="ordem_solar">
      <option value="">Todas</option>
      <?php foreach ($ordens as $o): ?>
        <option value="<?= (int) $o['id'] ?>"<?= (string) $ordemF === (string) $o['id'] ? ' selected' : '' ?>><?= e($o['nome']) ?></option>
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
    <a class="btn" href="<?= e(url('painel/aspirantes/listar.php')) ?>">Limpar</a>
  </div>
</form>

<?php if ($erroDados): ?>
  <div class="alerta alerta-erro">Não foi possível carregar os aspirantes agora. Tente novamente em instantes.</div>

<?php elseif ($total === 0): ?>
  <div class="vazio">
    <h2>Nenhum aspirante encontrado</h2>
    <p><?= $temFiltro ? 'Tente outro nome ou limpe os filtros.' : 'Ainda não há aspirantes cadastrados.' ?></p>
    <a class="btn" href="<?= e(url($temFiltro ? 'painel/aspirantes/listar.php' : 'painel/aspirantes/cadastrar.php')) ?>"><?= $temFiltro ? 'Limpar filtros' : 'Cadastrar o primeiro aspirante' ?></a>
  </div>

<?php else: ?>
  <p class="resumo-lista">Exibindo <?= $primeiro ?> a <?= $ultimo ?> de <?= e(plural($total, 'aspirante', 'aspirantes')) ?>.</p>

  <div class="tabela-envoltorio">
    <table class="tabela">
      <caption class="visualmente-oculto">Lista de aspirantes</caption>
      <thead>
        <tr>
          <th class="coluna-id">ID</th>
          <th>Nome</th>
          <th>Espécie</th>
          <th>Ordem Solar</th>
          <th>Ingresso</th>
          <th>Status</th>
          <th><span class="visualmente-oculto">Ações</span></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($aspirantes as $a): ?>
          <tr>
            <td class="coluna-id"><?= (int) $a['id'] ?></td>
            <td>
              <?= e($a['nome']) ?><br>
              <span class="texto-suave"><?= e($a['email']) ?></span>
            </td>
            <td><?= e($a['especie']) ?><br><span class="texto-suave"><?= e($a['panteao_origem']) ?></span></td>
            <td><?= e($a['ordem_nome']) ?></td>
            <td><?= e(formatar_data($a['data_ingresso'])) ?></td>
            <td><span class="selo selo-<?= e($a['status']) ?>"><?= e(rotulo(STATUS_ASPIRANTE, $a['status'])) ?></span></td>
            <td>
              <div class="acoes">
                <a class="btn btn-sm" href="<?= e(url('painel/aspirantes/editar.php?id=' . (int) $a['id'])) ?>">Editar</a>
                <a class="btn btn-sm btn-perigo" href="<?= e(url('painel/aspirantes/excluir.php?id=' . (int) $a['id'])) ?>">Excluir</a>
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
