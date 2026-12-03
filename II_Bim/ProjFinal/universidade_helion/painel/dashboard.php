<?php
/**
 * painel/dashboard.php: Dashboard da Universidade Solar de Hélion
 * Panorama geral com os números e os gráficos principais.
 *
 * Não tem filtros nem atualização ao vivo: os dados são lidos do banco quando
 * a página é aberta (para atualizar, basta recarregar).
 * Protegido por includes/verificacao.php: só o perfil admin entra.
 * Os gráficos usam apenas HTML, CSS e SVG, sem bibliotecas externas.
 */
require_once __DIR__ . '/../includes/verificacao.php';
require_once __DIR__ . '/../config/conexao.php';

/* =====================================================================
   FUNÇÕES LOCAIS (só existem nesta página)
   ===================================================================== */

/** Executa uma consulta fixa (sem dados do usuário) com prepared statement. */
function dash_consultar(PDO $pdo, string $sql): array
{
    $st = $pdo->prepare($sql);
    $st->execute();
    return $st->fetchAll();
}

/** Percentual inteiro de $parte em $todo (0 se $todo for zero). */
function dash_pct(int $parte, int $todo): int
{
    return $todo > 0 ? (int) round($parte / $todo * 100) : 0;
}

/** Dias inteiros de uma data até outra (negativo se a segunda for anterior). */
function dash_dias(DateTime $de, DateTime $ate): int
{
    return (int) $de->diff($ate)->format('%r%a');
}

/**
 * Barras horizontais. Cada item:
 *   rotulo (texto), valor (int), max (int, o valor que preenche a barra toda),
 *   texto (opcional, o que aparece à direita), classe (opcional, cor do preenchimento),
 *   selo (opcional, [classe, texto] mostrado ao lado do rótulo).
 */
function dash_barras(array $itens, string $descricao): void
{
    echo '<ul class="barras" aria-label="' . e($descricao) . '">';
    foreach ($itens as $i) {
        $p = $i['max'] > 0 ? min(100, (int) round($i['valor'] / $i['max'] * 100)) : 0;
        echo '<li class="barra-linha">';
        echo '<span class="barra-rotulo">' . e($i['rotulo']);
        if (!empty($i['selo'])) {
            echo ' <span class="selo selo-' . e($i['selo'][0]) . '">' . e($i['selo'][1]) . '</span>';
        }
        echo '</span>';
        echo '<span class="barra-valor">' . e($i['texto'] ?? $i['valor']) . '</span>';
        echo '<span class="barra-trilho" aria-hidden="true">'
           . '<span class="barra-preenchimento ' . e($i['classe'] ?? '') . '" style="--p:' . $p . '%"></span></span>';
        echo '</li>';
    }
    echo '</ul>';
}

/**
 * Gráfico de rosca em SVG. $fatias: lista de ['chave' => 'aprovado', 'valor' => 7].
 * A cor de cada fatia vem da classe "cor-<chave>" (css/painel.css).
 * O raio 15,9155 faz a circunferência valer 100, então o valor em % vira o tamanho do traço.
 */
function dash_rosca(array $fatias, int $total, string $rotuloTotal, string $descricao): void
{
    $comValor = array_filter($fatias, fn($f) => $f['valor'] > 0);
    $folga    = count($comValor) > 1 ? 0.6 : 0;   // espaço fino entre as fatias

    echo '<svg class="rosca" viewBox="0 0 42 42" role="img" aria-label="' . e($descricao) . '">';
    echo '<circle class="trilho" cx="21" cy="21" r="15.91549431"></circle>';

    $acumulado = 0.0;
    foreach ($comValor as $f) {
        $p     = $f['valor'] / $total * 100;
        $traco = max(0, $p - $folga);
        printf(
            '<circle class="cor-%s" cx="21" cy="21" r="15.91549431" stroke-dasharray="%.3F %.3F" stroke-dashoffset="%.3F"></circle>',
            e($f['chave']), $traco, 100 - $traco, 25 - $acumulado
        );
        $acumulado += $p;
    }

    echo '<text class="rosca-total" x="21" y="22.5">' . (int) $total . '</text>';
    echo '<text class="rosca-rotulo" x="21" y="27">' . e($rotuloTotal) . '</text>';
    echo '</svg>';
}

/* =====================================================================
   DADOS
   ===================================================================== */
$erroDados = false;
$hoje = new DateTime('today');

try {
    // Totais gerais (uma consulta, vários subselects)
    $totais = dash_consultar($pdo,
        "SELECT (SELECT COUNT(*) FROM aspirantes)                          AS aspirantes,
                (SELECT COUNT(*) FROM aspirantes WHERE status = 'graduado') AS graduados,
                (SELECT COUNT(*) FROM divindades)                          AS divindades,
                (SELECT COUNT(*) FROM divindades WHERE status = 'ativa')    AS divindades_ativas,
                (SELECT COUNT(*) FROM ordens_solares)                      AS ordens,
                (SELECT COUNT(*) FROM ordens_solares WHERE status = 'ativa') AS ordens_ativas,
                (SELECT COUNT(*) FROM saberes_solares)                     AS saberes,
                (SELECT COUNT(*) FROM saberes_solares WHERE status = 'ativo') AS saberes_ativos,
                (SELECT COUNT(*) FROM matriculas_celestiais)               AS matriculas"
    )[0];

    // Aspirantes e matrículas por status
    $porStatusAspirante = array_column(
        dash_consultar($pdo, "SELECT status, COUNT(*) AS total FROM aspirantes GROUP BY status"),
        'total', 'status'
    );
    $porStatusMatricula = array_column(
        dash_consultar($pdo, "SELECT status, COUNT(*) AS total FROM matriculas_celestiais GROUP BY status"),
        'total', 'status'
    );

    // Ocupação de cada Ordem (mesma regra da Visão Geral: matrículas pendentes, confirmadas e em andamento)
    $ordens = dash_consultar($pdo,
        "SELECT o.id, o.nome, o.limite_aspirantes, o.status,
                (SELECT COUNT(*)
                   FROM matriculas_celestiais m
                  WHERE m.ordem_solar_id = o.id
                    AND m.status IN ('pendente', 'confirmada', 'em_andamento')) AS ocupacao
           FROM ordens_solares o
          ORDER BY o.nome"
    );

    // Matrículas por Ciclo Solar (inclui ciclos sem nenhuma matrícula)
    $ciclos = dash_consultar($pdo,
        "SELECT c.id, c.nome, c.status, COUNT(m.id) AS total
           FROM ciclos_solares c
           LEFT JOIN matriculas_celestiais m ON m.ciclo_solar_id = c.id
          GROUP BY c.id, c.nome, c.status, c.data_inicio
          ORDER BY c.data_inicio"
    );

    // Origem (panteão) e espécie dos aspirantes. Espécies com variação de gênero são agrupadas.
    $origens = dash_consultar($pdo,
        "SELECT panteao_origem AS rotulo, COUNT(*) AS total
           FROM aspirantes
          GROUP BY panteao_origem
          ORDER BY total DESC, rotulo ASC"
    );
    $especies = dash_consultar($pdo,
        "SELECT CASE WHEN especie LIKE 'Semideus%'        THEN 'Semideus(a)'
                     WHEN especie LIKE 'Mortal escolhid%' THEN 'Mortal escolhido(a)'
                     ELSE especie END AS rotulo,
                COUNT(*) AS total
           FROM aspirantes
          GROUP BY rotulo
          ORDER BY total DESC, rotulo ASC"
    );

    // Ciclo ativo e próximo ciclo planejado
    $cicloAtivo = dash_consultar($pdo,
        "SELECT nome, data_inicio, data_fim FROM ciclos_solares
          WHERE status = 'ativo' ORDER BY data_inicio DESC LIMIT 1"
    )[0] ?? null;
    $cicloProximo = dash_consultar($pdo,
        "SELECT nome, data_inicio FROM ciclos_solares
          WHERE status = 'planejado' ORDER BY data_inicio ASC LIMIT 1"
    )[0] ?? null;

    // Divindades inativas que ainda respondem por saberes ativos
    $docentesInativos = dash_consultar($pdo,
        "SELECT d.nome, COUNT(s.id) AS saberes
           FROM divindades d
           JOIN saberes_solares s ON s.divindade_id = d.id AND s.status = 'ativo'
          WHERE d.status = 'inativa'
          GROUP BY d.id, d.nome
          ORDER BY d.nome"
    );
} catch (PDOException $e) {
    error_log('painel/dashboard.php: ' . $e->getMessage());
    $erroDados = true;
}

/* =====================================================================
   CÁLCULOS A PARTIR DOS DADOS
   ===================================================================== */
if (!$erroDados) {
    $totalAspirantes  = (int) $totais['aspirantes'];
    $totalMatriculas  = (int) $totais['matriculas'];

    // Ordens: percentual de ocupação de cada uma, e vagas totais das Ordens ativas
    $vagas = 0;
    $ocupadas = 0;
    foreach ($ordens as &$o) {
        $o['pct'] = dash_pct((int) $o['ocupacao'], (int) $o['limite_aspirantes']);
        if ($o['status'] === 'ativa') {
            $vagas    += (int) $o['limite_aspirantes'];
            $ocupadas += (int) $o['ocupacao'];
        }
    }
    unset($o);
    $ocupacaoGeral = dash_pct($ocupadas, $vagas);

    // Origens: as 6 maiores e o restante agrupado em "Outros"
    $origensTopo  = array_slice($origens, 0, 6);
    $origensResto = array_slice($origens, 6);
    if ($origensResto) {
        $origensTopo[] = [
            'rotulo' => 'Outros (' . count($origensResto) . ' panteões)',
            'total'  => array_sum(array_column($origensResto, 'total')),
        ];
    }

    // Progresso do ciclo ativo
    if ($cicloAtivo) {
        $inicio    = new DateTime($cicloAtivo['data_inicio']);
        $fim       = new DateTime($cicloAtivo['data_fim']);
        $diasTotal = dash_dias($inicio, $fim) + 1;
        $diasPassados = max(0, min($diasTotal, dash_dias($inicio, $hoje) + 1));
        $diasRestantes = dash_dias($hoje, $fim);
        $progressoCiclo = dash_pct($diasPassados, $diasTotal);
    }

    // Destaques em texto (os que pedem atenção ganham o tipo "aviso")
    $destaques = [];

    $maisProcuradas = array_filter($ordens, fn($o) => (int) $o['ocupacao'] > 0);
    usort($maisProcuradas, fn($a, $b) => [$b['ocupacao'], $b['pct']] <=> [$a['ocupacao'], $a['pct']]);
    if ($maisProcuradas) {
        $o = $maisProcuradas[0];
        $destaques[] = ['normal', 'Ordem mais procurada',
            $o['nome'] . ', com ' . plural((int) $o['ocupacao'], 'matrícula ativa', 'matrículas ativas')
            . ' (' . $o['pct'] . '% das ' . (int) $o['limite_aspirantes'] . ' vagas).'];
    }
    if ($vagas > 0) {
        $destaques[] = ['normal', 'Vagas livres',
            'Das ' . $vagas . ' vagas das Ordens ativas, ' . ($vagas - $ocupadas)
            . ' estão livres: a ocupação geral é de ' . $ocupacaoGeral . '%.'];
    }
    if ($origens && $totalAspirantes > 0) {
        $destaques[] = ['normal', 'Origem predominante',
            $origens[0]['rotulo'] . ', com ' . plural((int) $origens[0]['total'], 'aspirante', 'aspirantes')
            . ' (' . dash_pct((int) $origens[0]['total'], $totalAspirantes) . '% do total).'];
    }

    $suspensos = (int) ($porStatusAspirante['suspenso'] ?? 0);
    if ($suspensos > 0) {
        $destaques[] = ['aviso', 'Aspirantes suspensos',
            plural($suspensos, 'aspirante está suspenso', 'aspirantes estão suspensos')
            . ' (' . dash_pct($suspensos, $totalAspirantes) . '% do total).'];
    }
    $pendentes = (int) ($porStatusMatricula['pendente'] ?? 0);
    if ($pendentes > 0) {
        $destaques[] = ['aviso', 'Matrículas pendentes',
            plural($pendentes, 'matrícula aguarda confirmação', 'matrículas aguardam confirmação') . '.'];
    }
    foreach ($docentesInativos as $d) {
        $destaques[] = ['aviso', 'Docência',
            $d['nome'] . ', divindade inativa, ainda é responsável por '
            . plural((int) $d['saberes'], 'saber ativo', 'saberes ativos') . '.'];
    }
    if ($cicloAtivo && $diasRestantes < 0) {
        $destaques[] = ['aviso', 'Ciclo ativo',
            'A data final de ' . $cicloAtivo['nome'] . ' já passou e o ciclo continua como ativo.'];
    }
}

$areaPainel   = true;
$tituloPagina = 'Dashboard';
$paginaAtiva  = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<header class="painel-topo">
  <div>
    <h1>Dashboard</h1>
    <p>Panorama geral da Universidade Solar de Hélion.</p>
  </div>
  <p class="texto-suave">Dados de <?= e($hoje->format('d/m/Y')) ?>, lidos do banco ao abrir a página.</p>
</header>

<?php if ($erroDados): ?>
  <div class="alerta alerta-erro">Não foi possível carregar o dashboard agora. Tente novamente em instantes.</div>

<?php else: ?>
<div class="dash">

  <!-- ============ Números principais ============ -->
  <section class="contadores" aria-label="Números principais">
    <div class="contador">
      <span class="contador-valor"><?= $totalAspirantes ?></span>
      <span class="contador-rotulo">Aspirantes Solares</span>
      <span class="contador-detalhe"><?= (int) ($porStatusAspirante['em_formacao'] ?? 0) ?> em formação</span>
    </div>
    <div class="contador">
      <span class="contador-valor"><?= (int) $totais['graduados'] ?></span>
      <span class="contador-rotulo">Graduados</span>
      <span class="contador-detalhe"><?= dash_pct((int) $totais['graduados'], $totalAspirantes) ?>% dos aspirantes</span>
    </div>
    <div class="contador">
      <span class="contador-valor"><?= (int) $totais['divindades_ativas'] ?></span>
      <span class="contador-rotulo">Divindades ativas</span>
      <span class="contador-detalhe">de <?= (int) $totais['divindades'] ?> cadastradas</span>
    </div>
    <div class="contador">
      <span class="contador-valor"><?= (int) $totais['ordens_ativas'] ?></span>
      <span class="contador-rotulo">Ordens ativas</span>
      <span class="contador-detalhe">de <?= (int) $totais['ordens'] ?> cadastradas</span>
    </div>
    <div class="contador">
      <span class="contador-valor"><?= (int) $totais['saberes_ativos'] ?></span>
      <span class="contador-rotulo">Saberes ativos</span>
      <span class="contador-detalhe">de <?= (int) $totais['saberes'] ?> cadastrados</span>
    </div>
    <div class="contador">
      <span class="contador-valor"><?= $ocupacaoGeral ?>%</span>
      <span class="contador-rotulo">Ocupação das vagas</span>
      <span class="contador-detalhe"><?= $ocupadas ?> de <?= $vagas ?> vagas</span>
    </div>
  </section>

  <!-- ============ Ciclo ativo e destaques ============ -->
  <div class="dash-grade dash-grade-largo">
    <article class="dash-card">
      <h2 class="dash-titulo">Ciclo Solar ativo</h2>
<?php if ($cicloAtivo): ?>
      <p class="ciclo-nome"><?= e($cicloAtivo['nome']) ?></p>
      <p class="texto-suave">De <?= e(formatar_data($cicloAtivo['data_inicio'])) ?> a <?= e(formatar_data($cicloAtivo['data_fim'])) ?></p>
      <div class="barra-trilho barra-trilho-grossa" role="progressbar" aria-label="Progresso do ciclo ativo"
           aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $progressoCiclo ?>">
        <span class="barra-preenchimento" style="--p:<?= $progressoCiclo ?>%"></span>
      </div>
      <p class="ciclo-andamento">
        <span>Dia <?= $diasPassados ?> de <?= $diasTotal ?> (<?= $progressoCiclo ?>%)</span>
        <span>
<?php if ($diasRestantes > 0): ?>
          faltam <?= e(plural($diasRestantes, 'dia', 'dias')) ?>
<?php elseif ($diasRestantes === 0): ?>
          termina hoje
<?php else: ?>
          prazo final já passou
<?php endif; ?>
        </span>
      </p>
<?php else: ?>
      <p class="texto-suave">Nenhum ciclo está ativo no momento.</p>
<?php endif; ?>
<?php if ($cicloProximo): ?>
      <p class="ciclo-proximo">Próximo: <strong><?= e($cicloProximo['nome']) ?></strong>, a partir de <?= e(formatar_data($cicloProximo['data_inicio'])) ?>.</p>
<?php endif; ?>
    </article>

    <article class="dash-card">
      <h2 class="dash-titulo">Destaques</h2>
<?php if ($destaques): ?>
      <ul class="destaques">
<?php foreach ($destaques as [$tipo, $rotuloDestaque, $textoDestaque]): ?>
        <li class="destaque-<?= e($tipo) ?>">
          <span class="destaque-rotulo"><?= e($rotuloDestaque) ?></span>
          <span><?= e($textoDestaque) ?></span>
        </li>
<?php endforeach; ?>
      </ul>
<?php else: ?>
      <p class="texto-suave">Ainda não há dados suficientes para gerar destaques.</p>
<?php endif; ?>
    </article>
  </div>

  <!-- ============ Aspirantes ============ -->
  <h2 class="painel-subtitulo">Aspirantes</h2>
  <div class="dash-grade">

    <article class="dash-card">
      <h3>Situação dos aspirantes</h3>
      <p class="texto-suave">Quantos estão em cada etapa.</p>
<?php
    $fatiasAspirantes = [];
    foreach (STATUS_ASPIRANTE as $chave => $nome) {
        $fatiasAspirantes[] = ['chave' => $chave, 'valor' => (int) ($porStatusAspirante[$chave] ?? 0)];
    }
?>
      <div class="rosca-bloco">
        <?php dash_rosca($fatiasAspirantes, $totalAspirantes, 'aspirantes', 'Aspirantes por situação'); ?>
        <ul class="legenda">
<?php foreach ($fatiasAspirantes as $f): ?>
          <li>
            <span class="amostra cor-<?= e($f['chave']) ?>" aria-hidden="true"></span>
            <?= e(rotulo(STATUS_ASPIRANTE, $f['chave'])) ?>
            <span class="legenda-valor"><?= $f['valor'] ?> <small>(<?= dash_pct($f['valor'], $totalAspirantes) ?>%)</small></span>
          </li>
<?php endforeach; ?>
        </ul>
      </div>
    </article>

    <article class="dash-card">
      <h3>Origem dos aspirantes</h3>
      <p class="texto-suave">Panteões que mais enviam aspirantes.</p>
<?php
    $maxOrigem = $origensTopo ? max(array_column($origensTopo, 'total')) : 0;
    $itensOrigem = [];
    foreach ($origensTopo as $r) {
        $itensOrigem[] = ['rotulo' => $r['rotulo'], 'valor' => (int) $r['total'], 'max' => (int) $maxOrigem, 'classe' => 'preench-noite'];
    }
    dash_barras($itensOrigem, 'Aspirantes por panteão de origem');
?>
    </article>

    <article class="dash-card">
      <h3>Espécie dos aspirantes</h3>
      <p class="texto-suave">Semideuses, mortais escolhidos e outros.</p>
<?php
    $maxEspecie = $especies ? max(array_column($especies, 'total')) : 0;
    $itensEspecie = [];
    foreach ($especies as $r) {
        $itensEspecie[] = ['rotulo' => $r['rotulo'], 'valor' => (int) $r['total'], 'max' => (int) $maxEspecie];
    }
    dash_barras($itensEspecie, 'Aspirantes por espécie');
?>
    </article>
  </div>

  <!-- ============ Ordens e matrículas ============ -->
  <h2 class="painel-subtitulo">Ordens e matrículas</h2>
  <div class="dash-grade">

    <article class="dash-card">
      <h3>Ocupação das Ordens</h3>
      <p class="texto-suave">Matrículas ativas em relação ao limite de vagas.</p>
<?php
    $itensOrdens = [];
    foreach ($ordens as $o) {
        $itensOrdens[] = [
            'rotulo' => $o['nome'],
            'valor'  => (int) $o['ocupacao'],
            'max'    => (int) $o['limite_aspirantes'],
            'texto'  => (int) $o['ocupacao'] . ' de ' . (int) $o['limite_aspirantes'] . ' · ' . $o['pct'] . '%',
            'selo'   => $o['status'] === 'ativa' ? null : [$o['status'], rotulo(STATUS_ORDEM, $o['status'])],
        ];
    }
    dash_barras($itensOrdens, 'Ocupação de cada Ordem Solar');
?>
    </article>

    <article class="dash-card">
      <h3>Matrículas por situação</h3>
      <p class="texto-suave"><?= e(plural($totalMatriculas, 'matrícula registrada', 'matrículas registradas')) ?>.</p>
<?php
    $maxMatricula = $porStatusMatricula ? max(array_map('intval', $porStatusMatricula)) : 0;
    $itensMatriculas = [];
    foreach (STATUS_MATRICULA as $chave => $nome) {
        $n = (int) ($porStatusMatricula[$chave] ?? 0);
        $itensMatriculas[] = [
            'rotulo' => $nome,
            'valor'  => $n,
            'max'    => $maxMatricula,
            'texto'  => $n . ' · ' . dash_pct($n, $totalMatriculas) . '%',
            'classe' => 'cor-' . $chave,
        ];
    }
    dash_barras($itensMatriculas, 'Matrículas por situação');
?>
    </article>

    <article class="dash-card">
      <h3>Matrículas por Ciclo Solar</h3>
      <p class="texto-suave">Movimento de cada período letivo.</p>
<?php
    $maxCiclo = $ciclos ? max(array_column($ciclos, 'total')) : 0;
    $itensCiclos = [];
    foreach ($ciclos as $c) {
        $itensCiclos[] = [
            'rotulo' => $c['nome'],
            'valor'  => (int) $c['total'],
            'max'    => (int) $maxCiclo,
            'selo'   => [$c['status'], rotulo(STATUS_CICLO, $c['status'])],
        ];
    }
    dash_barras($itensCiclos, 'Matrículas por Ciclo Solar');
?>
    </article>
  </div>

</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
