(function () {
  'use strict';
  var tombol = document.getElementById('salin-kunci');
  var isi = document.getElementById('nilai-kunci');
  if (tombol && isi) {
    isi.addEventListener('focus', function () { isi.select(); });
    tombol.addEventListener('click', function () {
      isi.select();
      var ok = function () { tombol.innerHTML = '<i class="bi bi-check2"></i> Tersalin'; };
      if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(isi.value).then(ok); }
      else { try { document.execCommand('copy'); ok(); } catch (e) {} }
    });
  }
  // modal dipindah ke body agar tidak tertutup layout
  var m = document.getElementById('modal-kunci');
  if (m && m.parentNode !== document.body) { document.body.appendChild(m); }
})();
