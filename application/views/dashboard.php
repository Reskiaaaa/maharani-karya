<?php defined('BASEPATH') OR exit('No direct script access allowed');
$nama = current_user()['full_name'];
function kartu_stat($ikon, $warna, $angka, $label, $catatan = '')
{ ?>
	<div class="col-12 col-sm-6 col-xl-3"><div class="kartu-stat">
		<div class="ikon ikon-<?= $warna ?>"><i class="bi <?= $ikon ?>"></i></div>
		<div><div class="angka" data-hitung="<?= (int) $angka ?>"><?= angka($angka) ?></div>
			<div class="label"><?= html_escape($label) ?></div>
			<?php if ($catatan !== ''): ?><div class="catatan"><?= $catatan ?></div><?php endif; ?>
		</div>
	</div></div>
<?php } ?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
	<div><h5 class="fw-bold mb-0 text-white">Selamat datang, <?= html_escape($nama) ?></h5>
		<div class="text-white opacity-8">Ringkasan persediaan kayu gudang per <?= tanggal_indo(date('Y-m-d')) ?></div></div>
</div>

<div class="row g-3 mb-3">
	<?php kartu_stat('bi-tree', 'hijau', $stok['jenis'], 'Jenis Kayu');
	kartu_stat('bi-rulers', 'biru', $stok['variasi'], 'Item Kayu', 'kombinasi jenis dan ukuran');
	kartu_stat('bi-boxes', 'kayu', $stok['total'], 'Total Stok Tersedia', 'batang di gudang');
	kartu_stat('bi-exclamation-triangle', $stok['menipis'] + $stok['habis'] > 0 ? 'kuning' : 'abu', $stok['menipis'] + $stok['habis'], 'Stok Hampir Habis',
		$stok['menipis'].' menipis, '.$stok['habis'].' habis'); ?>
</div>
<div class="row g-3 mb-4">
	<?php if ($tampil_masuk) { kartu_stat('bi-box-arrow-in-down', 'biru', $pergerakan['masuk']['total'], 'Total Barang Masuk', 'bulan ini: '.angka($pergerakan['masuk']['bulan']).' batang'); }
	if ($tampil_keluar) { kartu_stat('bi-box-arrow-up', 'kayu', $pergerakan['keluar']['total'], 'Total Barang Keluar (Terjual)', 'bulan ini: '.angka($pergerakan['keluar']['bulan']).' batang'); }
	if ($pengguna_aktif !== NULL) { kartu_stat('bi-people', 'abu', $pengguna_aktif, 'Pengguna Aktif'); }
	if ($api_aktif !== NULL) { kartu_stat('bi-key', 'abu', $api_aktif, 'API Key Aktif'); } ?>
</div>

<?php if ($grafik): ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
	<h5 class="fw-bold mb-2 mb-sm-0">Grafik</h5>
	<div class="btn-group btn-group-sm" role="group" aria-label="Pilih periode grafik" id="pilih-periode">
		<button type="button" class="btn btn-outline-primary" data-periode="harian">Harian</button>
		<button type="button" class="btn btn-outline-primary" data-periode="mingguan">Mingguan</button>
		<button type="button" class="btn btn-outline-primary active" data-periode="bulanan">Bulanan</button>
	</div>
</div>
<div class="row g-3 mb-3">
	<div class="col-lg-8"><div class="card kayu h-100">
		<div class="card-header">Barang masuk dan keluar (terjual) <span class="text-secondary fw-normal" id="ket-periode"></span></div>
		<div class="card-body"><div class="kotak-grafik"><canvas id="grafik-mutasi" role="img" aria-label="Grafik batang barang masuk dan keluar per periode"></canvas><div class="catatan-kosong" id="kosong-mutasi" hidden>Belum ada transaksi pada periode ini.</div></div></div>
	</div></div>
	<div class="col-lg-4"><div class="card kayu h-100">
		<div class="card-header">Persediaan per jenis kayu</div>
		<div class="card-body">
			<?php if ($per_jenis): ?><div class="kotak-grafik"><canvas id="grafik-jenis" role="img" aria-label="Grafik donat persediaan per jenis kayu"></canvas></div>
			<?php else: ?><div class="kosong">Belum ada stok di gudang.</div><?php endif; ?>
		</div>
	</div></div>
</div>
<div class="row g-3 mb-4"><div class="col-12"><div class="card kayu">
	<div class="card-header">Pergerakan stok total <span class="text-secondary fw-normal">(jumlah batang di akhir tiap periode)</span></div>
	<div class="card-body"><div class="kotak-grafik pendek"><canvas id="grafik-stok" role="img" aria-label="Grafik garis total stok di akhir tiap periode"></canvas></div></div>
</div></div></div>
<?php endif; ?>

<div class="row g-3 mb-3">
	<?php if ($tampil_stok = can('stocks.view')): ?>
	<div class="col-lg-6"><div class="card kayu h-100">
		<div class="card-header">Stok hampir habis</div>
		<div class="card-body p-0">
		<?php if ($menipis): ?>
			<div class="table-responsive"><table class="table table-borderless mb-0 tabel-rapi">
				<thead><tr><th>Kode</th><th>Barang</th><th class="angka-kanan">Stok</th><th>Status</th></tr></thead>
				<tbody><?php foreach ($menipis as $b): ?>
					<tr><td><?= html_escape($b['code']) ?></td>
						<td><?= html_escape($b['wood_type']) ?> <span class="text-secondary"><?= html_escape($b['size_label']) ?></span></td>
						<td class="angka-kanan"><?= angka($b['quantity']) ?></td><td><?= lencana_stok($b['stock_status']) ?></td></tr>
				<?php endforeach; ?></tbody></table></div>
		<?php else: ?><div class="kosong"><div><i class="bi bi-check-circle text-success fs-2"></i><div class="mt-2">Semua stok masih aman.</div></div></div><?php endif; ?>
		</div>
	</div></div>
	<?php endif; ?>

	<?php if ($tampil_masuk OR $tampil_keluar): ?>
	<div class="col-lg-6"><div class="card kayu h-100">
		<div class="card-header">Transaksi terbaru</div>
		<div class="card-body p-0">
		<?php if ($terbaru): ?>
			<div class="table-responsive"><table class="table table-borderless mb-0 tabel-rapi">
				<thead><tr><th>Tanggal</th><th>Barang</th><th class="angka-kanan">Jumlah</th><th>Jenis</th></tr></thead>
				<tbody><?php foreach ($terbaru as $t): ?>
					<tr><td class="text-nowrap"><?= tanggal_indo($t['transaction_date']) ?></td>
						<td><?= html_escape($t['wood_type']) ?> <span class="text-secondary"><?= html_escape($t['size_label']) ?></span>
							<div class="text-secondary small"><?= html_escape($t['transaction_no']) ?> &middot; <?= html_escape($t['petugas']) ?></div></td>
						<td class="angka-kanan"><?= angka($t['quantity']) ?></td>
						<td><?= $t['movement_type'] === 'masuk' ? '<span class="badge text-bg-primary">Masuk</span>' : '<span class="badge text-bg-secondary">Keluar</span>' ?></td></tr>
				<?php endforeach; ?></tbody></table></div>
		<?php else: ?><div class="kosong">Belum ada transaksi.</div><?php endif; ?>
		</div>
	</div></div>
	<?php endif; ?>
</div>

<?php if ($harga !== NULL): $nilai_total = 0; foreach ($harga as $h) { $nilai_total += (float) $h['nilai']; } ?>
<div class="card kayu mb-3">
	<div class="card-header d-flex flex-wrap justify-content-between">
		<span>Harga kayu dan nilai persediaan</span>
		<span class="text-secondary fw-normal">Nilai persediaan: <strong class="text-body"><?= rupiah($nilai_total) ?></strong></span>
	</div>
	<div class="card-body p-0"><div class="table-responsive"><table class="table table-borderless mb-0 tabel-rapi">
		<thead><tr><th>Kode</th><th>Barang</th><th class="angka-kanan">Harga per m&sup3;</th><th class="angka-kanan">Harga per batang</th><th class="angka-kanan">Stok</th><th class="angka-kanan">Nilai stok</th></tr></thead>
		<tbody><?php foreach ($harga as $h): ?>
			<tr><td><?= html_escape($h['code']) ?></td>
				<td><?= html_escape($h['wood_type']) ?> <span class="text-secondary"><?= html_escape($h['size_label']) ?></span></td>
				<?php if ($h['price_per_m3'] === NULL): ?><td class="angka-kanan text-secondary" colspan="2">Belum diatur</td>
				<?php else: ?><td class="angka-kanan"><?= rupiah($h['price_per_m3']) ?></td><td class="angka-kanan"><?= rupiah($h['price_per_piece']) ?></td><?php endif; ?>
				<td class="angka-kanan"><?= angka($h['quantity']) ?></td>
				<td class="angka-kanan"><?= $h['nilai'] === NULL ? '-' : rupiah($h['nilai']) ?></td></tr>
		<?php endforeach; ?></tbody></table></div></div>
</div>
<?php endif; ?>

<?php if ($aktivitas !== NULL): ?>
<div class="card kayu mb-3">
	<div class="card-header">Aktivitas pengguna terbaru</div>
	<div class="card-body p-0">
	<?php if ($aktivitas): ?><div class="table-responsive"><table class="table table-borderless mb-0 tabel-rapi">
		<thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Keterangan</th></tr></thead>
		<tbody><?php foreach ($aktivitas as $a): ?>
			<tr><td class="text-nowrap"><?= html_escape(date('j', strtotime($a['created_at'])).' '.bulan_singkat(date('n', strtotime($a['created_at']))).' '.date('H:i', strtotime($a['created_at']))) ?></td>
				<td><?= html_escape($a['full_name'] ?: '-') ?></td>
				<td><span class="badge text-bg-light border"><?= html_escape($a['action']) ?></span></td>
				<td class="text-secondary"><?= html_escape((string) $a['description']) ?></td></tr>
		<?php endforeach; ?></tbody></table></div>
	<?php else: ?><div class="kosong">Belum ada aktivitas.</div><?php endif; ?>
	</div>
</div>
<?php endif; ?>

<script type="application/json" id="data-dashboard"><?= json_encode(array(
	'urlGrafik' => site_url('dashboard/grafik'),
	'perJenis'  => array_map(function ($j) { return array('nama' => $j['nama'], 'jumlah' => (int) $j['jumlah']); }, $per_jenis),
), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
