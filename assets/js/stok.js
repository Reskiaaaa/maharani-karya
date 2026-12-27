/* Halaman Stok Kayu: penyaring, pratinjau foto, dan pratinjau harga per batang. */
(function () {
  'use strict';
  var pengganti = null;

  // ---- Penyaring (sisi browser; data sedikit) ----
  var cari = document.getElementById('cari-stok');
  var jenis = document.getElementById('saring-jenis');
  var status = document.getElementById('saring-status');
  function saring() {
    var k = (cari.value || '').toLowerCase().trim();
    var tampil = 0;
    document.querySelectorAll('.item-stok').forEach(function (it) {
      var ok = (!k || it.dataset.cari.indexOf(k) > -1) && (!jenis.value || it.dataset.jenis === jenis.value) && (!status.value || it.dataset.status === status.value);
      it.classList.toggle('d-none', !ok);
      if (ok) { tampil++; }
    });
    var kosong = document.getElementById('stok-kosong');
    if (kosong) { kosong.classList.toggle('d-none', tampil > 0 || !document.querySelector('.item-stok')); }
  }
  if (cari) { [cari, jenis, status].forEach(function (e) { e.addEventListener('input', saring); }); }

  // ---- Modal form ----
  var modal = document.getElementById('modal-stok');
  if (!modal) { return; }
  var img = document.getElementById('s-foto-img');
  var berkas = document.getElementById('s-foto');
  var harga = document.getElementById('s-harga');
  var infoBatang = document.getElementById('s-harga-batang');
  var pilihUkuran = document.getElementById('s-ukuran');
  var volumeTetap = 0;
  var mode = 'tambah';
  pengganti = img.getAttribute('src');

  function rupiah(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
  function volume() {
    if (mode === 'ubah') { return volumeTetap; }
    var o = pilihUkuran.options[pilihUkuran.selectedIndex];
    return o && o.dataset.volume ? parseFloat(o.dataset.volume) : 0;
  }
  function hitungHarga() {
    if (!harga) { return; }
    var h = parseFloat(String(harga.value).replace(',', '.'));
    var v = volume();
    infoBatang.textContent = (h >= 0 && v > 0) ? 'Harga per batang: ' + rupiah(h * v) + '  (volume ' + v.toLocaleString('id-ID', { maximumFractionDigits: 6 }) + ' m\u00B3)' : 'Harga per batang: -';
  }
  if (harga) { harga.addEventListener('input', hitungHarga); }
  pilihUkuran.addEventListener('change', hitungHarga);

  berkas.addEventListener('change', function () {
    var f = berkas.files && berkas.files[0];
    if (!f) { return; }
    if (f.size > 2097152) { berkas.classList.add('is-invalid'); modal.querySelector('[data-galat=foto]').textContent = 'Ukuran foto maksimal 2 MB.'; berkas.value = ''; return; }
    berkas.classList.remove('is-invalid');
    img.src = URL.createObjectURL(f);
  });

  modal.addEventListener('isi-form', function (e) {
    var isi = e.detail.isi;
    mode = e.detail.mode === 'ubah' ? 'ubah' : 'tambah';
    volumeTetap = parseFloat(isi.volume) || 0;
    var ubah = mode === 'ubah';
    document.getElementById('s-tetap').classList.toggle('d-none', !ubah);
    document.getElementById('s-pilih').classList.toggle('d-none', ubah);
    document.getElementById('s-jenis').disabled = ubah;
    pilihUkuran.disabled = ubah;
    if (ubah) { document.getElementById('s-tetap-teks').textContent = isi.kode + ' \u2014 ' + isi.jenis + ', ' + isi.ukuran; }
    img.src = isi.foto || pengganti;
    var barisHapus = document.getElementById('s-hapus-foto-baris');
    barisHapus.classList.toggle('d-none', !(ubah && isi.foto));
    hitungHarga();
  });
  var hapus = document.getElementById('s-hapus-foto');
  hapus.addEventListener('change', function () { if (hapus.checked) { img.src = pengganti; berkas.value = ''; } });
})();

/* ---- Tambahan Tahap 8 ---- */
(function () {
  'use strict';
  // Buka halaman dengan ?status=menipis (dari lonceng) langsung menyaring daftar
  var st = document.getElementById('saring-status');
  if (st) {
    var p = new URLSearchParams(window.location.search).get('status');
    if (p === 'menipis' || p === 'habis') {
      var o = document.createElement('option'); o.value = 'perhatian'; o.textContent = 'Menipis dan habis'; st.insertBefore(o, st.children[1]); st.value = 'perhatian';
      var saring = function () {
        var tampil = 0;
        document.querySelectorAll('.item-stok').forEach(function (it) {
          var ok = st.value === 'perhatian' ? (it.dataset.status === 'menipis' || it.dataset.status === 'habis') : true;
          if (st.value === 'perhatian') { it.classList.toggle('d-none', !ok); if (ok) { tampil++; } }
        });
      };
      saring();
      st.addEventListener('change', function () { if (st.value !== 'perhatian') { return; } saring(); });
    }
  }

  // Pemeriksa konsistensi
  var tombol = document.getElementById('periksa-stok');
  if (!tombol) { return; }
  tombol.addEventListener('click', function () {
    var awal = tombol.innerHTML; tombol.disabled = true; tombol.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Memeriksa...';
    fetch(tombol.dataset.url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        tombol.disabled = false; tombol.innerHTML = awal;
        var d = j.data || {}, s = d.selisih || [];
        if (!window.Swal) { alert(j.message); return; }
        if (!s.length) {
          window.Swal.fire({ icon: 'success', title: 'Semua stok cocok', text: (d.jumlah_kayu || 0) + ' kayu diperiksa. Jumlah stok sama dengan hasil hitung ulang dari seluruh catatan barang masuk dan keluar.', confirmButtonText: 'Tutup' });
        } else {
          var baris = s.map(function (x) { return '<tr><td>' + x.code + '</td><td class="text-end">' + Number(x.tercatat).toLocaleString('id-ID') + '</td><td class="text-end">' + Number(x.seharusnya).toLocaleString('id-ID') + '</td></tr>'; }).join('');
          window.Swal.fire({ icon: 'warning', title: s.length + ' kayu tidak cocok', width: 560,
            html: '<table class="table table-sm text-start"><thead><tr><th>Kode</th><th class="text-end">Tersimpan</th><th class="text-end">Hasil hitung</th></tr></thead><tbody>' + baris + '</tbody></table><div class="small text-secondary">Hubungi pengembang untuk memeriksa. Data tidak diubah oleh pemeriksaan ini.</div>', confirmButtonText: 'Tutup' });
        }
      })
      .catch(function () { tombol.disabled = false; tombol.innerHTML = awal; if (window.Swal) { window.Swal.fire({ icon: 'error', title: 'Gagal memeriksa', text: 'Coba lagi.' }); } });
  });
})();
