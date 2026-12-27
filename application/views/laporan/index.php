<?php defined('BASEPATH') OR exit('No direct script access allowed');
$perlu_tgl = $jenis !== 'stok';
$url = function ($fmt) use ($jenis, $query) { return site_url('laporan/unduh/'.$jenis.'/'.$fmt).($query !== '' ? '?'.$query : ''); };
?>
<div class="panduan mb-3">
	<div class="panduan-judul"><i class="bi bi-lightbulb"></i> Cara memakai</div>
	<p class="mb-0">Pilih jenis laporan, atur periode, lalu klik <strong>Tampilkan</strong>. Setelah itu laporan bisa <strong>dicetak</strong>, diunduh sebagai <strong>PDF</strong> atau <strong>Excel</strong>. Barang keluar dihitung sebagai barang terjual, dan transaksi yang dibatalkan tidak ikut dihitung.</p>
</div>

<div class="row g-2 mb-3 pilih-laporan">
<?php foreach ($daftar_jenis as $k => $d): ?>
	<div class="col-6 col-lg">
		<a class="kartu-pilih <?= $k === $jenis ? 'aktif' : '' ?>" href="<?= site_url('laporan?jenis='.$k) ?>" <?= $k === $jenis ? 'aria-current="page"' : '' ?>>
			<i class="bi <?= $d[2] ?>"></i><strong><?= html_escape($d[0]) ?></strong><small><?= html_escape($d[1]) ?></small>
		</a>
	</div>
<?php endforeach; ?>
</div>

<div class="card mb-3">
	<div class="card-body">
		<form method="get" action="<?= site_url('laporan') ?>" class="row g-2 align-items-end" novalidate>
			<input type="hidden" name="jenis" value="<?= html_escape($jenis) ?>">
			<?php if ($perlu_tgl): ?>
			<div class="col-6 col-md-3 col-lg-2"><label class="form-label small mb-1" for="l-dari">Dari tanggal</label><input type="date" class="form-control <?= isset($galat['dari']) ? 'is-invalid' : '' ?>" id="l-dari" name="dari" value="<?= html_escape($f['dari']) ?>"></div>
			<div class="col-6 col-md-3 col-lg-2"><label class="form-label small mb-1" for="l-sampai">Sampai tanggal</label><input type="date" class="form-control <?= isset($galat['sampai']) ? 'is-invalid' : '' ?>" id="l-sampai" name="sampai" value="<?= html_escape($f['sampai']) ?>"></div>
			<div class="col-12 col-md-6 col-lg-auto btn-group-sm cepat" role="group" aria-label="Periode cepat">
				<button type="button" class="btn btn-outline-secondary btn-sm" data-cepat="bulan-ini">Bulan ini</button>
				<button type="button" class="btn btn-outline-secondary btn-sm" data-cepat="bulan-lalu">Bulan lalu</button>
				<button type="button" class="btn btn-outline-secondary btn-sm" data-cepat="tahun-ini">Tahun ini</button>
			</div>
			<?php endif; ?>
			<div class="col-6 col-md-3 col-lg-2"><label class="form-label small mb-1" for="l-kayu">Jenis kayu</label>
				<select class="form-select" id="l-kayu" name="jenis_kayu"><option value="">Semua</option>
				<?php foreach ($jenis_kayu as $j): ?><option value="<?= (int) $j['id'] ?>" <?= (string) $f['jenis_kayu'] === (string) $j['id'] ? 'selected' : '' ?>><?= html_escape($j['name']) ?></option><?php endforeach; ?></select></div>
			<?php if ($jenis === 'stok'): ?>
			<div class="col-6 col-md-3 col-lg-2"><label class="form-label small mb-1" for="l-status">Status stok</label>
				<select class="form-select" id="l-status" name="status"><option value="">Semua</option>
				<?php foreach (array('tersedia' => 'Tersedia', 'menipis' => 'Menipis', 'habis' => 'Habis') as $v => $t): ?><option value="<?= $v ?>" <?= $f['status'] === $v ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
			<?php endif; ?>
			<?php if ($jenis === 'ringkasan'): ?>
			<div class="col-6 col-md-3 col-lg-2"><label class="form-label small mb-1" for="l-per">Dikelompokkan</label>
				<select class="form-select" id="l-per" name="per"><option value="harian" <?= $f['per'] === 'harian' ? 'selected' : '' ?>>Per hari</option><option value="bulanan" <?= $f['per'] === 'bulanan' ? 'selected' : '' ?>>Per bulan</option></select></div>
			<?php endif; ?>
			<div class="col-12 col-lg-auto"><button class="btn btn-primary"><i class="bi bi-search"></i> Tampilkan</button></div>
		</form>
		<?php if ($galat): ?><div class="alert alert-danger mt-3 mb-0 py-2 small" role="alert"><?php foreach ($galat as $m): ?><div><?= html_escape($m) ?></div><?php endforeach; ?></div><?php endif; ?>
	</div>
</div>

<?php if ($lap): ?>
<div class="card">
	<div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
		<div><span class="fw-semibold"><?= html_escape($lap['judul']) ?></span><div class="small text-secondary"><?= html_escape($lap['periode']) ?></div></div>
		<?php if ($boleh_ekspor): ?>
		<div class="d-flex flex-wrap gap-1">
			<a class="btn btn-outline-secondary btn-sm" href="<?= html_escape($url('cetak')) ?>" target="_blank" rel="noopener"><i class="bi bi-printer"></i> Cetak</a>
			<a class="btn btn-outline-danger btn-sm" href="<?= html_escape($url('pdf')) ?>" target="_blank" rel="noopener"><i class="bi bi-filetype-pdf"></i> PDF</a>
			<a class="btn btn-outline-success btn-sm" href="<?= html_escape($url('xlsx')) ?>"><i class="bi bi-file-earmark-excel"></i> Excel</a>
		</div>
		<?php endif; ?>
	</div>
	<div class="card-body border-bottom py-2">
		<div class="row g-2 ringkas-lap">
		<?php foreach ($lap['ringkas'] as $k => $v): ?><div class="col-6 col-md-auto"><div class="small text-secondary"><?= html_escape($k) ?></div><div class="fw-bold"><?= html_escape($v) ?></div></div><?php endforeach; ?>
		</div>
	</div>
	<div class="table-responsive">
		<table class="table table-hover align-middle mb-0 tabel-rapi tabel-laporan">
			<thead><tr><?php foreach ($lap['kolom'] as $k): ?><th class="<?= in_array($k[2], array('int', 'dec', 'rp'), TRUE) ? 'text-end' : '' ?>"><?= html_escape($k[1]) ?></th><?php endforeach; ?></tr></thead>
			<tbody>
			<?php if ( ! $lap['baris']): ?><tr><td colspan="<?= count($lap['kolom']) ?>" class="kosong"><i class="bi bi-inbox"></i><div>Tidak ada data pada periode atau filter ini.</div></td></tr><?php endif; ?>
			<?php foreach ($lap['baris'] as $b): ?>
				<tr><?php foreach ($lap['kolom'] as $k): $v = isset($b[$k[0]]) ? $b[$k[0]] : NULL; ?>
					<td class="<?= in_array($k[2], array('int', 'dec', 'rp'), TRUE) ? 'text-end' : '' ?>"><?php if ($k[2] === 'status' && $v) { echo lencana_stok($v); } else { echo html_escape(teks_sel($v, $k[2])); } ?></td>
				<?php endforeach; ?></tr>
			<?php endforeach; ?>
			</tbody>
			<?php if ($lap['baris'] && ! empty($lap['total']) && ! $dipotong): ?>
			<tfoot><tr class="fw-bold"><?php foreach ($lap['kolom'] as $i => $k): ?><td class="<?= in_array($k[2], array('int', 'dec', 'rp'), TRUE) ? 'text-end' : '' ?>"><?= $i === 0 ? 'TOTAL' : (isset($lap['total'][$k[0]]) ? html_escape(teks_sel($lap['total'][$k[0]], $k[2])) : '') ?></td><?php endforeach; ?></tr></tfoot>
			<?php endif; ?>
		</table>
	</div>
	<?php if ($dipotong): ?><div class="card-footer small text-secondary">Menampilkan 300 baris pertama dari <?= angka($dipotong) ?> baris. Gunakan PDF atau Excel untuk data lengkap.</div><?php endif; ?>
</div>
<?php endif; ?>
