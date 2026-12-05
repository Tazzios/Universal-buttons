<?php
/**
 * @package     Joomla
 * @subpackage  Plugin.Editors-xtd
 * @copyright   Copyright (C) 2005 - 2013 Open Source Matters. All rights reserved.
 * @license     GNU GPL v2.0
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Access\Access;
use Joomla\CMS\Object\CMSObject;
use Joomla\CMS\Uri\Uri;

class plgButtonUniversalButtons extends CMSPlugin
{
	public function onDisplay($name, &$params = null)
	{
		$app        = Factory::getApplication();
		$user       = $app->getIdentity();
		$usergroups = Access::getGroupsByUser($user ? (int) $user->id : 0, true);

		$buttons = array();
		$i       = 0;

		foreach ((array) $this->params->get('buttons') as $value)
		{
			$value = (object) $value;

			if (!self::isAuthorised($usergroups, $value->usergroups ?? null))
			{
				continue;
			}

			switch ((string) ($value->style ?? '0'))
			{
				case '0':
					// Joomla expects a relative path, leave folder "administrator"
					$root = $app->isClient('administrator') ? '../' : '';
					$url  = self::buildPopupUrl($root . self::relativeUrl($value->url ?? '', Uri::root(true)), !empty($value->Componentonly));

					$button          = new CMSObject();
					$button->modal   = true;
					$button->class   = 'btn';
					$button->set('link', $url);
					$button->options = self::buildPopupOptions($value->popupwidth ?? 800, $value->popupheight ?? 800);
					$button->set('name', 'button' . $i);
					$button->set('text', $value->Buttonlabel ?? '');
					$button->set('icon', $value->Buttonicon ?? '');

					$buttons[$i] = $button;
					break;

				case '1':
					$app->getDocument()->addScriptDeclaration(
						self::buildDialogScript($i, $value->code ?? '', (array) ($value->variables ?? array()))
					);

					$button = new CMSObject();
					$button->set('modal', false);
					// No HTML escaping: TinyMCE runs this string with new Function(), so &quot; would be a JS syntax error.
					// The editor id is reduced to safe characters and wrapped in single quotes instead.
					$editorId = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $name);
					$button->set('onclick', 'buttonClick' . $i . '(\'' . $editorId . '\');return false;');
					$button->set('name', 'button' . $i);
					$button->set('text', $value->Buttonlabel ?? '');
					$button->set('icon', $value->Buttonicon ?? '');
					$button->set('link', '#');

					$buttons[$i] = $button;
					break;

				default:
					continue 2;
			}

			$i++;
		}

		return $buttons;
	}

	/**
	 * Button is visible when no usergroups are set, or when the user is in one of them.
	 */
	public static function isAuthorised(array $userGroups, $buttonGroups)
	{
		if (empty($buttonGroups))
		{
			return true;
		}

		$userGroups   = array_map('intval', $userGroups);
		$buttonGroups = array_map('intval', (array) $buttonGroups);

		return count(array_intersect($userGroups, $buttonGroups)) > 0;
	}

	/**
	 * Joomla puts the site base path plus "/" in front of the link itself, so a URL like
	 * "/home" became "/test//home" and "/test/home" became "/test//test/home".
	 * Remove the site path (when given) and leading slashes.
	 */
	public static function relativeUrl($url, $rootPath)
	{
		$url      = (string) $url;
		$rootPath = rtrim((string) $rootPath, '/');

		if ($rootPath !== '' && ($url === $rootPath || strpos($url, $rootPath . '/') === 0))
		{
			$url = substr($url, strlen($rootPath));
		}

		return ltrim($url, '/');
	}

	public static function buildPopupUrl($url, $componentOnly)
	{
		if ($componentOnly)
		{
			$url .= (strpos($url, '?') !== false ? '&' : '?') . 'tmpl=component';
		}

		return $url;
	}

	public static function buildPopupOptions($width, $height)
	{
		$width  = max(1, (int) $width);
		$height = max(1, (int) $height);

		return "{handler: 'iframe', size: {x: " . $width . ", y: " . $height . "}}";
	}

	/**
	 * Builds the JS function for a dialog button. All user input is JSON-encoded,
	 * so quotes, newlines and </script> in the text cannot break the script.
	 * Cancel on a prompt aborts the insert; a literal % in the text is allowed.
	 */
	public static function buildDialogScript($index, $code, array $variables)
	{
		$index = (int) $index;
		$flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

		$js = 'function buttonClick' . $index . '(editor) { let str = ' . json_encode((string) $code, $flags) . ';';

		$n = 1;
		foreach ($variables as $variable)
		{
			$variable = (object) $variable;
			$label    = json_encode((string) ($variable->Variablelabel ?? ''), $flags);
			$default  = json_encode((string) ($variable->variabledefault ?? ''), $flags);

			$js .= ' let txt' . $n . ' = prompt(' . $label . ', ' . $default . ');'
				. ' if (txt' . $n . ' === null) { return; }'
				. ' str = str.replace(/%' . $n . '(?!\d)/g, function () { return txt' . $n . '; });';

			$n++;
		}

		$js .= ' Joomla.editors.instances[editor].replaceSelection(str); }';

		return $js;
	}
}
