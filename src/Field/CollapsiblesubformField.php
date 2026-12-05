<?php

/**
 * @copyright  (C) 2021 Tazzios
 * @license    GNU General Public License version 3 or later
 */

namespace Tazzios\Plugin\EditorsXtd\UniversalButtons\Field;

use Joomla\CMS\Form\Field\SubformField;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Repeatable subform where every row can be collapsed to one line with a summary.
 * The layouts are in the layouts folder of this plugin.
 */
class CollapsiblesubformField extends SubformField
{
    protected $type = 'Collapsiblesubform';

    /**
     * Uses the collapsible layout unless the field sets another one.
     */
    public function setup(\SimpleXMLElement $element, $value, $group = null)
    {
        if (!isset($element['layout'])) {
            $element['layout'] = 'universalbuttons.collapsible';
        }

        return parent::setup($element, $value, $group);
    }

    protected function getLayoutPaths()
    {
        return array_merge([\dirname(__DIR__, 2) . '/layouts'], parent::getLayoutPaths());
    }
}
