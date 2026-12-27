<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="panduan mb-3">
	<div class="panduan-judul"><i class="bi bi-lightbulb"></i> Cara kerja hak akses</div>
	<p class="mb-0">Setiap pengguna memiliki satu <strong>role</strong>. Role menentukan <strong>menu</strong> yang boleh dibuka (tabel <code>role_access_menu</code>) dan <strong>izin aksi</strong> seperti menambah atau membatalkan transaksi (tabel <code>role_permissions</code>). Server memeriksa keduanya pada setiap permintaan, jadi mengetik alamat halaman secara langsung tetap ditolak (HTTP 403).</p>
</div>

<div class="card mb-3">
	<div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
		<span>Daftar role <span class="badge text-bg-secondary ms-1"><?= count($roles) ?></span></span>
		<button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal-role" data-role='{"id":0,"name":"","description":""}'><i class="bi bi-plus-lg"></i> Tambah role</button>
	</div>
	<div class="table-responsive"><table class="table table-hover align-middle mb-0 tabel-rapi">
		<thead><tr><th>Nama role</th><th>Deskripsi</th><th class="text-center">Pengguna</th><th class="text-center">Menu</th><th class="text-center">Izin</th><th class="text-end">Aksi</th></tr></thead>
		<tbody>
		<?php foreach ($roles as $r): ?>
			<tr>
				<td><div class="fw-semibold"><?= html_escape($r['name']) ?> <?= $r['is_system'] ? '<span class="badge text-bg-secondary">Bawaan</span>' : '' ?></div><code><?= html_escape($r['code']) ?></code></td>
				<td class="small"><?= html_escape((string) $r['description']) ?></td>
				<td class="text-center"><?= (int) $r['jml_pengguna'] ?></td>
				<td class="text-center"><?= (int) $r['jml_menu'] ?></td>
				<td class="text-center"><?= (int) $r['jml_izin'] ?></td>
				<td class="text-end"><div class="d-flex flex-wrap gap-1 justify-content-end">
					<a class="btn btn-outline-primary btn-sm" href="<?= site_url('role/akses/'.(int) $r['id']) ?>"><i class="bi bi-sliders"></i> <?= $r['code'] === 'super_admin' ? 'Lihat akses' : 'Atur akses' ?></a>
					<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modal-role" data-role="<?= html_escape(json_encode(array('id' => (int) $r['id'], 'name' => $r['name'], 'description' => (string) $r['description']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"><i class="bi bi-pencil"></i> Ubah</button>
					<?php if ( ! $r['is_system']): ?>
					<?= form_open('role/hapus/'.(int) $r['id'], array('class' => 'd-inline', 'data-konfirmasi' => html_escape('Hapus role "'.$r['name'].'"?'), 'data-konfirmasi-tombol' => 'Ya, hapus', 'data-konfirmasi-ikon' => 'warning')) ?>
						<button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Hapus</button>
					<?= form_close() ?>
					<?php endif; ?>
				</div></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table></div>
</div>

<div class="card">
	<div class="card-header">Matriks hak akses menu</div>
	<div class="table-responsive"><table class="table table-sm align-middle mb-0 tabel-rapi">
		<thead><tr><th>Menu</th><th>Segmen URL</th><?php foreach ($roles as $r): ?><th class="text-center"><?= html_escape($r['name']) ?></th><?php endforeach; ?></tr></thead>
		<tbody>
		<?php foreach ($menus as $m): ?>
			<tr><td><i class="bi <?= html_escape($m['icon']) ?> me-1"></i> <?= html_escape($m['title']) ?></td><td><code>/<?= html_escape($m['url_segment']) ?></code></td>
			<?php foreach ($roles as $r): $ada = isset($akses[(int) $r['id']][(int) $m['id']]); ?>
				<td class="text-center"><?= $ada ? '<i class="bi bi-check-circle-fill text-success" aria-label="Boleh"></i>' : '<i class="bi bi-dash-circle text-secondary" aria-label="Tidak"></i>' ?></td>
			<?php endforeach; ?></tr>
		<?php endforeach; ?>
		</tbody>
	</table></div>
</div>

<div class="modal fade" id="modal-role" tabindex="-1" aria-labelledby="judul-role" aria-hidden="true"><div class="modal-dialog"><div class="modal-content">
	<?= form_open('role/simpan', array('novalidate' => 'novalidate')) ?>
	<div class="modal-header"><h5 class="modal-title" id="judul-role">Role</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
	<div class="modal-body">
		<input type="hidden" name="id" id="r-id" value="0">
		<div class="mb-3"><label class="form-label" for="r-nama">Nama role</label><input class="form-control" id="r-nama" name="name" maxlength="50" required></div>
		<div class="mb-1"><label class="form-label" for="r-ket">Deskripsi tanggung jawab</label><textarea class="form-control" id="r-ket" name="description" rows="3" maxlength="255"></textarea></div>
	</div>
	<div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
	<?= form_close() ?>
</div></div></div>
<script>
document.getElementById('modal-role').addEventListener('show.bs.modal', function (e) {
	var d = JSON.parse(e.relatedTarget.getAttribute('data-role'));
	document.getElementById('r-id').value = d.id; document.getElementById('r-nama').value = d.name; document.getElementById('r-ket').value = d.description;
	document.getElementById('judul-role').textContent = d.id ? 'Ubah role' : 'Tambah role';
});
</script>
