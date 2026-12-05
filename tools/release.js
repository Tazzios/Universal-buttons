#!/usr/bin/env node
'use strict';

/*
 * Release helper for the Universal buttons editor button plugin.
 *
 *   node tools/release.js prepare 1.7.0
 *       Sets the version and creation date in universalbuttons.xml and turns the
 *       "Unreleased" section of Changelog.md into "V1.7.0 <Month> <Year>".
 *
 *   node tools/release.js build
 *       Builds dist/plg_editors-xtd_universalbuttons_<version>.zip.
 *
 *   node tools/release.js notes 1.7.0
 *       Prints the release notes for 1.7.0 (its section of Changelog.md).
 *
 *   node tools/release.js update-xml 1.7.0 [--sha256 <hash>]
 *       Offers 1.7.0 to existing installs: adds it to updates.xml, and adds its
 *       changes (from Changelog.md) to changelog.xml, which Joomla shows behind
 *       the Changelog button in the update list. Do this only after the GitHub
 *       release exists.
 *
 * Needs Node.js 18 or newer, no npm packages.
 */

const fs = require('node:fs');
const path = require('node:path');
const zlib = require('node:zlib');

const ROOT = path.resolve(__dirname, '..');
const REPO = 'Tazzios/Universal-buttons';
const MANIFEST = 'universalbuttons.xml';
// Folders that go into the zip, next to the manifest.
const FOLDERS = ['services', 'src', 'layouts', 'media', 'language', 'presets'];
// Files that go into the zip, next to the manifest.
const FILES = ['script.php'];
const CHANGELOG_URL = `https://raw.githubusercontent.com/${REPO}/main/changelog.xml`;
// Joomla versions that are offered the update (regular expression on the Joomla version).
const TARGET_PLATFORM = '(5|6)\\..*';
const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July',
  'August', 'September', 'October', 'November', 'December'];

const read = (file) => fs.readFileSync(path.join(ROOT, file), 'utf8');
const write = (file, text) => fs.writeFileSync(path.join(ROOT, file), text);

function checkVersion(version) {
  if (!/^\d+\.\d+\.\d+$/.test(version || '')) {
    throw new Error(`"${version}" is not a version like 1.7.0`);
  }
  return version;
}

const zipName = (version) => `plg_editors-xtd_universalbuttons_${version}.zip`;
const downloadUrl = (version) =>
  `https://github.com/${REPO}/releases/download/v${version}/${zipName(version)}`;

/* ---------- prepare ---------- */

function manifestVersion(xml) {
  const m = xml.match(/<version>([^<]*)<\/version>/);
  if (!m) throw new Error('manifest has no <version>');
  return m[1].trim();
}

function setManifestVersion(xml, version, date) {
  return xml
    .replace(/<version>[^<]*<\/version>/, `<version>${version}</version>`)
    .replace(/<creationDate>[^<]*<\/creationDate>/, `<creationDate>${date}</creationDate>`);
}

// Turns the "Unreleased" heading into "V<version> <date>". Fails when there is
// no Unreleased section or it is empty, so a release always has notes.
function releaseChangelog(text, version, date) {
  const lines = text.split(/\r?\n/);
  const i = lines.findIndex((l) => /^unreleased\s*$/i.test(l.trim()));
  if (i === -1) throw new Error('Changelog.md has no "Unreleased" section');
  const body = sectionLines(lines, i);
  if (!body.some((l) => l.trim())) throw new Error('the Unreleased section of Changelog.md is empty');
  lines[i] = `V${version} ${date}  `;
  return lines.join('\n');
}

// Lines below heading i, up to the next version heading.
function sectionLines(lines, i) {
  const out = [];
  for (let j = i + 1; j < lines.length; j++) {
    if (/^(v\d+\.\d|unreleased\s*$)/i.test(lines[j].trim())) break;
    out.push(lines[j]);
  }
  return out;
}

function prepare(version, now = new Date()) {
  checkVersion(version);
  const date = `${MONTHS[now.getUTCMonth()]} ${now.getUTCFullYear()}`;
  write(MANIFEST, setManifestVersion(read(MANIFEST), version, date));
  write('Changelog.md', releaseChangelog(read('Changelog.md'), version, date));
  console.log(`Version ${version} (${date}) set in ${MANIFEST} and Changelog.md`);
}

/* ---------- notes ---------- */

// The lines of the Changelog.md section for this version, trimmed.
function sectionBody(text, version) {
  const lines = text.split(/\r?\n/);
  const re = new RegExp(`^v${version.replace(/\./g, '\\.')}(\\s|$)`, 'i');
  const i = lines.findIndex((l) => re.test(l.trim()));
  if (i === -1) throw new Error(`Changelog.md has no section for V${version}`);
  const body = sectionLines(lines, i).map((l) => l.replace(/\s+$/, ''));
  while (body.length && !body[body.length - 1]) body.pop();
  while (body.length && !body[0]) body.shift();
  return body;
}

function releaseNotes(text, version) {
  const body = sectionBody(text, version);
  const items = body.map((l) => (/^(New|Fix|Fixed|Improved|Update|Security|Removed|Change|Changed):/i.test(l) ? `- ${l}` : l));
  return [
    ...items,
    '',
    '### Installation',
    `Install **${zipName(version)}** via System, Install, Extensions. It updates an existing installation and keeps your buttons.`,
    '',
  ].join('\n');
}

/* ---------- build ---------- */

const CRC_TABLE = (() => {
  const t = new Uint32Array(256);
  for (let n = 0; n < 256; n++) {
    let c = n;
    for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
    t[n] = c >>> 0;
  }
  return t;
})();

function crc32(buf) {
  let c = 0xffffffff;
  for (let i = 0; i < buf.length; i++) c = CRC_TABLE[(c ^ buf[i]) & 0xff] ^ (c >>> 8);
  return (c ^ 0xffffffff) >>> 0;
}

// Builds a zip file from [name, Buffer] pairs. Fixed timestamps, so the same
// files always give the same zip.
function zip(entries) {
  const local = [];
  const central = [];
  let offset = 0;
  const dosTime = 0; // 00:00:00
  const dosDate = ((2020 - 1980) << 9) | (1 << 5) | 1; // 2020-01-01
  for (const [name, data] of entries) {
    const nameBuf = Buffer.from(name, 'utf8');
    const deflated = zlib.deflateRawSync(data, { level: 9 });
    const stored = deflated.length >= data.length;
    const body = stored ? data : deflated;
    const crc = crc32(data);
    const header = Buffer.alloc(30);
    header.writeUInt32LE(0x04034b50, 0);
    header.writeUInt16LE(20, 4);
    header.writeUInt16LE(0x0800, 6); // utf-8 names
    header.writeUInt16LE(stored ? 0 : 8, 8);
    header.writeUInt16LE(dosTime, 10);
    header.writeUInt16LE(dosDate, 12);
    header.writeUInt32LE(crc, 14);
    header.writeUInt32LE(body.length, 18);
    header.writeUInt32LE(data.length, 22);
    header.writeUInt16LE(nameBuf.length, 26);
    header.writeUInt16LE(0, 28);
    local.push(header, nameBuf, body);

    const c = Buffer.alloc(46);
    c.writeUInt32LE(0x02014b50, 0);
    c.writeUInt16LE(20, 4);
    c.writeUInt16LE(20, 6);
    c.writeUInt16LE(0x0800, 8);
    c.writeUInt16LE(stored ? 0 : 8, 10);
    c.writeUInt16LE(dosTime, 12);
    c.writeUInt16LE(dosDate, 14);
    c.writeUInt32LE(crc, 16);
    c.writeUInt32LE(body.length, 20);
    c.writeUInt32LE(data.length, 24);
    c.writeUInt16LE(nameBuf.length, 28);
    c.writeUInt32LE(offset, 42);
    central.push(c, nameBuf);
    offset += header.length + nameBuf.length + body.length;
  }
  const centralBuf = Buffer.concat(central);
  const end = Buffer.alloc(22);
  end.writeUInt32LE(0x06054b50, 0);
  end.writeUInt16LE(entries.length, 8);
  end.writeUInt16LE(entries.length, 10);
  end.writeUInt32LE(centralBuf.length, 12);
  end.writeUInt32LE(offset, 16);
  return Buffer.concat([...local, centralBuf, end]);
}

// All files in a folder of the repository, as [path in the zip, Buffer].
function filesIn(dir) {
  const out = [];
  const walk = (rel) => {
    for (const e of fs.readdirSync(path.join(ROOT, rel), { withFileTypes: true })
      .sort((a, b) => a.name.localeCompare(b.name))) {
      const r = `${rel}/${e.name}`;
      if (e.isDirectory()) walk(r);
      else if (e.isFile()) out.push([r, fs.readFileSync(path.join(ROOT, r))]);
    }
  };
  walk(dir);
  return out;
}

// The files of the plugin zip: the manifest and its folders.
function pluginFiles() {
  return [
    [MANIFEST, Buffer.from(read(MANIFEST))],
    ...FILES.map((f) => [f, fs.readFileSync(path.join(ROOT, f))]),
    ...FOLDERS.flatMap((dir) => filesIn(dir)),
  ];
}

function build() {
  const version = manifestVersion(read(MANIFEST));
  const data = zip(pluginFiles());
  const out = path.join(ROOT, 'dist', zipName(version));
  fs.mkdirSync(path.dirname(out), { recursive: true });
  fs.writeFileSync(out, data);
  console.log(`${path.relative(ROOT, out)} (${(data.length / 1024).toFixed(0)} KB)`);
  return out;
}

/* ---------- update-xml ---------- */

function updateEntry(version, sha256) {
  return [
    '\t<update>',
    '\t\t<name>Universal buttons</name>',
    '\t\t<description>Universal buttons</description>',
    '\t\t<element>universalbuttons</element>',
    '\t\t<type>plugin</type>',
    '\t\t<folder>editors-xtd</folder>',
    '\t\t<client>0</client>',
    `\t\t<version>${version}</version>`,
    `\t\t<infourl title="Release notes">https://github.com/${REPO}/releases/tag/v${version}</infourl>`,
    // Joomla 4+ shows a Changelog button in the update list from this, also on
    // sites whose installed version has no <changelogurl> in its manifest yet.
    `\t\t<changelogurl>${CHANGELOG_URL}</changelogurl>`,
    '\t\t<downloads>',
    `\t\t\t<downloadurl type="full" format="zip">${downloadUrl(version)}</downloadurl>`,
    '\t\t</downloads>',
    ...(sha256 ? [`\t\t<sha256>${sha256}</sha256>`] : []),
    '\t\t<tags>',
    '\t\t\t<tag>stable</tag>',
    '\t\t</tags>',
    '\t\t<maintainer>Tazzios</maintainer>',
    '\t\t<maintainerurl>https://github.com/Tazzios/</maintainerurl>',
    `\t\t<targetplatform name="joomla" version="${TARGET_PLATFORM}"/>`,
    '\t\t<php_minimum>8.1</php_minimum>',
    '\t</update>',
  ].join('\n');
}

// Adds the entry for this version (replacing an earlier entry for the same
// version), keeps all other entries.
function addUpdate(xml, version, sha256) {
  const tag = (block, name) => (block.match(new RegExp(`<${name}>([^<]*)</${name}>`)) || [])[1];
  let out = xml.replace(/[ \t]*<update>[\s\S]*?<\/update>[ \t]*\r?\n?/g, (block) =>
    (tag(block, 'version') === version && tag(block, 'element') === 'universalbuttons' ? '' : block));
  if (!out.includes('</updates>')) throw new Error('no </updates> in the update file');
  out = out.replace(/\s*<\/updates>\s*$/, `\n\n${updateEntry(version, sha256)}\n\n</updates>\n`);
  return out;
}

function updateXml(version, sha256) {
  checkVersion(version);
  if (sha256 && !/^[0-9a-f]{64}$/i.test(sha256)) throw new Error('--sha256 must be 64 hex characters');
  const file = 'updates.xml';
  const current = fs.existsSync(path.join(ROOT, file)) ? read(file) : '<?xml version="1.0" encoding="utf-8"?>\n<updates>\n</updates>\n';
  write(file, addUpdate(current, version, sha256 && sha256.toLowerCase()));
  console.log(`${file}: offers ${version} (${downloadUrl(version)})`);
  const log = fs.existsSync(path.join(ROOT, 'changelog.xml')) ? read('changelog.xml') : '';
  write('changelog.xml', addChangelog(log, changelogEntry(read('Changelog.md'), version), version));
  console.log(`changelog.xml: changes of ${version}`);
}

/* ---------- changelog.xml ---------- */

// Changelog.md prefix -> Joomla changelog type.
const CHANGE_TYPES = [
  [/^security$/i, 'security'],
  [/^fix(ed)?$/i, 'fix'],
  [/^(new|added)$/i, 'addition'],
  [/^(improved|update|updated|change|changed)$/i, 'change'],
  [/^removed?$/i, 'remove'],
  [/^language$/i, 'language'],
];
const TYPE_ORDER = ['security', 'fix', 'language', 'addition', 'change', 'remove', 'note'];

const escapeXml = (t) => t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

// changelog.xml is plain text in Joomla: drop markdown so no [text](url), `code`,
// **bold**, trailing line-break spaces or pull request numbers (" #57",
// " #46, #47" at the end of a line) end up in it.
const plainText = (t) => t
  .replace(/\s+#\d+(?:\s*,?\s*#\d+)*\s*$/, '')
  .replace(/!?\[([^\]]*)\]\([^)]*\)/g, '$1') // [text](url) -> text
  .replace(/<(https?:\/\/[^>\s]+)>/g, '$1') // <https://...> -> https://...
  .replace(/`([^`]*)`/g, '$1')
  .replace(/(\*\*|__)(.+?)\1/g, '$2')
  .replace(/\s+$/, '');

// The Joomla <changelog> block for one version, made from its Changelog.md section.
function changelogEntry(text, version) {
  const groups = {};
  for (const line of sectionBody(text, version)) {
    if (!line.trim()) continue;
    const m = line.match(/^\s*([A-Za-z]+):\s*(.+)$/);
    const type = (m && (CHANGE_TYPES.find(([re]) => re.test(m[1])) || [])[1]) || 'note';
    let item = m && type !== 'note' ? m[2] : line.trim();
    if (m && /^update/i.test(m[1])) item = `Update: ${m[2]}`;
    (groups[type] = groups[type] || []).push(plainText(item).trim());
  }
  const blocks = TYPE_ORDER.filter((t) => groups[t]).map((t) => [
    `\t\t<${t}>`,
    ...groups[t].map((i) => `\t\t\t<item>${escapeXml(i)}</item>`),
    `\t\t</${t}>`,
  ].join('\n'));
  return [
    '\t<changelog>',
    '\t\t<element>universalbuttons</element>',
    '\t\t<type>plugin</type>',
    `\t\t<version>${version}</version>`,
    ...blocks,
    '\t</changelog>',
  ].join('\n');
}

// Adds (or replaces) the entry for this version, newest first.
function addChangelog(xml, entry, version) {
  const tag = (block, name) => (block.match(new RegExp(`<${name}>([^<]*)</${name}>`)) || [])[1];
  const kept = (xml.match(/[ \t]*<changelog>[\s\S]*?<\/changelog>/g) || [])
    .filter((b) => tag(b, 'version') !== version);
  return ['<?xml version="1.0" encoding="utf-8"?>', '<changelogs>', entry, ...kept, '</changelogs>', ''].join('\n');
}

/* ---------- main ---------- */

function main(args) {
  const [cmd, version, ...rest] = args;
  switch (cmd) {
    case 'prepare': return prepare(version);
    case 'build': return build();
    case 'notes': return process.stdout.write(releaseNotes(read('Changelog.md'), checkVersion(version)));
    case 'update-xml': {
      const i = rest.indexOf('--sha256');
      return updateXml(version, i === -1 ? undefined : rest[i + 1]);
    }
    default:
      console.error('Usage: node tools/release.js prepare <version> | build | notes <version> | update-xml <version> [--sha256 <hash>]');
      process.exit(1);
  }
}

module.exports = {
  addUpdate, addChangelog, changelogEntry, releaseChangelog, releaseNotes, setManifestVersion,
  zip, crc32, zipName, pluginFiles,
};

if (require.main === module) {
  try {
    main(process.argv.slice(2));
  } catch (e) {
    console.error(`Error: ${e.message}`);
    process.exit(1);
  }
}
