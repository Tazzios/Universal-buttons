<?php
// Minimal Joomla stubs, only what the plugin uses.

namespace Joomla\Registry {
	class Registry
	{
		private $data;
		public function __construct(array $data = array()) { $this->data = $data; }
		public function get($key, $default = null) { return $this->data[$key] ?? $default; }
	}
}

namespace Joomla\Database {
	interface DatabaseAwareInterface {}
	trait DatabaseAwareTrait
	{
		private $db;
		public function setDatabase($db) { $this->db = $db; }
		public function getDatabase() { return $this->db; }
	}

	class FakeDatabase
	{
		public $rows = array();
		public $query;
		public $limit;
		public $fail = false;
		public $offset;
		public function setQuery($query, $offset = 0, $limit = 0) { $this->query = $query; $this->offset = $offset; $this->limit = $limit; return $this; }
		public function quote($text, $escape = true) { return "'" . ($escape ? $this->escape($text) : $text) . "'"; }
		public function escape($text, $extra = false)
		{
			$text = addslashes((string) $text);

			return $extra ? addcslashes($text, '%_') : $text;
		}
		public function loadAssocList()
		{
			if ($this->fail) {
				throw new \RuntimeException('SQL error');
			}

			return $this->rows;
		}
	}
}

namespace Joomla\Event {
	interface EventInterface {}
	interface SubscriberInterface { public static function getSubscribedEvents(): array; }
}

namespace Joomla\CMS\Editor\Button {
	class Button
	{
		public $name;
		public $props;
		public $options;
		public function __construct(string $name, array $props = array(), array $options = array())
		{
			$this->name    = $name;
			$this->props   = $props;
			$this->options = $options;
		}
		public function get($key, $default = null) { return $this->props[$key] ?? $default; }
		public function getOptions(): array { return $this->options; }
	}
}

namespace Joomla\CMS\Form\Field {
	class ListField
	{
		public $options = array();

		protected function getOptions()
		{
			return $this->options;
		}
	}
}

namespace Joomla\CMS\Language {
	class Text
	{
		public static $scripts = array();
		public static function _($key) { return $key; }
		public static function script($key) { self::$scripts[] = $key; }
	}
}

namespace Joomla\CMS\Plugin {
	class CMSPlugin
	{
		public $params;
		protected $_name = 'universalbuttons';
		protected $_type = 'editors-xtd';
		private $app;
		public function __construct($config = array()) { $this->params = $config['params'] ?? null; }
		public function setApplication($app) { $this->app = $app; }
		public function getApplication() { return $this->app; }
	}
}

namespace Joomla\CMS\Uri {
	class Uri
	{
		public static $rootPath = '';
		public static function root($pathOnly = false) { return $pathOnly ? self::$rootPath : 'https://example.test' . self::$rootPath . '/'; }
		public static function base($pathOnly = false) { return $pathOnly ? self::$rootPath . '/administrator' : 'https://example.test' . self::$rootPath . '/administrator/'; }
	}
}

namespace Joomla\CMS\Session {
	class Session
	{
		public static function getFormToken() { return 'abc123'; }
	}
}

namespace Joomla\CMS {
	class FakeAssetManager
	{
		public $registered = array();
		public $used       = array();
		public function assetExists($type, $name) { return isset($this->registered[$name]); }
		public function registerScript($name, $uri, $options = array(), $attributes = array(), $dependencies = array())
		{
			$this->registered[$name] = array($uri, $attributes, $dependencies);
			return $this;
		}
		public function useScript($name) { $this->used[] = $name; return $this; }
	}

	class FakeDocument
	{
		public $wa;
		public function __construct() { $this->wa = new FakeAssetManager(); }
		public function getWebAssetManager() { return $this->wa; }
	}

	class FakeUser
	{
		public $groups = array(1, 2);
		public $levels = array(1, 2);
		public $guest  = 0;
		public function getAuthorisedGroups() { return $this->groups; }
		public function getAuthorisedViewLevels() { return $this->levels; }
	}

	class FakeInput
	{
		public $data = array();
		public function get($key, $default = null, $filter = 'cmd') { return isset($this->data[$key]) ? preg_replace('/[^A-Z0-9]/i', '', (string) $this->data[$key]) : $default; }
		public function getCmd($key, $default = '') { return isset($this->data[$key]) ? preg_replace('/[^A-Z0-9_\.-]/i', '', (string) $this->data[$key]) : $default; }
		public function getString($key, $default = '') { return isset($this->data[$key]) ? (string) $this->data[$key] : $default; }
		public function getInt($key, $default = 0) { return isset($this->data[$key]) ? (int) $this->data[$key] : $default; }
	}

	class FakeAjaxEvent
	{
		public $results = array();
		public function addResult($data) { $this->results[] = $data; }
	}

	class FakeApplication
	{
		public $document;
		public $user;
		public $input;
		public function __construct() { $this->document = new FakeDocument(); $this->user = new FakeUser(); $this->input = new FakeInput(); }
		public function getInput() { return $this->input; }
		public function getIdentity() { return $this->user; }
		public function getDocument() { return $this->document; }
	}

	class FakeRegistry
	{
		public $buttons = array();
		public function add($button) { $this->buttons[] = $button; }
	}

	class FakeEvent implements \Joomla\Event\EventInterface
	{
		public $registry;
		public $disabled;
		public function __construct(array $disabled = array()) { $this->registry = new FakeRegistry(); $this->disabled = $disabled; }
		public function getDisabledButtons() { return $this->disabled; }
		public function getButtonsRegistry() { return $this->registry; }
	}
}
