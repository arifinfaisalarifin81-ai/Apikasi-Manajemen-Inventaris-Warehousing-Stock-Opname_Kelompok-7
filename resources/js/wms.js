(function () {
  'use strict';
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var css = function (v) { return getComputedStyle(document.documentElement).getPropertyValue(v).trim(); };

  /* ---------- tema gelap / terang ---------- */
  $$('[data-theme-toggle]').forEach(function (b) {
    b.addEventListener('click', function () {
      var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next);
      try { localStorage.setItem('wms-theme', next); } catch (e) {}
      drawAllCharts(false);
    });
  });

  /* ---------- sidebar mobile ---------- */
  var sb = $('.sidebar');
  $$('[data-menu]').forEach(function (b) { b.addEventListener('click', function () { sb && sb.classList.toggle('open'); }); });
  document.addEventListener('click', function (e) {
    if (sb && sb.classList.contains('open') && !sb.contains(e.target) && !e.target.closest('[data-menu]')) sb.classList.remove('open');
  });

  /* ---------- reveal saat scroll ---------- */
  var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
    es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
  }, { threshold: .12 }) : null;
  $$('.reveal').forEach(function (el) { io ? io.observe(el) : el.classList.add('in'); });

  /* ---------- count-up ---------- */
  function countUp(el) {
    var to = parseInt(el.getAttribute('data-count'), 10) || 0, t0 = null, dur = 1300;
    function step(ts) {
      if (!t0) t0 = ts;
      var p = Math.min((ts - t0) / dur, 1), e = 1 - Math.pow(1 - p, 4);
      el.textContent = Math.round(to * e).toLocaleString('id-ID');
      if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }
  $$('[data-count]').forEach(countUp);

  /* ---------- progress bar ---------- */
  setTimeout(function () { $$('.bar-h b[data-w]').forEach(function (b) { b.style.width = b.getAttribute('data-w') + '%'; }); }, 250);

  /* ---------- efek cahaya mengikuti kursor + tilt 3D ---------- */
  $$('.card.glow').forEach(function (c) {
    c.addEventListener('mousemove', function (e) {
      var r = c.getBoundingClientRect();
      c.style.setProperty('--mx', (e.clientX - r.left) + 'px'); c.style.setProperty('--my', (e.clientY - r.top) + 'px');
    });
  });
  $$('.tilt').forEach(function (el) {
    el.addEventListener('mousemove', function (e) {
      var r = el.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
      el.style.transform = 'perspective(900px) rotateY(' + (x * 10) + 'deg) rotateX(' + (-y * 10) + 'deg) translateZ(6px)';
    });
    el.addEventListener('mouseleave', function () { el.style.transform = ''; });
  });

  /* ---------- konfirmasi aksi berbahaya ---------- */
  $$('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });

  /* ---------- flash auto-hide ---------- */
  $$('.flash[data-auto]').forEach(function (f) {
    setTimeout(function () { f.style.transition = 'opacity .6s, transform .6s'; f.style.opacity = 0; f.style.transform = 'translateY(-10px)'; setTimeout(function () { f.remove(); }, 650); }, 6000);
  });

  /* ---------- isi cepat akun demo (hanya muncul di env local) ---------- */
  $$('[data-fill]').forEach(function (b) {
    b.addEventListener('click', function () {
      $('#email').value = b.getAttribute('data-email'); $('#password').value = b.getAttribute('data-pass');
    });
  });

  /* ---------- baris item dinamis (barang masuk/keluar/transfer) ---------- */
  var form = $('form[data-rows]');
  if (form) {
    var box = $('[data-rows-box]', form), tpl = $('#row-tpl'), idx = 0;
    var stocks = {}; try { stocks = JSON.parse(form.getAttribute('data-stocks') || '{}'); } catch (e) {}
    var whSel = $(form.getAttribute('data-wh-select') || '#warehouse_id', form);
    var curWh = function () { return whSel ? whSel.value : form.getAttribute('data-wh'); };
    function hint(row) {
      var sel = $('select[data-item]', row), h = $('.hint', row);
      if (!h || !sel) return;
      var q = (stocks[curWh()] || {})[sel.value];
      h.textContent = sel.value ? 'Stok tersedia di gudang asal: ' + (q === undefined ? 0 : q) : '';
    }
    function addRow() {
      var html = tpl.innerHTML.replace(/__i__/g, idx++), w = document.createElement('div');
      w.innerHTML = html.trim(); var row = w.firstElementChild; box.appendChild(row);
      $('select[data-item]', row).addEventListener('change', function () { hint(row); });
      $('[data-remove]', row).addEventListener('click', function () { if ($$('.item-row', box).length > 1) row.remove(); });
    }
    $('[data-add-row]', form).addEventListener('click', addRow);
    if (whSel) whSel.addEventListener('change', function () { $$('.item-row', box).forEach(hint); });
    addRow();
  }

  /* ---------- chart canvas (bar berkelompok + garis + donat) ---------- */
  var palette = function () { return [css('--chart-a'), css('--chart-b'), '#2bb3a3', '#f59e0b']; };
  function drawChart(cv, progress) {
    var cfg; try { cfg = JSON.parse(cv.getAttribute('data-chart')); } catch (e) { return; }
    var dpr = window.devicePixelRatio || 1, w = cv.clientWidth, h = cv.clientHeight;
    cv.width = w * dpr; cv.height = h * dpr;
    var g = cv.getContext('2d'); g.scale(dpr, dpr); g.clearRect(0, 0, w, h);
    var muted = css('--muted'), border = css('--border'), colors = palette();
    var pad = { l: 40, r: 10, t: 14, b: 28 }, cw = w - pad.l - pad.r, ch = h - pad.t - pad.b;
    var max = 1; cfg.series.forEach(function (s) { s.data.forEach(function (v) { if (v > max) max = v; }); });
    max = Math.ceil(max * 1.15 / 10) * 10 || 10;
    g.font = '11px system-ui'; g.textBaseline = 'middle'; g.fillStyle = muted; g.strokeStyle = border; g.lineWidth = 1;
    for (var i = 0; i <= 4; i++) {
      var y = pad.t + ch - (ch * i / 4); g.beginPath(); g.moveTo(pad.l, y); g.lineTo(w - pad.r, y); g.stroke();
      g.textAlign = 'right'; g.fillText(Math.round(max * i / 4), pad.l - 8, y);
    }
    var n = cfg.labels.length, gw = cw / n, sn = cfg.series.length, bw = Math.min(26, (gw * .7) / sn);
    cfg.labels.forEach(function (lb, i) { g.textAlign = 'center'; g.fillStyle = muted; g.fillText(lb, pad.l + gw * i + gw / 2, h - 10); });
    cfg.series.forEach(function (s, si) {
      var col = colors[si % colors.length];
      if (cfg.type === 'line') {
        g.beginPath(); g.strokeStyle = col; g.lineWidth = 3; g.lineJoin = 'round';
        s.data.forEach(function (v, i) { var x = pad.l + gw * i + gw / 2, y = pad.t + ch - (v / max) * ch * progress; i ? g.lineTo(x, y) : g.moveTo(x, y); });
        g.stroke();
      } else {
        s.data.forEach(function (v, i) {
          var bh = (v / max) * ch * progress, x = pad.l + gw * i + gw / 2 - (bw * sn) / 2 + bw * si, y = pad.t + ch - bh;
          var gr = g.createLinearGradient(0, y, 0, y + bh); gr.addColorStop(0, col); gr.addColorStop(1, col + '55');
          g.fillStyle = gr; g.beginPath();
          if (g.roundRect) g.roundRect(x, y, bw - 3, Math.max(bh, 0), 6); else g.rect(x, y, bw - 3, bh); g.fill();
        });
      }
    });
  }
  function drawAllCharts(animate) {
    $$('canvas[data-chart]').forEach(function (cv) {
      if (!animate) return drawChart(cv, 1);
      var t0 = null; (function f(ts) { if (!t0) t0 = ts; var p = Math.min((ts - t0) / 1100, 1); drawChart(cv, 1 - Math.pow(1 - p, 3)); if (p < 1) requestAnimationFrame(f); })(performance.now());
    });
  }
  drawAllCharts(true);
  var rt; window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(function () { drawAllCharts(false); }, 150); });
})();

/* Handler pengganti atribut inline (kompatibel CSP: script-src 'self') */
(function () {
  document.addEventListener('click', function (e) {
    var p = e.target.closest('[data-print]');
    if (p) { e.preventDefault(); window.print(); return; }
    var c = e.target.closest('[data-confirm-click]');
    if (c && !window.confirm(c.getAttribute('data-confirm-click'))) e.preventDefault();
  });
})();

/* Tutup dropdown navigasi atas bila klik di luar */
document.addEventListener('click', function (e) {
  document.querySelectorAll('details.dd[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
});
