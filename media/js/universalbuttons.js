/**
 * Universal buttons: the "universalbuttons" editor button action.
 *
 * Shows Joomla's dialog with an input field for each variable of the button.
 * The values replace %1, %2, ... in the code, which is then inserted in the
 * editor. Cancel, Escape or the close button insert nothing.
 */
import { JoomlaEditorButton } from 'editor-api';
import JoomlaDialog from 'joomla.dialog';

/**
 * Replaces %1, %2, ... in one pass, so a value that contains "%2" is not
 * replaced again. %10 is variable 10, not variable 1 followed by "0".
 *
 * Optional parts: [[ top=%2]] is left out completely when a variable in it is
 * empty, otherwise it is kept without the brackets. Code without [[ ]] works
 * as before.
 */
export function fill(code, values) {
  const valueOf = (n) => {
    const i = parseInt(n, 10) - 1;

    return i >= 0 && i < values.length ? String(values[i]) : null;
  };
  const replace = (text) => text.replace(/%(\d+)/g, (match, n) => {
    const value = valueOf(n);

    return value === null ? match : value;
  });

  return String(code).replace(/\[\[([\s\S]*?)\]\]|%(\d+)/g, (match, part, n) => {
    if (part === undefined) {
      const value = valueOf(n);

      return value === null ? match : value;
    }

    const empty = [...part.matchAll(/%(\d+)/g)].some((m) => {
      const value = valueOf(m[1]);

      return value !== null && value.trim() === '';
    });

    return empty ? '' : replace(part);
  });
}

// Fallback for templates that do not style <joomla-dialog> (Atum and Cassiopeia do),
// same rules as the core templates. :where() keeps the specificity low.
const css = `
:where(joomla-dialog.ub-dialog dialog[open]){display:flex;max-height:96vh;padding:0;color:inherit;background:var(--body-bg,#fff);border:1px solid rgba(0,0,0,.175);border-radius:.3rem;box-shadow:0 .5rem 1rem rgba(0,0,0,.15)}
:where(joomla-dialog.ub-dialog) .joomla-dialog-container{position:relative;box-sizing:border-box;display:flex;flex-flow:column;width:100%}
:where(joomla-dialog.ub-dialog) .joomla-dialog-header,:where(joomla-dialog.ub-dialog) .joomla-dialog-footer{display:flex;align-items:center;justify-content:space-between;gap:.5rem;padding:1rem}
:where(joomla-dialog.ub-dialog) .joomla-dialog-header{border-bottom:1px solid var(--border-color,#dee2e6)}
:where(joomla-dialog.ub-dialog) .joomla-dialog-footer{border-top:1px solid var(--border-color,#dee2e6)}
:where(joomla-dialog.ub-dialog) .joomla-dialog-header h3{margin:0}
:where(joomla-dialog.ub-dialog) .joomla-dialog-header.empty,:where(joomla-dialog.ub-dialog) .joomla-dialog-footer.empty{display:none}
:where(joomla-dialog.ub-dialog) .buttons-holder{display:flex;align-items:center;justify-content:flex-end;gap:.5rem;margin-inline-start:auto}
:where(joomla-dialog.ub-dialog) .joomla-dialog-body{position:relative;box-sizing:border-box;flex:1 1 auto;min-height:0;overflow:auto}
.ub-popup .ub-new-window{padding:.25rem .5rem;font-size:1rem;line-height:1;text-decoration:none;color:inherit;opacity:.6}
.ub-popup .ub-new-window:hover,.ub-popup .ub-new-window:focus{opacity:1}
.ub-dialog-form{margin:0;padding:1rem}
.ub-dialog-field{margin-bottom:1rem}
.ub-dialog-field:last-child{margin-bottom:0}
.ub-dialog-field>.form-label{display:block;margin-bottom:.25rem;font-weight:600}
.ub-checkboxes .form-check{display:flex;align-items:center;gap:.4rem;margin:.15rem 0;padding:0}
.ub-checkboxes .form-check-input{margin:0;float:none}
.ub-checkboxes .form-check-label{font-weight:400}
.ub-checkboxes{margin:0;padding:.25rem .5rem;max-height:12rem;overflow:auto;border:1px solid var(--border-color,#dee2e6);border-radius:.3rem}
.ub-checkboxes:disabled{opacity:.6}
.ub-dialog-search{margin-bottom:.25rem}
.ub-checkboxes .form-check[hidden]{display:none}
.ub-dialog-error{margin:.5rem 0 0;padding:.5rem .75rem}
.ub-dialog-field .form-control,.ub-dialog-field .form-select{display:block;box-sizing:border-box;width:100%;max-width:none}`;

function addStyle() {
  if (document.getElementById('ub-dialog-style')) {
    return;
  }

  const style = document.createElement('style');
  style.id = 'ub-dialog-style';
  style.textContent = css;
  document.head.appendChild(style);
}

function text(key, fallback) {
  const value = Joomla.Text._(key, fallback);

  return value && value !== key ? value : fallback;
}

/**
 * Group of checkboxes that behaves like one field: value is the checked values
 * joined with the separator, required means at least one checked.
 */
function createCheckboxes(variable) {
  const group = document.createElement('fieldset');
  const separator = variable.separator === undefined ? ',' : String(variable.separator);
  const preset = String(variable.value) === '' ? [] : String(variable.value).split(separator).map((v) => v.trim());
  const boxes = [];

  group.className = 'ub-checkboxes';

  (variable.options || []).forEach((option, i) => {
    const wrap = document.createElement('div');
    const box = document.createElement('input');
    const label = document.createElement('label');

    wrap.className = 'form-check';
    box.type = 'checkbox';
    box.className = 'form-check-input';
    box.value = option.value;
    box.checked = preset.includes(option.value);
    label.className = 'form-check-label';
    label.textContent = option.text;
    wrap.append(box, label);
    group.appendChild(wrap);
    boxes.push(box);

    // ids are set when the group gets its id
    box.dataset.index = i;
    box.addEventListener('change', () => boxes[0].setCustomValidity(''));
  });

  Object.defineProperty(group, 'value', {
    get: () => boxes.filter((box) => box.checked).map((box) => box.value).join(separator),
  });
  Object.defineProperty(group, 'id', {
    get: () => group.dataset.id || '',
    set: (id) => {
      group.dataset.id = id;
      boxes.forEach((box, i) => {
        box.id = `${id}-${i}`;
        box.nextSibling.htmlFor = box.id;
      });
    },
  });
  group.focus = () => boxes.length && boxes[0].focus();
  group.validate = () => {
    if (variable.required && boxes.length && !boxes.some((box) => box.checked)) {
      boxes[0].setCustomValidity(text('PLG_EDITORS-XTD_UNIVERSALBUTTONS_CHOOSE_ONE', 'Choose at least one option.'));
    }
  };

  return group;
}

function createField(variable) {
  const type = variable.type || (String(variable.value).includes('\n') ? 'textarea' : 'text');
  let field;

  if (type === 'checkboxes') {
    return createCheckboxes(variable);
  }

  if (type === 'list') {
    field = document.createElement('select');
    field.className = 'form-select';
    (variable.options || []).forEach((option) => {
      const el = document.createElement('option');
      el.value = option.value;
      el.textContent = option.text;
      field.appendChild(el);
    });
  } else if (type === 'textarea') {
    field = document.createElement('textarea');
    field.className = 'form-control';
    field.rows = 4;
  } else {
    field = document.createElement('input');
    field.className = 'form-control';
    field.type = 'text';
  }

  // A list without (matching) default keeps its first option selected
  if (type !== 'list' || [...field.options].some((option) => option.value === variable.value)) {
    field.value = variable.value;
  }

  field.required = !!variable.required;

  return field;
}

/**
 * Search box that filters the options of a list or the checkboxes.
 */
function createSearch(field) {
  const search = document.createElement('input');
  const isSelect = field.tagName === 'SELECT';
  const all = isSelect ? [...field.options].map((option) => ({ value: option.value, text: option.textContent })) : null;

  search.type = 'search';
  search.className = 'form-control ub-dialog-search';
  search.placeholder = text('PLG_EDITORS-XTD_UNIVERSALBUTTONS_SEARCH', 'Search');
  search.setAttribute('aria-label', search.placeholder);

  if (isSelect) {
    // Show the list open, so the filtered options are visible
    field.size = Math.min(8, Math.max(2, all.length));
  }

  search.addEventListener('keydown', (event) => {
    if (event.key === 'Enter') {
      event.preventDefault();
    }
  });

  search.addEventListener('input', () => {
    const term = search.value.trim().toLowerCase();
    const match = (label) => term === '' || label.toLowerCase().includes(term);

    if (isSelect) {
      const current = field.value;
      field.textContent = '';
      all.filter((option) => match(option.text)).forEach((option) => {
        const el = document.createElement('option');
        el.value = option.value;
        el.textContent = option.text;
        field.appendChild(el);
      });

      if ([...field.options].some((option) => option.value === current)) {
        field.value = current;
      } else if (field.options.length) {
        field.selectedIndex = 0;
      }
    } else {
      field.querySelectorAll('.form-check').forEach((row) => {
        row.hidden = !match(row.textContent);
      });
    }
  });

  return search;
}

/**
 * Form with one field per variable. Enter in a single line field submits.
 * Required fields must be filled in before the form submits.
 */
function buildForm(variables, onSubmit) {
  const form = document.createElement('form');
  const fields = [];
  const prefix = `ub-field-${Date.now()}-`;
  const submit = () => {
    fields.forEach((field) => field.validate && field.validate());

    if (form.reportValidity()) {
      onSubmit();
    }
  };

  form.className = 'ub-dialog-form';
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    submit();
  });

  variables.forEach((variable, i) => {
    const wrap = document.createElement('div');
    const field = createField(variable);
    const group = field.tagName === 'FIELDSET';
    const label = document.createElement(group ? 'div' : 'label');
    let error = null;

    if (variable.error) {
      error = document.createElement('div');
      error.className = 'alert alert-danger ub-dialog-error';
      error.setAttribute('role', 'alert');
      error.textContent = variable.error;
      field.disabled = true;
    }

    wrap.className = 'ub-dialog-field';
    label.className = 'form-label';
    label.textContent = variable.label;
    field.id = prefix + i;
    if (group) {
      label.id = `${field.id}-label`;
      field.setAttribute('aria-labelledby', label.id);
    } else {
      field.name = `var${i + 1}`;
      label.htmlFor = field.id;
    }

    if (variable.required) {
      const star = document.createElement('span');
      star.className = 'star';
      star.setAttribute('aria-hidden', 'true');
      star.textContent = '\u00a0*';
      label.appendChild(star);
    }

    if (field.tagName === 'INPUT') {
      field.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.isComposing) {
          event.preventDefault();
          submit();
        }
      });
    }

    wrap.appendChild(label);

    if (variable.searchable && (field.tagName === 'SELECT' || group)) {
      wrap.appendChild(createSearch(field));
    }

    wrap.appendChild(field);

    if (error) {
      wrap.appendChild(error);
    }

    form.appendChild(wrap);
    fields.push(field);
  });

  return {
    form,
    submit,
    focus() {
      if (fields.length) {
        fields[0].focus();

        if (typeof fields[0].select === 'function') {
          fields[0].select();
        }
      }
    },
    values: () => fields.map((field) => field.value),
  };
}

function ask(options, done) {
  let values = null;
  let popup;
  const form = buildForm(options.variables, () => {
    values = form.values();
    popup.close();
  });

  addStyle();

  popup = new JoomlaDialog({
    popupType: 'inline',
    popupContent: '',
    textHeader: options.textHeader || '',
    width: '34rem',
    className: 'ub-dialog',
    popupButtons: [
      {
        label: '',
        ariaLabel: text('JCLOSE', 'Close'),
        className: 'button-close btn-close',
        location: 'header',
        onClick: () => popup.close(),
      },
      {
        label: text('JCANCEL', 'Cancel'),
        className: 'button button-secondary btn btn-secondary',
        onClick: () => popup.close(),
      },
      {
        label: text('PLG_EDITORS-XTD_UNIVERSALBUTTONS_INSERT', 'Insert'),
        className: 'button button-primary btn btn-primary',
        onClick: () => form.submit(),
      },
    ],
  });

  popup.addEventListener('joomla-dialog:close', () => {
    popup.destroy();

    if (values !== null) {
      done(values);
    }
  });

  popup.show();
  // Added after show(): an element given as popupContent is moved back to its
  // (missing) parent on destroy().
  popup.getBody().appendChild(form.form);
  form.focus();
}

JoomlaEditorButton.registerAction('universalbuttons', (editor, options) => {
  const variables = options.variables || [];

  if (!variables.length) {
    editor.replaceSelection(fill(options.code, []));

    return;
  }

  ask({ textHeader: options.textHeader, variables }, (values) => {
    editor.replaceSelection(fill(options.code, values));
  });
});

/**
 * Popup buttons: the page in Joomla's dialog (iframe), with a small icon in the
 * header that opens the same page in a new window.
 */
JoomlaEditorButton.registerAction('universalbuttons-popup', (editor, options) => {
  addStyle();

  const popup = new JoomlaDialog({
    popupType: 'iframe',
    src: options.src,
    width: options.width,
    height: options.height,
    textHeader: options.textHeader || '',
    className: 'ub-dialog ub-popup',
    popupButtons: [
      {
        label: '',
        ariaLabel: text('PLG_EDITORS-XTD_UNIVERSALBUTTONS_NEW_WINDOW', 'Open in new window'),
        className: 'btn btn-link ub-new-window',
        location: 'header',
        onClick: () => {
          window.open(options.src, '_blank', 'noopener');
          popup.close();
        },
      },
      {
        label: '',
        ariaLabel: text('JCLOSE', 'Close'),
        className: 'button-close btn-close',
        location: 'header',
        onClick: () => popup.close(),
      },
    ],
  });

  popup.addEventListener('joomla-dialog:close', () => popup.destroy());
  popup.show();

  // Icon and tooltip: the icon font only applies to an element of its own
  const newWindow = popup.querySelector('.ub-new-window');

  if (newWindow) {
    const icon = document.createElement('span');
    icon.className = 'icon-new-tab';
    icon.setAttribute('aria-hidden', 'true');
    newWindow.append(icon);
    newWindow.title = newWindow.getAttribute('aria-label') || '';
  }
});
