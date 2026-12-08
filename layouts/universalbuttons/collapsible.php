<?php

/**
 * Repeatable subform with collapsible rows (copy of joomla.form.field.subform.repeatable).
 *
 * @copyright  (C) 2021 Tazzios
 * @license    GNU General Public License version 3 or later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

extract($displayData);

if ($multiple) {
    Factory::getApplication()->getDocument()->getWebAssetManager()->useScript('webcomponent.field-subform');
}

static $assetsAdded = false;

if (!$assetsAdded) {
$assetsAdded = true;

// Keeps the summary of a row up to date while typing
Factory::getApplication()->getDocument()->getWebAssetManager()->addInlineScript(
    "document.addEventListener('input',function(e){var d=e.target.closest('details.ub-collapsible');"
    . "if(!d||!/\\[(Variablelabel|Buttonlabel)\\]$/.test(e.target.name||''))return;"
    . "var s=d.querySelector(':scope>summary>.ub-collapsible-title');if(s)s.textContent=e.target.value||s.dataset.empty;});"
    . "document.addEventListener('click',function(e){if(e.target.closest('.ub-collapsible-tools'))e.preventDefault();});"
);
Factory::getApplication()->getDocument()->getWebAssetManager()->addInlineStyle(
    'details.ub-collapsible{margin-bottom:.5rem;border:1px solid var(--border-color,#dee2e6);border-radius:.3rem}'
    . 'details.ub-collapsible>summary{display:flex;align-items:center;gap:.5rem;padding:.5rem .75rem;cursor:pointer;font-weight:600}'
    . 'details.ub-collapsible>summary .ub-collapsible-type{font-weight:400;opacity:.7}'
    . 'details.ub-collapsible>summary .ub-collapsible-tools{margin-inline-start:auto;font-weight:400}'
    . 'details.ub-collapsible>.ub-collapsible-body{padding:.75rem;border-top:1px solid var(--border-color,#dee2e6)}'
);
}

$class = $class ? ' ' . $class : '';
?>

<div class="subform-repeatable-wrapper subform-layout">
    <joomla-field-subform class="subform-repeatable<?php echo $class; ?>" name="<?php echo $name; ?>"
        button-add=".group-add" button-remove=".group-remove" button-move="<?php echo empty($buttons['move']) ? '' : '.group-move' ?>"
        repeatable-element=".subform-repeatable-group" minimum="<?php echo $min; ?>" maximum="<?php echo $max; ?>">
        <?php if (!empty($buttons['add'])) : ?>
        <div class="btn-toolbar">
            <div class="btn-group">
                <button type="button" class="group-add btn btn-sm button btn-success" aria-label="<?php echo Text::_('JGLOBAL_FIELD_ADD'); ?>">
                    <span class="icon-plus icon-white" aria-hidden="true"></span>
                </button>
            </div>
        </div>
        <?php endif; ?>
    <?php
    foreach ($forms as $k => $form) :
        echo $this->sublayout('section', ['form' => $form, 'basegroup' => $fieldname, 'group' => $fieldname . $k, 'buttons' => $buttons, 'open' => false]);
    endforeach;
    ?>
    <?php if ($multiple) : ?>
    <template class="subform-repeatable-template-section hidden"><?php
        echo trim($this->sublayout('section', ['form' => $tmpl, 'basegroup' => $fieldname, 'group' => $fieldname . 'X', 'buttons' => $buttons, 'open' => true]));
    ?></template>
    <?php endif; ?>
    </joomla-field-subform>
</div>
