// Photo finder helpers of media/js/universalbuttons.js (run: node --test tests/js/*.test.js)
const { test } = require('node:test');
const assert = require('node:assert');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { pathToFileURL } = require('node:url');

async function loadModule() {
  // Replace the imports (importmap names) with fakes
  const source = fs.readFileSync(path.join(__dirname, '../../media/js/universalbuttons.js'), 'utf8')
    .replace(/^import .*$/gm, '');
  const fakes = 'const JoomlaEditorButton = { registerAction() {} }; const JoomlaDialog = null;\n';
  const file = path.join(fs.mkdtempSync(path.join(os.tmpdir(), 'ub-')), 'universalbuttons.mjs');

  fs.writeFileSync(file, fakes + source);

  return import(pathToFileURL(file).href);
}

const item = { id: 7, title: 'Strand', thumb: '/t.jpg', url: 'index.php?id=7' };

test('photoValue gives id, url or title', async () => {
  const { photoValue } = await loadModule();

  assert.strictEqual(photoValue(item, 'id'), '7');
  assert.strictEqual(photoValue(item, 'url'), 'index.php?id=7');
  assert.strictEqual(photoValue(item, 'title'), 'Strand');
  assert.strictEqual(photoValue(item, 'thumb'), '7', 'unknown output is the id');
  assert.strictEqual(photoValue(item, 'tag'), '7', 'a source without tags gives the id');
  assert.strictEqual(photoValue({ ...item, tag: '{phocagallery view=category|categoryid=2|imageid=7}' }, 'tag'), '{phocagallery view=category|categoryid=2|imageid=7}');
  assert.strictEqual(photoValue(null, 'id'), '');
});

test('photoSearchUrl adds encoded parameters', async () => {
  const { photoSearchUrl } = await loadModule();

  assert.strictEqual(
    photoSearchUrl('/administrator/index.php?option=com_ajax&tok=1', 'joomgallery', 'zee & strand', 2),
    '/administrator/index.php?option=com_ajax&tok=1&source=joomgallery&q=zee+%26+strand&page=2',
  );
  assert.strictEqual(photoSearchUrl('/x', 'joomgallery', '', 0), '/x?source=joomgallery&q=&page=1');
  assert.strictEqual(photoSearchUrl('/x', 'mediafolder', 'a', 1, 'vakantie/zee'), '/x?source=mediafolder&q=a&page=1&folder=vakantie%2Fzee');
});

test('photoResult reads the com_ajax response', async () => {
  const { photoResult } = await loadModule();

  assert.deepStrictEqual(photoResult({ success: true, data: [{ items: [item], more: 1 }] }), { items: [item], more: true });
  assert.throws(() => photoResult({ success: false, message: 'Not allowed', data: null }), /Not allowed/);
  assert.throws(() => photoResult({ success: true, data: [] }));
  assert.throws(() => photoResult(null));
});
