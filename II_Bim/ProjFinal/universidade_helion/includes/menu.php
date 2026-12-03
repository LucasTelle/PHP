<?php
/**
 * includes/menu.php
 * Menu de navegação. Incluído pelo header.php, que fornece:
 *   $areaPainel   false = menu público | true = menu do Portal Divino
 *   $paginaAtiva  chave do item que recebe o destaque (aria-current="page")
 *
 * Para esconder um módulo que não será entregue, apague ou comente a linha dele.
 * Formato: 'chave' => ['Texto do menu', 'caminho/do/arquivo.php']
 *
 * ATENÇÃO: este arquivo roda dentro do escopo da página que incluiu o header.
 * Por isso todas as variáveis daqui começam com "menu": assim nenhuma sobrescreve
 * uma variável da página (já aconteceu com $dados, usada nos formulários).
 */

if (!defined('USH_APP')) {
    http_response_code(403);
    exit('Acesso negado.');
}

if ($areaPainel) {
    $menuItens = [
        'painel'     => ['Visão Geral',           'painel/index.php'],
        'dashboard'  => ['Dashboard',             'painel/dashboard.php'],
        'aspirantes' => ['Aspirantes Solares',    'painel/aspirantes/listar.php'],
        'divindades' => ['Divindades Docentes',   'painel/divindades/listar.php'],
        'ordens'     => ['Ordens Solares',        'painel/ordens/listar.php'],
        'saberes'    => ['Saberes Solares',       'painel/saberes/listar.php'],
        'matriculas' => ['Matrículas Celestiais', 'painel/matriculas/listar.php'],
        'ciclos'     => ['Ciclos Solares',        'painel/ciclos/listar.php'],
    ];
    $menuClasse = 'painel-menu';
} else {
    $menuItens = [
        'inicio'   => ['Portal Solar',    'index.php'],
        'sobre'    => ['A Origem',        'sobre.php'],
        'ordens'   => ['Ordens Solares',  'ordens.php'],
        'panteao'  => ['Panteão Docente', 'panteao.php'],
        'ingresso' => ['Ingresso',        'ingresso.php'],
    ];
    $menuClasse = 'menu';
}

/** Gera o <li><a> de um item, marcando a página atual. */
$menuItem = function (string $menuChave, array $menuDados) use ($paginaAtiva): string {
    $atual = ($menuChave === $paginaAtiva) ? ' aria-current="page"' : '';
    return '<li><a href="' . e(url($menuDados[1])) . '"' . $atual . '>' . e($menuDados[0]) . '</a></li>';
};
?>
      <ul class="<?= $menuClasse ?>">
<?php foreach ($menuItens as $menuChave => $menuDados): ?>
        <?= $menuItem($menuChave, $menuDados) . "\n" ?>
<?php endforeach; ?>
<?php if ($areaPainel): ?>
        <li class="menu-sair"><a href="<?= e(url('index.php')) ?>">Ver o site</a></li>
        <li><a href="<?= e(url('logout.php')) ?>">Sair</a></li>
<?php else: ?>
        <li><a class="btn btn-claro btn-sm" href="<?= e(empty($_SESSION['usuario_id']) ? url('login.php') : url('painel/index.php')) ?>">Portal Divino</a></li>
<?php endif; ?>
      </ul>
