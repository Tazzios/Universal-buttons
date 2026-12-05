<?php
use PHPUnit\Framework\TestCase;
use Tazzios\Plugin\EditorsXtd\UniversalButtons\Helper\ButtonsTransfer;

final class ButtonsTransferTest extends TestCase
{
	private function export(array $buttons)
	{
		return array('format' => 'universalbuttons', 'version' => 1, 'buttons' => $buttons);
	}

	public function testEmptyImportIsIgnored(): void
	{
		$this->assertNull(ButtonsTransfer::parseImport(''));
		$this->assertNull(ButtonsTransfer::parseImport(null));
		$this->assertNull(ButtonsTransfer::parseImport('not json'));
	}

	public function testFileWithoutButtonsIsIgnored(): void
	{
		$raw = json_encode(array('mode' => 'append', 'data' => array('foo' => 'bar')));
		$this->assertNull(ButtonsTransfer::parseImport($raw));
	}

	public function testParseReadsModeAndRows(): void
	{
		$raw = json_encode(array('mode' => 'replace', 'data' => $this->export(array(
			'buttons0' => array('Buttonlabel' => 'A', 'style' => '1'),
			'buttons1' => 'junk',
		))));
		$import = ButtonsTransfer::parseImport($raw);

		$this->assertTrue($import['replace']);
		$this->assertSame(array(array('Buttonlabel' => 'A', 'style' => '1')), $import['buttons']);
	}

	public function testBareListOfRowsIsAccepted(): void
	{
		$rows = ButtonsTransfer::buttonsFrom('[{"Buttonlabel":"A"},{"Buttonlabel":"B"}]');
		$this->assertCount(2, $rows);
	}

	public function testAppendAddsAfterCurrentWithNewKeys(): void
	{
		$current = array('buttons0' => array('Buttonlabel' => 'Old'));
		$result  = ButtonsTransfer::merge($current, array(array('Buttonlabel' => 'New')), false);

		$this->assertSame(array('buttons0', 'buttons1'), array_keys($result));
		$this->assertSame('New', $result['buttons1']['Buttonlabel']);
	}

	public function testReplaceDropsCurrent(): void
	{
		$current = array('buttons0' => array('Buttonlabel' => 'Old'));
		$result  = ButtonsTransfer::merge($current, array(array('Buttonlabel' => 'New')), true);

		$this->assertSame(array('buttons0' => array('Buttonlabel' => 'New')), $result);
	}

	public function testMergeKeepsMaximum(): void
	{
		$rows   = array_fill(0, 5, array('Buttonlabel' => 'X'));
		$result = ButtonsTransfer::merge(array_fill(0, 3, array('Buttonlabel' => 'Y')), $rows, false, 4);

		$this->assertCount(4, $result);
	}

	public function testImportIsReadFromTheGroupOfTheField(): void
	{
		$raw   = json_encode(array('mode' => 'append', 'data' => $this->export(array('buttons0' => array('Buttonlabel' => 'A')))));
		$input = new \Joomla\Registry\Registry(array('params.importbuttons' => $raw));

		$import = ButtonsTransfer::importFrom($input, array('params'));

		$this->assertFalse($import['replace']);
		$this->assertSame('A', $import['buttons'][0]['Buttonlabel']);
	}

	public function testImportWithoutGroupsDoesNotReadTheGroupedField(): void
	{
		$raw   = json_encode(array('mode' => 'append', 'data' => $this->export(array('buttons0' => array('Buttonlabel' => 'A')))));
		$input = new \Joomla\Registry\Registry(array('params.importbuttons' => $raw));

		$this->assertNull(ButtonsTransfer::importFrom($input, array()));
	}

	public function testAppendKeepsCurrentRowsGivenAsObjects(): void
	{
		$current = (object) array('buttons0' => (object) array('Buttonlabel' => 'Old'));
		$result  = ButtonsTransfer::merge($current, array(array('Buttonlabel' => 'New')), false);

		$this->assertSame(array('Old', 'New'), array_column($result, 'Buttonlabel'));
	}

	public function testImportFromWithoutInputIsIgnored(): void
	{
		$this->assertNull(ButtonsTransfer::importFrom(null, array('params')));
	}

	public function testInvalidVariablesAreDropped(): void
	{
		$result = ButtonsTransfer::merge(array(), array(array('Buttonlabel' => 'A', 'variables' => 'x')), false);
		$this->assertArrayNotHasKey('variables', $result['buttons0']);
	}
}
