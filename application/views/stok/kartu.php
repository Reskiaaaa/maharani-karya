<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="card kayu mb-3">
	<div class="card-body">
		<div class="row g-3 align-items-center">
			<div class="col-auto"><img src="<?= html_escape(foto_kayu_url($k['image'])) ?>" alt="Foto <?= html_escape($k['wood_type'].' '.$k['size_label']) ?>" class="kartu-foto"></div>
			<div class="col">
				<div class="d-flex flex-wrap align-items-center gap-2"><span class="kode-lencana"><?= html_escape($k['code']) ?></span>
					<?= $k['is_active'] ? lencana_stok($k['stock_status']) : '<span class="badge text-bg-secondary">Nonaktif</span>' ?></div>
				<div class="fs-4 fw-bold mt-1"><?= html_escape($k['wood_type']) ?>, <?= html_escape($k['size_label']) ?></div>
				<?php if ($k['price_per_m3'] !== NULL): ?><div class="small text-secondary">Harga per kubik <strong><?= rupiah($k['price_per_m3']) ?></strong> &middot; per batang <strong><?= rupiah($k['price_per_piece']) ?></strong></div><?php endif; ?>
			</div>
			<div class="col-12 col-md-auto text-md-end">
				<div class="text-secondary small">Stok sekarang</div>
				<div class="stok-besar"><?= angka($k['quantity']) ?> <small><?= html_escape($k['unit']) ?></small></div>
				<div class="small text-secondary">Batas menipis: <?= angka($k['min_stock']) ?></div>
			</div>
		</div>
		<div class="mt-3">
			<?php if ($cocok): ?>
			<div class="alert alert-success py-2 mb-0 small"><i class="bi bi-shield-check"></i> <strong>Saldo cocok.</strong> Jumlah stok sama dengan hasil hitung ulang dari seluruh catatan barang masuk dan keluar.</div>
			<?php else: ?>
			<div class="alert alert-danger py-2 mb-0 small"><i class="bi bi-exclamation-triangle"></i> <strong>Saldo tidak cocok.</strong> Stok tersimpan <?= angka($k['quantity']) ?>, tetapi hasil hitung dari transaksi <?= angka($hitung) ?>. Hubungi Admin/pengembang untuk memeriksa data.</div>
			<?php endif; ?>
		</div>
	</div>
</div>

<div class="card kayu mb-3">
	<div class="card-body">
		<form method="get" class="row g-2 align-items-end">
			<div class="col-6 col-md-3"><label class="form-label small mb-1" for="k-dari">Dari tanggal</label><input type="date" class="form-control form-control-sm" id="k-dari" name="dari" value="<?= html_escape($dari) ?>"></div>
			<div class="col-6 col-md-3"><label class="form-label small mb-1" for="k-sampai">Sampai tanggal</label><input type="date" class="form-control form-control-sm" id="k-sampai" name="sampai" value="<?= html_escape($sampai) ?>"></div>
			<div class="col-12 col-md-6 d-flex gap-2">
				<button class="btn btn-outline-primary btn-sm"><i class="bi bi-funnel"></i> Terapkan</button>
				<a class="btn btn-light btn-sm" href="<?= site_url('stok/kartu/'.(int) $k['id']) ?>">Atur ulang</a>
				<a class="btn btn-light btn-sm ms-auto" href="<?= site_url('stok') ?>"><i class="bi bi-arrow-left"></i> Kembali ke Stok Kayu</a>
			</div>
		</form>
	</div>
</div>

<div class="row g-3 mb-3">
	<div class="col-4"><div class="mini-stat"><span>Masuk</span><strong class="text-success">+<?= angka($tot_masuk) ?></strong></div></div>
	<div class="col-4"><div class="mini-stat"><span>Keluar</span><strong class="text-danger">-<?= angka($tot_keluar) ?></strong></div></div>
	<div class="col-4"><div class="mini-stat"><span><?= $dari !== '' ? 'Saldo awal periode' : 'Transaksi dibatalkan' ?></span><strong><?= $dari !== '' ? angka($awal) : angka($dibatalkan) ?></strong></div></div>
</div>

<div class="card kayu">
	<div class="card-header">Riwayat pergerakan <span class="text-secondary small fw-normal">(terbaru di atas)</span></div>
	<div class="table-responsive">
		<table class="table table-hover align-middle mb-0 tabel-rapi">
			<thead><tr><th>Tanggal</th><th>Nomor</th><th>Keterangan</th><th class="text-end">Masuk</th><th class="text-end">Keluar</th><th class="text-end">Saldo<span class="bantuan" title="Jumlah stok setelah transaksi itu, dihitung menurut urutan tanggal transaksi">?</span></th></tr></thead>
			<tbody>
			<?php if ( ! $baris): ?><tr><td colspan="6" class="text-center text-secondary py-4">Belum ada pergerakan pada periode ini.</td></tr><?php endif; ?>
			<?php foreach ($baris as $r): $batal = $r['status'] !== 'posted'; $masuk = $r['tipe'] === 'masuk';
				$bisa = $masuk ? $lihat_masuk : $lihat_keluar; $url = site_url(($masuk ? 'barang-masuk' : 'barang-keluar').'/detail/'.(int) $r['trx_id']); ?>
				<tr class="<?= $batal ? 'text-secondary' : '' ?>">
					<td class="text-nowrap"><?= tanggal_indo($r['tgl']) ?></td>
					<td class="text-nowrap"><?php if ($bisa): ?><a href="<?= $url ?>" class="<?= $batal ? 'text-decoration-line-through' : '' ?>"><?= html_escape($r['no']) ?></a><?php else: ?><?= html_escape($r['no']) ?><?php endif; ?></td>
					<td><?php if ($batal): ?><span class="badge text-bg-danger">Dibatalkan</span> <?php endif; ?><?= $masuk ? 'Barang masuk' : 'Terjual ke '.html_escape($r['tujuan']) ?><?php if ($r['note']): ?><div class="small text-secondary"><?= html_escape($r['note']) ?></div><?php endif; ?></td>
					<td class="text-end <?= $batal ? 'text-decoration-line-through' : 'text-success fw-semibold' ?>"><?= $masuk ? '+'.angka($r['jml']) : '' ?></td>
					<td class="text-end <?= $batal ? 'text-decoration-line-through' : 'text-danger fw-semibold' ?>"><?= ! $masuk ? '-'.angka($r['jml']) : '' ?></td>
					<td class="text-end fw-bold <?= $r['saldo'] < 0 ? 'text-danger' : '' ?>"><?= $batal ? '<span class="text-secondary fw-normal">tidak berpengaruh</span>' : angka($r['saldo']) ?></td>
				</tr>
			<?php endforeach; ?>
			<?php if ($dari !== ''): ?><tr class="table-light"><td colspan="5" class="text-end fw-semibold">Saldo awal sebelum <?= tanggal_indo($dari) ?></td><td class="text-end fw-bold"><?= angka($awal) ?></td></tr><?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
