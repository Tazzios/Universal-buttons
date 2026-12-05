<?php

/**
 * @copyright  (C) 2021 Tazzios
 * @license    GNU General Public License version 3 or later
 */

namespace Tazzios\Plugin\EditorsXtd\UniversalButtons\Field;

use Joomla\Registry\Registry;
use Tazzios\Plugin\EditorsXtd\UniversalButtons\Helper\ButtonsTransfer;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The collapsible list of buttons. On save it adds the buttons of an imported
 * file (field importbuttons, see ButtonstransferField) before filtering.
 */
class ButtonsField extends CollapsiblesubformField
{
    protected $type = 'Buttons';

    public function filter($value, $group = null, ?Registry $input = null)
    {
        if ($input) {
            $import = ButtonsTransfer::parseImport($input->get(($group ? $group . '.' : '') . 'importbuttons'));

            if ($import) {
                $max   = (int) $this->element['max'] ?: ButtonsTransfer::MAX_BUTTONS;
                $value = ButtonsTransfer::merge($value, $import['buttons'], $import['replace'], $max);
            }
        }

        return parent::filter($value, $group, $input);
    }
}
