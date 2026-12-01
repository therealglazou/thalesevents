<div class="editor" data-editor>
  <div class="editor__toolbar" role="toolbar" aria-label="Mise en forme">
    <button type="button" data-cmd="bold" title="Gras"><b>G</b></button>
    <button type="button" data-cmd="italic" title="Italique"><i>I</i></button>
    <button type="button" data-cmd="underline" title="Souligné"><u>S</u></button>
    <span class="editor__sep"></span>
    <button type="button" data-cmd="formatBlock" data-arg="h2" title="Titre">T1</button>
    <button type="button" data-cmd="formatBlock" data-arg="h3" title="Sous-titre">T2</button>
    <button type="button" data-cmd="formatBlock" data-arg="p" title="Paragraphe">¶</button>
    <span class="editor__sep"></span>
    <button type="button" data-cmd="insertUnorderedList" title="Liste à puces">• Liste</button>
    <button type="button" data-cmd="insertOrderedList" title="Liste numérotée">1. Liste</button>
    <span class="editor__sep"></span>
    <button type="button" data-cmd="link" title="Insérer un lien">Lien</button>
    <button type="button" data-cmd="unlink" title="Retirer le lien">Délier</button>
    <button type="button" data-cmd="image" title="Insérer une image">Image</button>
    <button type="button" data-cmd="removeFormat" title="Effacer la mise en forme">Effacer</button>
  </div>
  <div class="editor__area" contenteditable="true" role="textbox" aria-multiline="true"></div>
  <textarea class="editor__source" name="<?= e($name) ?>" hidden><?= e($value) ?></textarea>
  <input type="file" accept="image/png,image/jpeg,image/gif,image/webp" hidden data-editor-file>
</div>
