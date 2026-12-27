<?php defined('BASEPATH') OR exit('No direct script access allowed');
$enc = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$jenis_unik = array();
foreach ($daftar as $b) { $jenis_unik[$b['wood_type']] = TRUE; }
?>
<div class="card kayu mb-3">
	<div class="card-body d-flex flex-wrap gap-2 align-items-center">
		<div class="input-group input-group-sm" style="max-width:260px"><span class="input-group-text"><i class="bi bi-search"></i></span>
			<input type="search" class="form-control" id="cari-stok" placeholder="Cari kode / jenis / ukuran" aria-label="Cari stok"></div>
		<select class="form-select form-select-sm" id="saring-jenis" style="max-width:170px" aria-label="Saring jenis">
			<option value="">Semua jenis</option>
			<?php foreach (array_keys($jenis_unik) as $nj): ?><option><?= html_escape($nj) ?></option><?php endforeach; ?>
		</select>
		<select class="form-select form-select-sm" id="saring-status" style="max-width:170px" aria-label="Saring status">
			<option value="">Semua status</option><option value="tersedia">Tersedia</option><option value="menipis">Stok menipis</option><option value="habis">Stok habis</option><option value="nonaktif">Nonaktif</option>
		</select>
		<div class="ms-auto d-flex gap-2">
			<?php if ($kelola): ?>
			<button type="button" class="btn btn-outline-secondary btn-sm" id="periksa-stok" data-url="<?= site_url('stok/periksa') ?>" title="Cocokkan jumlah stok dengan seluruh catatan barang masuk dan keluar"><i class="bi bi-shield-check"></i> Periksa konsistensi</button>
			<?php endif; ?>
			<?php if ($atur_ambang): ?>
			<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modal-ambang"><i class="bi bi-sliders"></i> Batas stok menipis: <?= angka($ambang) ?></button>
			<?php endif; ?>
			<?php if ($kelola): ?>
			<button type="button" class="btn btn-primary btn-sm" data-form-buka="#modal-stok" data-mode="tambah" data-judul="Tambah kayu"
				data-isi='{"id":"","wood_type_id":"","wood_size_id":"","price_per_m3":"","min_stock":"","note":"","foto":""}'><i class="bi bi-plus-lg"></i> Tambah kayu</button>
			<?php endif; ?>
		</div>
	</div>
</div>

<?php if ( ! $daftar): ?>
<div class="card"><div class="card-body text-center text-secondary py-5"><i class="bi bi-boxes fs-1 d-block mb-2"></i>Belum ada data kayu.<?= $kelola ? ' Klik &ldquo;Tambah kayu&rdquo; untuk memulai.' : '' ?></div></div>
<?php endif; ?>

<div class="row g-3" id="grid-stok">
<?php foreach ($daftar as $b):
	$status = $b['is_active'] ? $b['stock_status'] : 'nonaktif';
	$isi = array('id' => (int) $b['id'], 'kode' => $b['code'], 'jenis' => $b['wood_type'], 'ukuran' => $b['size_label'],
		'price_per_m3' => $b['price_per_m3'] === NULL ? '' : (string) (float) $b['price_per_m3'], 'min_stock' => $b['min_stock'] === NULL ? '' : '',
		'volume' => (float) $b['volume_m3'], 'note' => (string) $b['note'], 'foto' => $b['image'] ? foto_kayu_url($b['image']) : '');
?>
	<div class="col-12 col-sm-6 col-xl-4 item-stok" data-cari="<?= html_escape(strtolower($b['code'].' '.$b['wood_type'].' '.$b['size_label'])) ?>" data-jenis="<?= html_escape($b['wood_type']) ?>" data-status="<?= html_escape($status) ?>">
		<div class="kartu-variasi <?= $b['is_active'] ? '' : 'nonaktif' ?>">
			<div class="foto"><img src="<?= html_escape(foto_kayu_url($b['image'])) ?>" alt="Foto <?= html_escape($b['wood_type'].' '.$b['size_label']) ?>" loading="lazy">
				<span class="kode"><?= html_escape($b['code']) ?></span>
				<span class="status"><?= $b['is_active'] ? lencana_stok($b['stock_status']) : '<span class="badge text-bg-secondary">Nonaktif</span>' ?></span></div>
			<div class="isi">
				<div class="nama"><?= html_escape($b['wood_type']) ?></div>
				<div class="ukuran"><?= html_escape($b['size_label']) ?></div>
				<div class="stok"><span class="angka"><?= angka($b['quantity']) ?></span> <?= html_escape($b['unit']) ?> <span class="text-secondary small">(batas menipis: <?= angka($b['min_stock']) ?>)</span></div>
				<?php if ($lihat_harga): ?>
				<div class="harga">
					<div><span class="text-secondary">Per kubik</span> <strong><?= rupiah($b['price_per_m3']) ?></strong></div>
					<div><span class="text-secondary">Per batang</span> <strong><?= rupiah($b['price_per_piece']) ?></strong></div>
				</div>
				<?php endif; ?>
				<?php if ($b['note']): ?><div class="small text-secondary mt-1"><i class="bi bi-chat-left-text"></i> <?= html_escape($b['note']) ?></div><?php endif; ?>
			</div>
			<div class="aksi">
				<a class="btn btn-outline-secondary btn-sm" href="<?= site_url('stok/kartu/'.(int) $b['id']) ?>" title="Lihat riwayat barang masuk dan keluar"><i class="bi bi-clock-history"></i> Riwayat</a>
			<?php if ($kelola): ?>
				<button type="button" class="btn btn-outline-primary btn-sm" data-form-buka="#modal-stok" data-mode="ubah" data-judul="Ubah kayu <?= html_escape($b['code']) ?>"
					data-isi="<?= html_escape(json_encode(array_merge($isi, array('min_stock' => $b['min_stock_sendiri'] === NULL ? '' : (string) $b['min_stock_sendiri'])), $enc)) ?>"><i class="bi bi-pencil"></i> Ubah</button>
				<?= form_open('stok/status/'.(int) $b['id'], array('class' => 'd-inline', 'data-konfirmasi' => html_escape(($b['is_active'] ? 'Nonaktifkan' : 'Aktifkan').' kayu '.$b['code'].'?'), 'data-konfirmasi-tombol' => 'Ya')) ?>
					<button class="btn btn-outline-secondary btn-sm" title="<?= $b['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>"><i class="bi <?= $b['is_active'] ? 'bi-toggle-on' : 'bi-toggle-off' ?>"></i></button>
				<?= form_close() ?>
				<?= form_open('stok/hapus/'.(int) $b['id'], array('class' => 'd-inline', 'data-konfirmasi' => html_escape('Hapus kayu '.$b['code'].'? Tindakan ini tidak bisa dibatalkan.'), 'data-konfirmasi-tombol' => 'Ya, hapus', 'data-konfirmasi-ikon' => 'warning')) ?>
					<button class="btn btn-outline-danger btn-sm" title="Hapus"><i class="bi bi-trash"></i></button>
				<?= form_close() ?>
			<?php endif; ?>
			</div>
		</div>
	</div>
<?php endforeach; ?>
</div>
<p class="text-center text-secondary d-none" id="stok-kosong">Tidak ada kayu yang cocok dengan pencarian.</p>

<?php if ($kelola): ?>
<div class="modal fade" id="modal-stok" tabindex="-1" aria-labelledby="judul-modal-stok" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered modal-lg">
		<?= form_open_multipart('stok/simpan', array('class' => 'modal-content form-ajax', 'novalidate' => 'novalidate')) ?>
			<div class="modal-header"><h5 class="modal-title" id="judul-modal-stok">Data kayu</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
			<div class="modal-body">
				<input type="hidden" name="id">
				<div class="row g-3">
					<div class="col-md-5">
						<div class="pratinjau-foto"><img id="s-foto-img" src="<?= base_url('assets/img/kayu-pengganti.svg') ?>" alt="Pratinjau foto"></div>
						<label class="form-label fw-semibold mt-2" for="s-foto">Foto <span class="text-secondary fw-normal">(JPG/PNG/WEBP, maks. 2 MB)</span></label>
						<input type="file" class="form-control" id="s-foto" name="foto" accept="image/jpeg,image/png,image/webp">
						<div class="invalid-feedback" data-galat="foto"></div>
						<div class="form-check mt-2 d-none" id="s-hapus-foto-baris"><input class="form-check-input" type="checkbox" value="1" id="s-hapus-foto" name="hapus_foto"><label class="form-check-label" for="s-hapus-foto">Hapus foto saat ini</label></div>
					</div>
					<div class="col-md-7">
						<div id="s-tetap" class="alert alert-light border py-2 d-none"><div class="small text-secondary">Jenis dan ukuran tidak dapat diubah</div><strong id="s-tetap-teks"></strong></div>
						<div id="s-pilih">
							<div class="mb-3"><label class="form-label fw-semibold" for="s-jenis">Jenis kayu</label>
								<select class="form-select" id="s-jenis" name="wood_type_id"><option value="">Pilih jenis kayu</option>
								<?php foreach ($pilihan['jenis'] as $j): ?><option value="<?= (int) $j['id'] ?>"><?= html_escape($j['name'].' ('.$j['code'].')') ?></option><?php endforeach; ?></select>
								<div class="invalid-feedback" data-galat="wood_type_id"></div></div>
							<div class="mb-3"><label class="form-label fw-semibold" for="s-ukuran">Ukuran</label>
								<select class="form-select" id="s-ukuran" name="wood_size_id"><option value="">Pilih ukuran</option>
								<?php foreach ($pilihan['ukuran'] as $z): ?><option value="<?= (int) $z['id'] ?>" data-volume="<?= volume_m3($z['thickness'], $z['width'], $z['length']) ?>"><?= html_escape(ukuran_label($z['thickness'], $z['width'], $z['length'])) ?></option><?php endforeach; ?></select>
								<div class="invalid-feedback" data-galat="wood_size_id"></div></div>
						</div>
						<?php if ($atur_harga): ?>
						<div class="mb-3"><label class="form-label fw-semibold" for="s-harga">Harga per kubik (m&sup3;)</label>
							<div class="input-group"><span class="input-group-text">Rp</span><input class="form-control" id="s-harga" name="price_per_m3" inputmode="decimal" placeholder="mis. 5500000" autocomplete="off"></div>
							<div class="form-text" id="s-harga-batang">Harga per batang: -</div><div class="invalid-feedback" data-galat="price_per_m3"></div></div>
						<?php endif; ?>
						<div class="mb-3"><label class="form-label fw-semibold" for="s-min">Batas stok menipis <span class="text-secondary fw-normal">(opsional)</span></label>
							<input class="form-control" id="s-min" name="min_stock" inputmode="numeric" placeholder="Kosong = ikut batas umum (<?= angka($ambang) ?>)" autocomplete="off"><div class="invalid-feedback" data-galat="min_stock"></div></div>
						<div class="mb-0"><label class="form-label fw-semibold" for="s-cat">Catatan <span class="text-secondary fw-normal">(opsional)</span></label>
							<input class="form-control" id="s-cat" name="note" maxlength="255" autocomplete="off"><div class="invalid-feedback" data-galat="note"></div></div>
					</div>
				</div>
				<div class="small text-secondary mt-3"><i class="bi bi-info-circle"></i> Jumlah stok tidak diisi di sini. Stok bertambah lewat Barang Masuk dan berkurang lewat Barang Keluar. Kode barang dibuat otomatis.</div>
			</div>
			<div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> Simpan</button></div>
		<?= form_close() ?>
	</div>
</div>
<?php endif; ?>

<?php if ($atur_ambang): ?>
<div class="modal fade" id="modal-ambang" tabindex="-1" aria-labelledby="judul-modal-ambang" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered modal-sm">
		<?= form_open('stok/ambang', array('class' => 'modal-content')) ?>
			<div class="modal-header"><h5 class="modal-title" id="judul-modal-ambang">Batas stok menipis</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
			<div class="modal-body">
				<p class="small text-secondary">Stok dianggap &ldquo;menipis&rdquo; bila jumlahnya sama dengan atau di bawah angka ini. Berlaku untuk kayu yang tidak punya batas sendiri.</p>
				<label class="form-label fw-semibold" for="a-ambang">Jumlah (batang)</label>
				<input class="form-control" id="a-ambang" name="ambang" inputmode="numeric" value="<?= (int) $ambang ?>" required>
			</div>
			<div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
		<?= form_close() ?>
	</div>
</div>
<?php endif; ?>
