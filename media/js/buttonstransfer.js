/**
 * Export and import of the buttons in the plugin settings.
 * Export: the chosen buttons in the form (also unsaved changes) as a JSON file.
 * Import: puts the file in the hidden field and saves; the server adds the buttons.
 *
 * @copyright  (C) 2021 Tazzios
 * @license    GNU General Public License version 3 or later
 */
((document) => {
  'use strict';

  const FORMAT = 'universalbuttons';

  // Turns the form fields of the buttons into an object, like the saved settings.
  const collect = (form, prefix) => {
    const result = {};

    Array.from(form.elements).forEach((el) => {
      if (!el.name || !el.name.startsWith(`${prefix}[`) || el.disabled || el.type === 'file') {
        return;
      }

      if ((el.type === 'checkbox' || el.type === 'radio') && !el.checked) {
        return;
      }

      const keys = [...el.name.slice(prefix.length).matchAll(/\[([^\]]*)\]/g)].map((m) => m[1]);
      const values = el.tagName === 'SELECT' && el.multiple
        ? Array.from(el.selectedOptions).map((o) => o.value)
        : [el.value];
      let node = result;

      keys.forEach((key, i) => {
        const last = i === keys.length - 1;
        const nextIsList = !last && keys[i + 1] === '';

        if (key === '') {
          return;
        }

        if (last || nextIsList) {
          if (nextIsList || (el.tagName === 'SELECT' && el.multiple)) {
            node[key] = (node[key] || []).concat(values);
          } else {
            node[key] = values[0];
          }
        } else {
          node[key] = node[key] || {};
          node = node[key];
        }
      });
    });

    return result;
  };

  const download = (data) => {
    const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
    const a = document.createElement('a');
    const date = new Date().toISOString().slice(0, 10).replace(/-/g, '');
    a.href = URL.createObjectURL(blob);
    a.download = `universalbuttons-${date}.json`;
    document.body.append(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 1000);
  };

  // Rows of an exported file, or of a bare list of rows.
  const buttonsFrom = (data) => {
    const rows = data && typeof data === 'object' && data.buttons && typeof data.buttons === 'object' ? data.buttons : data;

    if (!rows || typeof rows !== 'object') {
      return [];
    }

    return Object.values(rows).filter((row) => row && typeof row === 'object' && ('Buttonlabel' in row || 'style' in row));
  };

  const init = (box) => {
    const form = box.closest('form');
    const hidden = box.querySelector('.ub-import-data');
    const file = box.querySelector('.ub-import-file');
    const msg = box.querySelector('.ub-import-msg');
    const prefix = hidden.name.replace(/\[importbuttons\]$/, '[buttons]');

    const show = (text, type) => {
      msg.textContent = text;
      msg.className = `w-100 ub-import-msg${text ? ` alert alert-${type}` : ''}`;
    };

    const exportButton = box.querySelector('.ub-export');
    const panel = box.querySelector('.ub-export-panel');
    const list = box.querySelector('.ub-export-list');
    let current = {};

    const importButton = box.querySelector('.ub-import');
    const importPanel = box.querySelector('.ub-import-panel');
    const mode = box.querySelector('.ub-import-mode');
    const warning = box.querySelector('.ub-import-warning');

    const toggleImport = (open) => {
      importPanel.hidden = !open;
      importButton.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    const togglePanel = (open) => {
      panel.hidden = !open;
      exportButton.setAttribute('aria-expanded', open ? 'true' : 'false');

      if (open) {
        toggleImport(false);
      }
    };

    // Import: first choose append or replace, then the file.
    importButton.addEventListener('click', () => {
      const open = importPanel.hidden;

      if (open) {
        togglePanel(false);
        show('', '');
      }

      toggleImport(open);
    });

    mode.addEventListener('change', () => {
      warning.hidden = mode.value !== 'replace';
      box.querySelector('.ub-import-duplicates').hidden = true;
    });

    const dupBox = box.querySelector('.ub-import-duplicates');
    const dupList = box.querySelector('.ub-dup-list');
    let pending = [];

    // Names are compared without surrounding spaces and case.
    const nameKey = (label) => String(label || '').trim().toLowerCase();

    // Puts the rows in the hidden field and saves; the server adds them.
    const submitImport = (rows) => {
      pending = [];
      hidden.value = JSON.stringify({ mode: mode.value, data: { format: FORMAT, buttons: rows } });
      toggleImport(false);

      // Joomla only filters (and so imports into) the buttons field when it is in the
      // submitted data. Without any button in the form, send an empty value for it.
      const hasButtons = Array.from(form.elements).some((el) => el.name && el.name.startsWith(`${prefix}[`));

      if (!hasButtons && !form.querySelector(`input[type="hidden"][name="${prefix}"]`)) {
        const empty = document.createElement('input');
        empty.type = 'hidden';
        empty.name = prefix;
        empty.value = '';
        form.append(empty);
      }

      show(box.dataset.textReady.replace('%d', rows.length), 'info');

      if (window.Joomla && typeof window.Joomla.submitbutton === 'function') {
        window.Joomla.submitbutton('plugin.apply');
      }
    };

    box.querySelector('.ub-import-choose').addEventListener('click', () => {
      dupBox.hidden = true;
      show('', '');
      file.click();
    });
    box.querySelector('.ub-import-cancel').addEventListener('click', () => {
      dupBox.hidden = true;
      pending = [];
      toggleImport(false);
    });

    const checkboxes = () => Array.from(list.querySelectorAll('input[type="checkbox"]'));

    // Export: first choose which buttons go into the file (all checked by default).
    exportButton.addEventListener('click', () => {
      if (!panel.hidden) {
        togglePanel(false);
        return;
      }

      current = collect(form, prefix);
      list.textContent = '';
      show('', '');

      const keys = Object.keys(current).filter((key) => current[key] && typeof current[key] === 'object');

      if (!keys.length) {
        show(box.dataset.textNobuttons, 'warning');
        return;
      }

      keys.forEach((key, i) => {
        const id = `${hidden.id}_export_${i}`;
        const row = document.createElement('div');
        const input = document.createElement('input');
        const label = document.createElement('label');

        row.className = 'form-check';
        input.type = 'checkbox';
        input.className = 'form-check-input';
        input.id = id;
        input.value = key;
        input.checked = true;
        label.className = 'form-check-label';
        label.htmlFor = id;
        label.textContent = (current[key].Buttonlabel || '').trim() || `${box.dataset.textUnnamed} ${i + 1}`;
        row.append(input, label);
        list.append(row);
      });

      togglePanel(true);
    });

    box.querySelector('.ub-export-all').addEventListener('click', () => {
      checkboxes().forEach((c) => { c.checked = true; });
    });

    box.querySelector('.ub-export-none').addEventListener('click', () => {
      checkboxes().forEach((c) => { c.checked = false; });
    });

    box.querySelector('.ub-export-cancel').addEventListener('click', () => togglePanel(false));

    box.querySelector('.ub-export-download').addEventListener('click', () => {
      const chosen = {};

      checkboxes().filter((c) => c.checked).forEach((c, i) => {
        chosen[`buttons${i}`] = current[c.value];
      });

      if (!Object.keys(chosen).length) {
        show(box.dataset.textNone, 'warning');
        return;
      }

      show('', '');
      download({ format: FORMAT, version: 1, buttons: chosen });
      togglePanel(false);
    });


    file.addEventListener('change', () => {
      const chosen = file.files[0];
      file.value = '';

      if (!chosen) {
        return;
      }

      chosen.text().then((text) => {
        let data;

        try {
          data = JSON.parse(text);
        } catch (e) {
          data = null;
        }

        const rows = buttonsFrom(data);

        if (!rows.length) {
          hidden.value = '';
          show(box.dataset.textInvalid, 'danger');
          return;
        }

        if (mode.value !== 'append') {
          submitImport(rows);
          return;
        }

        // Adding: warn first when buttons with the same name already exist.
        const existing = new Set(Object.values(collect(form, prefix))
          .filter((row) => row && typeof row === 'object')
          .map((row) => nameKey(row.Buttonlabel))
          .filter((name) => name !== ''));
        const doubles = rows.filter((row) => existing.has(nameKey(row.Buttonlabel)));

        if (!doubles.length) {
          submitImport(rows);
          return;
        }

        pending = rows;
        dupList.textContent = '';
        doubles.forEach((row) => {
          const li = document.createElement('li');
          li.textContent = String(row.Buttonlabel).trim();
          dupList.append(li);
        });
        dupBox.hidden = false;
        dupBox.querySelector('.ub-dup-skip').focus();
      });
    });

    dupBox.querySelector('.ub-dup-skip').addEventListener('click', () => {
      const existing = new Set(Object.values(collect(form, prefix))
        .filter((row) => row && typeof row === 'object')
        .map((row) => nameKey(row.Buttonlabel))
        .filter((name) => name !== ''));
      const fresh = pending.filter((row) => !existing.has(nameKey(row.Buttonlabel)));

      dupBox.hidden = true;

      if (!fresh.length) {
        pending = [];
        show(box.dataset.textNothingNew, 'warning');
        return;
      }

      submitImport(fresh);
    });

    dupBox.querySelector('.ub-dup-all').addEventListener('click', () => {
      dupBox.hidden = true;
      submitImport(pending);
    });

    dupBox.querySelector('.ub-dup-cancel').addEventListener('click', () => {
      dupBox.hidden = true;
      pending = [];
      hidden.value = '';
    });
  };

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.ub-transfer').forEach(init);
  });
})(document);
