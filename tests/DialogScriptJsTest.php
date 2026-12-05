<?php
use PHPUnit\Framework\TestCase;

/**
 * Runs media/js/universalbuttons.js in Node with a fake editor-api, to check
 * what gets inserted. The dialog itself needs a browser and is not tested here.
 * Skipped when Node is not installed.
 */
final class DialogScriptJsTest extends TestCase
{
	private function run_js($body)
	{
		$node = trim((string) shell_exec(PHP_OS_FAMILY === 'Windows' ? 'where node 2>NUL' : 'command -v node 2>/dev/null'));
		if ($node === '')
		{
			$this->markTestSkipped('Node.js not installed');
		}

		$module = file_get_contents(__DIR__ . '/../media/js/universalbuttons.js');
		// Replace the imports (importmap names) with fakes
		$module = preg_replace('/^import .*$/m', '', $module);
		$fakes  = 'const actions = {}; let inserted = null;'
			. 'const JoomlaEditorButton = { registerAction: (name, handler) => { actions[name] = handler; } };'
			. 'const JoomlaDialog = null;'
			. 'const editor = { replaceSelection: (s) => { inserted = s; } };';

		$file = tempnam(sys_get_temp_dir(), 'ub') . '.mjs';
		file_put_contents($file, $fakes . "\n" . $module . "\n" . $body);
		$out = shell_exec('node ' . escapeshellarg($file));
		unlink($file);

		return json_decode($out, true);
	}

	private function fill($code, array $values)
	{
		return $this->run_js('process.stdout.write(JSON.stringify(fill(' . json_encode($code) . ', ' . json_encode($values) . ')));');
	}

	public function testReplacesVariables(): void
	{
		$this->assertSame('Hello World and Bob', $this->fill('Hello %1 and %2', array('World', 'Bob')));
	}

	public function testLiteralPercentIsKept(): void
	{
		$this->assertSame('50% off', $this->fill('50% off', array()));
	}

	public function testQuotesAndNewlinesSurvive(): void
	{
		$this->assertSame("it's \"fine\"\n<b>ok</b>", $this->fill("it's \"fine\"\n<b>%1</b>", array('ok')));
	}

	public function testDollarPatternsInAnswerAreLiteral(): void
	{
		$this->assertSame('price $& $1', $this->fill('price %1', array('$& $1')));
	}

	public function testPercent10IsNotReplacedByVariable1(): void
	{
		$this->assertSame('a %10', $this->fill('%1 %10', array('a')));
	}

	public function testPercent10IsVariable10(): void
	{
		$this->assertSame('ten 1', $this->fill('%10 %1', array('1', '2', '3', '4', '5', '6', '7', '8', '9', 'ten')));
	}

	public function testValueWithPercentIsNotReplacedAgain(): void
	{
		$this->assertSame('%2 b', $this->fill('%1 %2', array('%2', 'b')));
	}

	public function testOptionalPartIsLeftOutWhenVariableEmpty(): void
	{
		$this->assertSame('{cb list="a"}', $this->fill('{cb list="%1"[[ top=%2]]}', array('a', '')));
	}

	public function testOptionalPartIsKeptWithoutBracketsWhenFilled(): void
	{
		$this->assertSame('{cb list="a" top=5 order=asc}', $this->fill('{cb list="%1"[[ top=%2]][[ order=%3]]}', array('a', '5', 'asc')));
	}

	public function testOptionalPartWithWhitespaceValueIsLeftOut(): void
	{
		$this->assertSame('x', $this->fill('x[[ y=%1]]', array('  ')));
	}

	public function testOptionalPartIsLeftOutWhenOneOfItsVariablesIsEmpty(): void
	{
		$this->assertSame('x', $this->fill('x[[ w=%1 h=%2]]', array('5', '')));
	}

	public function testOptionalPartWithoutVariablesIsKept(): void
	{
		$this->assertSame('a b', $this->fill('a[[ b]]', array()));
	}

	public function testSingleBracketsAreNotOptional(): void
	{
		$this->assertSame('[x=]', $this->fill('[x=%1]', array('')));
	}

	public function testActionIsRegisteredAndInsertsWithoutVariables(): void
	{
		$result = $this->run_js('actions["universalbuttons"](editor, { code: "Hi 50%", variables: [] });'
			. 'process.stdout.write(JSON.stringify([Object.keys(actions).sort(), inserted]));');

		$this->assertSame(array(array('universalbuttons', 'universalbuttons-popup'), 'Hi 50%'), $result);
	}
}
