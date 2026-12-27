<?php defined('BASEPATH') OR exit('No direct script access allowed');
$keluar = ($tipe === 'keluar');
$qs = function ($hal) use ($f) { return http_build_query(array_filter(array_merge($f, array('hal' => $hal > 1 ? $hal : '')))); };
?>
<div class="card kayu mb-3">
	<div class="card-body">
		<form method="get" action="<?= site_url($rute) ?>" class="row g-2 align-items-end">
			<div class="col-6 col-md-2"><label class="form-label small mb-1" for="f-dari">Dari tanggal</label><input type="date" class="form-control form-control-sm" id="f-dari" name="dari" value="<?= html_escape($f['dari']) ?>"></div>
			<div class="col-6 col-md-2"><label class="form-label small mb-1" for="f-sampai">Sampai tanggal</label><input type="date" class="form-control form-control-sm" id="f-sampai" name="sampai" value="<?= html_escape($f['sampai']) ?>"></div>
			<div class="col-6 col-md-2"><label class="form-label small mb-1" for="f-status">Status</label>
				<select class="form-select form-select-sm" id="f-status" name="status"><option value="">Semua</option>
					<option value="posted"<?= $f['status'] === 'posted' ? ' selected' : '' ?>>Tercatat</option><option value="cancelled"<?= $f['status'] === 'cancelled' ? ' selected' : '' ?>>Dibatalkan</option></select></div>
			<div class="col-6 col-md-3"><label class="form-label small mb-1" for="f-q">Cari</label><input type="search" class="form-control form-control-sm" id="f-q" name="q" value="<?= html_escape($f['q']) ?>" placeholder="<?= $keluar ? 'Nomor / tujuan / catatan' : 'Nomor / catatan' ?>"></div>
			<div class="col-12 col-md-3 d-flex gap-2">
				<button class="btn btn-outline-primary btn-sm"><i class="bi bi-funnel"></i> Terapkan</button>
				<a class="btn btn-light btn-sm" href="<?= site_url($rute) ?>">Atur ulang</a>
				<?php if ($bisa_catat): ?><a class="btn btn-primary btn-sm ms-auto" href="<?= site_url($rute.'/baru') ?>"><i class="bi bi-plus-lg"></i> Catat <?= html_escape(strtolower($judul)) ?></a><?php endif; ?>
			</div>
		</form>
	</div>
</div>

<div class="card kayu">
	<div class="card-header">Daftar <?= html_escape(strtolower($judul)) ?> <span class="badge text-bg-secondary ms-1"><?= angka($total) ?></span></div>
	<div class="table-responsive">
		<table class="table table-hover align-middle mb-0 tabel-rapi">
			<thead><tr><th>Nomor</th><th>Tanggal</th><?php if ($keluar): ?><th>Tujuan</th><?php endif; ?><th class="text-center">Jenis kayu</th><th class="text-end">Total batang</th><th>Pencatat</th><th>Status</th><th></th></tr></thead>
			<tbody>
			<?php if ( ! $daftar): ?><tr><td colspan="<?= $keluar ? 8 : 7 ?>" class="text-center text-secondary py-4">Belum ada data yang cocok.</td></tr><?php endif; ?>
			<?php foreach ($daftar as $t): $batal = $t['status'] === 'cancelled'; ?>
				<tr class="<?= $batal ? 'text-secondary' : '' ?>">
					<td class="fw-semibold text-nowrap"><a href="<?= site_url($rute.'/detail/'.(int) $t['id']) ?>" class="<?= $batal ? 'text-decoration-line-through' : '' ?>"><?= html_escape($t['transaction_no']) ?></a></td>
					<td class="text-nowrap"><?= tanggal_indo($t['transaction_date']) ?></td>
					<?php if ($keluar): ?><td><?= html_escape($t['destination']) ?></td><?php endif; ?>
					<td class="text-center"><?= angka($t['jumlah_item']) ?></td>
					<td class="text-end fw-semibold"><?= angka($t['total']) ?></td>
					<td><?= html_escape($t['pencatat']) ?></td>
					<td><?= $batal ? '<span class="badge text-bg-danger">Dibatalkan</span>' : '<span class="badge text-bg-success">Tercatat</span>' ?></td>
					<td class="text-end"><a class="btn btn-outline-primary btn-sm" href="<?= site_url($rute.'/detail/'.(int) $t['id']) ?>">Detail</a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php if ($halaman_total > 1): ?>
	<div class="card-footer d-flex justify-content-between align-items-center">
		<span class="small text-secondary">Halaman <?= $halaman ?> dari <?= $halaman_total ?></span>
		<div class="btn-group btn-group-sm">
			<a class="btn btn-outline-secondary<?= $halaman <= 1 ? ' disabled' : '' ?>" href="<?= site_url($rute) ?>?<?= html_escape($qs($halaman - 1)) ?>">&laquo; Sebelumnya</a>
			<a class="btn btn-outline-secondary<?= $halaman >= $halaman_total ? ' disabled' : '' ?>" href="<?= site_url($rute) ?>?<?= html_escape($qs($halaman + 1)) ?>">Berikutnya &raquo;</a>
		</div>
	</div>
	<?php endif; ?>
</div>
