<?php

/**
 * @copyright  (C) 2021 Tazzios
 * @license    GNU General Public License version 3 or later
 */

namespace Tazzios\Plugin\EditorsXtd\UniversalButtons\Helper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Reads an exported buttons file and merges it into the buttons of the settings.
 * The rows are filtered by the subform afterwards, like rows typed in the form.
 */
final class ButtonsTransfer
{
    /**
     * Value of "format" in an exported file.
     */
    public const FORMAT = 'universalbuttons';

    /**
     * Most buttons the settings hold (max of the buttons field).
     */
    public const MAX_BUTTONS = 50;

    /**
     * Reads the value of the import field: {"mode":"append"|"replace","data":<exported file>}.
     *
     * @return  array|null  ['replace' => bool, 'buttons' => list of rows], null when there is nothing to import
     */
    public static function parseImport($raw): ?array
    {
        if (!\is_string($raw) || trim($raw) === '') {
            return null;
        }

        $import = json_decode($raw, true);

        if (!\is_array($import) || !isset($import['data'])) {
            return null;
        }

        $buttons = self::buttonsFrom($import['data']);

        if ($buttons === null) {
            return null;
        }

        return ['replace' => ($import['mode'] ?? '') === 'replace', 'buttons' => $buttons];
    }

    /**
     * Gets the button rows from an exported file, or from a bare list of rows.
     *
     * @return  array|null  list of rows, null when the data holds no buttons
     */
    public static function buttonsFrom($data): ?array
    {
        if (\is_string($data)) {
            $data = json_decode($data, true);
        }

        if (!\is_array($data)) {
            return null;
        }

        if (isset($data['buttons']) && \is_array($data['buttons'])) {
            $data = $data['buttons'];
        }

        $buttons = [];

        foreach ($data as $row) {
            if (\is_array($row) && (isset($row['Buttonlabel']) || isset($row['style']))) {
                $buttons[] = $row;
            }
        }

        return $buttons ? $buttons : null;
    }

    /**
     * Adds the imported rows after the current ones, or puts them in their place.
     * Rows get new keys (buttons0, buttons1, ...); variables keep theirs.
     */
    public static function merge($current, array $imported, bool $replace, int $max = self::MAX_BUTTONS): array
    {
        $rows = $replace || !\is_array($current) ? [] : array_values($current);

        foreach ($imported as $row) {
            if (isset($row['variables']) && !\is_array($row['variables'])) {
                unset($row['variables']);
            }

            $rows[] = $row;
        }

        $result = [];

        foreach (\array_slice($rows, 0, $max) as $i => $row) {
            $result['buttons' . $i] = $row;
        }

        return $result;
    }
}
