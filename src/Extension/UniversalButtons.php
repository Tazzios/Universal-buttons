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
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\EventInterface;
use Joomla\Event\SubscriberInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Editor buttons configured in the plugin settings.
 *
 * Popup (style 0): opens a page in Joomla's dialog, with an icon to open the
 * page in a new window (action "universalbuttons-popup").
 * Dialog (style 1): asks the variables in Joomla's dialog and inserts the code
 * (action "universalbuttons", registered in media/js/universalbuttons.js).
 */
final class UniversalButtons extends CMSPlugin implements SubscriberInterface, DatabaseAwareInterface
{
    use DatabaseAwareTrait;

    /**
     * Most rows a database list shows.
     */
    public const MAX_LIST_ROWS = 1000;

    /**
     * Name of the button action that media/js/universalbuttons.js registers.
     */
    public const ACTION = 'universalbuttons';

    /**
     * Name of the popup action that media/js/universalbuttons.js registers.
     */
    public const POPUP_ACTION = 'universalbuttons-popup';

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
                    $button    = $this->buildPopupButton($i, $value);
                    $hasDialog = true;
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
            'action' => self::POPUP_ACTION,
            'text'   => (string) ($value->Buttonlabel ?? ''),
            'icon'   => (string) ($value->Buttonicon ?? ''),
            'name'   => $this->_type . '_' . $this->_name . '_' . $i,
        ];

        $options = self::buildPopupOptions(
            self::buildPopupUrl($url, !empty($value->Componentonly)),
            $value->popupwidth ?? 800,
            $value->popupheight ?? 800
        );

        // Header of the popup; the new window icon opens the same src
        $options['textHeader'] = (string) ($value->Buttonlabel ?? '');

        return new Button($this->_name . '_' . $i, $props, $options);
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
            self::buildDialogOptions(
                $value->code ?? '',
                (array) ($value->variables ?? []),
                $value->Buttonlabel ?? '',
                [$this, 'loadQueryOptions']
            )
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
        Text::script('PLG_EDITORS-XTD_UNIVERSALBUTTONS_CHOOSE_ONE');
        Text::script('PLG_EDITORS-XTD_UNIVERSALBUTTONS_SEARCH');
        Text::script('PLG_EDITORS-XTD_UNIVERSALBUTTONS_NEW_WINDOW');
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
    public static function buildDialogOptions($code, array $variables, $title = '', ?callable $loadQuery = null): array
    {
        $fields = [];

        foreach ($variables as $variable) {
            $variable = (object) $variable;
            $type     = (string) ($variable->fieldtype ?? '');
            $field    = [
                'label'    => (string) ($variable->Variablelabel ?? ''),
                'value'    => (string) ($variable->variabledefault ?? ''),
                'type'     => \in_array($type, ['text', 'textarea', 'list', 'multilist', 'dblist', 'dbmultilist'], true) ? $type : '',
                'required' => !empty($variable->required),
            ];

            if (\in_array($field['type'], ['list', 'multilist', 'dblist', 'dbmultilist'], true)) {
                $field['searchable'] = !empty($variable->searchable);
            }

            if ($field['type'] === 'list' || $field['type'] === 'multilist') {
                $field['options'] = self::parseListOptions($variable->listoptions ?? '');
            }

            if ($field['type'] === 'multilist') {
                $field['type']      = 'checkboxes';
                $field['separator'] = isset($variable->separator) ? (string) $variable->separator : ',';
            }

            if ($field['type'] === 'dblist' || $field['type'] === 'dbmultilist') {
                // Shown as a list or checkboxes in the dialog; on an error the dialog shows a message instead
                if ($field['type'] === 'dbmultilist') {
                    $field['separator'] = isset($variable->separator) ? (string) $variable->separator : ',';
                }

                $field['type']    = $field['type'] === 'dbmultilist' ? 'checkboxes' : 'list';
                $field['options'] = [];

                try {
                    if (!$loadQuery) {
                        throw new \RuntimeException('No database');
                    }

                    $field['options'] = $loadQuery((string) ($variable->query ?? ''));
                } catch (\Throwable $e) {
                    $field['error'] = Text::_('PLG_EDITORS-XTD_UNIVERSALBUTTONS_QUERY_ERROR');
                }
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

    /**
     * A single SELECT statement, nothing that writes (INTO OUTFILE, FOR UPDATE, ...).
     */
    public static function isSafeQuery($query): bool
    {
        $query = rtrim(trim((string) $query), ';');

        return preg_match('/^\s*SELECT\b/i', $query) === 1
            && strpos($query, ';') === false
            && preg_match('/\b(INTO|FOR\s+UPDATE|LOCK\s+IN\s+SHARE\s+MODE)\b/i', $query) !== 1;
    }

    /**
     * Rows of a query as list options. Columns "value" and "text", otherwise the
     * first and second column (one column: value and text are the same).
     *
     * @return  array  List of ['value' => ..., 'text' => ...]
     */
    public static function rowsToOptions(array $rows): array
    {
        $options = [];

        foreach ($rows as $row) {
            $row     = (array) $row;
            $columns = array_values($row);

            if (!$columns) {
                continue;
            }

            $value     = \array_key_exists('value', $row) ? $row['value'] : $columns[0];
            $text      = \array_key_exists('text', $row) ? $row['text'] : ($columns[1] ?? $value);
            $options[] = ['value' => (string) $value, 'text' => (string) $text];
        }

        return $options;
    }

    /**
     * Runs the query of a database list (#__ becomes the table prefix).
     *
     * @throws  \RuntimeException  When the query is not allowed or fails
     */
    public function loadQueryOptions(string $query): array
    {
        if (!self::isSafeQuery($query)) {
            throw new \RuntimeException('Only a single SELECT query is allowed');
        }

        $db = $this->getDatabase();
        $db->setQuery(rtrim(trim($query), ';'), 0, self::MAX_LIST_ROWS);

        return self::rowsToOptions((array) $db->loadAssocList());
    }
}
