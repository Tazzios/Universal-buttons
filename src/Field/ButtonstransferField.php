<?php

/**
 * @copyright  (C) 2021 Tazzios
 * @license    GNU General Public License version 3 or later
 */

namespace Tazzios\Plugin\EditorsXtd\UniversalButtons\Field;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Export and import of the buttons. Export downloads the buttons in the form
 * as a JSON file; import puts a file in this field and saves, ButtonsField
 * adds the buttons. The field itself is never stored.
 */
class ButtonstransferField extends FormField
{
    protected $type = 'Buttonstransfer';

    protected function getInput()
    {
        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->registerAndUseScript(
            'plg_editors-xtd_universalbuttons.transfer',
            'plg_editors-xtd_universalbuttons/buttonstransfer.js',
            ['version' => 'auto'],
            ['defer' => true]
        );

        $t = static fn ($key) => htmlspecialchars(Text::_('PLG_EDITORS-XTD_UNIVERSALBUTTONS_' . $key), ENT_QUOTES, 'UTF-8');

        return '<div class="ub-transfer d-flex flex-wrap align-items-center gap-2"'
            . ' data-text-invalid="' . $t('IMPORT_INVALID') . '" data-text-ready="' . $t('IMPORT_READY') . '"'
            . ' data-text-unnamed="' . $t('EXPORT_UNNAMED') . '" data-text-none="' . $t('EXPORT_NONE_SELECTED') . '"'
            . ' data-text-nobuttons="' . $t('EXPORT_NO_BUTTONS') . '" data-text-nothing-new="' . $t('IMPORT_NOTHING_NEW') . '">'
            . '<button type="button" class="btn btn-secondary ub-export" aria-expanded="false"><span class="icon-download" aria-hidden="true"></span> ' . $t('EXPORT') . '</button>'
            . '<button type="button" class="btn btn-secondary ub-import" aria-expanded="false"><span class="icon-upload" aria-hidden="true"></span> ' . $t('IMPORT') . '</button>'
            . '<input type="file" class="d-none ub-import-file" accept=".json,application/json">'
            . '<input type="hidden" class="ub-import-data" name="' . $this->name . '" id="' . $this->id . '" value="">'
            . '<div class="w-100 card card-body ub-export-panel" hidden>'
            . '<p class="mb-2">' . $t('EXPORT_CHOOSE') . '</p>'
            . '<div class="d-flex gap-2 mb-2">'
            . '<button type="button" class="btn btn-sm btn-outline-secondary ub-export-all">' . $t('EXPORT_ALL') . '</button>'
            . '<button type="button" class="btn btn-sm btn-outline-secondary ub-export-none">' . $t('EXPORT_NONE') . '</button></div>'
            . '<div class="ub-export-list mb-2"></div>'
            . '<div class="d-flex gap-2">'
            . '<button type="button" class="btn btn-primary ub-export-download"><span class="icon-download" aria-hidden="true"></span> ' . $t('EXPORT_DOWNLOAD') . '</button>'
            . '<button type="button" class="btn btn-secondary ub-export-cancel">' . $t('EXPORT_CANCEL') . '</button></div></div>'
            . '<div class="w-100 card card-body ub-import-panel" hidden>'
            . '<label class="form-label" for="' . $this->id . '_mode">' . $t('IMPORT_MODE') . '</label>'
            . '<select class="form-select w-auto mb-2 ub-import-mode" id="' . $this->id . '_mode">'
            . '<option value="append">' . $t('IMPORT_APPEND') . '</option>'
            . '<option value="replace">' . $t('IMPORT_REPLACE') . '</option></select>'
            . '<div class="alert alert-warning ub-import-warning" hidden>' . $t('IMPORT_REPLACE_WARNING') . '</div>'
            . '<div class="d-flex gap-2">'
            . '<button type="button" class="btn btn-primary ub-import-choose"><span class="icon-upload" aria-hidden="true"></span> ' . $t('IMPORT_CHOOSE_FILE') . '</button>'
            . '<button type="button" class="btn btn-secondary ub-import-cancel">' . $t('EXPORT_CANCEL') . '</button></div>'
            . '<div class="alert alert-warning mt-3 mb-0 ub-import-duplicates" role="alert" hidden>'
            . '<p class="mb-1">' . $t('IMPORT_DUPLICATES') . '</p>'
            . '<ul class="mb-2 ub-dup-list"></ul>'
            . '<div class="d-flex flex-wrap gap-2">'
            . '<button type="button" class="btn btn-primary ub-dup-skip">' . $t('IMPORT_DUP_SKIP') . '</button>'
            . '<button type="button" class="btn btn-secondary ub-dup-all">' . $t('IMPORT_DUP_ALL') . '</button>'
            . '<button type="button" class="btn btn-secondary ub-dup-cancel">' . $t('EXPORT_CANCEL') . '</button></div></div></div>'
            . '<div class="w-100 ub-import-msg" role="status"></div></div>';
    }

    /**
     * Nothing of this field is stored.
     */
    public function filter($value, $group = null, ?Registry $input = null)
    {
        return '';
    }
}
