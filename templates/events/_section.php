<?php
/**
 * Un onglet d'informations dans la liste d'une langue du formulaire d'évènement.
 * Les deux listes (français et anglais) contiennent les mêmes onglets, reliés par leur clé :
 * ajouter, déplacer ou supprimer un onglet dans l'une agit aussi sur l'autre.
 * @var array $sec ['key','title_fr','title_en','body_fr','body_en'] @var string $l @var string $lname
 */
$key = $sec['key'];
$label = $sec["title_$l"] !== '' ? $sec["title_$l"] : ($sec['title_fr'] !== '' ? $sec['title_fr'] : '');
?>
<li class="section" data-section="<?= e($key) ?>">
  <div class="section__head" data-section-handle role="button" tabindex="0" aria-expanded="false"
       title="<?= e(__('Clic : ouvrir ou fermer — appui long : déplacer')) ?>">
    <span class="section__grip" aria-hidden="true">⠿</span>
    <span class="section__title" data-section-label data-empty="<?= e(__('Onglet sans titre')) ?>"><?= e($label !== '' ? $label : __('Onglet sans titre')) ?></span>
    <button type="button" class="btn btn--icon section__delete" data-section-delete
            aria-label="<?= e(__("Supprimer cet onglet d'informations")) ?>" title="<?= e(__("Supprimer cet onglet d'informations")) ?>">✕</button>
  </div>
  <div class="section__body" hidden>
    <?php if ($l === 'fr'): ?><input type="hidden" name="sections_order[]" value="<?= e($key) ?>"><?php endif; ?>
    <label class="field"><span><?= e($l === 'fr' ? __("Titre de l'onglet (%s) *", $lname) : __("Titre de l'onglet (%s, optionnel)", $lname)) ?></span>
      <input name="sections[<?= e($key) ?>][title_<?= $l ?>]" value="<?= e($sec["title_$l"]) ?>" maxlength="120" data-section-title></label>
    <div class="field"><span class="field__label"><?= e(__('Contenu (%s)', $lname)) ?></span>
      <?= View::partial('partials/editor', ['name' => "sections[$key][body_$l]", 'value' => $sec["body_$l"]]) ?></div>
  </div>
</li>
