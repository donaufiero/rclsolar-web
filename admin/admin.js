/* RCL website admin: small helpers, no libraries. */
(function () {
  'use strict';
  var dirty = false; // unsaved changes on the page

  /* ---- Reordering: drag rows by the handle, or use the arrows ----
     Each row carries <input name="order[]">, so the form posts ids in the
     order they appear on screen. */
  function markChanged(el) {
    var form = el.closest('form');
    if (form) form.classList.add('changed');
    dirty = true;
  }

  document.querySelectorAll('tbody[data-sortable]').forEach(function (tbody) {
    var dragging = null;

    tbody.querySelectorAll('tr').forEach(function (tr) {
      var handle = tr.querySelector('.handle');
      if (!handle) return;
      handle.addEventListener('mousedown', function () { tr.draggable = true; });
      handle.addEventListener('touchstart', function () { tr.draggable = true; }, { passive: true });
      tr.addEventListener('dragstart', function (e) {
        dragging = tr;
        tr.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', '');
      });
      tr.addEventListener('dragend', function () {
        tr.classList.remove('dragging');
        tr.draggable = false;
        dragging = null;
      });
    });

    tbody.addEventListener('dragover', function (e) {
      if (!dragging) return;
      e.preventDefault();
      var after = null;
      var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr:not(.dragging)'));
      for (var i = 0; i < rows.length; i++) {
        var box = rows[i].getBoundingClientRect();
        if (e.clientY < box.top + box.height / 2) { after = rows[i]; break; }
      }
      if (after) tbody.insertBefore(dragging, after); else tbody.appendChild(dragging);
      markChanged(tbody);
    });

    tbody.addEventListener('click', function (e) {
      var btn = e.target.closest('.mv');
      if (!btn) return;
      var tr = btn.closest('tr');
      if (btn.dataset.dir === 'up' && tr.previousElementSibling) {
        tbody.insertBefore(tr, tr.previousElementSibling);
      } else if (btn.dataset.dir === 'down' && tr.nextElementSibling) {
        tbody.insertBefore(tr.nextElementSibling, tr);
      } else {
        return;
      }
      markChanged(tbody);
      btn.focus();
    });
  });

  /* ---- Confirm before destructive forms ---- */
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!window.confirm(form.dataset.confirm)) e.preventDefault();
    });
  });

  /* ---- Show/hide a section from a checkbox ---- */
  document.querySelectorAll('input[data-toggles]').forEach(function (cb) {
    var target = document.querySelector(cb.dataset.toggles);
    function sync() { if (target) target.hidden = !cb.checked; }
    cb.addEventListener('change', sync);
    sync();
  });

  /* ---- Preview an image before uploading ---- */
  document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file || !/^image\//.test(file.type)) return;
      var img = input.parentNode.querySelector('img.preview') || input.closest('.card, .field').querySelector('img.preview');
      if (!img) {
        img = document.createElement('img');
        img.className = 'preview';
        input.parentNode.insertBefore(img, input);
      }
      img.src = URL.createObjectURL(file);
    });
  });

  /* ---- Bio editor: a few buttons that insert HTML, plus a live preview ---- */
  document.querySelectorAll('textarea[data-html-editor]').forEach(function (ta) {
    var bar = document.createElement('div');
    bar.className = 'htmled-bar';
    var preview = document.createElement('div');
    preview.className = 'htmled-preview';

    function wrap(before, after, placeholder) {
      var s = ta.selectionStart, e = ta.selectionEnd;
      var sel = ta.value.slice(s, e) || placeholder || '';
      ta.setRangeText(before + sel + after, s, e, 'select');
      ta.focus();
      render();
    }
    var tools = [
      ['Paragraph', function () { wrap('<p>', '</p>', 'New paragraph'); }],
      ['Bold', function () { wrap('<strong>', '</strong>', 'bold text'); }],
      ['Italic', function () { wrap('<em>', '</em>', 'italic text'); }],
      ['Line break', function () { wrap('', '<br>', ''); }],
      ['Link', function () {
        var url = window.prompt('Link address (https://...)', 'https://');
        if (url && /^(https?:|mailto:|tel:)/i.test(url)) wrap('<a href="' + url.replace(/"/g, '&quot;') + '">', '</a>', 'link text');
      }],
      ['Text to paragraphs', function () {
        // Turns plain text with blank lines between paragraphs into <p> tags
        if (/<p[\s>]/i.test(ta.value) && !window.confirm('This already has paragraph tags. Convert anyway?')) return;
        ta.value = ta.value.split(/\r?\n\s*\r?\n/).map(function (p) { return p.trim(); }).filter(Boolean)
          .map(function (p) { return '<p>' + p.replace(/\r?\n/g, ' ') + '</p>'; }).join('\n');
        render();
      }]
    ];
    tools.forEach(function (t) {
      var b = document.createElement('button');
      b.type = 'button';
      b.textContent = t[0];
      b.addEventListener('click', t[1]);
      bar.appendChild(b);
    });

    function render() {
      // Preview only: scripts and event handlers are stripped
      var tpl = document.createElement('template');
      tpl.innerHTML = ta.value;
      tpl.content.querySelectorAll('script, style, iframe, object').forEach(function (n) { n.remove(); });
      tpl.content.querySelectorAll('*').forEach(function (n) {
        Array.prototype.slice.call(n.attributes).forEach(function (a) {
          if (/^on/i.test(a.name) || /^\s*javascript:/i.test(a.value)) n.removeAttribute(a.name);
        });
      });
      preview.innerHTML = '';
      preview.appendChild(tpl.content);
    }

    ta.parentNode.insertBefore(bar, ta);
    ta.parentNode.insertBefore(preview, ta.nextSibling);
    var label = document.createElement('span');
    label.className = 'hint';
    label.textContent = 'Preview';
    ta.parentNode.insertBefore(label, preview);
    ta.addEventListener('input', render);
    render();
  });

  /* ---- Warn before leaving a form with unsaved changes ---- */
  document.querySelectorAll('form').forEach(function (f) {
    if (f.method.toLowerCase() !== 'post') return;
    f.addEventListener('input', function () { dirty = true; });
    f.addEventListener('submit', function () { dirty = false; });
  });
  window.addEventListener('beforeunload', function (e) {
    if (dirty) { e.preventDefault(); e.returnValue = ''; }
  });
})();
