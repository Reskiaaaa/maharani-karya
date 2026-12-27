/* Form barang masuk / keluar: baris kayu dinamis, total, dan cek stok sisi browser (server tetap memeriksa ulang). */
(function () {
  'use strict';
  var form = document.getElementById('form-transaksi');
  if (!form) { return; }
  var keluar = form.dataset.tipe === 'keluar';
  var wadah = document.getElementById('baris-kayu');
  var tpl = document.getElementById('tpl-baris');
  var total = document.getElementById('total-batang');
  var fmt = function (n) { return Number(n).toLocaleString('id-ID'); };

  function baris() { return Array.prototype.slice.call(wadah.querySelectorAll('.baris-kayu')); }

  function segarkan() {
    var dipakai = {};
    baris().forEach(function (b) { var v = b.querySelector('.pilih-kayu').value; if (v) { dipakai[v] = true; } });
    var jumlahTotal = 0;
    baris().forEach(function (b) {
      var sel = b.querySelector('.pilih-kayu'), isi = b.querySelector('.jumlah-kayu'), tip = b.querySelector('.petunjuk-baris');
      // kayu yang sudah dipilih di baris lain tidak bisa dipilih lagi
      Array.prototype.forEach.call(sel.options, function (o) { o.disabled = !!(o.value && dipakai[o.value] && o.value !== sel.value); });
      var n = parseInt(String(isi.value).replace(/\D/g, ''), 10) || 0;
      jumlahTotal += n;
      tip.textContent = ''; tip.className = 'petunjuk-baris small mt-1'; isi.classList.remove('is-invalid');
      if (sel.value) {
        var stok = parseInt(sel.options[sel.selectedIndex].dataset.stok, 10) || 0;
        if (keluar) {
          if (n > stok) { tip.textContent = 'Melebihi stok (' + fmt(stok) + ' batang tersedia).'; tip.classList.add('text-danger'); isi.classList.add('is-invalid'); }
          else { tip.textContent = 'Stok tersedia ' + fmt(stok) + ' batang' + (n ? ' \u2192 sisa ' + fmt(stok - n) : '') + '.'; tip.classList.add('text-secondary'); }
        } else {
          tip.textContent = 'Stok sekarang ' + fmt(stok) + ' batang' + (n ? ' \u2192 menjadi ' + fmt(stok + n) : '') + '.'; tip.classList.add('text-secondary');
        }
      }
    });
    total.textContent = fmt(jumlahTotal);
  }

  function tambah(fokus) {
    wadah.appendChild(tpl.content.cloneNode(true));
    var b = baris().pop();
    if (fokus) { b.querySelector('.pilih-kayu').focus(); }
    segarkan();
  }

  document.getElementById('tambah-baris').addEventListener('click', function () {
    if (baris().length >= 50) { return; }
    tambah(true);
  });
  wadah.addEventListener('click', function (e) {
    var h = e.target.closest('.hapus-baris'); if (!h) { return; }
    h.closest('.baris-kayu').remove();
    if (!baris().length) { tambah(false); }
    segarkan();
  });
  wadah.addEventListener('input', segarkan);
  wadah.addEventListener('change', segarkan);
  // Enter di kolom jumlah pada baris terakhir menambah baris baru (cepat untuk input banyak)
  wadah.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && e.target.classList.contains('jumlah-kayu')) {
      e.preventDefault();
      var semua = baris(), b = e.target.closest('.baris-kayu');
      if (b === semua[semua.length - 1] && semua.length < 50) { tambah(true); } else { var i = semua.indexOf(b); semua[i + 1].querySelector('.pilih-kayu').focus(); }
    }
  });

  // Nomor baris untuk pesan galat dari server (baris_0, baris_1, ...)
  form.addEventListener('submit', function () {
    baris().forEach(function (b, i) { var g = b.querySelector('.galat-baris'); g.setAttribute('data-galat', 'baris_' + i); g.textContent = ''; });
  }, true);

  tambah(false);
})();
