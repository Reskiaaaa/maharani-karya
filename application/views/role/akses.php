<?php defined('BASEPATH') OR exit('No direct script access allowed');
$dis = $terkunci ? ' disabled' : '';
$perModul = array();
foreach ($aksi as $p) { $perModul[$p['module']][] = $p; }
?>
<?php if ($terkunci): ?><div class="alert alert-info"><i class="bi bi-lock"></i> Akses <strong>Super Admin</strong> dikunci (selalu penuh) agar sistem tidak bisa terkunci dari dalam. Halaman ini hanya untuk dilihat.</div><?php endif; ?>
<?= form_open('role/simpan_akses/'.(int) $role['id']) ?>
<div class="row g-3">
	<div class="col-lg-6"><div class="card h-100">
		<div class="card-header">Menu yang boleh dibuka</div>
		<div class="card-body">
			<?php $kel = NULL; foreach ($menus as $m): if ($kel !== $m['kelompok']): $kel = $m['kelompok']; ?><div class="small text-uppercase text-secondary fw-bold mt-2 mb-1"><?= html_escape($kel) ?></div><?php endif; ?>
			<div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="menu[]" value="<?= (int) $m['id'] ?>" id="m<?= (int) $m['id'] ?>"<?= isset($menu_role[(int) $m['id']]) ? ' checked' : '' ?><?= $dis ?>>
			<label class="form-check-label" for="m<?= (int) $m['id'] ?>"><i class="bi <?= html_escape($m['icon']) ?> me-1"></i><?= html_escape($m['title']) ?> <code class="ms-1">/<?= html_escape($m['url_segment']) ?></code></label></div>
			<?php endforeach; ?>
		</div>
	</div></div>
	<div class="col-lg-6"><div class="card h-100">
		<div class="card-header">Izin aksi di dalam menu</div>
		<div class="card-body">
			<?php foreach ($perModul as $modul => $daftar): ?><div class="small text-uppercase text-secondary fw-bold mt-2 mb-1"><?= html_escape($modul) ?></div>
				<?php foreach ($daftar as $p): ?>
				<div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="izin[]" value="<?= (int) $p['id'] ?>" id="p<?= (int) $p['id'] ?>"<?= isset($izin_role[(int) $p['id']]) ? ' checked' : '' ?><?= $dis ?>>
				<label class="form-check-label" for="p<?= (int) $p['id'] ?>"><?= html_escape($p['name']) ?> <code class="ms-1"><?= html_escape($p['code']) ?></code></label></div>
				<?php endforeach; endforeach; ?>
		</div>
	</div></div>
</div>
<div class="mt-3 d-flex gap-2">
	<a class="btn btn-outline-secondary" href="<?= site_url('role') ?>">Kembali</a>
	<?php if ( ! $terkunci): ?><button class="btn btn-primary"><i class="bi bi-check2"></i> Simpan akses</button><?php endif; ?>
</div>
<?= form_close() ?>
