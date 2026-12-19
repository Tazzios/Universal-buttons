<?php

/**
 * @copyright  (C) 2021 Tazzios
 * @license    GNU General Public License version 3 or later
 */

namespace Tazzios\Plugin\EditorsXtd\UniversalButtons\Extension;

use Joomla\CMS\Editor\Button\Button;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Session\Session;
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
     * Sources of the photo finder field, the first is the default.
     */
    public const PHOTO_SOURCES = ['joomgallery', 'mediafolder', 'phocagallery'];

    /**
     * Files the media folder source shows.
     */
    public const MEDIA_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg'];

    /**
     * Most files the media folder source looks at.
     */
    public const MEDIA_MAX_FILES = 5000;

    /**
     * What a photo finder field gives the code, the first is the default.
     */
    public const PHOTO_OUTPUTS = ['id', 'url', 'title', 'tag'];

    /**
     * Photos per page of the photo finder.
     */
    public const PHOTO_PAGE_SIZE = 24;

    /**
     * Load the language file on instantiation.
     *
     * @var boolean
     */
    protected $autoloadLanguage = true;

    public static function getSubscribedEvents(): array
    {
        return [
            'onEditorButtonsSetup'   => 'onEditorButtonsSetup',
            'onAjaxUniversalbuttons' => 'onAjaxUniversalbuttons',
        ];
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
                [$this, 'loadQueryOptions'],
                $this->photoEndpoint(),
                !empty($value->preview)
            )
        );
    }

    /**
     * Url of the photo finder search (com_ajax), with the form token.
     */
    private function photoEndpoint(): string
    {
        return Uri::base(true) . '/index.php?option=com_ajax&plugin=universalbuttons&group=editors-xtd&format=json&'
            . Session::getFormToken() . '=1';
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
        Text::script('PLG_EDITORS-XTD_UNIVERSALBUTTONS_PREVIEW');
        Text::script('PLG_EDITORS-XTD_UNIVERSALBUTTONS_CHOOSE_ONE');
        Text::script('PLG_EDITORS-XTD_UNIVERSALBUTTONS_SEARCH');
        Text::script('PLG_EDITORS-XTD_UNIVERSALBUTTONS_NEW_WINDOW');
        Text::script('PLG_EDITORS-XTD_UNIVERSALBUTTONS_PHOTO_NONE');
        Text::script('PLG_EDITORS-XTD_UNIVERSALBUTTONS_PHOTO_ERROR');
        Text::script('PLG_EDITORS-XTD_UNIVERSALBUTTONS_PHOTO_MORE');
        Text::script('PLG_EDITORS-XTD_UNIVERSALBUTTONS_PHOTO_CHOOSE');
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
    public static function buildDialogOptions($code, array $variables, $title = '', ?callable $loadQuery = null, string $photoEndpoint = '', bool $preview = false): array
    {
        $fields = [];
        $types  = ['text', 'textarea', 'list', 'multilist', 'dblist', 'dbmultilist', 'photo', 'switch', 'date', 'color', 'number', 'radio', 'readonly'];

        foreach ($variables as $variable) {
            $variable = (object) $variable;
            $type     = (string) ($variable->fieldtype ?? '');
            $field    = [
                'label'    => (string) ($variable->Variablelabel ?? ''),
                'value'    => (string) ($variable->variabledefault ?? ''),
                'type'     => \in_array($type, $types, true) ? $type : '',
                'required' => !empty($variable->required) && $type !== 'readonly',
            ];

            if ($field['type'] === 'photo') {
                $field['source']   = self::photoSource($variable->photosource ?? '');
                $field['output']   = \in_array($variable->photooutput ?? '', self::PHOTO_OUTPUTS, true)
                    ? (string) $variable->photooutput : self::PHOTO_OUTPUTS[0];
                $field['endpoint'] = $photoEndpoint;

                if ($field['source'] === 'mediafolder') {
                    $field['folder'] = (string) self::photoFolder($variable->photofolder ?? '');
                }
            }

            if ($field['type'] === 'switch') {
                $on           = (string) ($variable->switchon ?? '');
                $field['on']  = $on !== '' ? $on : '1';
                $field['off'] = (string) ($variable->switchoff ?? '');
            }

            if ($field['type'] === 'date') {
                $format          = trim((string) ($variable->dateformat ?? ''));
                $field['format'] = $format !== '' ? $format : 'd-m-Y';
            }

            if ($field['type'] === 'number') {
                foreach (['min' => 'numbermin', 'max' => 'numbermax', 'step' => 'numberstep'] as $key => $name) {
                    $number = trim((string) ($variable->$name ?? ''));

                    if (is_numeric($number)) {
                        $field[$key] = $number;
                    }
                }
            }

            if (\in_array($field['type'], ['list', 'multilist', 'dblist', 'dbmultilist'], true)) {
                $field['searchable'] = !empty($variable->searchable);
            }

            if (\in_array($field['type'], ['list', 'multilist', 'radio'], true)) {
                $field['options'] = self::parseListOptions($variable->listoptions ?? '');
            }

            if ($field['type'] === 'multilist') {
                $field['type']      = 'checkboxes';
                $field['separator'] = isset($variable->separator) ? (string) $variable->separator : ',';
                $field['ordered']   = !empty($variable->ordered);
            }

            if ($field['type'] === 'dblist' || $field['type'] === 'dbmultilist') {
                // Shown as a list or checkboxes in the dialog; on an error the dialog shows a message instead
                if ($field['type'] === 'dbmultilist') {
                    $field['separator'] = isset($variable->separator) ? (string) $variable->separator : ',';
                    $field['ordered']   = !empty($variable->ordered);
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

        $options = [
            'textHeader' => (string) $title,
            'code'       => (string) $code,
            'variables'  => $fields,
        ];

        if ($preview) {
            $options['preview'] = true;
        }

        return $options;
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

    /**
     * A known photo source, otherwise the default one.
     */
    public static function photoSource($source): string
    {
        return \in_array($source, self::PHOTO_SOURCES, true) ? (string) $source : self::PHOTO_SOURCES[0];
    }

    /**
     * com_ajax: index.php?option=com_ajax&plugin=universalbuttons&group=editors-xtd&format=json
     * &source=joomgallery&q=term&page=1&<token>=1. The result is {items: [{id, title, thumb, url}], more}.
     */
    public function onAjaxUniversalbuttons($event): void
    {
        $result = $this->photoRequest();

        if (method_exists($event, 'addResult')) {
            $event->addResult($result);

            return;
        }

        // Older event classes keep the results in the "result" argument
        $results   = (array) $event->getArgument('result', []);
        $results[] = $result;
        $event->setArgument('result', $results);
    }

    /**
     * Checks the token and the user, then searches the photos.
     *
     * @throws  \RuntimeException  403 when the request is not allowed
     */
    public function photoRequest(): array
    {
        $app   = $this->getApplication();
        $input = $app->getInput();
        $user  = $app->getIdentity();

        // Not Session::checkToken(): that redirects (303) when the session is new, a JSON request needs an error
        if (!$input->get(Session::getFormToken(), '', 'alnum')) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN_NOTICE'), 403);
        }

        $source = (string) $input->getCmd('source', '');
        $folder = self::photoFolder($input->getString('folder', ''));

        if (
            !$user || $user->guest || $folder === null
            || !$this->canUsePhotoSource((array) $user->getAuthorisedGroups(), $source, $folder)
        ) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        return $this->searchPhotos(
            $source,
            (string) $input->getString('q', ''),
            (int) $input->getInt('page', 1),
            (array) $user->getAuthorisedViewLevels(),
            $folder
        );
    }

    /**
     * Folder below images/ as "a/b" ("" is images/ itself), null when it is not allowed
     * (.., hidden folders, odd characters). "-1" (folderlist "none") is images/ too.
     */
    public static function photoFolder($folder): ?string
    {
        $folder = trim(str_replace('\\', '/', (string) $folder), '/ ');

        if ($folder === '' || $folder === '-1') {
            return '';
        }

        foreach (explode('/', $folder) as $part) {
            if ($part === '' || $part[0] === '.' || !preg_match('/^[\w\- ]+$/u', $part)) {
                return null;
            }
        }

        return $folder;
    }

    /**
     * Only when one of the buttons the user may use has a photo field with this
     * source (and for the media folder: this folder).
     */
    public function canUsePhotoSource(array $userGroups, string $source, string $folder = ''): bool
    {
        if (!\in_array($source, self::PHOTO_SOURCES, true)) {
            return false;
        }

        foreach ((array) $this->params->get('buttons') as $button) {
            $button = (object) $button;

            if ((string) ($button->style ?? '0') !== '1' || !self::isAuthorised($userGroups, $button->usergroups ?? null)) {
                continue;
            }

            foreach ((array) ($button->variables ?? []) as $variable) {
                $variable = (object) $variable;

                if (($variable->fieldtype ?? '') !== 'photo' || self::photoSource($variable->photosource ?? '') !== $source) {
                    continue;
                }

                if ($source !== 'mediafolder' || self::photoFolder($variable->photofolder ?? '') === $folder) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * One page of photos from a source.
     *
     * @return  array  ['items' => [['id', 'title', 'thumb', 'url'], ...], 'more' => bool]
     */
    public function searchPhotos(string $source, string $term, int $page, array $viewLevels, string $folder = ''): array
    {
        $page  = min(1000, max(1, $page));
        $term  = trim(mb_substr($term, 0, 100));

        switch ($source) {
            case 'joomgallery':
                $db  = $this->getDatabase();
                $sql = self::joomGalleryQuery($db, $term, $viewLevels);
                break;

            case 'phocagallery':
                $db  = $this->getDatabase();
                $sql = self::phocaGalleryQuery($db, $term, $viewLevels);
                break;

            case 'mediafolder':
                return self::searchMediaFolder($this->imagesRoot(), $folder, $term, $page, Uri::root(true));

            default:
                throw new \RuntimeException('Unknown photo source', 400);
        }

        // Limit through setQuery (not in the SQL): one row more tells if there is a next page
        $db->setQuery($sql, ($page - 1) * self::PHOTO_PAGE_SIZE, self::PHOTO_PAGE_SIZE + 1);
        $rows = (array) $db->loadAssocList();
        $more = \count($rows) > self::PHOTO_PAGE_SIZE;
        $root = Uri::root(true);
        $items = [];

        foreach (\array_slice($rows, 0, self::PHOTO_PAGE_SIZE) as $row) {
            $items[] = $source === 'phocagallery' ? self::phocaGalleryItem($row, $root) : self::joomGalleryItem($row, $root);
        }

        return ['items' => $items, 'more' => $more, 'page' => $page];
    }

    private static function joomGalleryItem(array $row, string $root): array
    {
        $id = (int) $row['id'];

        return [
            'id'    => $id,
            'title' => (string) $row['title'],
            'thumb' => $root . '/index.php?option=com_joomgallery&view=image&format=raw&type=thumbnail&id=' . $id,
            'url'   => 'index.php?option=com_joomgallery&view=image&format=raw&type=detail&id=' . $id,
        ];
    }

    /**
     * Phoca Gallery keeps "folder/img.jpg" relative to images/phocagallery/, the
     * medium thumbnail is folder/thumbs/phoca_thumb_m_img.jpg. External images
     * (no filename) have their thumbnail and large image urls in extm and extl.
     * The tag is the article tag of the Phoca Gallery content plugin.
     */
    public static function phocaGalleryItem(array $row, string $root): array
    {
        $id       = (int) $row['id'];
        $catid    = (int) $row['catid'];
        $filename = trim(str_replace('\\', '/', (string) ($row['filename'] ?? '')), '/');
        $encode   = function ($path) {
            return implode('/', array_map('rawurlencode', explode('/', $path)));
        };

        if ($filename !== '') {
            $dir   = \dirname($filename);
            $thumb = $root . '/' . $encode('images/phocagallery/' . ($dir === '.' ? '' : $dir . '/') . 'thumbs/phoca_thumb_m_' . basename($filename));
            $url   = 'images/phocagallery/' . $filename;
        } else {
            $thumb = (string) ($row['extm'] ?? '');
            $url   = (string) ($row['extl'] ?? '');
        }

        return [
            'id'    => $id,
            'title' => (string) $row['title'],
            'thumb' => $thumb,
            'url'   => $url,
            'tag'   => '{phocagallery view=category|categoryid=' . $catid . '|imageid=' . $id . '}',
        ];
    }

    /**
     * Published, approved Phoca Gallery images in a published, approved category
     * the user may view (images have no access level of their own), newest
     * first. Term: title and tags, a number also the ID.
     */
    public static function phocaGalleryQuery($db, string $term, array $viewLevels): string
    {
        $levels = implode(',', array_map('intval', $viewLevels ?: [1]));
        $where  = [
            'a.published = 1',
            'a.approved = 1',
            'c.published = 1',
            'c.approved = 1',
            'c.access IN (' . $levels . ')',
        ];

        if ($term !== '') {
            $like  = $db->quote('%' . $db->escape($term, true) . '%', false);
            $match = [
                'a.title LIKE ' . $like,
                'EXISTS (SELECT 1 FROM #__phocagallery_tags_ref AS r'
                    . ' INNER JOIN #__phocagallery_tags AS t ON t.id = r.tagid'
                    . ' WHERE r.imgid = a.id AND t.published = 1 AND t.title LIKE ' . $like . ')',
            ];

            if (ctype_digit($term)) {
                $match[] = 'a.id = ' . (int) $term;
            }

            $where[] = '(' . implode(' OR ', $match) . ')';
        }

        return 'SELECT a.id, a.catid, a.title, a.filename, a.extm, a.extl FROM #__phocagallery AS a'
            . ' INNER JOIN #__phocagallery_categories AS c ON c.id = a.catid'
            . ' WHERE ' . implode(' AND ', $where)
            . ' ORDER BY a.id DESC';
    }

    /**
     * Images folder of the site; a test can point it elsewhere.
     *
     * @var  string|null
     */
    public $imagesPath = null;

    private function imagesRoot(): string
    {
        return $this->imagesPath ?? JPATH_ROOT . '/images';
    }

    /**
     * Image files in images/<folder> and its subfolders, newest first. The term
     * is searched in the path (folder and file name). Id and url are the path
     * from the site root ("images/a/b.jpg"), the thumbnail is the image itself.
     */
    public static function searchMediaFolder(string $imagesRoot, string $folder, string $term, int $page, string $rootPath): array
    {
        $base = realpath($imagesRoot);
        $dir  = $base === false ? false : realpath($base . ($folder === '' ? '' : '/' . $folder));
        $page = min(1000, max(1, $page));

        // The folder must exist and stay inside images/ (also after following links)
        if ($dir === false || !is_dir($dir) || ($dir !== $base && strpos($dir . DIRECTORY_SEPARATOR, $base . DIRECTORY_SEPARATOR) !== 0)) {
            return ['items' => [], 'more' => false, 'page' => $page];
        }

        $files = [];
        $term  = mb_strtolower($term);
        $iter  = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iter as $file) {
            // Enough for a picker, and keeps a huge images folder fast
            if (\count($files) >= self::MEDIA_MAX_FILES) {
                break;
            }

            $relative = str_replace('\\', '/', substr($file->getPathname(), \strlen($base) + 1));

            if (
                !$file->isFile()
                || !\in_array(strtolower($file->getExtension()), self::MEDIA_EXTENSIONS, true)
                || preg_match('#(^|/)\.#', $relative)
                || ($term !== '' && strpos(mb_strtolower($relative), $term) === false)
            ) {
                continue;
            }

            $files[] = [$relative, $file->getMTime()];
        }

        usort($files, function ($a, $b) {
            return $b[1] <=> $a[1] ?: strcmp($a[0], $b[0]);
        });

        $items = [];

        foreach (\array_slice($files, ($page - 1) * self::PHOTO_PAGE_SIZE, self::PHOTO_PAGE_SIZE) as [$relative]) {
            $path    = 'images/' . $relative;
            $items[] = [
                'id'    => $path,
                'title' => pathinfo($relative, PATHINFO_FILENAME),
                'thumb' => $rootPath . '/' . implode('/', array_map('rawurlencode', explode('/', $path))),
                'url'   => $path,
            ];
        }

        return ['items' => $items, 'more' => \count($files) > $page * self::PHOTO_PAGE_SIZE, 'page' => $page];
    }

    /**
     * Published, approved JoomGallery images the user may view, newest first.
     * The category and every parent category (nested set lft/rgt, the root has
     * level 0) must be published, viewable and without password, like in
     * JoomGallery itself. Hidden images and categories are allowed: they are
     * left out of gallery lists but meant to be used by link, e.g. in articles.
     * The term is searched in the title and the tags, a number also matches the
     * ID. Values are quoted, view levels are integers.
     */
    public static function joomGalleryQuery($db, string $term, array $viewLevels): string
    {
        $levels = implode(',', array_map('intval', $viewLevels ?: [1]));
        $where  = [
            'i.published = 1',
            'i.approved = 1',
            'i.access IN (' . $levels . ')',
            'NOT EXISTS (SELECT 1 FROM #__joomgallery_categories AS p'
                . ' WHERE p.lft <= c.lft AND p.rgt >= c.rgt AND p.level > 0'
                . ' AND (p.published <> 1 OR p.access NOT IN (' . $levels . ")"
                . " OR (p.password IS NOT NULL AND p.password <> '')))",
        ];

        if ($term !== '') {
            $like  = $db->quote('%' . $db->escape($term, true) . '%', false);
            $match = [
                'i.title LIKE ' . $like,
                'EXISTS (SELECT 1 FROM #__joomgallery_tags_ref AS r'
                    . ' INNER JOIN #__joomgallery_tags AS t ON t.id = r.tagid'
                    . ' WHERE r.imgid = i.id AND t.published = 1 AND t.title LIKE ' . $like . ')',
            ];

            if (ctype_digit($term)) {
                $match[] = 'i.id = ' . (int) $term;
            }

            $where[] = '(' . implode(' OR ', $match) . ')';
        }

        return 'SELECT i.id, i.title FROM #__joomgallery AS i'
            . ' INNER JOIN #__joomgallery_categories AS c ON c.id = i.catid'
            . ' WHERE ' . implode(' AND ', $where)
            . ' ORDER BY i.id DESC';
    }
}
