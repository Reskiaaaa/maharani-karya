(function () {
  'use strict';
  function iso(d) { var m = d.getMonth() + 1, g = d.getDate(); return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (g < 10 ? '0' : '') + g; }
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-cepat]') : null;
    if (!b) { return; }
    var dari = document.getElementById('l-dari'), sampai = document.getElementById('l-sampai');
    if (!dari || !sampai) { return; }
    var n = new Date(), y = n.getFullYear(), m = n.getMonth(), k = b.getAttribute('data-cepat');
    if (k === 'bulan-ini') { dari.value = iso(new Date(y, m, 1)); sampai.value = iso(n); }
    else if (k === 'bulan-lalu') { dari.value = iso(new Date(y, m - 1, 1)); sampai.value = iso(new Date(y, m, 0)); }
    else if (k === 'tahun-ini') { dari.value = iso(new Date(y, 0, 1)); sampai.value = iso(n); }
    dari.form.submit();
  });
})();
