<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="row">
	<div class="col-lg-6 col-xl-5">
		<div class="card kayu">
			<div class="card-header">Ubah kata sandi</div>
			<div class="card-body">
				<p class="text-secondary">Gunakan minimal 8 karakter, terdiri dari huruf dan angka.</p>
				<?php if ($wajib): ?><div class="alert alert-warning py-2">Akun Anda masih memakai kata sandi awal. Ganti dulu sebelum melanjutkan.</div><?php endif; ?>
				<?php if ($galat): ?><div class="alert alert-danger py-2" role="alert"><?= html_escape($galat) ?></div><?php endif; ?>
				<?= form_open('ganti-password') ?>
					<div class="mb-3"><label for="lama" class="form-label fw-semibold">Kata sandi saat ini</label>
						<input type="password" class="form-control" id="lama" name="lama" autocomplete="current-password" required></div>
					<div class="mb-3"><label for="baru" class="form-label fw-semibold">Kata sandi baru</label>
						<input type="password" class="form-control" id="baru" name="baru" autocomplete="new-password" required></div>
					<div class="mb-4"><label for="ulang" class="form-label fw-semibold">Ulangi kata sandi baru</label>
						<input type="password" class="form-control" id="ulang" name="ulang" autocomplete="new-password" required></div>
					<button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Simpan kata sandi</button>
				<?= form_close() ?>
			</div>
		</div>
	</div>
</div>
