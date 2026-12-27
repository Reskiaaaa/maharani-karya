/* Skrip umum aplikasi (tanpa jQuery). Aman dimuat di halaman login maupun dashboard. */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    // Notifikasi dari server (flashdata) sebagai toast
    var flash = window.APP_FLASH || {};
    if (window.Swal) {
      var toast = window.Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3500, timerProgressBar: true });
      if (flash.sukses) { toast.fire({ icon: 'success', title: flash.sukses }); }
      if (flash.galat) { toast.fire({ icon: 'error', title: flash.galat }); }
    }
  });

  // Tampilkan / sembunyikan kata sandi
  document.addEventListener('click', function (e) {
    var tombol = e.target.closest('[data-lihat-sandi]');
    if (!tombol) { return; }
    var input = document.querySelector(tombol.getAttribute('data-lihat-sandi'));
    if (!input) { return; }
    var tampil = input.type === 'password';
    input.type = tampil ? 'text' : 'password';
    tombol.querySelector('i').className = tampil ? 'bi bi-eye-slash' : 'bi bi-eye';
  });

  // Menu yang halamannya belum dibuat
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[data-segera]');
    if (!a) { return; }
    e.preventDefault();
    if (window.Swal) {
      window.Swal.fire({ icon: 'info', title: a.getAttribute('data-segera'), text: 'Halaman ini dibuat pada tahap pengembangan berikutnya.', confirmButtonText: 'Mengerti', confirmButtonColor: '#2563eb' });
    }
  });

  // Konfirmasi sebelum form dikirim: <form data-konfirmasi="Keluar dari aplikasi?" data-konfirmasi-tombol="Ya, keluar">
  document.addEventListener('submit', function (e) {
    var form = e.target;
    var pesan = form.getAttribute && form.getAttribute('data-konfirmasi');
    if (!pesan || form.dataset.sudahKonfirmasi === '1' || !window.Swal) { return; }
    e.preventDefault();
    window.Swal.fire({
      icon: form.getAttribute('data-konfirmasi-ikon') || 'question',
      title: pesan,
      showCancelButton: true,
      confirmButtonText: form.getAttribute('data-konfirmasi-tombol') || 'Ya',
      cancelButtonText: 'Batal',
      confirmButtonColor: '#2563eb',
      reverseButtons: true
    }).then(function (hasil) {
      if (hasil.isConfirmed) { form.dataset.sudahKonfirmasi = '1'; form.submit(); }
    });
  });
})();
