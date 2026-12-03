<?php
/**
 * includes/footer.php
 * Fecha o layout aberto pelo header.php.
 * Use o mesmo valor de $areaPainel que a página definiu antes do header.
 *
 *   require_once __DIR__ . '/includes/footer.php';
 */
if (!defined('USH_APP')) {
    http_response_code(403);
    exit('Acesso negado.');
}

$areaPainel = $areaPainel ?? false;
?>

<?php if ($areaPainel): ?>
  </main>
</div>
<?php else: ?>
</main>

<footer class="rodape">
  <div class="container">
    <p class="rodape-lema">O conhecimento é a luz que jamais se apaga.</p>
    <p>Universidade fictícia criada para o projeto My Crazy University.</p>
    <p>Raphael Lucatelli, Faculdade Tecnológica Senac São José dos Pinhais.</p>
  </div>
</footer>
<?php endif; ?>

<script src="<?= e(url('js/scripts.js')) ?>" defer></script>
</body>
</html>
