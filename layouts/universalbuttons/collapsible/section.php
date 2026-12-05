<?php

/**
 * One collapsible row: the summary shows the label and the style of a button,
 * or the label and field type of a variable.
 *
 * @copyright  (C) 2021 Tazzios
 * @license    GNU General Public License version 3 or later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

extract($displayData);

$isButton   = (bool) $form->getField('Buttonlabel');
$labelField = $form->getField($isButton ? 'Buttonlabel' : 'Variablelabel');
$empty      = Text::_($isButton ? 'PLG_EDITORS-XTD_UNIVERSALBUTTONS_NEW_BUTTON' : 'PLG_EDITORS-XTD_UNIVERSALBUTTONS_NEW_VARIABLE');
$title      = $labelField && (string) $labelField->value !== '' ? (string) $labelField->value : $empty;

if ($isButton) {
    $styleField = $form->getField('style');
    $info       = Text::_($styleField && (string) $styleField->value === '1' ? 'PLG_EDITORS-XTD_UNIVERSALBUTTONS_STYLE_DIALOG' : 'PLG_EDITORS-XTD_UNIVERSALBUTTONS_STYLE_POPUP');
} else {
    $types = [
        ''            => 'PLG_EDITORS-XTD_UNIVERSALBUTTONS_FIELDTYPE_AUTO',
        'text'        => 'PLG_EDITORS-XTD_UNIVERSALBUTTONS_FIELDTYPE_TEXT',
        'textarea'    => 'PLG_EDITORS-XTD_UNIVERSALBUTTONS_FIELDTYPE_TEXTAREA',
        'list'        => 'PLG_EDITORS-XTD_UNIVERSALBUTTONS_FIELDTYPE_LIST',
        'multilist'   => 'PLG_EDITORS-XTD_UNIVERSALBUTTONS_FIELDTYPE_MULTILIST',
        'dblist'      => 'PLG_EDITORS-XTD_UNIVERSALBUTTONS_FIELDTYPE_DBLIST',
        'dbmultilist' => 'PLG_EDITORS-XTD_UNIVERSALBUTTONS_FIELDTYPE_DBMULTILIST',
    ];
    $typeField = $form->getField('fieldtype');
    $type      = $typeField ? (string) $typeField->value : '';
    $required  = ($field = $form->getField('required')) && (string) $field->value === '1';
    $info      = Text::_($types[$type] ?? $types['']) . ($required ? ', ' . Text::_('PLG_EDITORS-XTD_UNIVERSALBUTTONS_REQUIRED_LABEL') : '');
}
?>

<details class="subform-repeatable-group ub-collapsible" data-base-name="<?php echo $basegroup; ?>" data-group="<?php echo $group; ?>"<?php echo empty($open) ? '' : ' open'; ?>>
    <summary>
        <span class="ub-collapsible-title" data-empty="<?php echo htmlspecialchars($empty, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></span>
        <span class="ub-collapsible-type">(<?php echo $info; ?>)</span>
    </summary>
    <div class="ub-collapsible-body">
    <?php if (!empty($buttons)) : ?>
        <div class="btn-toolbar text-end">
            <div class="btn-group">
                <?php if (!empty($buttons['add'])) :
                    ?><button type="button" class="group-add btn btn-sm btn-success" aria-label="<?php echo Text::_('JGLOBAL_FIELD_ADD'); ?>"><span class="icon-plus icon-white" aria-hidden="true"></span> </button><?php
                endif; ?>
                <?php if (!empty($buttons['remove'])) :
                    ?><button type="button" class="group-remove btn btn-sm btn-danger" aria-label="<?php echo Text::_('JGLOBAL_FIELD_REMOVE'); ?>"><span class="icon-minus icon-white" aria-hidden="true"></span> </button><?php
                endif; ?>
                <?php if (!empty($buttons['move'])) : ?>
                    <button type="button" class="group-move btn btn-sm btn-primary" aria-label="<?php echo Text::_('JGLOBAL_FIELD_MOVE'); ?>"><span class="icon-arrows-alt icon-white" aria-hidden="true"></span> </button>
                    <button type="button" class="group-move-up btn btn-sm" aria-label="<?php echo Text::_('JGLOBAL_FIELD_MOVE_UP'); ?>"><span class="icon-chevron-up" aria-hidden="true"></span> </button>
                    <button type="button" class="group-move-down btn btn-sm" aria-label="<?php echo Text::_('JGLOBAL_FIELD_MOVE_DOWN'); ?>"><span class="icon-chevron-down" aria-hidden="true"></span> </button>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php foreach ($form->getGroup('') as $field) : ?>
        <?php echo $field->renderField(); ?>
    <?php endforeach; ?>
    </div>
</details>
