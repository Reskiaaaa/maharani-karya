<?php defined('BASEPATH') OR exit('No direct script access allowed');
$enc = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$ket_peran = array('super_admin' => 'Akses penuh, termasuk pengguna, API Key, dan log.', 'admin_gudang' => 'Mengelola data kayu, transaksi, harga, dan laporan.', 'petugas_gudang' => 'Mencatat barang masuk/keluar dan melihat stok. Tidak melihat harga.');
?>
<div class="panduan mb-3">
	<div class="panduan-judul"><i class="bi bi-lightbulb"></i> Siapa yang bisa masuk ke sistem?</div>
	<p class="mb-2">Setiap orang yang memakai sistem ini memiliki akun sendiri, sehingga setiap catatan tahu siapa yang mengerjakan. Peran menentukan apa yang boleh dilakukan:</p>
	<ul class="mb-0 small">
		<?php foreach ($peran as $r): ?><li><strong><?= html_escape($r['name']) ?></strong>: <?= html_escape(isset($ket_peran[$r['code']]) ? $ket_peran[$r['code']] : (string) $r['description']) ?></li><?php endforeach; ?>
	</ul>
</div>

<div class="card">
	<div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
		<span>Daftar pengguna <span class="badge text-bg-secondary ms-1"><?= count($daftar) ?></span></span>
		<?php if ($kelola): ?><button type="button" class="btn btn-primary btn-sm" data-form-buka="#modal-baru" data-judul="Tambah pengguna" data-isi='{}'><i class="bi bi-person-plus"></i> Tambah pengguna</button><?php endif; ?>
	</div>
	<div class="table-responsive">
		<table class="table table-hover align-middle mb-0 tabel-rapi">
			<thead><tr><th>Nama</th><th>Nama pengguna</th><th>Peran</th><th>Login terakhir</th><th>Status</th><?php if ($kelola): ?><th class="text-end">Aksi</th><?php endif; ?></tr></thead>
			<tbody>
			<?php foreach ($daftar as $u): $diri = (int) $u['id'] === $saya; ?>
				<tr class="<?= $u['is_active'] ? '' : 'nonaktif' ?>">
					<td><div class="fw-semibold"><?= html_escape($u['full_name']) ?><?= $diri ? ' <span class="badge text-bg-info">Anda</span>' : '' ?></div><?php if ($u['email']): ?><div class="small text-secondary"><?= html_escape($u['email']) ?></div><?php endif; ?></td>
					<td><code><?= html_escape($u['username']) ?></code></td>
					<td><?= html_escape($u['role_name']) ?></td>
					<td class="text-nowrap"><?= $u['last_login_at'] ? html_escape(tanggal_indo(substr($u['last_login_at'], 0, 10)).' '.substr($u['last_login_at'], 11, 5)) : '<span class="text-secondary">Belum pernah</span>' ?></td>
					<td><?= $u['is_active'] ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Nonaktif</span>' ?><?= (int) $u['must_change_password'] ? ' <span class="badge text-bg-warning" title="Wajib mengganti kata sandi saat login berikutnya">Sandi sementara</span>' : '' ?></td>
					<?php if ($kelola): ?>
					<td class="text-end"><div class="d-flex flex-wrap gap-1 justify-content-end">
						<button type="button" class="btn btn-outline-primary btn-sm" data-form-buka="#modal-ubah" data-judul="Ubah pengguna" data-isi="<?= html_escape(json_encode(array('id' => (int) $u['id'], 'full_name' => $u['full_name'], 'username' => $u['username'], 'email' => (string) $u['email'], 'role_id' => (int) $u['role_id']), $enc)) ?>"><i class="bi bi-pencil"></i> Ubah</button>
						<?php if ( ! $diri): ?>
						<button type="button" class="btn btn-outline-secondary btn-sm" data-form-buka="#modal-reset" data-judul="Atur ulang kata sandi" data-isi="<?= html_escape(json_encode(array('id' => (int) $u['id'], 'nama' => $u['full_name']), $enc)) ?>"><i class="bi bi-key"></i> Atur ulang sandi</button>
						<?= form_open('pengguna/status/'.(int) $u['id'], array('class' => 'd-inline-block', 'data-konfirmasi' => html_escape(($u['is_active'] ? 'Nonaktifkan' : 'Aktifkan').' pengguna '.$u['full_name'].'?'), 'data-konfirmasi-tombol' => 'Ya')) ?>
							<button class="btn btn-outline-<?= $u['is_active'] ? 'danger' : 'success' ?> btn-sm"><i class="bi <?= $u['is_active'] ? 'bi-person-slash' : 'bi-person-check' ?>"></i> <?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
						<?= form_close() ?>
						<?php endif; ?>
					</div></td>
					<?php endif; ?>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<div class="card-footer small text-secondary"><i class="bi bi-info-circle"></i> Akun tidak dihapus agar riwayat transaksi tetap tahu siapa pencatatnya. Gunakan <strong>Nonaktifkan</strong> untuk orang yang tidak lagi bekerja; ia langsung tidak bisa masuk.</div>
</div>

<?php if ($kelola): ?>
<?php $opsi = function ($pilih) use ($peran) { $o = ''; foreach ($peran as $r) { $o .= '<option value="'.(int) $r['id'].'"'.($pilih === (int) $r['id'] ? ' selected' : '').'>'.html_escape($r['name']).'</option>'; } return $o; }; ?>
<div class="modal fade" id="modal-baru" tabindex="-1" aria-labelledby="jb" aria-hidden="true"><div class="modal-dialog modal-dialog-centered">
	<?= form_open('pengguna/simpan', array('class' => 'modal-content form-ajax', 'novalidate' => 'novalidate', 'autocomplete' => 'off')) ?>
	<div class="modal-header"><h5 class="modal-title" id="jb">Tambah pengguna</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
	<div class="modal-body">
		<input type="hidden" name="id" value="">
		<div class="mb-3"><label class="form-label" for="b-nama">Nama lengkap</label><input class="form-control" id="b-nama" name="full_name" maxlength="100"><div class="invalid-feedback" data-galat="full_name"></div></div>
		<div class="row g-2 mb-3"><div class="col-sm-6"><label class="form-label" for="b-user">Nama pengguna (untuk login)</label><input class="form-control" id="b-user" name="username" maxlength="30" autocapitalize="none" placeholder="mis. andi.gudang"><div class="invalid-feedback" data-galat="username"></div></div>
		<div class="col-sm-6"><label class="form-label" for="b-peran">Peran</label><select class="form-select" id="b-peran" name="role_id"><?= $opsi(3) ?></select><div class="invalid-feedback" data-galat="role_id"></div></div></div>
		<div class="mb-3"><label class="form-label" for="b-email">Email <span class="text-secondary">(untuk login)</span></label><input class="form-control" id="b-email" name="email" type="email" maxlength="100"><div class="invalid-feedback" data-galat="email"></div></div>
		<div class="row g-2"><div class="col-sm-6"><label class="form-label" for="b-pw">Kata sandi sementara</label><input class="form-control" id="b-pw" name="password" type="password" autocomplete="new-password"><div class="invalid-feedback" data-galat="password"></div></div>
		<div class="col-sm-6"><label class="form-label" for="b-pw2">Ulangi kata sandi</label><input class="form-control" id="b-pw2" name="password2" type="password" autocomplete="new-password"><div class="invalid-feedback" data-galat="password2"></div></div></div>
		<div class="form-text">Minimal 8 karakter, mengandung huruf dan angka. Pengguna diminta menggantinya saat login pertama.</div>
	</div>
	<div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> Simpan</button></div>
	<?= form_close() ?></div></div>

<div class="modal fade" id="modal-ubah" tabindex="-1" aria-labelledby="ju" aria-hidden="true"><div class="modal-dialog modal-dialog-centered">
	<?= form_open('pengguna/simpan', array('class' => 'modal-content form-ajax', 'novalidate' => 'novalidate', 'autocomplete' => 'off')) ?>
	<div class="modal-header"><h5 class="modal-title" id="ju">Ubah pengguna</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
	<div class="modal-body">
		<input type="hidden" name="id" value="">
		<div class="mb-3"><label class="form-label" for="u-nama">Nama lengkap</label><input class="form-control" id="u-nama" name="full_name" maxlength="100"><div class="invalid-feedback" data-galat="full_name"></div></div>
		<div class="row g-2 mb-3"><div class="col-sm-6"><label class="form-label" for="u-user">Nama pengguna</label><input class="form-control" id="u-user" name="username_tampil" disabled><div class="form-text">Tidak dapat diubah.</div></div>
		<div class="col-sm-6"><label class="form-label" for="u-peran">Peran</label><select class="form-select" id="u-peran" name="role_id"><?= $opsi(0) ?></select><div class="invalid-feedback" data-galat="role_id"></div></div></div>
		<div class="mb-1"><label class="form-label" for="u-email">Email <span class="text-secondary">(untuk login)</span></label><input class="form-control" id="u-email" name="email" type="email" maxlength="100"><div class="invalid-feedback" data-galat="email"></div></div>
	</div>
	<div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> Simpan</button></div>
	<?= form_close() ?></div></div>

<div class="modal fade" id="modal-reset" tabindex="-1" aria-labelledby="jr" aria-hidden="true"><div class="modal-dialog modal-dialog-centered">
	<?= form_open('pengguna/reset/0', array('class' => 'modal-content form-ajax', 'novalidate' => 'novalidate', 'autocomplete' => 'off', 'id' => 'form-reset')) ?>
	<div class="modal-header"><h5 class="modal-title" id="jr">Atur ulang kata sandi</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
	<div class="modal-body">
		<input type="hidden" name="id" value="">
		<p class="small">Atur kata sandi sementara untuk <strong id="nama-reset"></strong>. Pengguna wajib menggantinya saat login.</p>
		<div class="mb-3"><label class="form-label" for="r-pw">Kata sandi sementara</label><input class="form-control" id="r-pw" name="password" type="password" autocomplete="new-password"><div class="invalid-feedback" data-galat="password"></div></div>
		<div class="mb-1"><label class="form-label" for="r-pw2">Ulangi kata sandi</label><input class="form-control" id="r-pw2" name="password2" type="password" autocomplete="new-password"><div class="invalid-feedback" data-galat="password2"></div></div>
	</div>
	<div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary"><i class="bi bi-key"></i> Atur ulang</button></div>
	<?= form_close() ?></div></div>
<script>
document.getElementById('modal-ubah').addEventListener('isi-form', function (e) { document.getElementById('u-user').value = e.detail.isi.username || ''; });
document.getElementById('modal-reset').addEventListener('isi-form', function (e) {
  document.getElementById('nama-reset').textContent = e.detail.isi.nama || '';
  document.getElementById('form-reset').action = <?= json_encode(site_url('pengguna/reset/'), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?> + encodeURIComponent(e.detail.isi.id || 0);
});
</script>
<?php endif; ?>
