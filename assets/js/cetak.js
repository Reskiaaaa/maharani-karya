(function () {
  'use strict';
  var c = document.getElementById('btn-cetak'), t = document.getElementById('btn-tutup');
  if (c) { c.addEventListener('click', function () { window.print(); }); }
  if (t) { t.addEventListener('click', function () { window.close(); }); }
  window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });
})();
