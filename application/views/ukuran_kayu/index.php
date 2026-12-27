<?php defined('BASEPATH') OR exit('No direct script access allowed');
$enc = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$pecah = function ($n) { return rtrim(rtrim($n, '0'), '.'); };
?>
<div class="panduan mb-3">
	<div class="panduan-judul"><i class="bi bi-lightbulb"></i> Apa fungsi halaman ini?</div>
	<p class="mb-2"><strong>Ukuran kayu</strong> adalah ukuran balok/papan dalam sentimeter: <strong>tebal &times; lebar &times; panjang</strong>. Satu ukuran bisa dipakai oleh beberapa jenis kayu. Dari ukuran ini sistem menghitung <strong>volume per batang</strong> untuk mengubah harga per kubik menjadi harga per batang.</p>
	<ol class="langkah">
		<li><span class="no">1</span><div><a href="<?= site_url('jenis-kayu') ?>"><strong>Jenis Kayu</strong></a><small>Daftarkan nama jenisnya.</small></div></li>
		<li class="sekarang"><span class="no">2</span><div><strong>Ukuran Kayu</strong><small>Anda di sini. Daftarkan ukurannya.</small></div></li>
		<li><span class="no">3</span><div><a href="<?= site_url('stok') ?>"><strong>Stok Kayu</strong></a><small>Gabungkan jenis + ukuran, isi harga dan foto.</small></div></li>
	</ol>
</div>

<div class="card kayu">
	<div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
		<span>Daftar ukuran kayu <span class="badge text-bg-secondary ms-1"><?= count($daftar) ?></span></span>
		<?php if ($kelola): ?>
		<button type="button" class="btn btn-primary btn-sm" data-form-buka="#modal-ukuran" data-judul="Tambah ukuran kayu" data-isi='{"id":"","thickness":"","width":"","length":""}'>
			<i class="bi bi-plus-lg"></i> Tambah ukuran</button>
		<?php endif; ?>
	</div>
	<div class="table-responsive">
		<table class="table table-hover align-middle mb-0 tabel-rapi tabel-master">
			<thead><tr>
				<th>Ukuran</th>
				<th class="text-end">Volume per batang<span class="bantuan" title="Tebal x lebar x panjang (cm) dibagi 1.000.000. Dipakai untuk menghitung harga per batang dari harga per kubik.">?</span></th>
				<th>Sudah dipakai oleh<span class="bantuan" title="Kode barang di menu Stok Kayu yang memakai ukuran ini">?</span></th>
				<th class="text-end">Total stok</th><th>Status</th><?php if ($kelola): ?><th class="text-end">Aksi</th><?php endif; ?>
			</tr></thead>
			<tbody>
			<?php if ( ! $daftar): ?>
				<tr><td colspan="6" class="kosong"><i class="bi bi-rulers"></i><div>Belum ada ukuran kayu.</div><?php if ($kelola): ?><small>Klik &ldquo;Tambah ukuran&rdquo;, mis. 5 x 10 x 400 cm.</small><?php endif; ?></td></tr>
			<?php endif; ?>
			<?php foreach ($daftar as $z): $pakai = (int) $z['jumlah_variasi']; $label = ukuran_label($z['thickness'], $z['width'], $z['length']); ?>
				<tr class="<?= $z['is_active'] ? '' : 'nonaktif' ?>">
					<td><div class="fw-semibold fs-6"><?= html_escape($label) ?></div>
						<div class="small text-secondary">Tebal <?= $pecah($z['thickness']) ?> &middot; Lebar <?= $pecah($z['width']) ?> &middot; Panjang <?= $pecah($z['length']) ?></div></td>
					<td class="text-end"><?= angka(volume_m3($z['thickness'], $z['width'], $z['length']), 4) ?> m&sup3;</td>
					<td>
						<?php if ( ! $z['items']): ?>
							<span class="text-secondary small">Belum dipakai. Tambahkan di <a href="<?= site_url('stok') ?>">Stok Kayu</a>.</span>
						<?php else: ?>
							<div class="label-item">
							<?php foreach (array_slice($z['items'], 0, 5) as $it): ?>
								<span class="item" title="<?= html_escape($it['code'].': '.$it['wood_type'].' - stok '.angka($it['quantity']).' batang') ?>"><?= html_escape($it['code']) ?> <em><?= html_escape($it['wood_type']) ?></em></span>
							<?php endforeach; ?>
							<?php if (count($z['items']) > 5): ?><span class="item lain">+<?= count($z['items']) - 5 ?> lainnya</span><?php endif; ?>
							</div>
						<?php endif; ?>
					</td>
					<td class="text-end"><span class="fw-semibold"><?= angka($z['total_stok']) ?></span> <span class="text-secondary small">batang</span></td>
					<td><?= $z['is_active'] ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Nonaktif</span>' ?></td>
					<?php if ($kelola): ?>
					<td class="text-end text-nowrap">
						<button type="button" class="btn btn-outline-primary btn-sm" data-form-buka="#modal-ukuran" data-judul="Ubah ukuran kayu"
							data-isi="<?= html_escape(json_encode(array('id' => (int) $z['id'], 'thickness' => $pecah($z['thickness']), 'width' => $pecah($z['width']), 'length' => $pecah($z['length'])), $enc)) ?>"><i class="bi bi-pencil"></i> Ubah</button>
						<?= form_open('ukuran-kayu/status/'.(int) $z['id'], array('class' => 'd-inline', 'data-konfirmasi' => html_escape(($z['is_active'] ? 'Nonaktifkan' : 'Aktifkan').' ukuran '.$label.'?'), 'data-konfirmasi-tombol' => 'Ya')) ?>
							<button class="btn btn-outline-secondary btn-sm" title="<?= $z['is_active'] ? 'Sembunyikan dari pilihan baru tanpa menghapus data' : 'Tampilkan kembali di pilihan' ?>"><i class="bi <?= $z['is_active'] ? 'bi-eye-slash' : 'bi-eye' ?>"></i> <?= $z['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
						<?= form_close() ?>
						<?php if ($pakai > 0): ?>
							<button type="button" class="btn btn-outline-danger btn-sm" disabled title="Tidak bisa dihapus karena sudah dipakai di Stok Kayu. Gunakan Nonaktifkan."><i class="bi bi-trash"></i> Hapus</button>
						<?php else: ?>
						<?= form_open('ukuran-kayu/hapus/'.(int) $z['id'], array('class' => 'd-inline', 'data-konfirmasi' => html_escape('Hapus ukuran '.$label.'? Tindakan ini tidak bisa dibatalkan.'), 'data-konfirmasi-tombol' => 'Ya, hapus', 'data-konfirmasi-ikon' => 'warning')) ?>
							<button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Hapus</button>
						<?= form_close() ?>
						<?php endif; ?>
					</td>
					<?php endif; ?>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php if ($daftar): ?>
	<div class="card-footer small text-secondary">
		<i class="bi bi-info-circle"></i> Angka ukuran yang sudah dipakai di Stok Kayu tidak bisa diubah (agar riwayat tetap benar); buat ukuran baru bila perlu.
		<strong>Nonaktifkan</strong> menyembunyikan ukuran dari pilihan baru tanpa menghapus data.
	</div>
	<?php endif; ?>
</div>

<?php if ($kelola): ?>
<div class="modal fade" id="modal-ukuran" tabindex="-1" aria-labelledby="judul-modal-ukuran" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<?= form_open('ukuran-kayu/simpan', array('class' => 'modal-content form-ajax', 'novalidate' => 'novalidate')) ?>
			<div class="modal-header"><h5 class="modal-title" id="judul-modal-ukuran">Ukuran kayu</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
			<div class="modal-body">
				<input type="hidden" name="id">
				<p class="text-secondary small mb-3">Isi dalam <strong>sentimeter (cm)</strong>. Contoh balok 5 x 10 x 400: tebal 5, lebar 10, panjang 400. Boleh desimal, mis. 2,5.</p>
				<div class="row g-3">
					<div class="col-4"><label class="form-label fw-semibold" for="u-t">Tebal (cm)</label><input class="form-control" id="u-t" name="thickness" inputmode="decimal" placeholder="5" autocomplete="off"></div>
					<div class="col-4"><label class="form-label fw-semibold" for="u-w">Lebar (cm)</label><input class="form-control" id="u-w" name="width" inputmode="decimal" placeholder="10" autocomplete="off"></div>
					<div class="col-4"><label class="form-label fw-semibold" for="u-l">Panjang (cm)</label><input class="form-control" id="u-l" name="length" inputmode="decimal" placeholder="400" autocomplete="off"></div>
				</div>
				<div class="invalid-feedback d-block" data-galat="thickness"></div>
				<div class="invalid-feedback d-block" data-galat="width"></div>
				<div class="invalid-feedback d-block" data-galat="length"></div>
				<div class="alert alert-light border mt-3 mb-0 py-2 small" id="u-pratinjau">Volume per batang: -</div>
			</div>
			<div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> Simpan</button></div>
		<?= form_close() ?>
	</div>
</div>
<?php endif; ?>
