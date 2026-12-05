/**
 * Export and import of the buttons in the plugin settings.
 * Export: the buttons in the form (also unsaved changes) as a JSON file.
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

    box.querySelector('.ub-export').addEventListener('click', () => {
      download({ format: FORMAT, version: 1, buttons: collect(form, prefix) });
    });

    box.querySelector('.ub-import').addEventListener('click', () => file.click());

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

        hidden.value = JSON.stringify({ mode: box.querySelector('.ub-import-mode').value, data: { format: FORMAT, buttons: rows } });
        show(box.dataset.textReady.replace('%d', rows.length), 'info');

        if (window.Joomla && typeof window.Joomla.submitbutton === 'function') {
          window.Joomla.submitbutton('plugin.apply');
        }
      });
    });
  };

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.ub-transfer').forEach(init);
  });
})(document);
