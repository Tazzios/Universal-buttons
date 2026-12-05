<?php
namespace Joomla\Registry {
	class Registry
	{
		private $data;
		public function __construct(array $data = array()) { $this->data = $data; }
		public function get($key, $default = null) { return $this->data[$key] ?? $default; }
	}
}

namespace Joomla\CMS\Object {
	#[\AllowDynamicProperties]
	class CMSObject
	{
		public function set($key, $value) { $this->$key = $value; return $this; }
		public function get($key, $default = null) { return $this->$key ?? $default; }
	}
}

namespace Joomla\CMS\Plugin {
	class CMSPlugin
	{
		public $params;
		public function __construct($params = null) { $this->params = $params; }
	}
}

namespace Joomla\CMS\Access {
	class Access
	{
		public static $groups = array();
		public static function getGroupsByUser($userId, $recursive = true) { return self::$groups; }
	}
}

namespace Joomla\CMS\Uri {
	class Uri
	{
		public static $rootPath = '';
		public static function root($pathOnly = false) { return $pathOnly ? self::$rootPath : 'https://example.test' . self::$rootPath . '/'; }
	}
}

namespace Joomla\CMS {
	class FakeDocument
	{
		public $scripts = array();
		public function addScriptDeclaration($js) { $this->scripts[] = $js; return $this; }
	}

	class FakeApplication
	{
		public $client = 'administrator';
		public $document;
		public function __construct() { $this->document = new FakeDocument(); }
		public function getIdentity() { return (object) array('id' => 42); }
		public function isClient($name) { return $this->client === $name; }
		public function getDocument() { return $this->document; }
	}

	class Factory
	{
		public static $application;
		public static function getApplication() { return self::$application; }
	}
}
