<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= html_escape($lap['judul']) ?> - Maharani Karya</title>
<link rel="stylesheet" href="<?= base_url('assets/css/cetak.css') ?>"></head>
<body>
<div class="bar-cetak"><button type="button" id="btn-cetak">Cetak</button> <button type="button" id="btn-tutup">Tutup</button></div>
<header><h1>Maharani Karya</h1><h2><?= html_escape($lap['judul']) ?></h2><p><?= html_escape($lap['periode']) ?></p></header>
<dl class="ringkas"><?php foreach ($lap['ringkas'] as $k => $v): ?><dt><?= html_escape($k) ?></dt><dd><?= html_escape($v) ?></dd><?php endforeach; ?></dl>
<table><thead><tr><?php foreach ($lap['kolom'] as $k): ?><th class="<?= in_array($k[2], array('int', 'dec', 'rp'), TRUE) ? 'n' : '' ?>"><?= html_escape($k[1]) ?></th><?php endforeach; ?></tr></thead>
<tbody>
<?php if ( ! $lap['baris']): ?><tr><td colspan="<?= count($lap['kolom']) ?>" class="kosong">Tidak ada data pada periode atau filter ini.</td></tr><?php endif; ?>
<?php foreach ($lap['baris'] as $b): ?><tr><?php foreach ($lap['kolom'] as $k): ?><td class="<?= in_array($k[2], array('int', 'dec', 'rp'), TRUE) ? 'n' : '' ?>"><?= html_escape(teks_sel(isset($b[$k[0]]) ? $b[$k[0]] : NULL, $k[2])) ?></td><?php endforeach; ?></tr>
<?php endforeach; ?></tbody>
<?php if ($lap['baris'] && ! empty($lap['total'])): ?><tfoot><tr><?php foreach ($lap['kolom'] as $i => $k): ?><td class="<?= in_array($k[2], array('int', 'dec', 'rp'), TRUE) ? 'n' : '' ?>"><?= $i === 0 ? 'TOTAL' : (isset($lap['total'][$k[0]]) ? html_escape(teks_sel($lap['total'][$k[0]], $k[2])) : '') ?></td><?php endforeach; ?></tr></tfoot><?php endif; ?>
</table>
<footer>Dicetak <?= date('d-m-Y H:i') ?> oleh <?= html_escape($pembuat) ?></footer>
<script src="<?= base_url('assets/js/cetak.js') ?>"></script>
</body></html>
