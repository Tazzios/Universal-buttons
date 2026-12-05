<?php

/**
 * @copyright  (C) 2021 Tazzios
 * @license    GNU General Public License version 3 or later
 */

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Tazzios\Plugin\EditorsXtd\UniversalButtons\Helper\ButtonsTransfer;

/**
 * Install script: a new install gets the buttons in the presets folder.
 * Updates and installs that already have buttons are left alone.
 */
// phpcs:ignore PSR1.Classes.ClassDeclaration.MissingNamespace, Squiz.Classes.ValidClassName.NotCamelCaps
class PlgEditorsXtdUniversalbuttonsInstallerScript
{
    /**
     * Adds the preset buttons after a new install.
     *
     * @param   string  $type    install, update, discover_install, ...
     * @param   object  $parent  the installer adapter
     */
    public function postflight($type, $parent): bool
    {
        if ($type !== 'install') {
            return true;
        }

        try {
            $db    = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->getQuery(true)
                ->select([$db->quoteName('extension_id'), $db->quoteName('params')])
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('folder') . ' = ' . $db->quote('editors-xtd'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('universalbuttons'));
            $row = $db->setQuery($query)->loadObject();

            if (!$row) {
                return true;
            }

            $params = self::withPresets((string) $row->params, __DIR__ . '/presets');

            if ($params !== null) {
                $update = $db->getQuery(true)
                    ->update($db->quoteName('#__extensions'))
                    ->set($db->quoteName('params') . ' = ' . $db->quote($params))
                    ->where($db->quoteName('extension_id') . ' = ' . (int) $row->extension_id);
                $db->setQuery($update)->execute();
            }
        } catch (\Throwable $e) {
            // The plugin works without the presets; never stop the install for them
        }

        return true;
    }

    /**
     * Adds the buttons of the preset files to the params, when the params hold no buttons yet.
     *
     * @param   string  $params  params of the plugin (JSON)
     * @param   string  $dir     folder with exported buttons files (*.json)
     *
     * @return  string|null  new params (JSON), null when nothing changes
     */
    public static function withPresets(string $params, string $dir): ?string
    {
        if (!class_exists(ButtonsTransfer::class)) {
            require_once __DIR__ . '/src/Helper/ButtonsTransfer.php';
        }

        $data = json_decode($params !== '' ? $params : '{}', true);

        if (!\is_array($data)) {
            $data = [];
        }

        if (!empty($data['buttons'])) {
            return null;
        }

        $files = glob(rtrim($dir, '/\\') . '/*.json') ?: [];
        sort($files);
        $rows = [];

        foreach ($files as $file) {
            $rows = array_merge($rows, ButtonsTransfer::buttonsFrom((string) file_get_contents($file)) ?? []);
        }

        if (!$rows) {
            return null;
        }

        $data['buttons'] = ButtonsTransfer::merge([], $rows, true);

        return json_encode($data);
    }
}
