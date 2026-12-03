<?php
// Login de ADM: admin@helion.com
// Senha de ADM: Helion@123

require_once __DIR__ . '/includes/funcoes.php';
require_once __DIR__ . '/config/conexao.php';

// Quem já está logado não precisa ver o formulário
if (!empty($_SESSION['usuario_id'])) {
    redirecionar(url_inicial_do_perfil($_SESSION['perfil'] ?? ''));
}

// Hash de uma senha qualquer: usado quando o e-mail não existe, para que a
// resposta demore o mesmo tempo e não revele quais e-mails têm conta.
$hashFalso = '$2y$10$tbVl.MAEB6cIM5x6L05A6OtZwqCNavgJvIrYaBSMFLwilHKKDMQ3S';

$erros = [];
$email = '';

verificar_csrf($erros);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($erros['geral'])) {

    $email = post('email');
    $senha = post_sem_trim('senha');   // senha não passa por trim

    if (!validar_obrigatorio($email)) {
        $erros['email'] = 'Informe o e-mail.';
    } elseif (!validar_email($email)) {
        $erros['email'] = 'Informe um e-mail válido.';
    }
    if ($senha === '') {
        $erros['senha'] = 'Informe a senha.';
    }

    if (!$erros) {
        try {
            $st = $pdo->prepare("SELECT id, nome, senha, perfil FROM usuarios WHERE email = :email LIMIT 1");
            $st->bindValue(':email', $email);
            $st->execute();
            $usuario = $st->fetch();   // false se o e-mail não existir

            // password_verify roda sempre, existindo o usuário ou não
            $senhaCorreta = password_verify($senha, $usuario['senha'] ?? $hashFalso);

            if ($usuario !== false && $senhaCorreta) {
                // Nova identificação de sessão: evita a fixação de sessão
                session_regenerate_id(true);
                unset($_SESSION['csrf_token']);   // novo token para a sessão autenticada
                $_SESSION['usuario_id']   = (int) $usuario['id'];
                $_SESSION['usuario_nome'] = $usuario['nome'];
                $_SESSION['perfil']       = $usuario['perfil'];

                if ($usuario['perfil'] === 'admin') {
                    definir_mensagem('sucesso', 'Bem-vindo ao Portal Divino, ' . $usuario['nome'] . '.');
                } else {
                    definir_mensagem('sucesso', 'Você entrou, ' . $usuario['nome'] . '. A área de acompanhamento para aspirantes ainda será liberada.');
                }
                redirecionar(url_inicial_do_perfil($usuario['perfil']));
            }

            // Mesma mensagem para e-mail inexistente e senha errada
            $erros['geral'] = 'E-mail ou senha incorretos.';
        } catch (PDOException $e) {
            error_log('login.php: ' . $e->getMessage());
            $erros['geral'] = 'Não foi possível entrar agora. Tente novamente em instantes.';
        }
    }
}

$tituloPagina = 'Entrar';
$paginaAtiva  = '';
require_once __DIR__ . '/includes/header.php';
?>

<section class="pagina-topo">
  <div class="container">
    <h1>Portal Divino</h1>
    <p class="lead">Entre com o e-mail e a senha da sua conta.</p>
  </div>
</section>

<section class="secao">
  <div class="container">
<?php exibir_erros_formulario($erros); ?>

    <form class="formulario formulario-login" method="post" action="<?= e(url('login.php')) ?>" novalidate>
      <?= csrf_campo() ?>
      <div class="campo<?= classe_erro($erros, 'email') ?>">
        <label class="obrigatorio" for="email">E-mail</label>
        <input type="email" id="email" name="email" maxlength="150" autocomplete="email" value="<?= e($email) ?>">
        <?php erro_campo($erros, 'email'); ?>
      </div>

      <div class="campo<?= classe_erro($erros, 'senha') ?>">
        <label class="obrigatorio" for="senha">Senha</label>
        <input type="password" id="senha" name="senha" maxlength="72" autocomplete="current-password">
        <?php erro_campo($erros, 'senha'); ?>
      </div>

      <div class="formulario-acoes">
        <button class="btn btn-ouro" type="submit">Entrar</button>
      </div>
    </form>

    <p class="texto-centro" style="margin-top:1.5rem">
      Ainda não tem conta? <a href="<?= e(url('cadastro.php')) ?>">Candidate-se a Aspirante Solar</a>.
    </p>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
