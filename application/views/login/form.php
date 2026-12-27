<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
<?php $this->load->view('layouts/head', array('judul' => 'Masuk')); ?>
</head>
<body class="bg-gray-100">
<main class="main-content mt-0">
	<section>
		<div class="page-header min-vh-100">
			<div class="container">
				<div class="row">
					<div class="col-xl-4 col-lg-5 col-md-7 d-flex flex-column mx-lg-0 mx-auto">
						<div class="card card-plain">
							<div class="card-header pb-0 text-start">
								<img src="<?= logo_url() ?>" alt="Logo Maharani Karya" width="56" height="56" class="mb-3">
								<h4 class="font-weight-bolder">Masuk</h4>
								<p class="mb-0">Masukkan email dan kata sandi dari administrator.</p>
							</div>
							<div class="card-body">
								<?php if ($info): ?><div class="alert alert-success text-white py-2 text-sm" role="status"><?= html_escape($info) ?></div><?php endif; ?>
								<?php if ($galat): ?><div class="alert alert-danger text-white py-2 text-sm" role="alert"><?= html_escape($galat) ?></div><?php endif; ?>
								<?= form_open('login', array('autocomplete' => 'on', 'class' => 'form-login')) ?>
									<input type="hidden" name="next" value="<?= html_escape($next) ?>">
									<div class="mb-3">
										<label for="username" class="form-label">Email</label>
										<input type="text" class="form-control form-control-lg" id="username" name="username" placeholder="nama@maharani.local" value="<?= html_escape((string) $this->input->post('username')) ?>" autocomplete="username" autofocus required maxlength="100">
									</div>
									<div class="mb-3">
										<label for="password" class="form-label">Kata sandi</label>
										<div class="input-group">
											<input type="password" class="form-control form-control-lg" id="password" name="password" autocomplete="current-password" required>
											<button class="btn btn-outline-secondary mb-0 tombol-lihat" type="button" data-lihat-sandi="#password" aria-label="Lihat kata sandi"><i class="bi bi-eye"></i></button>
										</div>
									</div>
									<div class="text-center"><button class="btn btn-lg btn-primary w-100 mt-4 mb-0" type="submit">Masuk</button></div>
								<?= form_close() ?>
							</div>
						</div>
					</div>
					<div class="col-6 d-lg-flex d-none h-100 my-auto pe-0 position-absolute top-0 end-0 text-center justify-content-center flex-column">
						<div class="position-relative mk-panel-login h-100 m-3 px-7 border-radius-lg d-flex flex-column justify-content-center overflow-hidden">
							<div class="position-relative z-index-2 text-start px-5">
								<h2 class="mt-4 text-white font-weight-bolder">Sistem Informasi Persediaan Kayu</h2>
								<p class="text-white text-lg">Kelola stok, barang masuk, barang keluar, dan laporan gudang Maharani Karya dalam satu tempat.</p>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>
</main>
<script src="<?= base_url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
</body>
</html>
