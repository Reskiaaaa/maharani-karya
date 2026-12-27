<?php defined('BASEPATH') OR exit('No direct script access allowed');
$halaman = max(1, (int) ceil($total / $per));
$tautan = function ($h) use ($query) { return site_url('log-aktivitas').'?'.($query !== '' ? $query.'&' : '').'halaman='.$h; };
?>
<div class="panduan mb-3"><div class="panduan-judul"><i class="bi bi-lightbulb"></i> Untuk apa halaman ini?</div>
<p class="mb-0">Catatan otomatis setiap kejadian penting: login, perubahan stok, transaksi, pembatalan, ekspor laporan, dan pemakaian API Key. Gunanya untuk menelusuri siapa mengubah apa. Catatan tidak bisa diubah atau dihapus dari aplikasi.</p></div>
<div class="card mb-3"><div class="card-body">
	<form method="get" action="<?= site_url('log-aktivitas') ?>" class="row g-2 align-items-end" novalidate>
		<div class="col-6 col-md-3 col-lg-2"><label class="form-label small mb-1" for="g-dari">Dari tanggal</label><input type="date" class="form-control" id="g-dari" name="dari" value="<?= html_escape($f['dari']) ?>"></div>
		<div class="col-6 col-md-3 col-lg-2"><label class="form-label small mb-1" for="g-sampai">Sampai tanggal</label><input type="date" class="form-control" id="g-sampai" name="sampai" value="<?= html_escape($f['sampai']) ?>"></div>
		<div class="col-6 col-md-3 col-lg-2"><label class="form-label small mb-1" for="g-user">Pengguna</label><select class="form-select" id="g-user" name="pengguna"><option value="">Semua</option><?php foreach ($daftar_pengguna as $u): ?><option value="<?= (int) $u['id'] ?>" <?= $f['pengguna'] === (string) $u['id'] ? 'selected' : '' ?>><?= html_escape($u['full_name']) ?></option><?php endforeach; ?></select></div>
		<div class="col-6 col-md-3 col-lg-2"><label class="form-label small mb-1" for="g-modul">Bagian</label><select class="form-select" id="g-modul" name="modul"><option value="">Semua</option><?php foreach ($daftar_modul as $m): ?><option value="<?= html_escape($m) ?>" <?= $f['modul'] === $m ? 'selected' : '' ?>><?= html_escape($m) ?></option><?php endforeach; ?></select></div>
		<div class="col-12 col-md-6 col-lg-3"><label class="form-label small mb-1" for="g-q">Cari kata</label><input class="form-control" id="g-q" name="q" maxlength="60" value="<?= html_escape($f['q']) ?>" placeholder="mis. batal, KMP-001"></div>
		<div class="col-12 col-lg-auto"><button class="btn btn-primary"><i class="bi bi-search"></i> Tampilkan</button></div>
	</form>
	<?php if ($galat): ?><div class="alert alert-danger mt-3 mb-0 py-2 small" role="alert"><?php foreach ($galat as $m): ?><div><?= html_escape($m) ?></div><?php endforeach; ?></div><?php endif; ?>
</div></div>
<?php if ( ! $galat): ?>
<div class="card">
	<div class="card-header">Catatan aktivitas <span class="badge text-bg-secondary ms-1"><?= angka($total) ?></span></div>
	<div class="table-responsive"><table class="table table-hover align-middle mb-0 tabel-rapi">
		<thead><tr><th>Waktu</th><th>Pelaku</th><th>Aksi</th><th>Bagian</th><th>Keterangan</th><th>Alamat IP</th></tr></thead><tbody>
		<?php if ( ! $baris): ?><tr><td colspan="6" class="kosong"><i class="bi bi-inbox"></i><div>Tidak ada catatan sesuai filter.</div></td></tr><?php endif; ?>
		<?php foreach ($baris as $b): ?><tr>
			<td class="text-nowrap"><?= html_escape(tanggal_indo(substr($b['created_at'], 0, 10)).' '.substr($b['created_at'], 11, 8)) ?></td>
			<td><?php if ($b['full_name']): ?><?= html_escape($b['full_name']) ?> <span class="small text-secondary">(<?= html_escape($b['username']) ?>)</span><?php elseif ($b['kunci']): ?><span class="badge text-bg-info">API</span> <?= html_escape($b['kunci']) ?><?php else: ?><span class="text-secondary">Sistem / belum login</span><?php endif; ?></td>
			<td><code><?= html_escape($b['action']) ?></code></td><td><?= html_escape($b['module']) ?></td>
			<td><?= html_escape((string) $b['description']) ?></td><td class="text-nowrap small text-secondary"><?= html_escape($b['ip_address']) ?></td></tr>
		<?php endforeach; ?></tbody></table></div>
	<?php if ($halaman > 1): ?><div class="card-footer d-flex flex-wrap gap-2 align-items-center justify-content-between small">
		<span>Halaman <?= (int) $hal ?> dari <?= (int) $halaman ?></span>
		<span class="btn-group btn-group-sm"><?php if ($hal > 1): ?><a class="btn btn-outline-secondary" href="<?= html_escape($tautan($hal - 1)) ?>">&laquo; Sebelumnya</a><?php endif; ?><?php if ($hal < $halaman): ?><a class="btn btn-outline-secondary" href="<?= html_escape($tautan($hal + 1)) ?>">Berikutnya &raquo;</a><?php endif; ?></span></div><?php endif; ?>
</div>
<?php endif; ?>
