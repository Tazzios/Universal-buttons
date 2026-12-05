<?php
use PHPUnit\Framework\TestCase;

/**
 * Runs the generated JavaScript in Node with a fake prompt() and editor,
 * to check what really gets inserted. Skipped when Node is not installed.
 */
final class DialogScriptJsTest extends TestCase
{
	private function run_js($code, array $variables, array $answers)
	{
		$node = trim((string) shell_exec(PHP_OS_FAMILY === 'Windows' ? 'where node 2>NUL' : 'command -v node 2>/dev/null'));
		if ($node === '')
		{
			$this->markTestSkipped('Node.js not installed');
		}

		$js = plgButtonUniversalButtons::buildDialogScript(0, $code, $variables);
		$runner = 'let answers = ' . json_encode($answers) . '; let inserted = null;'
			. 'globalThis.prompt = () => answers.shift();'
			. 'globalThis.Joomla = { editors: { instances: { ed: { replaceSelection: (s) => { inserted = s; } } } } };'
			. $js . ' buttonClick0("ed"); process.stdout.write(JSON.stringify(inserted));';

		$file = tempnam(sys_get_temp_dir(), 'ub') . '.js';
		file_put_contents($file, $runner);
		$out = shell_exec('node ' . escapeshellarg($file));
		unlink($file);

		return json_decode($out, true);
	}

	private function vars($n)
	{
		$list = array();
		for ($i = 1; $i <= $n; $i++)
		{
			$list[] = (object) array('Variablelabel' => 'Var ' . $i, 'variabledefault' => '');
		}

		return $list;
	}

	public function testReplacesVariables(): void
	{
		$this->assertSame('Hello World and Bob', $this->run_js('Hello %1 and %2', $this->vars(2), array('World', 'Bob')));
	}

	public function testCancelInsertsNothing(): void
	{
		$this->assertNull($this->run_js('Hello %1', $this->vars(1), array(null)));
	}

	public function testLiteralPercentIsInserted(): void
	{
		$this->assertSame('50% off', $this->run_js('50% off', array(), array()));
	}

	public function testQuotesAndNewlinesSurvive(): void
	{
		$this->assertSame("it's \"fine\"\n<b>ok</b>", $this->run_js("it's \"fine\"\n<b>%1</b>", $this->vars(1), array('ok')));
	}

	public function testDollarPatternsInAnswerAreLiteral(): void
	{
		$this->assertSame('price $& $1', $this->run_js('price %1', $this->vars(1), array('$& $1')));
	}

	public function testPercent10IsNotReplacedByVariable1(): void
	{
		$this->assertSame('a %10', $this->run_js('%1 %10', $this->vars(1), array('a')));
	}
}
