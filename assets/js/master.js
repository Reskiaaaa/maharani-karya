/* Form modal + kirim AJAX untuk halaman data master. Tanpa jQuery. */
(function () {
  'use strict';

  function el(sel) { return document.querySelector(sel); }
  // form.elements['length'] adalah jumlah kolom, bukan input bernama length; jadi cari lewat atribut name
  function kolom(form, nama) { return form.querySelector('[name="' + nama + '"]'); }

  // Modal dipindah ke <body> agar tidak tertutup lapisan (stacking context) milik layout
  document.querySelectorAll('.modal').forEach(function (m) { document.body.appendChild(m); });

  function bersihkanGalat(form) {
    form.querySelectorAll('.is-invalid').forEach(function (e) { e.classList.remove('is-invalid'); });
    form.querySelectorAll('[data-galat]').forEach(function (e) { e.textContent = ''; });
  }

  // Buka modal dan isi dari data-isi (JSON)
  document.addEventListener('click', function (e) {
    var tombol = e.target.closest('[data-form-buka]');
    if (!tombol) { return; }
    var modal = el(tombol.getAttribute('data-form-buka'));
    if (!modal) { return; }
    var form = modal.querySelector('form');
    var isi = {};
    try { isi = JSON.parse(tombol.getAttribute('data-isi') || '{}'); } catch (x) { isi = {}; }

    form.reset();
    bersihkanGalat(form);
    Object.keys(isi).forEach(function (k) {
      var input = kolom(form, k);
      if (input && input.type !== 'file') { input.value = isi[k]; }
    });
    modal.querySelector('.modal-title').textContent = tombol.getAttribute('data-judul') || '';
    modal.dispatchEvent(new CustomEvent('isi-form', { detail: { isi: isi, mode: tombol.getAttribute('data-mode') || '' } }));
    window.bootstrap.Modal.getOrCreateInstance(modal).show();
  });

  // Fokus ke kolom pertama saat modal terbuka
  document.addEventListener('shown.bs.modal', function (e) {
    var f = e.target.querySelector('input:not([type=hidden]):not([type=file]):not([disabled]), select:not([disabled])');
    if (f && f.offsetParent !== null) { f.focus(); }
  });

  // Kirim form lewat fetch
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.classList || !form.classList.contains('form-ajax')) { return; }
    e.preventDefault();
    bersihkanGalat(form);

    var kirim = form.querySelector('[type=submit]');
    var teksAwal = kirim.innerHTML;
    kirim.disabled = true;
    kirim.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Menyimpan...';

    function selesai() { kirim.disabled = false; kirim.innerHTML = teksAwal; }
    function toast(ikon, judul) {
      if (window.Swal) { window.Swal.fire({ toast: true, position: 'top-end', icon: ikon, title: judul, showConfirmButton: false, timer: 4000, timerProgressBar: true }); }
    }

    fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
      .then(function (r) {
        return r.json().then(function (j) { return { http: r.status, json: j }; }, function () { return { http: r.status, json: null }; });
      })
      .then(function (h) {
        if (h.json && h.json.status) {
          if (h.json.data && h.json.data.redirect) { window.location.href = h.json.data.redirect; } else { window.location.reload(); }
          return;
        }
        selesai();
        if (h.json && h.json.data && typeof h.json.data === 'object') {
          Object.keys(h.json.data).forEach(function (k) {
            var pesan = form.querySelector('[data-galat="' + k + '"]');
            var input = kolom(form, k);
            if (input) { input.classList.add('is-invalid'); }
            if (pesan) { pesan.textContent = h.json.data[k]; }
          });
          var pertama = form.querySelector('.is-invalid');
          if (pertama) { pertama.focus(); }
        } else if (h.http === 401) {
          toast('warning', 'Sesi berakhir. Silakan login kembali.');
        } else if (h.http === 403 && !h.json) {
          toast('error', 'Permintaan ditolak (token keamanan kedaluwarsa). Muat ulang halaman lalu coba lagi.');
        } else {
          toast('error', (h.json && h.json.message) || ('Terjadi kesalahan di server (kode ' + h.http + '). Lihat application/logs atau hubungi admin.'));
        }
      })
      .catch(function () { selesai(); toast('error', 'Tidak dapat terhubung ke server.'); });
  });

  // Pratinjau volume pada form ukuran
  var u = el('#modal-ukuran');
  if (u) {
    var hitung = function () {
      var n = ['thickness', 'width', 'length'].map(function (k) { return parseFloat(String(u.querySelector('[name=' + k + ']').value).replace(',', '.')); });
      var p = u.querySelector('#u-pratinjau');
      p.textContent = n.every(function (x) { return x > 0; })
        ? 'Volume per batang: ' + (n[0] * n[1] * n[2] / 1000000).toLocaleString('id-ID', { maximumFractionDigits: 6 }) + ' m\u00B3'
        : 'Volume per batang: -';
    };
    u.addEventListener('input', hitung);
    u.addEventListener('isi-form', hitung);
  }
})();
