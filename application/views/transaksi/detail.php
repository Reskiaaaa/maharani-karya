<?php defined('BASEPATH') OR exit('No direct script access allowed');
$keluar = ($tipe === 'keluar'); $batal = $t['status'] === 'cancelled'; $total = 0;
foreach ($t['items'] as $i) { $total += (int) $i['jumlah']; }
?>
<?php if ($batal): ?>
<div class="alert alert-danger d-flex gap-2" role="alert"><i class="bi bi-x-octagon fs-4"></i>
	<div><strong>Transaksi ini dibatalkan</strong> oleh <?= html_escape($t['pembatal']) ?> pada <?= tanggal_indo($t['cancelled_at']) ?>, <?= date('H:i', strtotime($t['cancelled_at'])) ?>.<br>Alasan: <?= html_escape($t['cancel_reason']) ?>.
	Stok sudah dikembalikan dan transaksi ini tidak dihitung di dashboard.</div></div>
<?php endif; ?>

<div class="row g-3">
	<div class="col-lg-4">
		<div class="card kayu"><div class="card-header">Keterangan</div>
			<div class="card-body">
				<dl class="row mb-0 small-dl">
					<dt class="col-5">Nomor</dt><dd class="col-7 fw-semibold"><?= html_escape($t['transaction_no']) ?></dd>
					<dt class="col-5">Tanggal</dt><dd class="col-7"><?= tanggal_indo($t['transaction_date']) ?></dd>
					<?php if ($keluar): ?><dt class="col-5">Tujuan</dt><dd class="col-7"><?= html_escape($t['destination']) ?></dd><?php endif; ?>
					<dt class="col-5">Dicatat oleh</dt><dd class="col-7"><?= html_escape($t['pencatat']) ?><br><span class="text-secondary small"><?= tanggal_indo($t['created_at']) ?>, <?= date('H:i', strtotime($t['created_at'])) ?></span></dd>
					<dt class="col-5">Catatan</dt><dd class="col-7"><?= $t['note'] ? html_escape($t['note']) : '<span class="text-secondary">-</span>' ?></dd>
					<dt class="col-5">Status</dt><dd class="col-7 mb-0"><?= $batal ? '<span class="badge text-bg-danger">Dibatalkan</span>' : '<span class="badge text-bg-success">Tercatat</span>' ?></dd>
				</dl>
			</div>
			<div class="card-footer d-flex gap-2 flex-wrap">
				<a href="<?= site_url($rute) ?>" class="btn btn-light btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
				<button type="button" class="btn btn-light btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
				<?php if ($bisa_batal && ! $batal): ?><button type="button" class="btn btn-outline-danger btn-sm ms-auto" data-bs-toggle="modal" data-bs-target="#modal-batal"><i class="bi bi-x-circle"></i> Batalkan</button><?php endif; ?>
			</div>
		</div>
	</div>
	<div class="col-lg-8">
		<div class="card kayu"><div class="card-header">Kayu <?= $keluar ? 'yang keluar' : 'yang masuk' ?></div>
			<div class="table-responsive">
				<table class="table align-middle mb-0 tabel-rapi">
					<thead><tr><th>Kode</th><th>Kayu</th><th class="text-end">Jumlah</th></tr></thead>
					<tbody>
					<?php foreach ($t['items'] as $i): ?>
						<tr><td class="fw-semibold"><?= html_escape($i['code']) ?></td><td><?= html_escape($i['wood_type']) ?>, <?= html_escape($i['size_label']) ?></td><td class="text-end"><?= angka($i['jumlah']) ?> <?= html_escape($i['unit']) ?></td></tr>
					<?php endforeach; ?>
					</tbody>
					<tfoot><tr><th colspan="2" class="text-end">Total</th><th class="text-end"><?= angka($total) ?> batang</th></tr></tfoot>
				</table>
			</div>
		</div>
	</div>
</div>

<?php if ($bisa_batal && ! $batal): ?>
<div class="modal fade" id="modal-batal" tabindex="-1" aria-labelledby="judul-modal-batal" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<?= form_open($rute.'/batal/'.(int) $t['id'], array('class' => 'modal-content')) ?>
			<div class="modal-header"><h5 class="modal-title" id="judul-modal-batal">Batalkan <?= html_escape($t['transaction_no']) ?>?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
			<div class="modal-body">
				<p class="small text-secondary"><?= $keluar ? 'Stok akan dikembalikan (bertambah) sesuai rincian.' : 'Stok akan dikurangi sesuai rincian. Pembatalan ditolak bila stok sekarang tidak cukup.' ?> Transaksi tidak dihapus, hanya ditandai dibatalkan.</p>
				<label class="form-label fw-semibold" for="b-alasan">Alasan pembatalan</label>
				<textarea class="form-control" id="b-alasan" name="alasan" rows="2" maxlength="255" required></textarea>
			</div>
			<div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Tidak jadi</button><button type="submit" class="btn btn-danger">Ya, batalkan</button></div>
		<?= form_close() ?>
	</div>
</div>
<script>document.querySelectorAll('.modal').forEach(function(m){document.body.appendChild(m);});</script>
<?php endif; ?>
