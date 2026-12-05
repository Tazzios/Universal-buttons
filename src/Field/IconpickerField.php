<?php

/**
 * @copyright  (C) 2021 Tazzios
 * @license    GNU General Public License version 3 or later
 */

namespace Tazzios\Plugin\EditorsXtd\UniversalButtons\Field;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\TextField;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Text field for the icon name with a grid of icons to pick from.
 *
 * The icons in the grid exist both in TinyMCE (which shows the icon name of an
 * editor button) and in Joomla's icon font (other editors), so they look about
 * the same everywhere. Any other name can still be typed.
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

        return '<div class="ub-iconpicker">' . $input . '<div class="ub-icon-grid">' . $grid . '</div></div>';
    }

    private function addAssets(): void
    {
        if (self::$assetsAdded) {
            return;
        }

        self::$assetsAdded = true;

        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
        $wa->addInlineStyle(
            '.ub-icon-grid{display:flex;flex-wrap:wrap;gap:.25rem;margin-top:.5rem;max-width:36rem}'
            . '.ub-icon-grid .ub-icon{width:2.25rem;height:2.25rem;padding:0;display:inline-flex;align-items:center;justify-content:center}'
        );
        // Works for rows added later in the subform too (event delegation)
        $wa->addInlineScript(
            "document.addEventListener('click',function(e){var b=e.target.closest('.ub-icon');if(!b)return;"
            . "var p=b.closest('.ub-iconpicker'),i=p&&p.querySelector('input');if(!i)return;"
            . "i.value=b.dataset.icon;i.dispatchEvent(new Event('change',{bubbles:true}));"
            . "p.querySelectorAll('.ub-icon').forEach(function(x){x.classList.toggle('active',x===b);x.setAttribute('aria-pressed',x===b?'true':'false');});});"
            . "document.addEventListener('input',function(e){var p=e.target.closest('.ub-iconpicker');if(!p)return;"
            . "p.querySelectorAll('.ub-icon').forEach(function(x){var on=x.dataset.icon===e.target.value;x.classList.toggle('active',on);x.setAttribute('aria-pressed',on?'true':'false');});});"
        );
    }
}
