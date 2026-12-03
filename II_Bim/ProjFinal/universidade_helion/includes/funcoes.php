<?php
/**
 * includes/funcoes.php
 * Funções auxiliares compartilhadas por todas as páginas.
 *
 * Deve ser incluído ANTES de qualquer saída HTML, porque inicia a sessão
 * (usada nas mensagens de sucesso/erro e no login).
 *   require_once __DIR__ . '/funcoes.php';
 */

// Marca que o sistema está rodando: os arquivos de apoio (menu.php, footer.php)
// recusam ser abertos direto pelo navegador quando esta constante não existe.
define('USH_APP', true);

if (session_status() === PHP_SESSION_NONE) {
    // Cookie de sessão inacessível ao JavaScript e não enviado em requisições de outros sites
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// Cabeçalhos de segurança
header('X-Content-Type-Options: nosniff');   // o navegador não "adivinha" o tipo do arquivo
header('X-Frame-Options: SAMEORIGIN');       // outros sites não podem exibir o nosso em um <iframe>
header('Referrer-Policy: same-origin');      // o endereço das páginas não vaza para outros sites

/* =====================================================================
   LISTAS DE VALORES PERMITIDOS (valor no banco => texto exibido)
   Os mesmos valores dos ENUMs do arquivo banco/universidade_helion.sql
   ===================================================================== */
const STATUS_ASPIRANTE = [
    'em_formacao' => 'Em formação',
    'aprovado'    => 'Aprovado',
    'suspenso'    => 'Suspenso',
    'graduado'    => 'Graduado',
];
const STATUS_ORDEM      = ['ativa' => 'Ativa', 'inativa' => 'Inativa'];
const STATUS_DIVINDADE  = ['ativa' => 'Ativa', 'inativa' => 'Inativa'];
const STATUS_SABER      = ['ativo' => 'Ativo', 'inativo' => 'Inativo'];
const STATUS_CICLO      = ['planejado' => 'Planejado', 'ativo' => 'Ativo', 'encerrado' => 'Encerrado'];
const STATUS_MATRICULA  = [
    'pendente'     => 'Pendente',
    'confirmada'   => 'Confirmada',
    'em_andamento' => 'Em andamento',
    'concluida'    => 'Concluída',
    'cancelada'    => 'Cancelada',
];
const NIVEIS_SABER = [
    'iniciante'     => 'Iniciante',
    'intermediario' => 'Intermediário',
    'avancado'      => 'Avançado',
];

/* =====================================================================
   SAÍDA SEGURA
   ===================================================================== */

/** Escapa um valor para exibir no HTML (htmlspecialchars). Use em TODA saída. */
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

/** Devolve o texto exibido de um valor de ENUM (ex.: 'em_formacao' => 'Em formação'). */
function rotulo(array $lista, $valor): string
{
    return $lista[$valor] ?? (string) $valor;
}

/** Formata uma data do banco (Y-m-d) para dd/mm/aaaa. */
function formatar_data($data): string
{
    if (empty($data)) {
        return '';
    }
    $d = DateTime::createFromFormat('Y-m-d', $data);
    return $d ? $d->format('d/m/Y') : (string) $data;
}

/** Número com a palavra no singular ou plural. Ex.: plural(1, 'ciclo', 'ciclos') => '1 ciclo'. */
function plural(int $n, string $singular, string $plural): string
{
    return $n . ' ' . ($n === 1 ? $singular : $plural);
}

/* =====================================================================
   ENTRADA DE DADOS
   ===================================================================== */

/**
 * Lê um campo do POST, sem espaços nas pontas.
 * Devolve '' se o campo não existir ou se não for texto (ex.: nome[]=x chega como array).
 */
function post(string $campo): string
{
    return (isset($_POST[$campo]) && is_string($_POST[$campo])) ? trim($_POST[$campo]) : '';
}

/** Igual a post(), mas sem trim: use em senhas, onde os espaços fazem parte do valor. */
function post_sem_trim(string $campo): string
{
    return (isset($_POST[$campo]) && is_string($_POST[$campo])) ? $_POST[$campo] : '';
}

/** Lê um parâmetro da URL (GET), sem espaços nas pontas. Devolve '' se não existir ou não for texto. */
function get(string $campo): string
{
    return (isset($_GET[$campo]) && is_string($_GET[$campo])) ? trim($_GET[$campo]) : '';
}

/**
 * Valor para reexibir em um campo de formulário após erro de validação.
 * Já vem escapado. Ex.: value="<?= antigo('nome') ?>"
 * Na edição, passe o valor vindo do banco como segundo argumento.
 */
function antigo(string $campo, $padrao = ''): string
{
    if (isset($_POST[$campo]) && is_string($_POST[$campo])) {
        return e($_POST[$campo]);
    }
    return e($padrao);
}

/* =====================================================================
   VALIDAÇÃO (todas devolvem true se o valor é válido)
   ===================================================================== */

function validar_obrigatorio($valor): bool
{
    return trim((string) $valor) !== '';
}

/** O texto precisa ter pelo menos uma letra (de qualquer alfabeto): recusa "12345" e "@@@". */
function validar_contem_letra($valor): bool
{
    return is_string($valor) && preg_match('/\p{L}/u', $valor) === 1;
}

function validar_tamanho($valor, int $min, int $max): bool
{
    $tamanho = mb_strlen(trim((string) $valor), 'UTF-8');
    return $tamanho >= $min && $tamanho <= $max;
}

function validar_email($valor): bool
{
    return filter_var($valor, FILTER_VALIDATE_EMAIL) !== false;
}

/** Inteiro dentro de um intervalo (ex.: carga horária entre 1 e 500). */
function validar_inteiro($valor, int $min = 0, ?int $max = null): bool
{
    $opcoes = ['min_range' => $min];
    if ($max !== null) {
        $opcoes['max_range'] = $max;
    }
    return filter_var($valor, FILTER_VALIDATE_INT, ['options' => $opcoes]) !== false;
}

/** Data real no formato Y-m-d (rejeita 2026-02-31). */
function validar_data($valor): bool
{
    $d = DateTime::createFromFormat('Y-m-d', (string) $valor);
    return $d !== false && $d->format('Y-m-d') === $valor;
}

/** O valor precisa ser uma das chaves da lista (ex.: STATUS_ASPIRANTE). */
function validar_opcao($valor, array $lista): bool
{
    return (is_string($valor) || is_int($valor)) && array_key_exists($valor, $lista);
}

/* =====================================================================
   MENSAGENS (sucesso e erro), mantidas na sessão até serem exibidas
   ===================================================================== */

/** Guarda uma mensagem para a próxima página exibida. $tipo: 'sucesso' ou 'erro'. */
function definir_mensagem(string $tipo, string $texto): void
{
    $_SESSION['mensagem'] = ['tipo' => $tipo, 'texto' => $texto];
}

/** Exibe a mensagem guardada (se houver) e a apaga. Chame no header ou no topo da página. */
function exibir_mensagem(): void
{
    if (empty($_SESSION['mensagem'])) {
        return;
    }
    $tipo  = $_SESSION['mensagem']['tipo'] === 'sucesso' ? 'sucesso' : 'erro';
    $texto = $_SESSION['mensagem']['texto'];
    unset($_SESSION['mensagem']);

    echo '<div class="alerta alerta-' . $tipo . '">' . e($texto) . '</div>';
}

/** Classe extra para um .campo com erro. Ex.: <div class="campo<?= classe_erro($erros, 'nome') ?>"> */
function classe_erro(array $erros, string $campo): string
{
    return isset($erros[$campo]) ? ' campo-erro' : '';
}

/** Mensagem de erro abaixo de um campo (não imprime nada se o campo estiver válido). */
function erro_campo(array $erros, string $campo): void
{
    if (isset($erros[$campo])) {
        echo '<p class="mensagem-campo">' . e($erros[$campo]) . '</p>';
    }
}

/** Exibe uma lista de erros de validação (array de textos). */
function exibir_erros(array $erros): void
{
    if (!$erros) {
        return;
    }
    echo '<div class="alerta alerta-erro"><strong>Corrija os campos abaixo:</strong><ul>';
    foreach ($erros as $erro) {
        echo '<li>' . e($erro) . '</li>';
    }
    echo '</ul></div>';
}

/* =====================================================================
   PROTEÇÃO CONTRA CSRF
   Todo formulário POST leva um token secreto, guardado na sessão. Um site
   malicioso não conhece esse token, então não consegue enviar formulários
   em nome do usuário logado.
   ===================================================================== */
const MSG_CSRF = 'O formulário expirou ou é inválido. Recarregue a página e tente novamente.';

/** Token da sessão atual (criado na primeira vez que é pedido). */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Campo oculto para colocar dentro de todo <form method="post">. */
function csrf_campo(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** O token enviado no POST é o da sessão? (comparação em tempo constante) */
function csrf_valido(): bool
{
    $enviado = post('csrf_token');
    return $enviado !== '' && hash_equals(csrf_token(), $enviado);
}

/** Se for um POST com token inválido, registra o erro 'geral' (as páginas então não processam o POST). */
function verificar_csrf(array &$erros): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_valido()) {
        $erros['geral'] = MSG_CSRF;
    }
}

/* =====================================================================
   NAVEGAÇÃO E PAGINAÇÃO
   ===================================================================== */

/**
 * Exibe os erros de um formulário: o erro 'geral' (falha do sistema ou login recusado)
 * vira um alerta simples; os demais, a lista "Corrija os campos abaixo".
 */
function exibir_erros_formulario(array $erros): void
{
    if (isset($erros['geral'])) {
        echo '<div class="alerta alerta-erro">' . e($erros['geral']) . '</div>';
        unset($erros['geral']);
    }
    exibir_erros(array_values($erros));
}

/** Página para onde cada perfil vai depois de entrar. */
function url_inicial_do_perfil(string $perfil): string
{
    return $perfil === 'admin' ? url('painel/index.php') : url('index.php');
}

/** Redireciona para outra página e encerra o script. */
function redirecionar(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * URL base do projeto, calculada a partir da pasta onde ele está.
 * Ex.: http://localhost/universidade_helion/  =>  '/universidade_helion/'
 * Funciona de qualquer página, inclusive de painel/aspirantes/.
 */
function url_base(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $raiz = rtrim(str_replace('\\', '/', (string) realpath(__DIR__ . '/..')), '/');
    $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $docRoot = rtrim(str_replace('\\', '/', (string) (realpath($docRoot) ?: $docRoot)), '/');

    // stripos: no Windows, "C:" e "c:" são a mesma unidade
    $base = ($docRoot !== '' && stripos($raiz, $docRoot) === 0)
        ? substr($raiz, strlen($docRoot)) . '/'
        : '/';

    return $base;
}

/** Monta o endereço de um arquivo do projeto. Ex.: url('css/estilo.css'). */
function url(string $caminho = ''): string
{
    return url_base() . ltrim($caminho, '/');
}

/** Número da página pedida na URL (?pagina=3). Nunca menor que 1. */
function pagina_atual(): int
{
    $pagina = filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT);
    return ($pagina !== false && $pagina > 0) ? $pagina : 1;
}

/**
 * Exibe os links de paginação: Anterior, números (com reticências) e Próxima.
 * Os links preservam pesquisa, filtro e ordenação (usam url_com()).
 */
function exibir_paginacao(int $pagina, int $totalPaginas): void
{
    if ($totalPaginas <= 1) {
        return;
    }

    echo '<nav aria-label="Paginação"><ul class="paginacao">';

    // Anterior
    if ($pagina > 1) {
        echo '<li><a href="' . e(url_com(['pagina' => $pagina - 1])) . '">Anterior</a></li>';
    } else {
        echo '<li><span class="desativado">Anterior</span></li>';
    }

    // Primeira, última e as vizinhas da página atual
    $numeros = array_unique(array_merge(
        [1, $totalPaginas],
        range(max(1, $pagina - 2), min($totalPaginas, $pagina + 2))
    ));
    sort($numeros);

    $anterior = 0;
    foreach ($numeros as $n) {
        if ($anterior && $n - $anterior > 1) {
            echo '<li><span class="desativado">…</span></li>';
        }
        if ($n === $pagina) {
            echo '<li><span class="atual" aria-current="page">' . $n . '</span></li>';
        } else {
            echo '<li><a href="' . e(url_com(['pagina' => $n])) . '">' . $n . '</a></li>';
        }
        $anterior = $n;
    }

    // Próxima
    if ($pagina < $totalPaginas) {
        echo '<li><a href="' . e(url_com(['pagina' => $pagina + 1])) . '">Próxima</a></li>';
    } else {
        echo '<li><span class="desativado">Próxima</span></li>';
    }

    echo '</ul></nav>';
}

/**
 * Monta uma URL mantendo pesquisa, filtro e ordenação atuais.
 * Ex.: url_com(['pagina' => 3])  =>  ?busca=ap&status=aprovado&pagina=3
 */
function url_com(array $novos): string
{
    return '?' . http_build_query(array_merge($_GET, $novos));
}
