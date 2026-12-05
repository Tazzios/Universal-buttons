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
            . ' data-text-invalid="' . $t('IMPORT_INVALID') . '" data-text-ready="' . $t('IMPORT_READY') . '">'
            . '<button type="button" class="btn btn-secondary ub-export"><span class="icon-download" aria-hidden="true"></span> ' . $t('EXPORT') . '</button>'
            . '<select class="form-select w-auto ub-import-mode" aria-label="' . $t('IMPORT_MODE') . '">'
            . '<option value="append">' . $t('IMPORT_APPEND') . '</option>'
            . '<option value="replace">' . $t('IMPORT_REPLACE') . '</option></select>'
            . '<button type="button" class="btn btn-secondary ub-import"><span class="icon-upload" aria-hidden="true"></span> ' . $t('IMPORT') . '</button>'
            . '<input type="file" class="d-none ub-import-file" accept=".json,application/json">'
            . '<input type="hidden" class="ub-import-data" name="' . $this->name . '" id="' . $this->id . '" value="">'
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
