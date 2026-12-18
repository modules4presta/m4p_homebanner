/*
 * m4p_homebanner
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */
/**
 * Tiles as a folding list of one to eight tiles. Every slot is in the page from the start, unused ones hidden and
 * disabled, so the kit's language fields and change tracking work for each of them. The order field lists the
 * slots in use, in their order; Discard restores it and the list follows.
 */
(function () {
  'use strict';

  var MIN = 1;

  function all(selector, root) {
    return Array.prototype.slice.call(root.querySelectorAll(selector));
  }

  function format(template, values) {
    return Object.keys(values).reduce(function (result, name) {
      return result.split('%' + name + '%').join(String(values[name]));
    }, template || '');
  }

  function init(editor) {
    var list = editor.querySelector('.m4p-hb-tiles__list');
    var order = editor.querySelector('[data-m4p-hb-order]');
    var add = editor.querySelector('[data-m4p-hb-add]');
    var count = editor.querySelector('[data-m4p-hb-count]');
    var max = parseInt(editor.getAttribute('data-max'), 10) || 0;
    var lang = editor.getAttribute('data-lang');

    function items() {
      return all(':scope > [data-m4p-hb-tile]', list);
    }

    function used() {
      return items().filter(function (item) { return !item.hidden; });
    }

    function setUsed(item, on) {
      item.hidden = !on;
      item.querySelector('fieldset').disabled = !on;
    }

    function summarize(item) {
      var id = item.getAttribute('data-m4p-hb-tile');
      var title = item.querySelector('[name="M4P_HB_TILE_' + id + '_TITLE_' + lang + '"]') || item.querySelector('[name^="M4P_HB_TILE_' + id + '_TITLE_"]');
      var name = item.querySelector('[data-m4p-hb-name]');
      var value = title ? title.value.trim() : '';
      name.textContent = value || editor.getAttribute('data-i18n-untitled');
      name.classList.toggle('is-empty', !value);
      var who = ['AUDIENCE', 'VIEW'].map(function (part) {
        var select = item.querySelector('select[name="M4P_HB_TILE_' + id + '_' + part + '"]');
        return select && select.selectedIndex >= 0 ? select.options[select.selectedIndex].text : '';
      }).filter(Boolean);
      if (who.length) {
        item.querySelector('[data-m4p-hb-who]').textContent = who.join(' – ');
      }
    }

    function setOpen(item, open) {
      item.querySelector('[data-m4p-hb-toggle]').setAttribute('aria-expanded', String(open));
      item.querySelector('[data-m4p-hb-body]').hidden = !open;
      item.classList.toggle('is-open', open);
    }

    function render() {
      var tiles = used();
      tiles.forEach(function (item, index) {
        item.querySelector('[data-m4p-hb-label]').textContent = format(editor.getAttribute('data-i18n-tile'), { number: index + 1 });
        item.querySelector('[data-m4p-hb-move="up"]').disabled = index === 0;
        item.querySelector('[data-m4p-hb-move="down"]').disabled = index === tiles.length - 1;
        item.querySelector('[data-m4p-hb-remove]').disabled = tiles.length <= MIN;
      });
      add.disabled = tiles.length >= max;
      count.textContent = format(editor.getAttribute('data-i18n-count'), { count: tiles.length, total: max });
    }

    function changed() {
      order.value = used().map(function (item) { return item.getAttribute('data-m4p-hb-tile'); }).join(',');
      order.dispatchEvent(new Event('input', { bubbles: true }));
      render();
    }

    function applyOrder() {
      var ids = order.value === '' ? [] : order.value.split(',');
      items().forEach(function (item) { setUsed(item, false); });
      ids.forEach(function (id) {
        var item = list.querySelector(':scope > [data-m4p-hb-tile="' + id + '"]');
        if (item) {
          list.appendChild(item);
          setUsed(item, true);
        }
      });
      items().forEach(function (item) {
        if (item.hidden) {
          list.appendChild(item);
        }
      });
      render();
    }

    function clear(item) {
      all('input, textarea, select', item).forEach(function (input) {
        if (input.type === 'hidden') {
          return;
        }
        if (input.type === 'checkbox' || input.type === 'radio') {
          input.checked = input.type === 'radio' && input.value === '0';
        } else if (input.tagName === 'SELECT') {
          input.selectedIndex = 0;
        } else {
          input.value = '';
        }
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
      });
    }

    add.addEventListener('click', function () {
      var item = items().filter(function (candidate) { return candidate.hidden; })[0];
      if (!item || used().length >= max) {
        return;
      }
      list.appendChild(item);
      setUsed(item, true);
      clear(item);
      changed();
      setOpen(item, true);
      var first = item.querySelector('[data-m4p-hb-body] input:not([type="hidden"]):not([hidden]), [data-m4p-hb-body] textarea:not([hidden])');
      if (first) {
        first.focus();
      }
    });

    list.addEventListener('click', function (event) {
      var toggle = event.target.closest('[data-m4p-hb-toggle]');
      if (toggle) {
        setOpen(toggle.closest('[data-m4p-hb-tile]'), toggle.getAttribute('aria-expanded') !== 'true');
        return;
      }
      var button = event.target.closest('[data-m4p-hb-move], [data-m4p-hb-remove]');
      if (!button) {
        return;
      }
      var item = button.closest('[data-m4p-hb-tile]');
      var tiles = used();
      var index = tiles.indexOf(item);
      if (button.hasAttribute('data-m4p-hb-remove')) {
        if (tiles.length <= MIN) {
          return;
        }
        setUsed(item, false);
        list.appendChild(item);
        changed();
        var next = tiles[index + 1] || tiles[index - 1];
        (next ? next.querySelector('[data-m4p-hb-toggle]') : add).focus();
        return;
      }
      var up = button.getAttribute('data-m4p-hb-move') === 'up';
      var other = tiles[up ? index - 1 : index + 1];
      if (!other) {
        return;
      }
      list.insertBefore(item, up ? other : other.nextSibling);
      changed();
      var same = item.querySelector('[data-m4p-hb-move="' + (up ? 'up' : 'down') + '"]');
      (same.disabled ? item.querySelector('[data-m4p-hb-move="' + (up ? 'down' : 'up') + '"]') : same).focus();
    });

    function onEdit(event) {
      var item = event.target.closest('[data-m4p-hb-tile]');
      if (item) {
        summarize(item);
      }
    }
    list.addEventListener('input', onEdit);
    list.addEventListener('change', onEdit);

    var root = editor.closest('.m4p-admin');
    var discard = root && root.querySelector('[data-m4p-discard]');
    if (discard) {
      discard.addEventListener('click', function () {
        applyOrder();
        window.setTimeout(function () { items().forEach(summarize); }, 0);
      });
    }
    render();
  }

  function boot() {
    all('[data-m4p-hb-tiles]', document).forEach(init);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
