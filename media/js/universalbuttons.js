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
 */
export function fill(code, values) {
  return String(code).replace(/%(\d+)/g, (match, n) => {
    const i = parseInt(n, 10) - 1;

    return i >= 0 && i < values.length ? String(values[i]) : match;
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
.ub-dialog-form{margin:0;padding:1rem}
.ub-dialog-field{margin-bottom:1rem}
.ub-dialog-field:last-child{margin-bottom:0}
.ub-dialog-field label{display:block;margin-bottom:.25rem;font-weight:600}
.ub-dialog-field .form-control{display:block;box-sizing:border-box;width:100%;max-width:none}`;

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
 * Form with one input per variable. A default value with more lines gives a
 * textarea. Enter in a single line field submits.
 */
function buildForm(variables, onSubmit) {
  const form = document.createElement('form');
  const fields = [];
  const prefix = `ub-field-${Date.now()}-`;

  form.className = 'ub-dialog-form';
  form.noValidate = true;
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    onSubmit();
  });

  variables.forEach((variable, i) => {
    const wrap = document.createElement('div');
    const label = document.createElement('label');
    const multi = String(variable.value).includes('\n');
    const field = document.createElement(multi ? 'textarea' : 'input');

    wrap.className = 'ub-dialog-field';
    label.className = 'form-label';
    label.textContent = variable.label;
    field.className = 'form-control';
    field.id = prefix + i;
    field.name = `var${i + 1}`;
    field.value = variable.value;
    label.htmlFor = field.id;

    if (multi) {
      field.rows = 4;
    } else {
      field.type = 'text';
      field.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.isComposing) {
          event.preventDefault();
          onSubmit();
        }
      });
    }

    wrap.append(label, field);
    form.appendChild(wrap);
    fields.push(field);
  });

  return {
    form,
    focus() {
      if (fields.length) {
        fields[0].focus();
        fields[0].select();
      }
    },
    values: () => fields.map((field) => field.value),
  };
}

function ask(options, done) {
  let values = null;
  let popup;
  const submit = () => {
    values = form.values();
    popup.close();
  };
  const form = buildForm(options.variables, submit);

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
        onClick: submit,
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
