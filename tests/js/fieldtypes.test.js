// Date format of media/js/universalbuttons.js (run: node --test tests/js/*.test.js)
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

test('formatDate formats a date field value', async () => {
  const { formatDate } = await loadModule();

  assert.strictEqual(formatDate('2026-03-05', 'd-m-Y'), '05-03-2026');
  assert.strictEqual(formatDate('2026-03-05', 'j/n/y'), '5/3/26');
  assert.strictEqual(formatDate('2026-03-05', '\\d\\a\\g j'), 'dag 5');
  assert.strictEqual(formatDate('', 'd-m-Y'), '');
});

test('trackOrder keeps the order of checking', async () => {
  const { trackOrder } = await loadModule();

  let order = [];
  order = trackOrder(order, 'b', true);
  order = trackOrder(order, 'a', true);
  order = trackOrder(order, 'c', true);
  assert.deepStrictEqual(order, ['b', 'a', 'c']);
  order = trackOrder(order, 'a', false);
  assert.deepStrictEqual(order, ['b', 'c']);
  order = trackOrder(order, 'b', true);
  assert.deepStrictEqual(order, ['c', 'b']);
});
