<nav class="langswitch" aria-label="<?= e(__('Langue')) ?> / Language">
  <?php foreach (['fr' => 'Français', 'en' => 'English'] as $code => $label): ?>
    <a href="<?= e(Lang::switchUrl($code)) ?>" class="langswitch__link<?= $code === Lang::current() ? ' is-active' : '' ?>"
       lang="<?= $code ?>" hreflang="<?= $code ?>" title="<?= $label ?>"<?= $code === Lang::current() ? ' aria-current="true"' : '' ?>><?= strtoupper($code) ?></a>
  <?php endforeach; ?>
</nav>
