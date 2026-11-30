(function () {
  'use strict';

  // Sidebar: slide in on phones, collapse on desktop
  var shell = document.getElementById('shell');
  var sideToggle = document.getElementById('side-toggle');
  var backdrop = document.getElementById('side-backdrop');
  if (shell && sideToggle) {
    var mobile = function () { return window.matchMedia('(max-width: 899px)').matches; };
    var saved = null;
    try { saved = localStorage.getItem('pc-sidebar'); } catch (e) {}
    if (saved === 'closed' && !mobile()) shell.classList.add('side-collapsed');
    var sync = function () {
      var open = mobile() ? shell.classList.contains('side-open') : !shell.classList.contains('side-collapsed');
      sideToggle.setAttribute('aria-expanded', String(open));
    };
    sideToggle.addEventListener('click', function () {
      if (mobile()) { shell.classList.toggle('side-open'); }
      else {
        shell.classList.toggle('side-collapsed');
        try { localStorage.setItem('pc-sidebar', shell.classList.contains('side-collapsed') ? 'closed' : 'open'); } catch (e) {}
      }
      sync();
    });
    if (backdrop) backdrop.addEventListener('click', function () { shell.classList.remove('side-open'); sync(); });
    sync();
  }

  // Confirm before destructive actions: <form data-confirm="Are you sure?">
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!window.confirm(form.getAttribute('data-confirm'))) e.preventDefault();
    });
  });

  // Register form: show student or adviser fields
  var roleRadios = document.querySelectorAll('input[name="role"]');
  function syncRole() {
    var checked = document.querySelector('input[name="role"]:checked');
    var role = checked ? checked.value : 'student';
    document.querySelectorAll('[data-for-role]').forEach(function (el) {
      el.classList.toggle('hidden', el.getAttribute('data-for-role') !== role);
    });
  }
  if (roleRadios.length) {
    roleRadios.forEach(function (r) { r.addEventListener('change', syncRole); });
    syncRole();
  }

  // Demo fill buttons on login
  document.querySelectorAll('[data-fill]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var parts = btn.getAttribute('data-fill').split('|');
      document.getElementById('email').value = parts[0];
      document.getElementById('password').value = parts[1];
    });
  });

  // Evaluation form: live overall average + character counters
  var form = document.getElementById('eval-form');
  if (form) {
    var overall = document.getElementById('overall');
    var updateOverall = function () {
      var vals = Array.prototype.map.call(form.querySelectorAll('.rating input:checked'), function (i) { return Number(i.value); });
      overall.textContent = vals.length ? (vals.reduce(function (a, b) { return a + b; }, 0) / vals.length).toFixed(1) : '–';
    };
    form.querySelectorAll('.rating input').forEach(function (i) { i.addEventListener('change', updateOverall); });
    updateOverall();

    form.querySelectorAll('textarea[data-counter]').forEach(function (ta) {
      var out = document.getElementById(ta.getAttribute('data-counter'));
      var min = Number(ta.getAttribute('data-min')), max = Number(ta.getAttribute('maxlength'));
      var update = function () {
        var len = ta.value.trim().length;
        out.textContent = len + ' / ' + max + (len < min ? ' (min ' + min + ')' : ' ✓');
        out.className = 'counter' + (len >= min ? ' ok' : '');
      };
      ta.addEventListener('input', update);
      update();
    });
  }
})();

/* ===== AI Feedback Assistant (emerging technology) ===== */
(function () {
  'use strict';

  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  }

  function list(items, cls) {
    var ul = el('ul', cls || 'ai-tips');
    items.forEach(function (t) { ul.appendChild(el('li', '', t)); });
    return ul;
  }

  function sourceNote(source) {
    var ai = String(source).indexOf('ai:') === 0;
    return el('div', 'ai-source', ai ? 'Analysed by AI (' + source.slice(3) + ').' : 'Analysed on this server (no data sent to third parties).');
  }

  function showError(target, message) {
    target.replaceChildren(el('div', 'ai-box', message));
  }

  /* ---- student: comment coach ---- */
  document.querySelectorAll('[data-coach]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var textarea = document.getElementById(btn.getAttribute('data-coach'));
      var target = document.getElementById(btn.getAttribute('data-target'));
      var text = textarea.value.trim();
      if (!text) { showError(target, 'Type your comment first, then click “Check my comment”.'); return; }

      btn.disabled = true;
      var original = btn.textContent;
      btn.textContent = 'Checking…';

      fetch(btn.getAttribute('data-url'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({ text: text, kind: btn.getAttribute('data-kind') })
      })
        .then(function (r) { if (!r.ok) throw new Error('bad status'); return r.json(); })
        .then(function (res) {
          var box = el('div', 'ai-box');
          box.appendChild(el('h3', '', '✨ ' + res.label));
          var meter = el('div', 'ai-meter');
          var bar = el('span');
          bar.style.width = res.score + '%';
          meter.appendChild(bar);
          meter.setAttribute('role', 'img');
          meter.setAttribute('aria-label', 'Feedback quality ' + res.score + ' out of 100');
          box.appendChild(meter);
          if (res.flags && res.flags.length) {
            var f = list(res.flags);
            f.className = 'ai-tips ai-flag';
            box.appendChild(f);
          }
          if (res.tips && res.tips.length) box.appendChild(list(res.tips));
          else if (!res.flags || !res.flags.length) box.appendChild(el('p', '', 'Looks specific and constructive — nice work!'));
          box.appendChild(sourceNote(res.source));
          target.replaceChildren(box);
        })
        .catch(function () { showError(target, 'The assistant is unavailable right now. You can still submit your evaluation.'); })
        .finally(function () { btn.disabled = false; btn.textContent = original; });
    });
  });

  /* ---- adviser: summary of feedback received by one student ---- */
  document.querySelectorAll('[data-insight]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = document.getElementById(btn.getAttribute('data-target'));
      btn.disabled = true;
      var original = btn.textContent;
      btn.textContent = 'Analysing…';

      fetch(btn.getAttribute('data-url'), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { if (!r.ok) throw new Error('bad status'); return r.json(); })
        .then(function (res) {
          var box = el('div', 'ai-box');
          box.appendChild(el('h3', '', '✨ AI summary'));
          box.appendChild(el('p', '', res.summary));
          if (res.strengths && res.strengths.length) { box.appendChild(el('strong', '', 'Strengths')); box.appendChild(list(res.strengths)); }
          if (res.concerns && res.concerns.length) { box.appendChild(el('strong', '', 'Areas to support')); box.appendChild(list(res.concerns)); }
          if (res.themes && res.themes.length) box.appendChild(el('p', 'small muted', 'Recurring words: ' + res.themes.join(', ')));
          if (res.flags && res.flags.length) { box.appendChild(el('strong', 'ai-flag', 'Worth double-checking')); box.appendChild(list(res.flags)); }
          box.appendChild(sourceNote(res.source));
          target.replaceChildren(box);
        })
        .catch(function () { showError(target, 'Could not generate the summary. Please try again.'); })
        .finally(function () { btn.disabled = false; btn.textContent = original; });
    });
  });
})();
