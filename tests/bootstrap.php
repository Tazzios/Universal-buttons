<?php
// Minimal Joomla stubs so the plugin can be tested without a Joomla installation.
define('_JEXEC', 1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/stubs/joomla.php';
require_once __DIR__ . '/../src/Extension/UniversalButtons.php';
require_once __DIR__ . '/../src/Helper/ButtonsTransfer.php';
require_once __DIR__ . '/../src/Field/FieldtypelistField.php';
