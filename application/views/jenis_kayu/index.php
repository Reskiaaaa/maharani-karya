<?php defined('BASEPATH') OR exit('No direct script access allowed');
$enc = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$aktif_n = 0; foreach ($daftar as $j) { if ($j['is_active']) { $aktif_n++; } }
?>
<div class="panduan mb-3">
	<div class="panduan-judul"><i class="bi bi-lightbulb"></i> Apa fungsi halaman ini?</div>
	<p class="mb-2"><strong>Jenis kayu</strong> adalah golongan kayu yang Anda jual, misalnya Kamper, Bengkirai, atau Kruing. Jenis ini nanti dipilih saat menambah stok kayu.</p>
	<ol class="langkah">
		<li class="sekarang"><span class="no">1</span><div><strong>Jenis Kayu</strong><small>Anda di sini. Daftarkan nama jenisnya.</small></div></li>
		<li><span class="no">2</span><div><a href="<?= site_url('ukuran-kayu') ?>"><strong>Ukuran Kayu</strong></a><small>Daftarkan ukuran, mis. 5 x 10 x 400 cm.</small></div></li>
		<li><span class="no">3</span><div><a href="<?= site_url('stok') ?>"><strong>Stok Kayu</strong></a><small>Gabungkan jenis + ukuran, isi harga dan foto.</small></div></li>
	</ol>
</div>

<div class="card kayu">
	<div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
		<span>Daftar jenis kayu <span class="badge text-bg-secondary ms-1"><?= count($daftar) ?></span></span>
		<?php if ($kelola): ?>
		<button type="button" class="btn btn-primary btn-sm" data-form-buka="#modal-jenis" data-judul="Tambah jenis kayu" data-isi='{"id":"","code":"","name":"","description":""}'>
			<i class="bi bi-plus-lg"></i> Tambah jenis kayu</button>
		<?php endif; ?>
	</div>
	<div class="table-responsive">
		<table class="table table-hover align-middle mb-0 tabel-rapi tabel-master">
			<thead><tr>
				<th>Kode</th><th>Jenis kayu</th>
				<th>Sudah dipakai di stok<span class="bantuan" title="Daftar kode barang di menu Stok Kayu yang memakai jenis ini">?</span></th>
				<th class="text-end">Total stok<span class="bantuan" title="Jumlah semua batang jenis ini dari seluruh ukuran">?</span></th>
				<th>Status</th><?php if ($kelola): ?><th class="text-end">Aksi</th><?php endif; ?>
			</tr></thead>
			<tbody>
			<?php if ( ! $daftar): ?>
				<tr><td colspan="6" class="kosong"><i class="bi bi-tree"></i><div>Belum ada jenis kayu.</div><?php if ($kelola): ?><small>Klik &ldquo;Tambah jenis kayu&rdquo; untuk memulai, mis. Kamper.</small><?php endif; ?></td></tr>
			<?php endif; ?>
			<?php foreach ($daftar as $j): $pakai = (int) $j['jumlah_variasi']; ?>
				<tr class="<?= $j['is_active'] ? '' : 'nonaktif' ?>">
					<td><span class="kode-lencana"><?= html_escape($j['code']) ?></span></td>
					<td><div class="fw-semibold"><?= html_escape($j['name']) ?></div><?php if ($j['description']): ?><div class="small text-secondary"><?= html_escape($j['description']) ?></div><?php endif; ?></td>
					<td>
						<?php if ( ! $j['items']): ?>
							<span class="text-secondary small">Belum dipakai. Tambahkan di <a href="<?= site_url('stok') ?>">Stok Kayu</a>.</span>
						<?php else: ?>
							<div class="label-item">
							<?php foreach (array_slice($j['items'], 0, 5) as $it): ?>
								<span class="item" title="<?= html_escape($it['code'].': '.$it['size_label'].' - stok '.angka($it['quantity']).' batang') ?>"><?= html_escape($it['code']) ?> <em><?= html_escape(str_replace(' cm', '', $it['size_label'])) ?></em></span>
							<?php endforeach; ?>
							<?php if (count($j['items']) > 5): ?><span class="item lain">+<?= count($j['items']) - 5 ?> lainnya</span><?php endif; ?>
							</div>
						<?php endif; ?>
					</td>
					<td class="text-end"><span class="fw-semibold"><?= angka($j['total_stok']) ?></span> <span class="text-secondary small">batang</span></td>
					<td><?= $j['is_active'] ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Nonaktif</span>' ?></td>
					<?php if ($kelola): ?>
					<td class="text-end text-nowrap">
						<button type="button" class="btn btn-outline-primary btn-sm" data-form-buka="#modal-jenis" data-judul="Ubah jenis kayu"
							data-isi="<?= html_escape(json_encode(array('id' => (int) $j['id'], 'code' => $j['code'], 'name' => $j['name'], 'description' => (string) $j['description']), $enc)) ?>"><i class="bi bi-pencil"></i> Ubah</button>
						<?= form_open('jenis-kayu/status/'.(int) $j['id'], array('class' => 'd-inline', 'data-konfirmasi' => html_escape(($j['is_active'] ? 'Nonaktifkan' : 'Aktifkan').' jenis kayu '.$j['name'].'?'), 'data-konfirmasi-tombol' => 'Ya')) ?>
							<button class="btn btn-outline-secondary btn-sm" title="<?= $j['is_active'] ? 'Sembunyikan dari pilihan baru tanpa menghapus data' : 'Tampilkan kembali di pilihan' ?>"><i class="bi <?= $j['is_active'] ? 'bi-eye-slash' : 'bi-eye' ?>"></i> <?= $j['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
						<?= form_close() ?>
						<?php if ($pakai > 0): ?>
							<button type="button" class="btn btn-outline-danger btn-sm" disabled title="Tidak bisa dihapus karena sudah dipakai di Stok Kayu. Gunakan Nonaktifkan."><i class="bi bi-trash"></i> Hapus</button>
						<?php else: ?>
						<?= form_open('jenis-kayu/hapus/'.(int) $j['id'], array('class' => 'd-inline', 'data-konfirmasi' => html_escape('Hapus jenis kayu '.$j['name'].'? Tindakan ini tidak bisa dibatalkan.'), 'data-konfirmasi-tombol' => 'Ya, hapus', 'data-konfirmasi-ikon' => 'warning')) ?>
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
		<i class="bi bi-info-circle"></i> <strong>Nonaktifkan</strong> = jenis tidak muncul lagi di pilihan baru, tetapi data dan riwayat lama tetap aman.
		<strong>Hapus</strong> hanya bisa untuk jenis yang belum dipakai sama sekali.
	</div>
	<?php endif; ?>
</div>

<?php if ($kelola): ?>
<div class="modal fade" id="modal-jenis" tabindex="-1" aria-labelledby="judul-modal-jenis" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<?= form_open('jenis-kayu/simpan', array('class' => 'modal-content form-ajax', 'novalidate' => 'novalidate')) ?>
			<div class="modal-header"><h5 class="modal-title" id="judul-modal-jenis">Jenis kayu</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
			<div class="modal-body">
				<input type="hidden" name="id">
				<div class="mb-3"><label class="form-label fw-semibold" for="j-name">Nama jenis kayu</label>
					<input class="form-control" id="j-name" name="name" maxlength="60" placeholder="Contoh: Kamper" autocomplete="off"><div class="invalid-feedback" data-galat="name"></div></div>
				<div class="mb-3"><label class="form-label fw-semibold" for="j-code">Kode singkat</label>
					<input class="form-control text-uppercase" id="j-code" name="code" maxlength="5" placeholder="Contoh: KMP" autocomplete="off">
					<div class="form-text">2 sampai 5 huruf. Dipakai sebagai awalan kode barang, misalnya <strong>KMP</strong> menjadi KMP-001, KMP-002. Tidak bisa diubah setelah dipakai di Stok Kayu.</div><div class="invalid-feedback" data-galat="code"></div></div>
				<div class="mb-1"><label class="form-label fw-semibold" for="j-desc">Keterangan <span class="text-secondary fw-normal">(boleh kosong)</span></label>
					<textarea class="form-control" id="j-desc" name="description" rows="2" maxlength="255" placeholder="Contoh: Kayu keras untuk konstruksi"></textarea><div class="invalid-feedback" data-galat="description"></div></div>
			</div>
			<div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> Simpan</button></div>
		<?= form_close() ?>
	</div>
</div>
<?php endif; ?>
