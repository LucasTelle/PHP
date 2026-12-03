<?php
/**
 * includes/verificacao.php
 * Protege as páginas do Portal Divino. Inclua no TOPO de toda página do
 * painel, antes do header.php e antes de qualquer HTML:
 *
 *   require_once __DIR__ . '/../../includes/verificacao.php';
 *
 * O login.php precisa gravar estas chaves na sessão ao autenticar:
 *   $_SESSION['usuario_id']    (int)    id da tabela usuarios
 *   $_SESSION['usuario_nome']  (string) nome exibido no painel
 *   $_SESSION['perfil']        (string) 'admin', 'divindade' ou 'aspirante'
 */

require_once __DIR__ . '/funcoes.php';

// Páginas do painel não ficam guardadas no cache: depois do logout, o botão
// "voltar" do navegador não mostra de novo a tela anterior.
header('Cache-Control: no-store');

// Sem login: vai para a tela de login
if (empty($_SESSION['usuario_id'])) {
    definir_mensagem('erro', 'Faça login para acessar o Portal Divino.');
    redirecionar(url('login.php'));
}

// Logado, mas sem permissão: volta para o site público
if (($_SESSION['perfil'] ?? '') !== 'admin') {
    definir_mensagem('erro', 'Acesso restrito ao Administrador Supremo.');
    redirecionar(url('index.php'));
}
