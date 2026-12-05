<?php
/** Une option d'une question à choix. @var string $fkey @var array $o ['id','fr','en','hidden'] @var int $count */
$ok = e($o['id']);
$nm = 'fields[' . e($fkey) . ']';
echo '<li class="qopt" data-opt="' . $ok . '">'
        . '<span class="qopt__grip" data-opt-handle title="' . e(__('Appui long : déplacer')) . '" aria-hidden="true">⠿</span>'
        . '<input type="hidden" name="' . $nm . '[opt_order][]" value="' . $ok . '">'
        . '<input name="' . $nm . '[opts][' . $ok . '][fr]" value="' . e($o['fr'] ?? '') . '" maxlength="200" placeholder="' . e(__('Option (français)')) . '" aria-label="' . e(__('Option (français)')) . '" data-opt-fr>'
        . '<input name="' . $nm . '[opts][' . $ok . '][en]" value="' . e($o['en'] ?? '') . '" maxlength="200" placeholder="' . e(__('Option (anglais, optionnel)')) . '" aria-label="' . e(__('Option (anglais, optionnel)')) . '">'
        . '<label class="check qopt__hide" title="' . e(__("Une option masquée n'est plus proposée, mais reste dans les réponses déjà reçues.")) . '"><input type="checkbox" name="' . $nm . '[opts][' . $ok . '][hidden]" value="1"' . (!empty($o['hidden']) ? ' checked' : '') . '> ' . e(__('Masquer')) . '</label>'
        . ($count > 0
            ? '<span class="qopt__count" title="' . e(__('Option déjà choisie : elle ne peut pas être supprimée, mais vous pouvez la masquer.')) . '">' . e(__('%d réponse(s)', $count)) . '</span>'
            : '<button type="button" class="btn btn--icon" data-opt-delete aria-label="' . e(__('Supprimer cette option')) . '" title="' . e(__('Supprimer cette option')) . '">✕</button>')
        . '</li>';;
