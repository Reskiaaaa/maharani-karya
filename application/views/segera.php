<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="card kayu">
	<div class="card-body text-center py-5">
		<i class="bi bi-check-circle text-success fs-1"></i>
		<h4 class="mt-3"><?= html_escape($judul) ?></h4>
		<p class="mb-1">Akses diterima: Anda memiliki hak <code><?= html_escape($izin) ?></code>.</p>
		<p class="text-secondary">Isi halaman ini dibuat pada tahap berikutnya.</p>
		<a class="btn btn-primary" href="<?= site_url('dashboard') ?>">Kembali ke dashboard</a>
	</div>
</div>
