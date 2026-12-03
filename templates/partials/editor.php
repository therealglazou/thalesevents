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
    <button type="button" class="editor__map" data-cmd="map" title="<?= e(__('Insérer une carte Google Maps')) ?>" aria-label="<?= e(__('Insérer une carte Google Maps')) ?>"><svg viewBox="0 0 24 34" width="14" height="20" aria-hidden="true" focusable="false"><path d="M12 0C5.4 0 0 5.3 0 11.9 0 20.8 12 34 12 34s12-13.2 12-22.1C24 5.3 18.6 0 12 0z" fill="#ea4335"/><path d="M12 1C6 1 1 5.9 1 11.9c0 7.7 9.5 19 11 20.6 1.5-1.6 11-12.9 11-20.6C23 5.9 18 1 12 1z" fill="none" stroke="#b31412" stroke-width="1"/><circle cx="12" cy="12" r="4.2" fill="#7a0c0c"/></svg></button>
    <button type="button" data-cmd="removeFormat" title="<?= e(__('Effacer la mise en forme')) ?>"><?= e(__('Effacer')) ?></button>
    <span class="editor__spacer"></span>
    <button type="button" class="editor__snippets" data-snippets-toggle aria-haspopup="menu" aria-expanded="false"
            title="<?= e(__('Textes sauvegardés : importer ou sauvegarder')) ?>" aria-label="<?= e(__('Textes sauvegardés : importer ou sauvegarder')) ?>">⇄</button>
  </div>
  <div class="editor__area" contenteditable="true" role="textbox" aria-multiline="true" data-placeholder="<?= e(__('Saisissez votre texte…')) ?>"></div>
  <textarea class="editor__source" name="<?= e($name) ?>" hidden><?= e($value) ?></textarea>
  <input type="file" accept="image/png,image/jpeg,image/gif,image/webp" hidden data-editor-file>
</div>
