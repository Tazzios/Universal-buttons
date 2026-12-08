<?php

/**
 * @copyright  (C) 2021 Tazzios
 * @license    GNU General Public License version 3 or later
 */

namespace Tazzios\Plugin\EditorsXtd\UniversalButtons\Field;

use Joomla\CMS\Form\Field\ListField;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * List with the options sorted on their translated text, so the order is
 * alphabetical in every language. The option without value stays first.
 */
class FieldtypelistField extends ListField
{
    protected $type = 'Fieldtypelist';

    protected function getOptions()
    {
        $options = parent::getOptions();

        usort($options, function ($a, $b) {
            return [(string) $a->value !== '', strtolower($a->text)] <=> [(string) $b->value !== '', strtolower($b->text)];
        });

        return $options;
    }
}
