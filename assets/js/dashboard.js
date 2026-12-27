/* Dashboard: angka berhitung naik dan grafik (Chart.js, data dari server lewat AJAX). */
(function () {
  'use strict';
  var kurangGerak = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var id = function (n) { return Number(n).toLocaleString('id-ID'); };

  // Angka di kartu menghitung naik dari 0
  document.querySelectorAll('[data-hitung]').forEach(function (el) {
    var akhir = parseInt(el.getAttribute('data-hitung'), 10) || 0;
    if (kurangGerak || akhir === 0) { return; }
    var mulai = null, durasi = 700;
    function langkah(t) {
      if (mulai === null) { mulai = t; }
      var p = Math.min((t - mulai) / durasi, 1), e = 1 - Math.pow(1 - p, 3);
      el.textContent = id(Math.round(akhir * e));
      if (p < 1) { requestAnimationFrame(langkah); }
    }
    el.textContent = '0';
    requestAnimationFrame(langkah);
  });

  var tempat = document.getElementById('data-dashboard');
  if (!tempat || !window.Chart || !document.getElementById('grafik-mutasi')) { return; }
  var data = JSON.parse(tempat.textContent);

  var BIRU = '#2563eb', KAYU = '#8b5a2b', NAVY = '#0f2a5c';
  var PALET = ['#2563eb', '#8b5a2b', '#64748b', '#0ea5e9', '#c08a52', '#16a34a'];
  Chart.defaults.font.family = '"Source Sans 3", system-ui, sans-serif';
  Chart.defaults.color = '#6b7280';
  Chart.defaults.animation = kurangGerak ? false : { duration: 600 };
  var sumbuY = { beginAtZero: true, ticks: { precision: 0, callback: function (v) { return id(v); } }, grid: { color: '#e5e7eb' } };
  var tipTooltip = { callbacks: { label: function (c) { return ' ' + c.dataset.label + ': ' + id(c.parsed.y !== undefined ? c.parsed.y : c.parsed) + ' batang'; } } };

  var grafikMutasi = new Chart(document.getElementById('grafik-mutasi'), {
    type: 'bar',
    data: { labels: [], datasets: [
      { label: 'Masuk', data: [], backgroundColor: BIRU, borderRadius: 4 },
      { label: 'Keluar (terjual)', data: [], backgroundColor: KAYU, borderRadius: 4 }
    ] },
    options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
      plugins: { legend: { position: 'bottom' }, tooltip: tipTooltip },
      scales: { y: sumbuY, x: { grid: { display: false }, ticks: { autoSkip: true, maxRotation: 0 } } } }
  });

  var grafikStok = new Chart(document.getElementById('grafik-stok'), {
    type: 'line',
    data: { labels: [], datasets: [{ label: 'Total stok', data: [], borderColor: NAVY, backgroundColor: 'rgba(37,99,235,.12)', fill: true, tension: .3, pointRadius: 3, pointHoverRadius: 5 }] },
    options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
      plugins: { legend: { display: false }, tooltip: tipTooltip },
      scales: { y: Object.assign({}, sumbuY, { beginAtZero: false }), x: { grid: { display: false }, ticks: { autoSkip: true, maxRotation: 0 } } } }
  });

  var kanvasJenis = document.getElementById('grafik-jenis');
  if (kanvasJenis && data.perJenis.length) {
    new Chart(kanvasJenis, {
      type: 'doughnut',
      data: { labels: data.perJenis.map(function (j) { return j.nama; }),
        datasets: [{ data: data.perJenis.map(function (j) { return j.jumlah; }), backgroundColor: PALET, borderColor: '#fff', borderWidth: 2 }] },
      options: { responsive: true, maintainAspectRatio: false, cutout: '62%',
        plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: function (c) {
          var total = c.dataset.data.reduce(function (a, b) { return a + b; }, 0);
          return ' ' + c.label + ': ' + id(c.parsed) + ' batang (' + (total ? Math.round(c.parsed / total * 100) : 0) + '%)'; } } } } }
    });
  }

  var ket = { harian: '(30 hari terakhir)', mingguan: '(12 minggu terakhir)', bulanan: '(12 bulan terakhir)' };
  var tombol = document.querySelectorAll('#pilih-periode [data-periode]');
  var nomor = 0;

  function muat(periode) {
    var ini = ++nomor;
    tombol.forEach(function (t) { t.classList.toggle('active', t.getAttribute('data-periode') === periode); });
    document.getElementById('ket-periode').textContent = ket[periode];
    fetch(data.urlGrafik + '?periode=' + encodeURIComponent(periode), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
      .then(function (h) {
        if (ini !== nomor) { return; }
        if (!h.ok || !h.body.status) { throw new Error(h.body.message || 'Gagal memuat grafik.'); }
        var d = h.body.data;
        grafikMutasi.data.labels = d.labels; grafikMutasi.data.datasets[0].data = d.masuk; grafikMutasi.data.datasets[1].data = d.keluar; grafikMutasi.update();
        grafikStok.data.labels = d.labels; grafikStok.data.datasets[0].data = d.stok;
        var datar = Math.min.apply(null, d.stok) === Math.max.apply(null, d.stok);
        grafikStok.options.scales.y.min = datar ? 0 : undefined; grafikStok.options.scales.y.suggestedMax = datar ? 10 : undefined;
        grafikStok.update();
        var adaData = d.masuk.concat(d.keluar).some(function (n) { return n > 0; });
        document.getElementById('kosong-mutasi').hidden = adaData;
        grafikMutasi.options.scales.y.suggestedMax = adaData ? undefined : 10; grafikMutasi.update();
      })
      .catch(function (e) {
        if (window.Swal) { Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: e.message, showConfirmButton: false, timer: 4000 }); }
      });
  }

  tombol.forEach(function (t) { t.addEventListener('click', function () { muat(t.getAttribute('data-periode')); }); });
  muat('bulanan');
})();
