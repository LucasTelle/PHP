<?php
/**
 * logout.php: encerra a sessão e volta para a página inicial.
 */
require_once __DIR__ . '/includes/funcoes.php';

// 1) Esvazia os dados da sessão
$_SESSION = [];

// 2) Apaga o cookie da sessão no navegador
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

// 3) Destrói a sessão no servidor
session_destroy();

// 4) Abre uma sessão NOVA (com outro id), só para carregar a mensagem de despedida
session_id(session_create_id());
session_start();
definir_mensagem('sucesso', 'Você saiu do Portal Divino.');
redirecionar(url('index.php'));
