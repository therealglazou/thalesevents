<div class="editor" data-editor>
  <div class="editor__toolbar" role="toolbar" aria-label="<?= e(__('Mise en forme')) ?>">
    <button type="button" data-cmd="bold" title="<?= e(__('Gras')) ?>"><b><?= e(__('G')) ?></b></button>
    <button type="button" data-cmd="italic" title="<?= e(__('Italique')) ?>"><i>I</i></button>
    <button type="button" data-cmd="underline" title="<?= e(__('Souligné')) ?>"><u><?= e(__('S')) ?></u></button>
    <span class="editor__sep"></span>
    <button type="button" data-cmd="formatBlock" data-arg="h2" title="<?= e(__('Titre')) ?>"><?= e(__('T1')) ?></button>
    <button type="button" data-cmd="formatBlock" data-arg="h3" title="<?= e(__('Sous-titre')) ?>"><?= e(__('T2')) ?></button>
    <button type="button" data-cmd="formatBlock" data-arg="p" title="<?= e(__('Paragraphe')) ?>">¶</button>
    <span class="editor__sep"></span>
    <button type="button" data-cmd="insertUnorderedList" title="<?= e(__('Liste à puces')) ?>">• <?= e(__('Liste')) ?></button>
    <button type="button" data-cmd="insertOrderedList" title="<?= e(__('Liste numérotée')) ?>">1. <?= e(__('Liste')) ?></button>
    <span class="editor__sep"></span>
    <button type="button" data-cmd="link" title="<?= e(__('Insérer un lien')) ?>"><?= e(__('Lien')) ?></button>
    <button type="button" data-cmd="unlink" title="<?= e(__('Retirer le lien')) ?>"><?= e(__('Délier')) ?></button>
    <button type="button" data-cmd="image" title="<?= e(__('Insérer une image')) ?>"><?= e(__('Image')) ?></button>
    <button type="button" data-cmd="removeFormat" title="<?= e(__('Effacer la mise en forme')) ?>"><?= e(__('Effacer')) ?></button>
  </div>
  <div class="editor__area" contenteditable="true" role="textbox" aria-multiline="true" data-placeholder="<?= e(__('Saisissez votre texte…')) ?>"></div>
  <textarea class="editor__source" name="<?= e($name) ?>" hidden><?= e($value) ?></textarea>
  <input type="file" accept="image/png,image/jpeg,image/gif,image/webp" hidden data-editor-file>
</div>
