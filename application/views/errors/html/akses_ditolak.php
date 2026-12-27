<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="card kayu">
	<div class="card-body text-center py-5">
		<div class="kode-besar">403</div>
		<h4 class="mt-3">Akses ditolak</h4>
		<p class="text-secondary"><?= html_escape($pesan) ?></p>
		<a class="btn btn-primary" href="<?= site_url('dashboard') ?>">Kembali ke dashboard</a>
	</div>
</div>
