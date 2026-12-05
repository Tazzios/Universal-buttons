<?php

/**
 * @copyright  (C) 2021 Tazzios
 * @license    GNU General Public License version 3 or later
 */

namespace Tazzios\Plugin\EditorsXtd\UniversalButtons\Extension;

use Joomla\CMS\Editor\Button\Button;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\EventInterface;
use Joomla\Event\SubscriberInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Editor buttons configured in the plugin settings.
 *
 * Popup (style 0): opens a page in Joomla's dialog (action "modal").
 * Dialog (style 1): asks the variables in Joomla's dialog and inserts the code
 * (action "universalbuttons", registered in media/js/universalbuttons.js).
 */
final class UniversalButtons extends CMSPlugin implements SubscriberInterface
{
    /**
     * Name of the button action that media/js/universalbuttons.js registers.
     */
    public const ACTION = 'universalbuttons';

    /**
     * Script asset with that action.
     */
    public const SCRIPT_ASSET = 'plg_editors-xtd_universalbuttons.dialog';

    /**
     * Load the language file on instantiation.
     *
     * @var boolean
     */
    protected $autoloadLanguage = true;

    public static function getSubscribedEvents(): array
    {
        return ['onEditorButtonsSetup' => 'onEditorButtonsSetup'];
    }

    /**
     * Adds the buttons to the registry of the editor.
     */
    public function onEditorButtonsSetup(EventInterface $event): void
    {
        if (\in_array($this->_name, (array) $event->getDisabledButtons(), true)) {
            return;
        }

        $registry = $event->getButtonsRegistry();

        foreach ($this->buildButtons() as $button) {
            $registry->add($button);
        }
    }

    /**
     * Builds the buttons the current user may use.
     *
     * @return  Button[]
     */
    public function buildButtons(): array
    {
        $user       = $this->getApplication()->getIdentity();
        $userGroups = $user ? $user->getAuthorisedGroups() : [];
        $buttons    = [];
        $hasDialog  = false;
        $i          = 0;

        foreach ((array) $this->params->get('buttons') as $value) {
            $value = (object) $value;

            if (!self::isAuthorised($userGroups, $value->usergroups ?? null)) {
                continue;
            }

            switch ((string) ($value->style ?? '0')) {
                case '0':
                    $button = $this->buildPopupButton($i, $value);
                    break;

                case '1':
                    $button    = $this->buildDialogButton($i, $value);
                    $hasDialog = true;
                    break;

                default:
                    continue 2;
            }

            $buttons[] = $button;
            $i++;
        }

        if ($hasDialog) {
            $this->useDialogScript();
        }

        return $buttons;
    }

    private function buildPopupButton(int $i, object $value): Button
    {
        $url = Uri::root(true) . '/' . self::relativeUrl($value->url ?? '', Uri::root(true));

        $props = [
            'action' => 'modal',
            'text'   => (string) ($value->Buttonlabel ?? ''),
            'icon'   => (string) ($value->Buttonicon ?? ''),
            'name'   => $this->_type . '_' . $this->_name . '_' . $i,
        ];

        return new Button($this->_name . '_' . $i, $props, self::buildPopupOptions(
            self::buildPopupUrl($url, !empty($value->Componentonly)),
            $value->popupwidth ?? 800,
            $value->popupheight ?? 800
        ));
    }

    private function buildDialogButton(int $i, object $value): Button
    {
        $props = [
            'action' => self::ACTION,
            'text'   => (string) ($value->Buttonlabel ?? ''),
            'icon'   => (string) ($value->Buttonicon ?? ''),
            'name'   => $this->_type . '_' . $this->_name . '_' . $i,
        ];

        return new Button(
            $this->_name . '_' . $i,
            $props,
            self::buildDialogOptions($value->code ?? '', (array) ($value->variables ?? []), $value->Buttonlabel ?? '')
        );
    }

    /**
     * Loads the script with the dialog action and its texts.
     */
    private function useDialogScript(): void
    {
        $wa = $this->getApplication()->getDocument()->getWebAssetManager();

        if (!$wa->assetExists('script', self::SCRIPT_ASSET)) {
            $wa->registerScript(
                self::SCRIPT_ASSET,
                'plg_editors-xtd_universalbuttons/universalbuttons.js',
                ['version' => 'auto'],
                ['type' => 'module'],
                ['editors', 'joomla.dialog']
            );
        }

        $wa->useScript(self::SCRIPT_ASSET);

        Text::script('PLG_EDITORS-XTD_UNIVERSALBUTTONS_INSERT');
        Text::script('JCANCEL');
        Text::script('JCLOSE');
    }

    /**
     * Button is visible when no usergroups are set, or when the user is in one of them.
     */
    public static function isAuthorised(array $userGroups, $buttonGroups): bool
    {
        if (empty($buttonGroups)) {
            return true;
        }

        $userGroups   = array_map('intval', $userGroups);
        $buttonGroups = array_map('intval', (array) $buttonGroups);

        return \count(array_intersect($userGroups, $buttonGroups)) > 0;
    }

    /**
     * Removes the site path (when given) and leading slashes, so "/test/home",
     * "/home" and "home" all become "home".
     */
    public static function relativeUrl($url, $rootPath): string
    {
        $url      = (string) $url;
        $rootPath = rtrim((string) $rootPath, '/');

        if ($rootPath !== '' && ($url === $rootPath || strpos($url, $rootPath . '/') === 0)) {
            $url = substr($url, \strlen($rootPath));
        }

        return ltrim($url, '/');
    }

    public static function buildPopupUrl($url, $componentOnly): string
    {
        $url = (string) $url;

        if ($componentOnly) {
            $url .= (strpos($url, '?') !== false ? '&' : '?') . 'tmpl=component';
        }

        return $url;
    }

    /**
     * Options for Joomla's dialog with an iframe. Sizes are pixels, at most the window size.
     */
    public static function buildPopupOptions($src, $width, $height): array
    {
        $width  = max(1, (int) $width);
        $height = max(1, (int) $height);

        return [
            'popupType' => 'iframe',
            'src'       => (string) $src,
            'width'     => 'min(' . $width . 'px, 96vw)',
            'height'    => 'min(' . $height . 'px, 90vh)',
        ];
    }

    /**
     * Options for the "universalbuttons" action: the code and one field per variable.
     */
    public static function buildDialogOptions($code, array $variables, $title = ''): array
    {
        $fields = [];

        foreach ($variables as $variable) {
            $variable = (object) $variable;
            $type     = (string) ($variable->fieldtype ?? '');
            $field    = [
                'label'    => (string) ($variable->Variablelabel ?? ''),
                'value'    => (string) ($variable->variabledefault ?? ''),
                'type'     => \in_array($type, ['text', 'textarea', 'list'], true) ? $type : '',
                'required' => !empty($variable->required),
            ];

            if ($field['type'] === 'list') {
                $field['options'] = self::parseListOptions($variable->listoptions ?? '');
            }

            $fields[] = $field;
        }

        return [
            'textHeader' => (string) $title,
            'code'       => (string) $code,
            'variables'  => $fields,
        ];
    }

    /**
     * One option per line, "value=Text" or just "value". Empty lines are skipped.
     *
     * @return  array  List of ['value' => ..., 'text' => ...]
     */
    public static function parseListOptions($text): array
    {
        $options = [];

        foreach (preg_split('/\r\n|\r|\n/', (string) $text) as $line) {
            if (trim($line) === '') {
                continue;
            }

            $parts     = explode('=', $line, 2);
            $options[] = [
                'value' => trim($parts[0]),
                'text'  => trim(isset($parts[1]) ? $parts[1] : $parts[0]),
            ];
        }

        return $options;
    }
}
