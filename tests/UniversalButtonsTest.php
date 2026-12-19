<?php
use Joomla\CMS\FakeApplication;
use Joomla\CMS\FakeEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\FakeDatabase;
use Joomla\Registry\Registry;
use PHPUnit\Framework\TestCase;
use Tazzios\Plugin\EditorsXtd\UniversalButtons\Extension\UniversalButtons;

final class UniversalButtonsTest extends TestCase
{
	private $app;

	protected function setUp(): void
	{
		$this->app    = new FakeApplication();
		Uri::$rootPath = '';
		Text::$scripts = array();
	}

	private function plugin(array $buttons)
	{
		$plugin = new UniversalButtons(array('params' => new Registry(array('buttons' => $buttons))));
		$plugin->setApplication($this->app);

		return $plugin;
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
		$this->assertTrue(UniversalButtons::isAuthorised(array(1), array()));
		$this->assertTrue(UniversalButtons::isAuthorised(array(1), null));
	}

	public function testMatchingGroupIsAuthorised(): void
	{
		$this->assertTrue(UniversalButtons::isAuthorised(array(1, 8), array('8')));
	}

	public function testOtherGroupIsNotAuthorised(): void
	{
		$this->assertFalse(UniversalButtons::isAuthorised(array(1, 2), array('8')));
	}

	// --- popup url / options -------------------------------------------

	public function testPopupUrlAddsTmplWithQuestionMark(): void
	{
		$this->assertSame('index.php?tmpl=component', UniversalButtons::buildPopupUrl('index.php', true));
	}

	public function testPopupUrlAddsTmplWithAmpersand(): void
	{
		$this->assertSame('index.php?a=1&tmpl=component', UniversalButtons::buildPopupUrl('index.php?a=1', true));
	}

	public function testPopupUrlUnchangedWithoutComponentOnly(): void
	{
		$this->assertSame('index.php?a=1', UniversalButtons::buildPopupUrl('index.php?a=1', false));
	}

	public function testRelativeUrlStripsLeadingSlash(): void
	{
		$this->assertSame('home', UniversalButtons::relativeUrl('/home', ''));
		$this->assertSame('home', UniversalButtons::relativeUrl('/home', '/test'));
		$this->assertSame('index.php?a=1', UniversalButtons::relativeUrl('index.php?a=1', '/test'));
	}

	public function testRelativeUrlStripsSitePath(): void
	{
		$this->assertSame('home', UniversalButtons::relativeUrl('/test/home', '/test'));
		$this->assertSame('', UniversalButtons::relativeUrl('/test', '/test'));
		// Only a whole path segment counts as the site path
		$this->assertSame('testing/home', UniversalButtons::relativeUrl('/testing/home', '/test'));
	}

	public function testPopupOptionsCastSizesToInt(): void
	{
		$this->assertSame(array(
			'popupType' => 'iframe', 'src' => 'x', 'width' => 'min(800px, 96vw)', 'height' => 'min(1px, 90vh)',
		), UniversalButtons::buildPopupOptions('x', '800}}alert(1)', 'abc'));
	}

	// --- buildButtons ---------------------------------------------------

	public function testPopupButtonUsesJoomlaDialog(): void
	{
		Uri::$rootPath = '/test';
		$buttons = $this->plugin(array($this->popup(array('url' => '/test/home'))))->buildButtons();

		$this->assertCount(1, $buttons);
		$this->assertSame('universalbuttons_0', $buttons[0]->name);
		$this->assertSame('universalbuttons-popup', $buttons[0]->get('action'));
		$this->assertSame('Help', $buttons[0]->get('text'));
		$this->assertSame('help', $buttons[0]->get('icon'));
		$this->assertSame(array(
			'popupType' => 'iframe', 'src' => '/test/home?tmpl=component', 'width' => 'min(800px, 96vw)', 'height' => 'min(600px, 90vh)',
			'textHeader' => 'Help',
		), $buttons[0]->getOptions());
	}

	public function testPopupButtonWithoutSitePath(): void
	{
		$buttons = $this->plugin(array($this->popup(array('Componentonly' => '0'))))->buildButtons();

		$this->assertSame('/index.php?option=com_content', $buttons[0]->getOptions()['src']);
	}

	public function testPopupLoadsScriptWithPopupAction(): void
	{
		$this->plugin(array($this->popup()))->buildButtons();

		$this->assertSame(array('plg_editors-xtd_universalbuttons.dialog'), $this->app->document->wa->used);
	}

	public function testDialogButtonUsesActionAndOptions(): void
	{
		$buttons = $this->plugin(array($this->dialog()))->buildButtons();

		$this->assertSame('universalbuttons', $buttons[0]->get('action'));
		$this->assertSame(array(
			'textHeader' => 'Demo', 'code' => 'Hello %1',
			'variables'  => array(array('label' => 'Name', 'value' => 'World', 'type' => '', 'required' => false)),
		), $buttons[0]->getOptions());
	}

	public function testDialogScriptIsRegisteredAsModuleOnce(): void
	{
		$this->plugin(array($this->dialog(), $this->dialog()))->buildButtons();
		$wa = $this->app->document->wa;

		$this->assertSame(array(UniversalButtons::SCRIPT_ASSET), $wa->used);
		$this->assertSame(array(
			'plg_editors-xtd_universalbuttons/universalbuttons.js', array('type' => 'module'), array('editors', 'joomla.dialog'),
		), $wa->registered[UniversalButtons::SCRIPT_ASSET]);
		$this->assertContains('PLG_EDITORS-XTD_UNIVERSALBUTTONS_INSERT', Text::$scripts);
	}

	public function testUnauthorisedButtonIsSkippedAndNamesStayUnique(): void
	{
		$buttons = $this->plugin(array(
			$this->popup(array('usergroups' => array('8'))),
			$this->popup(array('url' => 'a.php')),
			$this->dialog(),
		))->buildButtons();

		$this->assertCount(2, $buttons);
		$this->assertSame(array('universalbuttons_0', 'universalbuttons_1'), array($buttons[0]->name, $buttons[1]->name));
	}

	public function testUnknownStyleIsIgnored(): void
	{
		$this->assertSame(array(), $this->plugin(array($this->popup(array('style' => '2'))))->buildButtons());
	}

	public function testNoButtonsConfigured(): void
	{
		$this->assertSame(array(), $this->plugin(array())->buildButtons());
	}

	// --- onEditorButtonsSetup -------------------------------------------

	public function testButtonsAreAddedToRegistry(): void
	{
		$event = new FakeEvent();
		$this->plugin(array($this->popup(), $this->dialog()))->onEditorButtonsSetup($event);

		$this->assertCount(2, $event->registry->buttons);
	}

	public function testDisabledPluginAddsNothing(): void
	{
		$event = new FakeEvent(array('universalbuttons'));
		$this->plugin(array($this->popup()))->onEditorButtonsSetup($event);

		$this->assertSame(array(), $event->registry->buttons);
	}

	// --- dialog fields --------------------------------------------------

	public function testListFieldGetsParsedOptions(): void
	{
		$options = UniversalButtons::buildDialogOptions('%1', array((object) array(
			'Variablelabel' => 'Kleur', 'variabledefault' => 'b', 'fieldtype' => 'list', 'required' => '1',
			'listoptions'   => "r=Rood\r\n\n b = Blauw \ngroen",
		)));

		$this->assertSame(array(
			'label' => 'Kleur', 'value' => 'b', 'type' => 'list', 'required' => true, 'searchable' => false,
			'options' => array(
				array('value' => 'r', 'text' => 'Rood'),
				array('value' => 'b', 'text' => 'Blauw'),
				array('value' => 'groen', 'text' => 'groen'),
			),
		), $options['variables'][0]);
	}

	public function testUnknownFieldTypeIsAutomatic(): void
	{
		$options = UniversalButtons::buildDialogOptions('%1', array((object) array('fieldtype' => 'evil', 'required' => '0')));

		$this->assertSame('', $options['variables'][0]['type']);
		$this->assertFalse($options['variables'][0]['required']);
	}

	public function testPreviewOptionOnlyWhenEnabled(): void
	{
		$this->assertArrayNotHasKey('preview', UniversalButtons::buildDialogOptions('%1', array()));
		$this->assertTrue(UniversalButtons::buildDialogOptions('%1', array(), '', null, '', true)['preview']);
	}

	public function testAllXmlLanguageKeysAreTranslated(): void
	{
		preg_match_all('/PLG_EDITORS-XTD_UNIVERSALBUTTONS_[A-Z_]+/', file_get_contents(__DIR__ . '/../universalbuttons.xml'), $m);

		foreach (array('en-GB', 'nl-NL') as $tag) {
			$ini = parse_ini_file(__DIR__ . '/../language/' . $tag . '/plg_editors-xtd_universalbuttons.ini');
			$this->assertNotFalse($ini, $tag);

			foreach (array_unique($m[0]) as $key) {
				$this->assertArrayHasKey($key, $ini, $tag . ' ' . $key);
			}
		}
	}

	// --- database list --------------------------------------------------

	public function testSafeQueries(): void
	{
		$this->assertTrue(UniversalButtons::isSafeQuery('SELECT id AS value, title AS text FROM #__content;'));
		$this->assertTrue(UniversalButtons::isSafeQuery("  select id from #__tags where title like 'a%'"));
		$this->assertFalse(UniversalButtons::isSafeQuery('DELETE FROM #__content'));
		$this->assertFalse(UniversalButtons::isSafeQuery('SELECT 1; DROP TABLE x'));
		$this->assertFalse(UniversalButtons::isSafeQuery("SELECT * FROM #__users INTO OUTFILE '/tmp/x'"));
		$this->assertFalse(UniversalButtons::isSafeQuery('SELECT * FROM #__content FOR UPDATE'));
		$this->assertFalse(UniversalButtons::isSafeQuery(''));
	}

	public function testRowsToOptions(): void
	{
		$this->assertSame(array(
			array('value' => '1', 'text' => 'Een'),
			array('value' => '2', 'text' => 'Twee'),
			array('value' => 'x', 'text' => 'x'),
		), UniversalButtons::rowsToOptions(array(
			array('value' => 1, 'text' => 'Een'),
			array('id' => 2, 'title' => 'Twee'),
			array('only' => 'x'),
		)));
	}

	private function dbVariable($query)
	{
		return (object) array('Variablelabel' => 'Artikel', 'variabledefault' => '', 'fieldtype' => 'dblist', 'query' => $query);
	}

	public function testDatabaseListRunsQueryWithLimit(): void
	{
		$db       = new FakeDatabase();
		$db->rows = array(array('value' => 7, 'text' => 'Home'));
		$plugin   = $this->plugin(array($this->dialog(array('variables' => array($this->dbVariable('SELECT id AS value, title AS text FROM #__content;'))))));
		$plugin->setDatabase($db);

		$field = $plugin->buildButtons()[0]->getOptions()['variables'][0];

		$this->assertSame('SELECT id AS value, title AS text FROM #__content', $db->query);
		$this->assertSame(UniversalButtons::MAX_LIST_ROWS, $db->limit);
		$this->assertSame('list', $field['type']);
		$this->assertSame(array(array('value' => '7', 'text' => 'Home')), $field['options']);
		$this->assertArrayNotHasKey('error', $field);
	}

	public function testUnsafeQueryIsNotRunAndGivesError(): void
	{
		$db     = new FakeDatabase();
		$plugin = $this->plugin(array($this->dialog(array('variables' => array($this->dbVariable('DELETE FROM #__content'))))));
		$plugin->setDatabase($db);

		$field = $plugin->buildButtons()[0]->getOptions()['variables'][0];

		$this->assertNull($db->query);
		$this->assertSame(array(), $field['options']);
		$this->assertSame('PLG_EDITORS-XTD_UNIVERSALBUTTONS_QUERY_ERROR', $field['error']);
	}

	public function testFailingQueryGivesError(): void
	{
		$db       = new FakeDatabase();
		$db->fail = true;
		$plugin   = $this->plugin(array($this->dialog(array('variables' => array($this->dbVariable('SELECT nope FROM #__x'))))));
		$plugin->setDatabase($db);

		$field = $plugin->buildButtons()[0]->getOptions()['variables'][0];

		$this->assertSame('PLG_EDITORS-XTD_UNIVERSALBUTTONS_QUERY_ERROR', $field['error']);
	}

	public function testDatabaseMultiListGivesCheckboxesWithSeparator(): void
	{
		$db       = new FakeDatabase();
		$db->rows = array(array('value' => 'a', 'text' => 'A'), array('value' => 'b', 'text' => 'B'));
		$variable = $this->dbVariable('SELECT title AS value, title AS text FROM #__comprofiler_lists');
		$variable->fieldtype = 'dbmultilist';
		$variable->separator = '|';
		$plugin   = $this->plugin(array($this->dialog(array('variables' => array($variable)))));
		$plugin->setDatabase($db);

		$field = $plugin->buildButtons()[0]->getOptions()['variables'][0];

		$this->assertSame('checkboxes', $field['type']);
		$this->assertSame('|', $field['separator']);
		$this->assertCount(2, $field['options']);
	}

	public function testSearchableOnlyForLists(): void
	{
		$options = UniversalButtons::buildDialogOptions('%1 %2', array(
			(object) array('fieldtype' => 'list', 'searchable' => '1', 'listoptions' => 'a'),
			(object) array('fieldtype' => 'text', 'searchable' => '1'),
		));

		$this->assertTrue($options['variables'][0]['searchable']);
		$this->assertArrayNotHasKey('searchable', $options['variables'][1]);
	}

	public function testMultiListGivesCheckboxes(): void
	{
		$options = UniversalButtons::buildDialogOptions('%1', array(
			(object) array('fieldtype' => 'multilist', 'listoptions' => "a=A\nb", 'separator' => ';', 'searchable' => '1'),
		));
		$field = $options['variables'][0];

		$this->assertSame('checkboxes', $field['type']);
		$this->assertSame(';', $field['separator']);
		$this->assertTrue($field['searchable']);
		$this->assertSame(array(array('value' => 'a', 'text' => 'A'), array('value' => 'b', 'text' => 'b')), $field['options']);
	}

	public function testMultiListOrderedOption(): void
	{
		$options = UniversalButtons::buildDialogOptions('%1 %2', array(
			(object) array('fieldtype' => 'multilist', 'listoptions' => 'a', 'ordered' => '1'),
			(object) array('fieldtype' => 'multilist', 'listoptions' => 'a'),
		));

		$this->assertTrue($options['variables'][0]['ordered']);
		$this->assertFalse($options['variables'][1]['ordered']);
	}

	public function testSwitchGetsTextForOnAndOff(): void
	{
		$options = UniversalButtons::buildDialogOptions('%1 %2', array(
			(object) array('fieldtype' => 'switch', 'switchon' => 'ja', 'switchoff' => 'nee'),
			(object) array('fieldtype' => 'switch'),
		));

		$this->assertSame('ja', $options['variables'][0]['on']);
		$this->assertSame('nee', $options['variables'][0]['off']);
		$this->assertSame('1', $options['variables'][1]['on']);
		$this->assertSame('', $options['variables'][1]['off']);
	}

	public function testDateGetsFormatAndColorNoExtras(): void
	{
		$options = UniversalButtons::buildDialogOptions('%1 %2 %3', array(
			(object) array('fieldtype' => 'date', 'dateformat' => 'Y/m/d'),
			(object) array('fieldtype' => 'date', 'dateformat' => ' '),
			(object) array('fieldtype' => 'color', 'dateformat' => 'Y'),
		));

		$this->assertSame('Y/m/d', $options['variables'][0]['format']);
		$this->assertSame('d-m-Y', $options['variables'][1]['format']);
		$this->assertSame('color', $options['variables'][2]['type']);
		$this->assertArrayNotHasKey('format', $options['variables'][2]);
	}

	public function testNumberGetsOnlyNumericLimits(): void
	{
		$options = UniversalButtons::buildDialogOptions('%1', array(
			(object) array('fieldtype' => 'number', 'numbermin' => '0', 'numbermax' => 'evil', 'numberstep' => '0.5'),
		));
		$field = $options['variables'][0];

		$this->assertSame('0', $field['min']);
		$this->assertSame('0.5', $field['step']);
		$this->assertArrayNotHasKey('max', $field);
	}

	public function testFieldTypesAreSortedOnTextWithAutomaticFirst(): void
	{
		$field          = new \Tazzios\Plugin\EditorsXtd\UniversalButtons\Field\FieldtypelistField();
		$field->options = array(
			(object) array('value' => 'text', 'text' => 'Text field'),
			(object) array('value' => '', 'text' => 'Automatic'),
			(object) array('value' => 'color', 'text' => 'Color'),
			(object) array('value' => 'date', 'text' => 'Date'),
		);
		$method = new \ReflectionMethod($field, 'getOptions');
		$method->setAccessible(true);

		$this->assertSame(array('', 'color', 'date', 'text'), array_column($method->invoke($field), 'value'));
	}

	public function testRadioGetsOptionsAndReadonlyKeepsItsText(): void
	{
		$options = UniversalButtons::buildDialogOptions('%1 %2', array(
			(object) array('fieldtype' => 'radio', 'listoptions' => "a=A\nb"),
			(object) array('fieldtype' => 'readonly', 'variabledefault' => 'Info', 'listoptions' => 'x', 'required' => '1'),
		));

		$this->assertSame('radio', $options['variables'][0]['type']);
		$this->assertSame(array(array('value' => 'a', 'text' => 'A'), array('value' => 'b', 'text' => 'b')), $options['variables'][0]['options']);
		$this->assertSame('readonly', $options['variables'][1]['type']);
		$this->assertSame('Info', $options['variables'][1]['value']);
		$this->assertFalse($options['variables'][1]['required']);
		$this->assertArrayNotHasKey('options', $options['variables'][1]);
	}

	// --- photo finder ---------------------------------------------------

	private function photoVariable(array $overrides = array())
	{
		return (object) array_merge(array(
			'Variablelabel' => 'Foto', 'variabledefault' => '', 'fieldtype' => 'photo',
			'photosource'   => 'joomgallery', 'photooutput' => 'url', 'required' => '1',
		), $overrides);
	}

	private function photoPlugin(?array $buttons = null, $db = null)
	{
		$plugin = $this->plugin($buttons ?? array($this->dialog(array('variables' => array($this->photoVariable())))));
		$plugin->setDatabase($db ?? new FakeDatabase());

		return $plugin;
	}

	public function testPhotoFieldGetsSourceOutputAndEndpoint(): void
	{
		Uri::$rootPath = '/test';
		$field = $this->photoPlugin()->buildButtons()[0]->getOptions()['variables'][0];

		$this->assertSame(array(
			'label' => 'Foto', 'value' => '', 'type' => 'photo', 'required' => true,
			'source' => 'joomgallery', 'output' => 'url',
			'endpoint' => '/test/administrator/index.php?option=com_ajax&plugin=universalbuttons&group=editors-xtd&format=json&abc123=1',
		), $field);
		$this->assertContains('PLG_EDITORS-XTD_UNIVERSALBUTTONS_PHOTO_NONE', Text::$scripts);
	}

	public function testPhotoFieldUnknownSourceAndOutputFallBackToDefaults(): void
	{
		$options = UniversalButtons::buildDialogOptions('%1', array($this->photoVariable(array('photosource' => 'evil', 'photooutput' => 'evil'))));

		$this->assertSame('joomgallery', $options['variables'][0]['source']);
		$this->assertSame('id', $options['variables'][0]['output']);
	}

	public function testOtherFieldsGetNoPhotoOptions(): void
	{
		$options = UniversalButtons::buildDialogOptions('%1', array((object) array('fieldtype' => 'text', 'photosource' => 'joomgallery')));

		$this->assertArrayNotHasKey('source', $options['variables'][0]);
		$this->assertArrayNotHasKey('endpoint', $options['variables'][0]);
	}

	public function testAjaxIsSubscribed(): void
	{
		$this->assertSame('onAjaxUniversalbuttons', UniversalButtons::getSubscribedEvents()['onAjaxUniversalbuttons']);
	}

	public function testPhotoSearchReturnsPageWithMore(): void
	{
		Uri::$rootPath = '/test';
		$db       = new FakeDatabase();
		$db->rows = array_map(function ($i) { return array('id' => (string) (100 - $i), 'title' => 'Foto ' . $i); }, range(1, 25));
		$this->app->input->data = array('abc123' => '1', 'source' => 'joomgallery', 'q' => '', 'page' => '2');
		$event    = new \Joomla\CMS\FakeAjaxEvent();

		$this->photoPlugin(null, $db)->onAjaxUniversalbuttons($event);
		$result = $event->results[0];

		$this->assertSame(UniversalButtons::PHOTO_PAGE_SIZE, $db->offset);
		$this->assertSame(UniversalButtons::PHOTO_PAGE_SIZE + 1, $db->limit);
		$this->assertStringNotContainsStringIgnoringCase('LIMIT', $db->query);
		$this->assertTrue($result['more']);
		$this->assertCount(UniversalButtons::PHOTO_PAGE_SIZE, $result['items']);
		$this->assertSame(array(
			'id' => 99, 'title' => 'Foto 1',
			'thumb' => '/test/index.php?option=com_joomgallery&view=image&format=raw&type=thumbnail&id=99',
			'url' => 'index.php?option=com_joomgallery&view=image&format=raw&type=detail&id=99',
		), $result['items'][0]);
	}

	public function testPhotoQueryFiltersPublishedAccessAndQuotesTerm(): void
	{
		$sql = UniversalButtons::joomGalleryQuery(new FakeDatabase(), "it's 50%_", array(1, '5 OR 1=1'));

		$this->assertStringContainsString('i.published = 1', $sql);
		$this->assertStringContainsString('i.approved = 1', $sql);
		$this->assertStringContainsString('i.access IN (1,5)', $sql);
		$this->assertStringContainsString("i.title LIKE '%it\\'s 50\\%\\_%'", $sql);
		$this->assertStringContainsString('#__joomgallery_tags_ref', $sql);
		$this->assertStringNotContainsString('1=1', $sql);
		$this->assertStringNotContainsString('i.id =', $sql);
	}

	public function testPhotoQueryChecksTheCategoryAndAllParents(): void
	{
		$sql = UniversalButtons::joomGalleryQuery(new FakeDatabase(), '', array(1, 5));

		// The category itself and every parent (nested set), not the root
		$this->assertStringContainsString('NOT EXISTS (SELECT 1 FROM #__joomgallery_categories AS p WHERE p.lft <= c.lft AND p.rgt >= c.rgt AND p.level > 0', $sql);
		$this->assertStringContainsString('p.published <> 1', $sql);
		$this->assertStringContainsString('p.access NOT IN (1,5)', $sql);
		$this->assertStringContainsString("p.password <> ''", $sql);
		// Hidden images and categories stay selectable
		$this->assertStringNotContainsString('hidden', $sql);
	}

	public function testPhotoQueryNumberAlsoMatchesId(): void
	{
		$this->assertStringContainsString('OR i.id = 42)', UniversalButtons::joomGalleryQuery(new FakeDatabase(), '42', array(1)));
	}

	public function testPhotoQueryWithoutTermHasNoLike(): void
	{
		$this->assertStringNotContainsString('LIKE', UniversalButtons::joomGalleryQuery(new FakeDatabase(), '', array(1)));
	}

	public function testPhotoPageIsClamped(): void
	{
		$db = new FakeDatabase();
		$this->photoPlugin(null, $db)->searchPhotos('joomgallery', '', -5, array(1));

		$this->assertSame(0, $db->offset);
	}

	public function testPhotoRequestNeedsToken(): void
	{
		$plugin = $this->photoPlugin();
		$this->app->input->data = array('source' => 'joomgallery');

		$this->expectExceptionCode(403);
		$plugin->photoRequest();
	}

	public function testPhotoRequestRefusesGuest(): void
	{
		$plugin = $this->photoPlugin();
		$this->app->user->guest = 1;
		$this->app->input->data = array('abc123' => '1', 'source' => 'joomgallery');

		$this->expectExceptionCode(403);
		$plugin->photoRequest();
	}

	public function testPhotoRequestNeedsAButtonWithThatSourceForTheUser(): void
	{
		$plugin = $this->photoPlugin(array($this->dialog(array('usergroups' => array('8'), 'variables' => array($this->photoVariable())))));
		$this->app->input->data = array('abc123' => '1', 'source' => 'joomgallery');

		$this->expectExceptionCode(403);
		$plugin->photoRequest();
	}

	public function testPhotoSourceMustBeUsedByAPhotoField(): void
	{
		$plugin = $this->photoPlugin(array($this->dialog()));

		$this->assertFalse($plugin->canUsePhotoSource(array(1), 'joomgallery'));
		$this->assertFalse($this->photoPlugin()->canUsePhotoSource(array(1), 'other'));
		$this->assertTrue($this->photoPlugin()->canUsePhotoSource(array(1), 'joomgallery'));
	}

	// --- photo finder: media folder -------------------------------------

	private $images;

	private function images()
	{
		$this->images = sys_get_temp_dir() . '/ub-images-' . uniqid();
		$files = array('a.jpg' => 1000, 'Zee/strand 1.JPG' => 3000, 'Zee/strand2.png' => 2000, 'Zee/notes.txt' => 4000, '.hidden/x.jpg' => 5000, 'Zee/.y.jpg' => 5000);

		foreach ($files as $file => $time) {
			@mkdir(dirname($this->images . '/' . $file), 0777, true);
			file_put_contents($this->images . '/' . $file, 'x');
			touch($this->images . '/' . $file, $time);
		}

		@mkdir(dirname($this->images) . '/ub-outside-' . basename($this->images));

		return $this->images;
	}

	protected function tearDown(): void
	{
		if ($this->images && is_dir($this->images)) {
			$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->images, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
			foreach ($it as $f) {
				$f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
			}
			rmdir($this->images);
			@rmdir(dirname($this->images) . '/ub-outside-' . basename($this->images));
		}
	}

	public function testMediaFolderListsImagesNewestFirst(): void
	{
		$result = UniversalButtons::searchMediaFolder($this->images(), '', '', 1, '/test');

		$this->assertSame(array('images/Zee/strand 1.JPG', 'images/Zee/strand2.png', 'images/a.jpg'), array_column($result['items'], 'id'));
		$this->assertSame(array(
			'id' => 'images/Zee/strand 1.JPG', 'title' => 'strand 1',
			'thumb' => '/test/images/Zee/strand%201.JPG', 'url' => 'images/Zee/strand 1.JPG',
		), $result['items'][0]);
		$this->assertFalse($result['more']);
	}

	public function testMediaFolderSearchesPathAndUsesFolder(): void
	{
		$root = $this->images();

		$this->assertSame(array('images/Zee/strand2.png'), array_column(UniversalButtons::searchMediaFolder($root, '', 'STRAND2', 1, '')['items'], 'id'));
		$this->assertCount(2, UniversalButtons::searchMediaFolder($root, 'Zee', '', 1, '')['items']);
		$this->assertCount(2, UniversalButtons::searchMediaFolder($root, '', 'zee/', 1, '')['items']);
		$this->assertSame(array(), UniversalButtons::searchMediaFolder($root, 'nope', '', 1, '')['items']);
	}

	public function testMediaFolderStaysInsideImages(): void
	{
		$root = $this->images();

		$this->assertSame(array(), UniversalButtons::searchMediaFolder($root, '../ub-outside-' . basename($root), '', 1, '')['items']);
	}

	public function testPhotoFolderIsNormalisedOrRefused(): void
	{
		$this->assertSame('', UniversalButtons::photoFolder(''));
		$this->assertSame('', UniversalButtons::photoFolder('-1'));
		$this->assertSame('a/b c', UniversalButtons::photoFolder('/a\\b c/'));
		$this->assertNull(UniversalButtons::photoFolder('../etc'));
		$this->assertNull(UniversalButtons::photoFolder('a/../../x'));
		$this->assertNull(UniversalButtons::photoFolder('.hidden'));
		$this->assertNull(UniversalButtons::photoFolder('a//b'));
		$this->assertNull(UniversalButtons::photoFolder('a;b'));
	}

	public function testMediaFolderFieldAndRequestUseConfiguredFolder(): void
	{
		$variable = $this->photoVariable(array('photosource' => 'mediafolder', 'photofolder' => 'Zee'));
		$plugin   = $this->photoPlugin(array($this->dialog(array('variables' => array($variable)))));
		$plugin->imagesPath = $this->images();

		$field = $plugin->buildButtons()[0]->getOptions()['variables'][0];
		$this->assertSame('mediafolder', $field['source']);
		$this->assertSame('Zee', $field['folder']);

		$this->app->input->data = array('abc123' => '1', 'source' => 'mediafolder', 'folder' => 'Zee');
		$this->assertCount(2, $plugin->photoRequest()['items']);

		// Another folder than the button's is refused
		$this->app->input->data = array('abc123' => '1', 'source' => 'mediafolder', 'folder' => '');
		$this->expectExceptionCode(403);
		$plugin->photoRequest();
	}

	// --- photo finder: Phoca Gallery ------------------------------------

	public function testPhocaQueryFiltersAndQuotes(): void
	{
		$sql = UniversalButtons::phocaGalleryQuery(new FakeDatabase(), "it's", array(1, '3 OR 1=1'));

		$this->assertStringContainsString('FROM #__phocagallery AS a INNER JOIN #__phocagallery_categories AS c ON c.id = a.catid', $sql);
		$this->assertStringContainsString('a.published = 1 AND a.approved = 1 AND c.published = 1 AND c.approved = 1 AND c.access IN (1,3)', $sql);
		$this->assertStringContainsString("a.title LIKE '%it\\'s%'", $sql);
		$this->assertStringContainsString('#__phocagallery_tags_ref AS r', $sql);
		$this->assertStringContainsString('r.imgid = a.id', $sql);
		$this->assertStringNotContainsString('1=1', $sql);
		$this->assertStringContainsString('OR a.id = 12)', UniversalButtons::phocaGalleryQuery(new FakeDatabase(), '12', array(1)));
		$this->assertStringNotContainsString('LIKE', UniversalButtons::phocaGalleryQuery(new FakeDatabase(), '', array(1)));
	}

	public function testPhocaItemPathsAndTag(): void
	{
		$this->assertSame(array(
			'id' => 7, 'title' => 'Zee', 'thumb' => '/test/images/phocagallery/vakantie%202024/thumbs/phoca_thumb_m_zee%201.jpg',
			'url' => 'images/phocagallery/vakantie 2024/zee 1.jpg', 'tag' => '{phocagallery view=category|categoryid=3|imageid=7}',
		), UniversalButtons::phocaGalleryItem(array('id' => '7', 'catid' => '3', 'title' => 'Zee', 'filename' => 'vakantie 2024/zee 1.jpg'), '/test'));

		$this->assertSame('/images/phocagallery/thumbs/phoca_thumb_m_a.jpg',
			UniversalButtons::phocaGalleryItem(array('id' => 1, 'catid' => 1, 'title' => 'A', 'filename' => 'a.jpg'), '')['thumb']);
	}

	public function testPhocaExternalImageUsesExternalUrls(): void
	{
		$item = UniversalButtons::phocaGalleryItem(array('id' => 2, 'catid' => 1, 'title' => 'Ext', 'filename' => '', 'extm' => 'https://x.test/m.jpg', 'extl' => 'https://x.test/l.jpg'), '');

		$this->assertSame('https://x.test/m.jpg', $item['thumb']);
		$this->assertSame('https://x.test/l.jpg', $item['url']);
	}

	public function testPhocaSearchThroughTheEndpoint(): void
	{
		$db       = new FakeDatabase();
		$db->rows = array(array('id' => 5, 'catid' => 2, 'title' => 'Bos', 'filename' => 'b/bos.jpg', 'extm' => '', 'extl' => ''));
		$plugin   = $this->photoPlugin(array($this->dialog(array('variables' => array($this->photoVariable(array('photosource' => 'phocagallery', 'photooutput' => 'tag')))))), $db);

		$field = $plugin->buildButtons()[0]->getOptions()['variables'][0];
		$this->assertSame(array('phocagallery', 'tag'), array($field['source'], $field['output']));

		$this->app->input->data = array('abc123' => '1', 'source' => 'phocagallery', 'q' => 'bos');
		$result = $plugin->photoRequest();

		$this->assertStringContainsString('#__phocagallery AS a', $db->query);
		$this->assertSame('{phocagallery view=category|categoryid=2|imageid=5}', $result['items'][0]['tag']);
	}
}
