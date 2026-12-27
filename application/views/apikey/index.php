<?php defined('BASEPATH') OR exit('No direct script access allowed');
$sekarang = time();
function ak_status($k, $sekarang) {
	if ($k['revoked_at'] !== NULL) { return array('Dicabut', 'danger'); }
	if (strtotime($k['expires_at']) < $sekarang) { return array('Kedaluwarsa', 'warning'); }
	if ( ! (int) $k['is_active']) { return array('Nonaktif', 'secondary'); }
	return array('Aktif', 'success');
}
?>
<?php if ($kunci_baru): ?>
<div class="alert alert-warning border-2" role="alert" id="kotak-kunci">
	<div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle"></i> Salin API Key untuk &ldquo;<?= html_escape($kunci_baru['nama']) ?>&rdquo; sekarang</div>
	<p class="mb-2 small">Kunci ini <strong>hanya tampil sekali</strong>. Sistem hanya menyimpan sidik jarinya (hash), sehingga tidak bisa ditampilkan lagi. Jika hilang, buat kunci baru dan cabut yang lama. Simpan di server toko online, jangan di JavaScript halaman web.</p>
	<div class="input-group">
		<input type="text" class="form-control font-monospace" id="nilai-kunci" value="<?= html_escape($kunci_baru['kunci']) ?>" readonly autocomplete="off">
		<button type="button" class="btn btn-dark" id="salin-kunci"><i class="bi bi-clipboard"></i> Salin</button>
	</div>
</div>
<?php endif; ?>

<div class="panduan mb-3">
	<div class="panduan-judul"><i class="bi bi-lightbulb"></i> Apa itu API Key?</div>
	<p class="mb-1">API Key adalah &ldquo;kunci akses&rdquo; yang diberikan ke toko online agar bisa <strong>membaca</strong> stok kayu dari sistem ini. Toko online hanya bisa melihat, tidak bisa mengubah stok. Pencatatan barang keluar tetap dilakukan admin di sini.</p>
	<a href="<?= site_url('api-key/dokumentasi') ?>" class="small"><i class="bi bi-book"></i> Lihat dokumentasi API untuk pembuat toko online</a>
</div>

<div class="card">
	<div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
		<span>Daftar API Key <span class="badge text-bg-secondary ms-1"><?= count($daftar) ?></span></span>
		<button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal-kunci"><i class="bi bi-plus-lg"></i> Buat API Key</button>
	</div>
	<div class="table-responsive">
		<table class="table table-hover align-middle mb-0 tabel-rapi">
			<thead><tr><th>Nama</th><th>Izin</th><th>Berlaku sampai</th><th>Terakhir dipakai</th><th class="text-end">24 jam<span class="bantuan" title="Jumlah permintaan API dalam 24 jam terakhir">?</span></th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
			<tbody>
			<?php if ( ! $daftar): ?>
				<tr><td colspan="7" class="kosong"><i class="bi bi-key"></i><div>Belum ada API Key.</div><small>Klik &ldquo;Buat API Key&rdquo; untuk memberi akses toko online.</small></td></tr>
			<?php endif; ?>
			<?php foreach ($daftar as $k): list($st, $wr) = ak_status($k, $sekarang); $mati = $st === 'Dicabut'; ?>
				<tr class="<?= $mati ? 'nonaktif' : '' ?>">
					<td><div class="fw-semibold"><?= html_escape($k['name']) ?></div><div class="small text-secondary"><?= html_escape($k['description']) ?></div><div class="small text-secondary">Awalan <code><?= html_escape($k['key_prefix']) ?>&hellip;</code> &middot; oleh <?= html_escape($k['pembuat']) ?></div></td>
					<td><?php foreach ($k['scopes'] as $sc): ?><span class="badge text-bg-light border me-1 mb-1" title="<?= html_escape(isset($scope[$sc]) ? $scope[$sc][1] : '') ?>"><?= html_escape(isset($scope[$sc]) ? $scope[$sc][0] : $sc) ?></span><?php endforeach; ?></td>
					<td class="text-nowrap"><?= html_escape(tanggal_indo(substr($k['expires_at'], 0, 10))) ?></td>
					<td class="text-nowrap"><?= $k['last_used_at'] ? html_escape(tanggal_indo(substr($k['last_used_at'], 0, 10)).' '.substr($k['last_used_at'], 11, 5)) : '<span class="text-secondary">Belum pernah</span>' ?></td>
					<td class="text-end"><?= angka($k['permintaan_24j']) ?></td>
					<td><span class="badge text-bg-<?= $wr ?>"><?= $st ?></span></td>
					<td class="text-end"><div class="d-flex flex-wrap gap-1 justify-content-end">
					<?php if ( ! $mati): ?>
						<?= form_open('api-key/status/'.(int) $k['id'], array('class' => 'd-inline-block', 'data-konfirmasi' => html_escape(((int) $k['is_active'] ? 'Nonaktifkan' : 'Aktifkan').' API Key '.$k['name'].'?'), 'data-konfirmasi-tombol' => 'Ya')) ?>
							<button class="btn btn-outline-secondary btn-sm"><i class="bi <?= (int) $k['is_active'] ? 'bi-pause-circle' : 'bi-play-circle' ?>"></i> <?= (int) $k['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
						<?= form_close() ?>
						<?= form_open('api-key/cabut/'.(int) $k['id'], array('class' => 'd-inline-block', 'data-konfirmasi' => html_escape('Cabut API Key '.$k['name'].' secara permanen? Toko online yang memakainya langsung kehilangan akses dan kunci tidak bisa dipulihkan.'), 'data-konfirmasi-tombol' => 'Ya, cabut', 'data-konfirmasi-ikon' => 'warning')) ?>
							<button class="btn btn-outline-danger btn-sm"><i class="bi bi-slash-circle"></i> Cabut</button>
						<?= form_close() ?>
					<?php else: ?><span class="small text-secondary">Dicabut <?= html_escape(substr($k['revoked_at'], 0, 10)) ?></span><?php endif; ?>
					</div></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>

<div class="modal fade" id="modal-kunci" tabindex="-1" aria-labelledby="judul-modal-kunci" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<?= form_open('api-key/buat', array('class' => 'modal-content form-ajax', 'novalidate' => 'novalidate', 'autocomplete' => 'off')) ?>
			<div class="modal-header"><h5 class="modal-title" id="judul-modal-kunci">Buat API Key</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
			<div class="modal-body">
				<div class="mb-3"><label class="form-label" for="ak-nama">Nama</label><input class="form-control" id="ak-nama" name="name" maxlength="100" placeholder="mis. Toko Online Maharani"><div class="invalid-feedback" data-galat="name"></div></div>
				<div class="mb-3"><label class="form-label" for="ak-ket">Keterangan</label><input class="form-control" id="ak-ket" name="description" maxlength="255" placeholder="Untuk apa kunci ini dipakai"><div class="invalid-feedback" data-galat="description"></div></div>
				<div class="mb-3"><label class="form-label">Izin yang diberikan</label>
					<?php foreach ($scope as $kode => $s): ?>
					<div class="form-check"><input class="form-check-input" type="checkbox" name="scope[]" value="<?= html_escape($kode) ?>" id="sc-<?= html_escape($kode) ?>" <?= $kode === 'stocks.read' ? 'checked' : '' ?>><label class="form-check-label" for="sc-<?= html_escape($kode) ?>"><strong><?= html_escape($s[0]) ?></strong><div class="small text-secondary"><?= html_escape($s[1]) ?></div></label></div>
					<?php endforeach; ?>
					<div class="text-danger small mt-1" data-galat="scope"></div>
				</div>
				<div class="mb-1"><label class="form-label" for="ak-masa">Masa berlaku</label>
					<select class="form-select" id="ak-masa" name="masa"><?php foreach ($masa as $v => $t): ?><option value="<?= $v ?>" <?= $v === '12' ? 'selected' : '' ?>><?= html_escape($t) ?></option><?php endforeach; ?></select>
					<div class="invalid-feedback" data-galat="masa"></div></div>
			</div>
			<div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary"><i class="bi bi-key"></i> Buat kunci</button></div>
		<?= form_close() ?>
	</div>
</div>
