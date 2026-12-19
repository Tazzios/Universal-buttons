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
.ub-preview-code{margin:0;padding:.5rem .75rem;max-height:10rem;overflow:auto;white-space:pre-wrap;word-break:break-word;font-size:.85rem;background:rgba(0,0,0,.05);border:1px solid var(--border-color,#dee2e6);border-radius:.3rem}
.ub-photo{margin:0;padding:0;border:0;min-width:0}
.ub-photo-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(6.5rem,1fr));gap:.5rem;max-height:20rem;overflow:auto;padding:.25rem}
.ub-photo-tile{display:flex;flex-direction:column;gap:.2rem;padding:.25rem;font-size:.75rem;line-height:1.2;text-align:center;color:inherit;background:none;border:2px solid transparent;border-radius:.3rem;cursor:pointer}
.ub-photo-tile:hover{border-color:var(--border-color,#dee2e6)}
.ub-photo-tile:focus-visible{outline:2px solid var(--focus,#2a69b8);outline-offset:1px}
.ub-photo-tile[aria-selected=true]{border-color:var(--btn-primary-bg,#2a69b8);background:rgba(42,105,184,.08)}
.ub-photo-tile img{display:block;width:100%;aspect-ratio:1;object-fit:cover;border-radius:.2rem;background:rgba(0,0,0,.05)}
.ub-photo-tile span{overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.ub-photo-status{margin:.5rem 0 0}
.ub-photo-status:empty{display:none}
.ub-photo-more{margin-top:.5rem}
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
 * Keeps the order in which checkboxes were checked: a checked value is added at
 * the end, an unchecked value is removed.
 */
export function trackOrder(order, value, checked) {
  const rest = order.filter((v) => v !== value);

  return checked ? [...rest, value] : rest;
}

/**
 * Group of checkboxes that behaves like one field: value is the checked values
 * joined with the separator, required means at least one checked.
 * With type radio it is a group of radio buttons: one value.
 */
function createCheckboxes(variable) {
  const group = document.createElement('fieldset');
  const separator = variable.separator === undefined ? ',' : String(variable.separator);
  const radio = variable.type === 'radio';
  const values = radio ? [String(variable.value)] : String(variable.value).split(separator).map((v) => v.trim());
  const preset = !radio && String(variable.value) === '' ? [] : values;
  const boxes = [];
  const ordered = !radio && !!variable.ordered;
  const known = (variable.options || []).map((option) => option.value);
  // With ordered: values in the order they were checked, start with the default value order
  let order = ordered ? preset.filter((v, i) => known.includes(v) && preset.indexOf(v) === i) : [];

  group.className = 'ub-checkboxes';

  (variable.options || []).forEach((option, i) => {
    const wrap = document.createElement('div');
    const box = document.createElement('input');
    const label = document.createElement('label');

    wrap.className = 'form-check';
    box.type = radio ? 'radio' : 'checkbox';
    box.required = radio && !!variable.required;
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
    box.addEventListener('change', () => {
      boxes[0].setCustomValidity('');
      order = trackOrder(order, box.value, box.checked);
    });
  });

  Object.defineProperty(group, 'value', {
    get: () => (ordered ? order : boxes.filter((box) => box.checked).map((box) => box.value)).join(separator),
  });
  Object.defineProperty(group, 'id', {
    get: () => group.dataset.id || '',
    set: (id) => {
      group.dataset.id = id;
      boxes.forEach((box, i) => {
        box.id = `${id}-${i}`;
        if (radio) {
          box.name = id;
        }
        box.nextSibling.htmlFor = box.id;
      });
    },
  });
  group.focus = () => boxes.length && boxes[0].focus();
  group.validate = () => {
    if (!radio && variable.required && boxes.length && !boxes.some((box) => box.checked)) {
      boxes[0].setCustomValidity(text('PLG_EDITORS-XTD_UNIVERSALBUTTONS_CHOOSE_ONE', 'Choose at least one option.'));
    }
  };

  return group;
}

/**
 * One checkbox that behaves like one field: value is the text for on or off,
 * required means it must be checked.
 */
function createSwitch(variable) {
  const group = document.createElement('fieldset');
  const wrap = document.createElement('div');
  const box = document.createElement('input');
  const label = document.createElement('label');

  group.className = 'ub-checkboxes';
  wrap.className = 'form-check';
  box.type = 'checkbox';
  box.className = 'form-check-input';
  box.checked = String(variable.value) === variable.on;
  box.required = !!variable.required;
  label.className = 'form-check-label';
  wrap.append(box, label);
  group.appendChild(wrap);

  // The text next to the checkbox follows the value, a dash when off is empty
  const showText = () => {
    label.textContent = group.value || '\u2014';
  };
  box.addEventListener('change', showText);

  Object.defineProperty(group, 'value', {
    get: () => (box.checked ? variable.on : variable.off),
  });
  Object.defineProperty(group, 'id', {
    get: () => group.dataset.id || '',
    set: (id) => {
      group.dataset.id = id;
      box.id = `${id}-0`;
      label.htmlFor = box.id;
    },
  });
  group.focus = () => box.focus();
  showText();

  return group;
}

/**
 * Value of a date field (yyyy-mm-dd) in a format with d, j, m, n, Y and y;
 * a backslash keeps the next character. Anything else than a date is kept.
 */
export function formatDate(value, format) {
  const date = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);

  if (!date) {
    return value;
  }

  const [, year, month, day] = date;
  const parts = {
    d: day, j: String(Number(day)), m: month, n: String(Number(month)), Y: year, y: year.slice(2),
  };

  return String(format).replace(/\\(.)|([djmnYy])/g, (match, literal, token) => (token ? parts[token] : literal));
}

/**
 * What a photo field gives the code: the id, url or title of the chosen photo.
 */
export function photoValue(item, output) {
  if (!item) {
    return '';
  }

  let value = ['id', 'url', 'title', 'tag'].includes(output) ? item[output] : item.id;

  // A source without this output (e.g. no tag) gives the id
  if (value === undefined || value === null) {
    value = item.id;
  }

  return value === undefined || value === null ? '' : String(value);
}

export function photoSearchUrl(endpoint, source, term, page, folder) {
  const params = new URLSearchParams({ source: source || '', q: term || '', page: String(page || 1) });

  if (folder) {
    params.set('folder', folder);
  }

  return `${endpoint}${String(endpoint).includes('?') ? '&' : '?'}${params}`;
}

/**
 * The result of com_ajax (format=json): {success, message, data: [result]}.
 */
export function photoResult(json) {
  const result = json && json.success !== false && Array.isArray(json.data) ? json.data[0] : null;

  if (!result || !Array.isArray(result.items)) {
    throw new Error((json && json.message) || 'No photos');
  }

  return { items: result.items, more: !!result.more };
}

/**
 * Photo finder: search box and a grid of thumbnails, loaded from the plugin's
 * com_ajax endpoint. Click selects, double click or Enter selects and inserts.
 * Behaves like one field: value is the chosen photo's id, url or title.
 */
function createPhoto(variable) {
  const group = document.createElement('fieldset');
  const search = document.createElement('input');
  const grid = document.createElement('div');
  const status = document.createElement('p');
  const more = document.createElement('button');
  let value = String(variable.value || '');
  let page = 1;
  let request = 0;
  let timer = null;
  let selected = null;

  group.className = 'ub-photo';
  search.type = 'search';
  search.className = 'form-control ub-dialog-search';
  search.placeholder = text('PLG_EDITORS-XTD_UNIVERSALBUTTONS_SEARCH', 'Search');
  search.setAttribute('aria-label', search.placeholder);
  grid.className = 'ub-photo-grid';
  grid.setAttribute('role', 'listbox');
  status.className = 'ub-photo-status';
  status.setAttribute('aria-live', 'polite');
  more.type = 'button';
  more.className = 'btn btn-secondary btn-sm ub-photo-more';
  more.textContent = text('PLG_EDITORS-XTD_UNIVERSALBUTTONS_PHOTO_MORE', 'More photos');
  more.hidden = true;
  group.append(search, grid, status, more);

  const select = (tile, item) => {
    if (selected) {
      selected.setAttribute('aria-selected', 'false');
    }

    selected = tile;
    tile.setAttribute('aria-selected', 'true');
    value = photoValue(item, variable.output);
    search.setCustomValidity('');
  };

  const addTile = (item) => {
    const tile = document.createElement('button');
    const img = document.createElement('img');
    const caption = document.createElement('span');

    tile.type = 'button';
    tile.className = 'ub-photo-tile';
    tile.setAttribute('role', 'option');
    tile.title = `${item.title} (#${item.id})`;
    img.loading = 'lazy';
    img.alt = '';
    img.src = item.thumb;
    caption.textContent = item.title;
    tile.append(img, caption);

    const isPreset = value !== '' && photoValue(item, variable.output) === value;
    tile.setAttribute('aria-selected', 'false');
    if (isPreset && !selected) {
      select(tile, item);
    }

    tile.addEventListener('click', () => select(tile, item));
    tile.addEventListener('dblclick', () => {
      select(tile, item);
      group.ubSubmit();
    });
    tile.addEventListener('keydown', (event) => {
      if (event.key === 'Enter') {
        event.preventDefault();
        select(tile, item);
        group.ubSubmit();
      }
    });
    grid.appendChild(tile);
  };

  const load = (append) => {
    const id = ++request;

    page = append ? page + 1 : 1;
    more.hidden = true;
    status.textContent = '';
    if (!append) {
      grid.textContent = '';
      selected = null;
    }

    fetch(photoSearchUrl(variable.endpoint, variable.source, search.value.trim(), page, variable.folder), {
      credentials: 'same-origin',
      headers: { Accept: 'application/json' },
    })
      .then((response) => response.json())
      .then((json) => {
        if (id !== request) {
          return;
        }

        const result = photoResult(json);
        result.items.forEach(addTile);
        more.hidden = !result.more;

        if (!grid.children.length) {
          status.textContent = text('PLG_EDITORS-XTD_UNIVERSALBUTTONS_PHOTO_NONE', 'No photos found.');
        }
      })
      .catch(() => {
        if (id === request) {
          status.textContent = text('PLG_EDITORS-XTD_UNIVERSALBUTTONS_PHOTO_ERROR', 'The photos could not be loaded.');
        }
      });
  };

  search.addEventListener('keydown', (event) => {
    if (event.key === 'Enter') {
      event.preventDefault();
      clearTimeout(timer);
      load(false);
    }
  });
  search.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(() => load(false), 300);
  });
  more.addEventListener('click', () => load(true));

  Object.defineProperty(group, 'value', { get: () => value });
  Object.defineProperty(group, 'id', {
    get: () => group.dataset.id || '',
    set: (id) => {
      group.dataset.id = id;
      search.id = `${id}-search`;
    },
  });
  group.ubSubmit = () => {};
  group.focus = () => search.focus();
  group.validate = () => {
    if (variable.required && value === '') {
      search.setCustomValidity(text('PLG_EDITORS-XTD_UNIVERSALBUTTONS_PHOTO_CHOOSE', 'Choose a photo.'));
    }
  };

  load(false);

  return group;
}

function createField(variable) {
  const type = variable.type || (String(variable.value).includes('\n') ? 'textarea' : 'text');
  let field;

  if (type === 'checkboxes' || type === 'radio') {
    return createCheckboxes(variable);
  }

  if (type === 'photo') {
    return createPhoto(variable);
  }

  if (type === 'switch') {
    return createSwitch(variable);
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
  } else if (type === 'textarea' || (type === 'readonly' && String(variable.value).includes('\n'))) {
    field = document.createElement('textarea');
    field.className = 'form-control';
    field.rows = 4;
  } else {
    field = document.createElement('input');
    field.className = 'form-control';
    field.type = ['date', 'color', 'number'].includes(type) ? type : 'text';

    if (type === 'color') {
      field.className += ' form-control-color';
    }

    if (type === 'date') {
      field.ubFormat = (value) => formatDate(value, variable.format);
    }

    // Before the value, so the browser does not round it to whole numbers
    ['min', 'max', 'step'].forEach((name) => {
      if (variable[name] !== undefined) {
        field.setAttribute(name, variable[name]);
      }
    });
  }

  // A list without (matching) default keeps its first option selected
  if (type !== 'list' || [...field.options].some((option) => option.value === variable.value)) {
    field.value = variable.value;
  }

  field.readOnly = type === 'readonly';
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
function buildForm(variables, onSubmit, code) {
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

    if (field.ubSubmit) {
      field.ubSubmit = submit;
    }

    form.appendChild(wrap);
    fields.push(field);
  });

  const values = () => fields.map((field) => (field.ubFormat ? field.ubFormat(field.value) : field.value));

  if (typeof code === 'string') {
    const wrap = document.createElement('div');
    const label = document.createElement('div');
    const pre = document.createElement('pre');
    const update = () => {
      pre.textContent = fill(code, values());
    };

    wrap.className = 'ub-dialog-field ub-preview';
    label.className = 'form-label';
    label.textContent = text('PLG_EDITORS-XTD_UNIVERSALBUTTONS_PREVIEW', 'Preview');
    pre.className = 'ub-preview-code';
    pre.setAttribute('aria-live', 'polite');
    wrap.append(label, pre);
    form.appendChild(wrap);
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    // Photo tiles do not fire input events
    form.addEventListener('click', () => setTimeout(update, 0));
    update();
  }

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
    values,
  };
}

function ask(options, done) {
  let values = null;
  let popup;
  const form = buildForm(options.variables, () => {
    values = form.values();
    popup.close();
  }, options.preview ? String(options.code) : undefined);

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

  ask({
    textHeader: options.textHeader, variables, code: options.code, preview: options.preview,
  }, (values) => {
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
