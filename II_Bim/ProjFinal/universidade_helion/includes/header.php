<?php
/**
 * includes/header.php
 * Abre a página: <head>, cabeçalho (ou menu lateral do painel) e o <main>.
 * É fechado por includes/footer.php.
 *
 * Variáveis que a página define ANTES de incluir (todas opcionais):
 *   $tituloPagina     título da aba. Ex.: 'Ordens Solares'
 *   $descricaoPagina  descrição para buscadores
 *   $paginaAtiva      chave do item de menu a destacar. Ex.: 'ordens'
 *   $areaPainel       true nas páginas do Portal Divino (layout com menu lateral)
 *
 * Página pública:
 *   $tituloPagina = 'Ordens Solares';
 *   $paginaAtiva  = 'ordens';
 *   require_once __DIR__ . '/includes/header.php';
 *
 * Página do painel (ex.: painel/aspirantes/listar.php):
 *   require_once __DIR__ . '/../../includes/verificacao.php';
 *   $areaPainel   = true;
 *   $tituloPagina = 'Aspirantes Solares';
 *   $paginaAtiva  = 'aspirantes';
 *   require_once __DIR__ . '/../../includes/header.php';
 */

require_once __DIR__ . '/funcoes.php';

$areaPainel      = $areaPainel      ?? false;
$paginaAtiva     = $paginaAtiva     ?? '';
$tituloPagina    = $tituloPagina    ?? '';
$descricaoPagina = $descricaoPagina ?? 'Universidade Solar de Hélion: a instituição celestial que forma divindades, semideuses e mortais escolhidos.';

$nomeSite = 'Universidade Solar de Hélion';
$tituloCompleto = ($tituloPagina !== '') ? $tituloPagina . ' | ' . $nomeSite : $nomeSite;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($tituloCompleto) ?></title>
  <meta name="description" content="<?= e($descricaoPagina) ?>">
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%230B1330'/%3E%3Ccircle cx='16' cy='16' r='9' fill='%23D9BE7C'/%3E%3Ccircle cx='16' cy='16' r='5' fill='%23B8933F'/%3E%3C/svg%3E">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Marcellus&family=Figtree:wght@400;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= e(url('css/estilo.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('css/formularios.css')) ?>">
<?php if ($areaPainel): ?>
  <link rel="stylesheet" href="<?= e(url('css/painel.css')) ?>">
<?php endif; ?>
</head>
<body<?= $areaPainel ? ' class="painel"' : '' ?>>
<a class="pular-conteudo" href="#conteudo">Pular para o conteúdo</a>

<?php if ($areaPainel): ?>
<!-- ============ PORTAL DIVINO (painel) ============ -->
<div class="painel-layout">
  <aside class="painel-lateral">
    <a class="painel-marca" href="<?= e(url('painel/index.php')) ?>">
      <span class="marca-sol" aria-hidden="true"></span>
      <span>Portal<br>Divino</span>
    </a>
<?php if (!empty($_SESSION['usuario_nome'])): ?>
    <p class="painel-usuario">Conectado como <strong><?= e($_SESSION['usuario_nome']) ?></strong></p>
<?php endif; ?>
    <nav aria-label="Menu do painel">
<?php require __DIR__ . '/menu.php'; ?>
    </nav>
  </aside>

  <main class="painel-conteudo" id="conteudo">
<?php exibir_mensagem(); ?>

<?php else: ?>
<!-- ============ ÁREA PÚBLICA ============ -->
<header class="cabecalho">
  <div class="container">
    <a class="marca" href="<?= e(url('index.php')) ?>">
      <span class="marca-sol" aria-hidden="true"></span>
      <span>Universidade<br>Solar de Hélion</span>
    </a>
    <nav aria-label="Menu principal">
<?php require __DIR__ . '/menu.php'; ?>
    </nav>
  </div>
</header>

<main id="conteudo">
<?php if (!empty($_SESSION['mensagem'])): ?>
  <div class="container"><?php exibir_mensagem(); ?></div>
<?php endif; ?>

<?php endif; ?>
