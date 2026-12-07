'use strict';

// Run with: node --test tests/js
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const zlib = require('node:zlib');
const {
  addUpdate, addChangelog, changelogEntry, releaseChangelog, releaseNotes, setManifestVersion,
  zip, crc32, zipName, pluginFiles,
} = require(path.join(__dirname, '../../tools/release.js'));

const ROOT = path.join(__dirname, '../..');
const read = (f) => fs.readFileSync(path.join(ROOT, f), 'utf8');

test('crc32 matches the known value', () => {
  assert.equal(crc32(Buffer.from('123456789')), 0xcbf43926);
});

test('zip can be read back', () => {
  const data = Buffer.from('hello '.repeat(100));
  const z = zip([['a/b.txt', data], ['c.txt', Buffer.from('x')]]);
  assert.equal(z.readUInt32LE(0), 0x04034b50);
  const nameLen = z.readUInt16LE(26);
  const size = z.readUInt32LE(18);
  const body = z.subarray(30 + nameLen, 30 + nameLen + size);
  assert.equal(z.subarray(30, 30 + nameLen).toString(), 'a/b.txt');
  assert.deepEqual(zlib.inflateRawSync(body), data);
  assert.equal(z.readUInt32LE(z.length - 22), 0x06054b50);
  assert.equal(z.readUInt16LE(z.length - 12), 2);
});

test('the zip contains the manifest and its folders, nothing else', () => {
  const names = pluginFiles().map(([n]) => n);
  assert.equal(names[0], 'universalbuttons.xml');
  for (const f of ['services/provider.php', 'src/Extension/UniversalButtons.php', 'media/js/universalbuttons.js',
    'language/en-GB/plg_editors-xtd_universalbuttons.ini', 'language/nl-NL/plg_editors-xtd_universalbuttons.ini',
    'script.php', 'presets/block.json', 'presets/collapsible-block.json']) {
    assert.ok(names.includes(f), `${f} is in the zip`);
  }
  assert.ok(names.every((n) => n === 'universalbuttons.xml' || n === 'script.php' || /^(services|src|layouts|media|language|presets)\//.test(n)));
  assert.equal(zipName('1.7.0'), 'plg_editors-xtd_universalbuttons_1.7.0.zip');
});

test('prepare sets version and date in the manifest', () => {
  const xml = '<version>1.6.0</version>\n<creationDate>September 2026</creationDate>';
  assert.equal(setManifestVersion(xml, '1.7.0', 'December 2026'),
    '<version>1.7.0</version>\n<creationDate>December 2026</creationDate>');
});

test('the Unreleased section becomes the release', () => {
  const log = 'Unreleased  \nFix: a  \n\nV1.6.0 September 2026  \nNew: b  \n';
  const out = releaseChangelog(log, '1.7.0', 'December 2026');
  assert.match(out, /^V1\.7\.0 December 2026 {2}\nFix: a/);
  assert.equal(releaseNotes(out, '1.7.0').split('\n')[0], '- Fix: a');
  assert.doesNotMatch(releaseNotes(out, '1.7.0'), /New: b/);
  assert.match(releaseNotes(out, '1.7.0'), /plg_editors-xtd_universalbuttons_1\.7\.0\.zip/);
});

test('a release without changelog entries is refused', () => {
  assert.throws(() => releaseChangelog('Unreleased  \n\nV1.6.0 x\nNew: b\n', '1.7.0', 'x'), /empty/);
  assert.throws(() => releaseChangelog('V1.6.0 x\nNew: b\n', '1.7.0', 'x'), /no "Unreleased"/);
});

test('the current Changelog.md can be released', () => {
  const log = read('Changelog.md');
  if (/^unreleased\s*$/im.test(log)) {
    const out = releaseChangelog(log, '9.9.9', 'December 2026');
    assert.ok(releaseNotes(out, '9.9.9').startsWith('- '));
  } else {
    // The Release workflow runs "prepare" before the tests: then the Unreleased
    // section is already the section of the manifest version.
    const version = read('universalbuttons.xml').match(/<version>([^<]*)<\/version>/)[1].trim();
    assert.ok(releaseNotes(log, version).startsWith('- '), `Changelog.md has notes for V${version}`);
  }
});

test('update-xml keeps old entries and adds the new version', () => {
  const current = read('updates.xml');
  const out = addUpdate(current, '1.7.0', 'ab'.repeat(32));
  for (const v of ['1.1.1', '1.6.0']) assert.match(out, new RegExp(`<version>${v.replace(/\./g, '\\.')}</version>`));
  assert.equal(out.split('<version>1.7.0</version>').length - 1, 1);
  assert.match(out, /<element>universalbuttons<\/element>\s*<type>plugin<\/type>\s*<folder>editors-xtd<\/folder>/);
  assert.match(out, /releases\/download\/v1\.7\.0\/plg_editors-xtd_universalbuttons_1\.7\.0\.zip/);
  assert.match(out, /<sha256>(ab){32}<\/sha256>/);
  assert.match(out, /<changelogurl>https:\/\/raw\.githubusercontent\.com\/Tazzios\/Universal-buttons\/main\/changelog\.xml<\/changelogurl>/);
  // Running it again replaces the entry instead of adding it twice.
  assert.equal(addUpdate(out, '1.7.0', 'ab'.repeat(32)), out);
  assert.match(out, /<\/updates>\n$/);
});

test('changelog.xml gets the changes of a version, grouped by type', () => {
  const log = 'V1.7.0 December 2026  \nSecurity: a & b  \nFix: c  \nNew: d  \nImproved: e  \nChanged: f  \nSomething else  \n\nV1.6.0 x\nFix: old\n';
  const entry = changelogEntry(log, '1.7.0');
  assert.match(entry, /<element>universalbuttons<\/element>\s*<type>plugin<\/type>\s*<version>1\.7\.0<\/version>/);
  assert.match(entry, /<security>\s*<item>a &amp; b<\/item>/);
  assert.match(entry, /<fix>\s*<item>c<\/item>/);
  assert.match(entry, /<addition>\s*<item>d<\/item>/);
  assert.match(entry, /<change>\s*<item>e<\/item>\s*<item>f<\/item>/);
  assert.match(entry, /<note>\s*<item>Something else<\/item>/);
  assert.doesNotMatch(entry, /old/);

  const xml = addChangelog(addChangelog('', changelogEntry(log, '1.6.0'), '1.6.0'), entry, '1.7.0');
  assert.ok(xml.indexOf('1.7.0') < xml.indexOf('1.6.0'), 'newest first');
  assert.equal(addChangelog(xml, entry, '1.7.0'), xml, 'running twice changes nothing');
});

test('changelog.xml contains plain text, no markdown', () => {
  const log = 'V1.7.0 December 2026  \nNew: Optional parts with `[[ ]]`, see [wiki](https://example.com)  \nFix: **bold** #12  \n';
  const entry = changelogEntry(log, '1.7.0');
  assert.match(entry, /<item>Optional parts with \[\[ \]\], see wiki<\/item>/);
  assert.match(entry, /<item>bold<\/item>/);
  assert.doesNotMatch(entry, /\]\(|`|\*\*|#12/);
});

test('the manifest points to changelog.xml and the update server', () => {
  const manifest = read('universalbuttons.xml');
  assert.match(manifest, /<changelogurl>https:\/\/raw\.githubusercontent\.com\/Tazzios\/Universal-buttons\/main\/changelog\.xml<\/changelogurl>/);
  assert.match(manifest, /main\/updates\.xml<\/server>/);
  assert.match(read('changelog.xml'), /<changelogs>/);
});
