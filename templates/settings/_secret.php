<div class="field">
  <label for="f-<?= e($name) ?>"><span><?= e($label) ?></span></label>
  <input id="f-<?= e($name) ?>" type="password" name="<?= e($name) ?>" autocomplete="new-password" placeholder="<?= $isSet ? e(__('•••••••• (enregistré — laisser vide pour conserver)')) : '' ?>">
  <?php if ($isSet): ?><label class="check small"><input type="checkbox" name="<?= e($name) ?>_clear" value="1"> <?= e(__('Effacer la valeur enregistrée')) ?></label><?php endif; ?>
</div>
