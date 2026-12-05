<?php
/**
 * Formulaire d'inscription : champs fixes puis questions de l'évènement.
 * Utilisé par la page d'inscription (dans la fenêtre « Inscription ») et par l'aperçu de la vue Détails.
 * @var array $fields @var string $lang @var array $old @var array $fieldErrors @var bool $hideUnit
 * @var string $action @var bool $preview @var array $e
 */
$t = static fn(string $k) => I18n::t($k, $lang);
$preview = !empty($preview);
$old = $old ?? [];
$fieldErrors = $fieldErrors ?? [];
$q = $old['q'] ?? [];
$one = static fn($v) => is_array($v) ? (string) (reset($v) ?: '') : (string) ($v ?? ''); // valeur simple (radio, liste)
$qo = $old['q_other'] ?? [];
$px = $preview ? 'pv' . $lang . '-' : '';
$hasOptional = (bool) array_filter(FormFields::inputs($fields), static fn($f) => !$f['required']);
$star = static fn(bool $req) => $req ? ' <span class="req" aria-hidden="true">*</span>' : '';
?>
<form method="post" action="<?= e($action) ?>" class="form regform" novalidate<?= $preview ? ' data-preview' : '' ?>>
  <?php if (!$preview): ?><?= Csrf::field() ?>
  <div class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div><?php endif; ?>
  <?php if ($preview): ?><p class="notice small"><?= e($t('preview_note')) ?></p><?php endif; ?>
  <div class="grid2">
    <label class="field"><span><?= e($t('first_name')) ?><?= $star($hasOptional) ?></span><input name="first_name" value="<?= e($old['first_name'] ?? '') ?>" required maxlength="100" autocomplete="given-name"></label>
    <label class="field"><span><?= e($t('last_name')) ?><?= $star($hasOptional) ?></span><input name="last_name" value="<?= e($old['last_name'] ?? '') ?>" required maxlength="100" autocomplete="family-name"></label>
  </div>
  <?php if (empty($hideUnit)): ?>
  <label class="field"><span><?= e($t('unit')) ?><?= $star($hasOptional) ?></span><input name="unit" value="<?= e($old['unit'] ?? '') ?>" required maxlength="190" autocomplete="organization"></label>
  <?php endif; ?>
  <label class="field"><span><?= e($t('email')) ?><?= $star($hasOptional) ?></span><input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" required maxlength="190" autocomplete="email"></label>

  <?php foreach ($fields as $f):
      $id = (int) $f['id'];
      $s = $f['settings'];
      $label = FormFields::label($f, $lang);
      $help = FormFields::help($f, $lang);
      $err = $fieldErrors[$id] ?? null;
      $dom = $px . 'q' . $id;
      $desc = trim(($help !== '' ? $dom . '-help' : '') . ' ' . ($err ? $dom . '-err' : ''));
      $describedBy = $desc !== '' ? ' aria-describedby="' . e($desc) . '"' : '';
      $req = $f['required'];
      $helpHtml = $help !== '' && $f['type'] !== 'section' ? '<small class="field__help" id="' . e($dom) . '-help">' . nl2br(e($help)) . '</small>' : '';
      $errHtml = $err ? '<span class="field__error" id="' . e($dom) . '-err">' . e($err) . '</span>' : '';
      $cls = 'field qf qf--' . $f['type'] . ($err ? ' has-error' : '');
  ?>
    <?php if ($f['type'] === 'section'): ?>
      <div class="qf qf--section">
        <h3><?= e($label) ?></h3>
        <?php if ($help !== ''): ?><p><?= nl2br(e($help)) ?></p><?php endif; ?>
      </div>

    <?php elseif (in_array($f['type'], ['radio', 'checkbox', 'yesno'], true)):
        $multi = $f['type'] === 'checkbox';
        $picked = $multi ? (array) ($q[$id] ?? []) : [$one($q[$id] ?? '')];
        $opts = $f['type'] === 'yesno'
            ? [['id' => '1', 'label' => $t('yes')], ['id' => '0', 'label' => $t('no')]]
            : array_map(static fn($o) => ['id' => (string) $o['id'], 'label' => FormFields::optionLabel($o, $lang)], FormFields::visibleOptions($f));
        $limits = '';
        if ($multi && (!empty($s['min_choices']) || !empty($s['max_choices']))) {
            $limits = ' data-min="' . (int) ($s['min_choices'] ?? 0) . '" data-max="' . (int) ($s['max_choices'] ?? 0) . '"';
        }
    ?>
      <fieldset class="<?= $cls ?>"<?= $describedBy ?><?= $limits ?><?= $req ? ' data-required' : '' ?>>
        <legend><?= e($label) ?><?= $star($req) ?></legend>
        <?= $helpHtml ?>
        <div class="qf__options<?= $f['type'] === 'yesno' ? ' qf__options--inline' : '' ?>">
          <?php foreach ($opts as $o): ?>
            <label class="check"><input type="<?= $multi ? 'checkbox' : 'radio' ?>" name="q[<?= $id ?>]<?= $multi ? '[]' : '' ?>" value="<?= e($o['id']) ?>"
              <?= in_array($o['id'], $picked, true) ? 'checked' : '' ?><?= $req && !$multi ? ' required' : '' ?>> <?= e($o['label']) ?></label>
          <?php endforeach; ?>
          <?php if (!empty($s['other']) && $f['type'] !== 'yesno'): ?>
            <label class="check qf__other"><input type="<?= $multi ? 'checkbox' : 'radio' ?>" name="q[<?= $id ?>]<?= $multi ? '[]' : '' ?>" value="<?= FormFields::OTHER ?>" data-other-toggle
              <?= in_array(FormFields::OTHER, $picked, true) ? 'checked' : '' ?><?= $req && !$multi ? ' required' : '' ?>> <?= e($t('other_specify')) ?></label>
            <input class="qf__othertext" name="q_other[<?= $id ?>]" value="<?= e($qo[$id] ?? '') ?>" maxlength="200" placeholder="<?= e($t('other_placeholder')) ?>" aria-label="<?= e($label . ' — ' . $t('other_specify')) ?>">
          <?php endif; ?>
        </div>
        <?= $errHtml ?>
      </fieldset>

    <?php elseif ($f['type'] === 'consent'): ?>
      <div class="<?= $cls ?>">
        <label class="check qf__consent"><input type="checkbox" name="q[<?= $id ?>]" value="1" <?= ($q[$id] ?? '') === '1' ? 'checked' : '' ?> required<?= $describedBy ?>>
          <span><?= e($label) ?><?= $star(true) ?></span></label>
        <?php $ct = $lang === 'en' && ($s['consent_en'] ?? '') !== '' ? $s['consent_en'] : ($s['consent_fr'] ?? ''); ?>
        <?php if ($ct !== ''): ?><div class="qf__consenttext richtext"><?= $ct /* HTML filtré */ ?></div><?php endif; ?>
        <?= $helpHtml ?><?= $errHtml ?>
      </div>

    <?php else: ?>
      <div class="<?= $cls ?>">
      <label class="field__label" for="<?= e($dom) ?>"><?= e($label) ?><?= $star($req) ?></label>
      <?php $val = $one($q[$id] ?? ''); $common = 'id="' . e($dom) . '" name="q[' . $id . ']"' . ($req ? ' required' : '') . $describedBy; ?>
      <?php if ($f['type'] === 'select'): ?>
        <select <?= $common ?>>
          <option value=""><?= e($t('choose')) ?></option>
          <?php foreach (FormFields::visibleOptions($f) as $o): ?>
            <option value="<?= e($o['id']) ?>" <?= $val === (string) $o['id'] ? 'selected' : '' ?>><?= e(FormFields::optionLabel($o, $lang)) ?></option>
          <?php endforeach; ?>
        </select>
      <?php elseif ($f['type'] === 'textarea'): ?>
        <textarea <?= $common ?> rows="4" maxlength="<?= (int) ($s['maxlen'] ?? 2000) ?>"><?= e($val) ?></textarea>
      <?php elseif ($f['type'] === 'number'): ?>
        <input type="number" <?= $common ?> value="<?= e($val) ?>" step="<?= !empty($s['decimal']) ? 'any' : '1' ?>"
          <?= ($s['min'] ?? null) !== null ? 'min="' . e((string) $s['min']) . '"' : '' ?> <?= ($s['max'] ?? null) !== null ? 'max="' . e((string) $s['max']) . '"' : '' ?> inputmode="<?= !empty($s['decimal']) ? 'decimal' : 'numeric' ?>">
      <?php elseif ($f['type'] === 'date'): ?>
        <input type="date" <?= $common ?> value="<?= e($val) ?>" <?= ($s['min'] ?? null) ? 'min="' . e($s['min']) . '"' : '' ?> <?= ($s['max'] ?? null) ? 'max="' . e($s['max']) . '"' : '' ?>>
      <?php else: $fmt = $s['format'] ?? 'free'; ?>
        <input type="<?= $fmt === 'email' ? 'email' : ($fmt === 'tel' ? 'tel' : 'text') ?>" <?= $common ?> value="<?= e($val) ?>" maxlength="<?= (int) ($s['maxlen'] ?? 200) ?>"<?= $fmt === 'tel' ? ' autocomplete="tel"' : '' ?>>
      <?php endif; ?>
        <?= $helpHtml ?><?= $errHtml ?>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>

  <p class="hint small"><?= e($t($hasOptional ? 'required_star' : 'required')) ?></p>
  <div class="regform__actions">
    <button type="button" class="btn btn--secondary" data-reg-cancel hidden><?= e($t('cancel')) ?></button>
    <button class="btn btn--primary btn--lg" type="submit"<?= $preview ? ' disabled' : '' ?>><?= e($t(($e['validation_mode'] ?? 'none') === 'creator' ? 'request' : 'register')) ?></button>
  </div>
</form>
