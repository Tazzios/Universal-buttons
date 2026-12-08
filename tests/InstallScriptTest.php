<?php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../script.php';

final class InstallScriptTest extends TestCase
{
	private function presets(): string
	{
		return __DIR__ . '/../presets';
	}

	public function testNewInstallGetsThePresetButtons(): void
	{
		$params = json_decode(PlgEditorsXtdUniversalbuttonsInstallerScript::withPresets('{}', $this->presets()), true);

		$this->assertSame(array('buttons0', 'buttons1', 'buttons2'), array_keys($params['buttons']));
		$this->assertSame('Alert', $params['buttons']['buttons0']['Buttonlabel']);
		$this->assertSame('Collapsible block', $params['buttons']['buttons1']['Buttonlabel']);
		$this->assertIsArray($params['buttons']['buttons1']['variables']);
		$this->assertSame('Image from media folder', $params['buttons']['buttons2']['Buttonlabel']);
		$this->assertSame('photo', $params['buttons']['buttons2']['variables']['variables0']['fieldtype']);
		$this->assertSame('mediafolder', $params['buttons']['buttons2']['variables']['variables0']['photosource']);
	}

	public function testEmptyParamsAreTreatedAsNew(): void
	{
		$this->assertNotNull(PlgEditorsXtdUniversalbuttonsInstallerScript::withPresets('', $this->presets()));
		$this->assertNotNull(PlgEditorsXtdUniversalbuttonsInstallerScript::withPresets('{"buttons":[]}', $this->presets()));
	}

	public function testOtherParamsAreKept(): void
	{
		$params = json_decode(PlgEditorsXtdUniversalbuttonsInstallerScript::withPresets('{"foo":"bar"}', $this->presets()), true);

		$this->assertSame('bar', $params['foo']);
		$this->assertCount(3, $params['buttons']);
	}

	public function testExistingButtonsAreNeverChanged(): void
	{
		$current = '{"buttons":{"buttons0":{"Buttonlabel":"Mine"}}}';

		$this->assertNull(PlgEditorsXtdUniversalbuttonsInstallerScript::withPresets($current, $this->presets()));
	}

	public function testNoPresetFilesChangesNothing(): void
	{
		$this->assertNull(PlgEditorsXtdUniversalbuttonsInstallerScript::withPresets('{}', sys_get_temp_dir() . '/no-presets-here'));
	}

	public function testUpdateDoesNothing(): void
	{
		$script = new PlgEditorsXtdUniversalbuttonsInstallerScript();

		$this->assertTrue($script->postflight('update', null));
	}

	public function testPresetFilesAreValidExports(): void
	{
		foreach (glob($this->presets() . '/*.json') as $file) {
			$data = json_decode(file_get_contents($file), true);
			$this->assertSame('universalbuttons', $data['format'] ?? null, basename($file));
		}
	}
}
