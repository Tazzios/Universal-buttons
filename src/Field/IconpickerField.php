<?php

/**
 * @copyright  (C) 2021 Tazzios
 * @license    GNU General Public License version 3 or later
 */

namespace Tazzios\Plugin\EditorsXtd\UniversalButtons\Field;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\TextField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Text field for the icon name with a grid of icons to pick from.
 *
 * The server renders the icons that exist both in TinyMCE and in Joomla's icon
 * font (other editors). media/js/iconpicker.js adds all icons of the site's
 * TinyMCE. Any other name can still be typed.
 */
class IconpickerField extends TextField
{
    protected $type = 'Iconpicker';

    public const ICONS = [
        'align-justify', 'arrow-left', 'arrow-right', 'bookmark', 'camera', 'cancel', 'checkmark', 'chevron-down', 'chevron-left', 'chevron-right', 'chevron-up', 'comment', 'copy', 'crop', 'folder', 'help', 'home', 'image', 'info', 'language', 'link', 'lock', 'minus', 'new-tab', 'plus', 'print', 'quote', 'redo', 'remove', 'save', 'search', 'undo', 'unlock', 'upload', 'user', 'warning', 'zoom-in', 'zoom-out',
    ];

    private static $assetsAdded = false;

    protected function getInput()
    {
        $input = parent::getInput();
        $value = (string) $this->value;
        $grid  = '';

        foreach (self::ICONS as $icon) {
            $active = $icon === $value ? ' active' : '';
            $grid  .= '<button type="button" class="btn btn-outline-secondary ub-icon' . $active . '" data-icon="' . $icon . '"'
                . ' title="' . $icon . '" aria-label="' . $icon . '" aria-pressed="' . ($active ? 'true' : 'false') . '">'
                . '<span class="icon-' . $icon . '" aria-hidden="true"></span></button>';
        }

        $this->addAssets();

        $src = Uri::root(true) . '/media/vendor/tinymce/icons/default/icons.js';

        return '<div class="ub-iconpicker" data-tinymce-icons="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"'
            . ' data-text-only-tinymce="' . htmlspecialchars(Text::_('PLG_EDITORS-XTD_UNIVERSALBUTTONS_ICON_ONLY_TINYMCE'), ENT_QUOTES, 'UTF-8') . '">'
            . $input . '<div class="ub-icon-grid">' . $grid . '</div></div>';
    }

    private function addAssets(): void
    {
        if (self::$assetsAdded) {
            return;
        }

        self::$assetsAdded = true;

        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->addInlineStyle(
            '.ub-icon-grid{display:flex;flex-wrap:wrap;gap:.25rem;margin-top:.5rem;max-width:40rem;max-height:14rem;overflow:auto}'
            . '.ub-icon-grid .ub-icon{width:2.25rem;height:2.25rem;padding:0;display:inline-flex;align-items:center;justify-content:center}'
            . '.ub-icon-grid .ub-icon svg{width:20px;height:20px;fill:currentColor}'
            . '.ub-icon-grid .ub-icon-tinymce{border-style:dashed}'
        );
        $wa->registerAndUseScript(
            'plg_editors-xtd_universalbuttons.iconpicker',
            'plg_editors-xtd_universalbuttons/iconpicker.js',
            ['version' => 'auto'],
            ['defer' => true]
        );
    }
}
