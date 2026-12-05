<?php
use Joomla\CMS\Access\Access;
use Joomla\CMS\Factory;
use Joomla\CMS\FakeApplication;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;
use PHPUnit\Framework\TestCase;

final class UniversalButtonsTest extends TestCase
{
	protected function setUp(): void
	{
		Factory::$application = new FakeApplication();
		Access::$groups       = array(1, 2);
	}

	private function display(array $buttons)
	{
		$plugin = new plgButtonUniversalButtons(new Registry(array('buttons' => $buttons)));
		$params = null;

		return $plugin->onDisplay('jform_articletext', $params);
	}

	private function popup(array $overrides = array())
	{
		return (object) array_merge(array(
			'Buttonlabel' => 'Help', 'Buttonicon' => 'help', 'usergroups' => array(), 'style' => '0',
			'url' => 'index.php?option=com_content', 'Componentonly' => '1', 'popupwidth' => '800', 'popupheight' => '600',
		), $overrides);
	}

	private function dialog(array $overrides = array())
	{
		return (object) array_merge(array(
			'Buttonlabel' => 'Demo', 'Buttonicon' => 'comment', 'usergroups' => array(), 'style' => '1',
			'code' => 'Hello %1', 'variables' => array((object) array('Variablelabel' => 'Name', 'variabledefault' => 'World')),
		), $overrides);
	}

	// --- isAuthorised ---------------------------------------------------

	public function testNoGroupsMeansEveryone(): void
	{
		$this->assertTrue(plgButtonUniversalButtons::isAuthorised(array(1), array()));
		$this->assertTrue(plgButtonUniversalButtons::isAuthorised(array(1), null));
	}

	public function testMatchingGroupIsAuthorised(): void
	{
		$this->assertTrue(plgButtonUniversalButtons::isAuthorised(array(1, 8), array('8')));
	}

	public function testOtherGroupIsNotAuthorised(): void
	{
		$this->assertFalse(plgButtonUniversalButtons::isAuthorised(array(1, 2), array('8')));
	}

	// --- popup url / options -------------------------------------------

	public function testPopupUrlAddsTmplWithQuestionMark(): void
	{
		$this->assertSame('index.php?tmpl=component', plgButtonUniversalButtons::buildPopupUrl('index.php', true));
	}

	public function testPopupUrlAddsTmplWithAmpersand(): void
	{
		$this->assertSame('index.php?a=1&tmpl=component', plgButtonUniversalButtons::buildPopupUrl('index.php?a=1', true));
	}

	public function testPopupUrlUnchangedWithoutComponentOnly(): void
	{
		$this->assertSame('index.php?a=1', plgButtonUniversalButtons::buildPopupUrl('index.php?a=1', false));
	}

	public function testRelativeUrlStripsLeadingSlash(): void
	{
		$this->assertSame('home', plgButtonUniversalButtons::relativeUrl('/home', ''));
		$this->assertSame('home', plgButtonUniversalButtons::relativeUrl('/home', '/test'));
		$this->assertSame('index.php?a=1', plgButtonUniversalButtons::relativeUrl('index.php?a=1', '/test'));
	}

	public function testRelativeUrlStripsSitePath(): void
	{
		$this->assertSame('home', plgButtonUniversalButtons::relativeUrl('/test/home', '/test'));
		$this->assertSame('', plgButtonUniversalButtons::relativeUrl('/test', '/test'));
		// Only a whole path segment counts as the site path
		$this->assertSame('testing/home', plgButtonUniversalButtons::relativeUrl('/testing/home', '/test'));
	}

	public function testPopupButtonLinkHasNoLeadingSlash(): void
	{
		Factory::$application->client = 'site';
		Uri::$rootPath                = '/test';
		$buttons = $this->display(array($this->popup(array('url' => '/test/home', 'Componentonly' => '0'))));
		Uri::$rootPath                = '';

		$this->assertSame('home', $buttons[0]->link);
	}

	public function testPopupOptionsCastSizesToInt(): void
	{
		$this->assertSame("{handler: 'iframe', size: {x: 800, y: 1}}", plgButtonUniversalButtons::buildPopupOptions('800}}alert(1)', 'abc'));
	}

	// --- onDisplay ------------------------------------------------------

	public function testPopupButtonInAdministrator(): void
	{
		$buttons = $this->display(array($this->popup()));

		$this->assertCount(1, $buttons);
		$this->assertSame('../index.php?option=com_content&tmpl=component', $buttons[0]->link);
		$this->assertTrue($buttons[0]->modal);
		$this->assertSame('button0', $buttons[0]->name);
		$this->assertSame('Help', $buttons[0]->text);
		$this->assertSame("{handler: 'iframe', size: {x: 800, y: 600}}", $buttons[0]->options);
	}

	public function testPopupButtonOnSiteHasNoRootPrefix(): void
	{
		Factory::$application->client = 'site';
		$buttons = $this->display(array($this->popup(array('Componentonly' => '0'))));

		$this->assertSame('index.php?option=com_content', $buttons[0]->link);
	}

	public function testUnauthorisedButtonIsSkippedAndNamesStayUnique(): void
	{
		$buttons = $this->display(array(
			$this->popup(array('usergroups' => array('8'))),
			$this->popup(array('url' => 'a.php')),
			$this->dialog(),
		));

		$this->assertCount(2, $buttons);
		$this->assertSame(array('button0', 'button1'), array($buttons[0]->name, $buttons[1]->name));
	}

	public function testDialogButtonAddsScript(): void
	{
		$buttons = $this->display(array($this->dialog()));
		$scripts = Factory::$application->document->scripts;

		$this->assertFalse($buttons[0]->modal);
		$this->assertSame('#', $buttons[0]->link);
		// Must be plain JS: TinyMCE runs it with new Function(), HTML entities would be a syntax error.
		$this->assertSame("buttonClick0('jform_articletext');return false;", $buttons[0]->onclick);
		$this->assertCount(1, $scripts);
		$this->assertStringContainsString('function buttonClick0(editor)', $scripts[0]);
	}

	public function testUnknownStyleIsIgnored(): void
	{
		$this->assertSame(array(), $this->display(array($this->popup(array('style' => '2')))));
	}

	public function testNoButtonsConfigured(): void
	{
		$this->assertSame(array(), $this->display(array()));
	}

	// --- buildDialogScript --------------------------------------------

	public function testScriptEscapesQuotesAndScriptTags(): void
	{
		$js = plgButtonUniversalButtons::buildDialogScript(0, "it's \"x\" </script>\nnext", array(
			(object) array('Variablelabel' => "Don't", 'variabledefault' => "a'b"),
		));

		$this->assertStringNotContainsString("it's", $js);
		$this->assertStringNotContainsString('</script>', $js);
		$this->assertStringNotContainsString("\n", $js);
	}
}
