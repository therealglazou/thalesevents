<?php
/**
 * Une question du formulaire d'inscription dans la vue Détails (liste réordonnable, accordéon).
 * @var array $f  ['key','type','required','label_fr','label_en','help_fr','help_en','settings','answers','optCounts']
 * @var ?string $error
 */
$key = $f['key'];
$s = $f['settings'] ?? [];
$n = "fields[$key]";
$answers = (int) ($f['answers'] ?? 0);
$optCounts = $f['optCounts'] ?? [];
$label = $f['label_fr'] !== '' ? $f['label_fr'] : __('Question sans libellé');
?>
<li class="section qfield<?= !empty($error) ? ' has-error' : '' ?>" data-qfield="<?= e($key) ?>" data-type="<?= e($f['type']) ?>" data-answers="<?= $answers ?>">
  <div class="section__head" data-qfield-handle role="button" tabindex="0" aria-expanded="false" title="<?= e(__('Clic : ouvrir ou fermer — appui long : déplacer')) ?>">
    <span class="section__grip" aria-hidden="true">⠿</span>
    <span class="qfield__icon" data-qfield-icon title="<?= e(FormFields::typeLabel($f['type'])) ?>" aria-hidden="true"><?= e(FormFields::typeIcon($f['type'])) ?></span>
    <span class="section__title" data-qfield-label data-empty="<?= e(__('Question sans libellé')) ?>"><?= e($label) ?></span>
    <span class="badge badge--light qfield__req" data-qfield-req<?= $f['required'] ? '' : ' hidden' ?>><?= e(__('obligatoire')) ?></span>
    <?php if ($answers): ?><span class="qfield__answers"><?= e(__('%d réponse(s)', $answers)) ?></span><?php endif; ?>
    <button type="button" class="btn btn--icon section__delete" data-qfield-delete
            data-confirm-text="<?= e($answers ? __('Supprimer cette question et ses %d réponse(s) ? Les réponses seront perdues à l\'enregistrement.', $answers) : __('Supprimer cette question ?')) ?>"
            aria-label="<?= e(__('Supprimer cette question')) ?>" title="<?= e(__('Supprimer cette question')) ?>">✕</button>
  </div>
  <div class="section__body qfield__body" hidden>
    <input type="hidden" name="fields_order[]" value="<?= e($key) ?>">
    <?php if (!empty($error)): ?><p class="field__error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($answers): ?>
      <input type="hidden" name="<?= $n ?>[type]" value="<?= e($f['type']) ?>" data-qfield-type>
      <p class="hint"><?= e(__('Type : %s. Cette question a déjà reçu des réponses : son type ne peut plus être modifié.', FormFields::typeLabel($f['type']))) ?></p>
    <?php else: ?>
      <label class="field field--inline"><span><?= e(__('Type de question')) ?></span>
        <select name="<?= $n ?>[type]" data-qfield-type>
          <?php foreach (FormFields::TYPES as $ty): ?><option value="<?= $ty ?>"<?= $ty === $f['type'] ? ' selected' : '' ?>><?= e(FormFields::typeLabel($ty)) ?></option><?php endforeach; ?>
        </select></label>
    <?php endif; ?>
    <div class="grid2">
      <label class="field"><span data-label-section="<?= e(__('Intertitre (français) *')) ?>" data-label-default="<?= e(__('Libellé de la question (français) *')) ?>"><?= e($f['type'] === 'section' ? __('Intertitre (français) *') : __('Libellé de la question (français) *')) ?></span>
        <input name="<?= $n ?>[label_fr]" value="<?= e($f['label_fr']) ?>" maxlength="200" data-qfield-title></label>
      <label class="field"><span data-label-section="<?= e(__('Intertitre (anglais, optionnel)')) ?>" data-label-default="<?= e(__('Libellé de la question (anglais, optionnel)')) ?>"><?= e($f['type'] === 'section' ? __('Intertitre (anglais, optionnel)') : __('Libellé de la question (anglais, optionnel)')) ?></span>
        <input name="<?= $n ?>[label_en]" value="<?= e($f['label_en']) ?>" maxlength="200"></label>
    </div>
    <div class="grid2">
      <label class="field"><span data-label-section="<?= e(__('Texte de présentation (français)')) ?>" data-label-default="<?= e(__("Texte d'aide (français, optionnel)")) ?>"><?= e($f['type'] === 'section' ? __('Texte de présentation (français)') : __("Texte d'aide (français, optionnel)")) ?></span>
        <textarea name="<?= $n ?>[help_fr]" rows="2" maxlength="1000"><?= e($f['help_fr']) ?></textarea></label>
      <label class="field"><span data-label-section="<?= e(__('Texte de présentation (anglais)')) ?>" data-label-default="<?= e(__("Texte d'aide (anglais, optionnel)")) ?>"><?= e($f['type'] === 'section' ? __('Texte de présentation (anglais)') : __("Texte d'aide (anglais, optionnel)")) ?></span>
        <textarea name="<?= $n ?>[help_en]" rows="2" maxlength="1000"><?= e($f['help_en']) ?></textarea></label>
    </div>
    <label class="check" data-for="radio select checkbox yesno text textarea number date"><input type="checkbox" name="<?= $n ?>[required]" value="1" data-qfield-required<?= $f['required'] ? ' checked' : '' ?>> <?= e(__('Réponse obligatoire')) ?></label>

    <div class="qfield__block" data-for="radio select checkbox">
      <p class="field__label"><?= e(__('Options')) ?></p>
      <ol class="qopts" data-opts>
        <?php foreach ($s['options'] ?? [] as $o): ?><?= View::partial('events/_qopt', ['fkey' => $key, 'o' => $o, 'count' => (int) ($optCounts[(string) $o['id']] ?? 0)]) ?><?php endforeach; ?>
      </ol>
      <button type="button" class="btn btn--secondary btn--sm" data-opt-add>+ <?= e(__('Ajouter une option')) ?></button>
      <p class="hint"><?= e(__('Astuce : collez plusieurs lignes dans un champ « Option » pour créer une option par ligne.')) ?></p>
    </div>
    <label class="check" data-for="radio checkbox"><input type="checkbox" name="<?= $n ?>[other]" value="1"<?= !empty($s['other']) ? ' checked' : '' ?>> <?= e(__('Ajouter une option « Autre (précisez) » avec une zone de saisie')) ?></label>
    <div class="grid2" data-for="checkbox">
      <label class="field"><span><?= e(__('Nombre minimal de choix (optionnel)')) ?></span><input type="number" min="0" max="20" name="<?= $n ?>[min_choices]" value="<?= e((string) ($s['min_choices'] ?? '')) ?>"></label>
      <label class="field"><span><?= e(__('Nombre maximal de choix (optionnel)')) ?></span><input type="number" min="1" max="20" name="<?= $n ?>[max_choices]" value="<?= e((string) ($s['max_choices'] ?? '')) ?>"></label>
    </div>
    <div class="grid2" data-for="text textarea">
      <label class="field"><span><?= e(__('Longueur maximale (caractères)')) ?></span><input type="number" min="1" max="2000" name="<?= $n ?>[maxlen]" value="<?= e((string) ($s['maxlen'] ?? '')) ?>" placeholder="<?= e(__('200 (texte court) ou 2000 (texte long)')) ?>"></label>
      <label class="field" data-for="text"><span><?= e(__('Format attendu')) ?></span>
        <select name="<?= $n ?>[format]">
          <?php foreach (['free' => __('Libre'), 'tel' => __('Numéro de téléphone'), 'email' => __('Adresse e-mail')] as $fv => $fl): ?>
            <option value="<?= $fv ?>"<?= ($s['format'] ?? 'free') === $fv ? ' selected' : '' ?>><?= e($fl) ?></option>
          <?php endforeach; ?>
        </select></label>
    </div>
    <div class="grid3" data-for="number">
      <label class="field"><span><?= e(__('Minimum (optionnel)')) ?></span><input name="<?= $n ?>[num_min]" value="<?= e((string) ($f['type'] === 'number' ? ($s['min'] ?? '') : '')) ?>" inputmode="decimal"></label>
      <label class="field"><span><?= e(__('Maximum (optionnel)')) ?></span><input name="<?= $n ?>[num_max]" value="<?= e((string) ($f['type'] === 'number' ? ($s['max'] ?? '') : '')) ?>" inputmode="decimal"></label>
      <label class="check qfield__decimal"><input type="checkbox" name="<?= $n ?>[decimal]" value="1"<?= !empty($s['decimal']) ? ' checked' : '' ?>> <?= e(__('Nombres décimaux acceptés')) ?></label>
    </div>
    <div class="grid2" data-for="date">
      <label class="field"><span><?= e(__('Date au plus tôt (optionnelle)')) ?></span><input type="date" name="<?= $n ?>[date_min]" value="<?= e((string) ($f['type'] === 'date' ? ($s['min'] ?? '') : '')) ?>"></label>
      <label class="field"><span><?= e(__('Date au plus tard (optionnelle)')) ?></span><input type="date" name="<?= $n ?>[date_max]" value="<?= e((string) ($f['type'] === 'date' ? ($s['max'] ?? '') : '')) ?>"></label>
    </div>
    <div data-for="consent">
      <p class="hint"><?= e(__("La case de consentement est toujours obligatoire. Le libellé est affiché à côté de la case ; le texte ci-dessous, facultatif, peut contenir un lien (par exemple vers une politique de confidentialité).")) ?></p>
      <div class="grid2">
        <div class="field"><span class="field__label"><?= e(__('Texte de consentement (français)')) ?></span>
          <?= View::partial('partials/editor', ['name' => $n . '[consent_fr]', 'value' => (string) ($s['consent_fr'] ?? ''), 'compact' => true]) ?></div>
        <div class="field"><span class="field__label"><?= e(__('Texte de consentement (anglais, optionnel)')) ?></span>
          <?= View::partial('partials/editor', ['name' => $n . '[consent_en]', 'value' => (string) ($s['consent_en'] ?? ''), 'compact' => true]) ?></div>
      </div>
    </div>
  </div>
</li>
