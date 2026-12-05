/**
 * Universal buttons: icon picker in the plugin settings.
 *
 * The server renders the icons that exist in both TinyMCE and Joomla's icon
 * font. This script adds all icons of the site's TinyMCE, drawn as TinyMCE
 * draws them. Icons that only exist in TinyMCE are marked: other editors show
 * no icon for them. When TinyMCE's icons cannot be loaded, the shared icons stay.
 */
(() => {
  'use strict';

  let loading = null;

  // TinyMCE's icon pack calls tinymce.IconManager.add('default', { icons: {...} })
  function loadTinymceIcons(src) {
    if (!loading) {
      loading = new Promise((resolve, reject) => {
        const original = window.tinymce;
        const script = document.createElement('script');
        let icons = null;

        if (!original || !original.IconManager) {
          window.tinymce = { IconManager: { add: (name, pack) => { icons = pack.icons; } } };
        }

        const done = () => {
          if (!original || !original.IconManager) {
            window.tinymce = original;
          } else if (original.IconManager.get) {
            icons = (original.IconManager.get('default') || {}).icons || icons;
          }

          script.remove();

          if (icons) {
            resolve(icons);
          } else {
            reject(new Error('No TinyMCE icons'));
          }
        };

        script.src = src;
        script.onload = done;
        script.onerror = done;
        document.head.appendChild(script);
      });
    }

    return loading;
  }

  function setActive(picker, value) {
    picker.querySelectorAll('.ub-icon').forEach((button) => {
      const on = button.dataset.icon === value;
      button.classList.toggle('active', on);
      button.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
  }

  function enhance(picker) {
    if (picker.dataset.enhanced) {
      return;
    }

    picker.dataset.enhanced = '1';

    loadTinymceIcons(picker.dataset.tinymceIcons).then((icons) => {
      const grid = picker.querySelector('.ub-icon-grid');
      const input = picker.querySelector('input');
      const shared = [...grid.querySelectorAll('.ub-icon')].map((button) => button.dataset.icon);
      const onlyTiny = picker.dataset.textOnlyTinymce || '';
      const names = [...shared.filter((name) => icons[name]), ...Object.keys(icons).filter((name) => !shared.includes(name)).sort()];

      grid.textContent = '';

      names.forEach((name) => {
        const button = document.createElement('button');
        const tinyOnly = !shared.includes(name);
        const title = tinyOnly && onlyTiny ? `${name} (${onlyTiny})` : name;

        button.type = 'button';
        button.className = `btn btn-outline-secondary ub-icon${tinyOnly ? ' ub-icon-tinymce' : ''}`;
        button.dataset.icon = name;
        button.title = title;
        button.setAttribute('aria-label', title);
        // TinyMCE's own SVG markup from its icon pack
        button.innerHTML = icons[name];
        grid.appendChild(button);
      });

      setActive(picker, input ? input.value : '');
    }).catch(() => {
      // Keep the shared icons drawn with Joomla's icon font
    });
  }

  function enhanceAll(root) {
    root.querySelectorAll('.ub-iconpicker[data-tinymce-icons]').forEach(enhance);
  }

  document.addEventListener('click', (event) => {
    const button = event.target.closest('.ub-icon');
    const picker = button && button.closest('.ub-iconpicker');
    const input = picker && picker.querySelector('input');

    if (!input) {
      return;
    }

    input.value = button.dataset.icon;
    input.dispatchEvent(new Event('change', { bubbles: true }));
    setActive(picker, input.value);
  });

  document.addEventListener('input', (event) => {
    const picker = event.target.closest('.ub-iconpicker');

    if (picker) {
      setActive(picker, event.target.value);
    }
  });

  // Rows added later in the subform
  document.addEventListener('subform-row-add', (event) => {
    enhanceAll(event.detail && event.detail.row ? event.detail.row : document);
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => enhanceAll(document));
  } else {
    enhanceAll(document);
  }
})();
