<?php defined('BASEPATH') OR exit('No direct script access allowed');
$pengguna   = current_user();
$breadcrumb = isset($breadcrumb) ? $breadcrumb : array();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<?php $this->load->view('layouts/head', array('judul' => $judul)); ?>
</head>
<body class="g-sidenav-show bg-gray-100">
<div class="min-height-300 position-absolute w-100 mk-band"></div>

<aside class="sidenav bg-white navbar navbar-vertical navbar-expand-xs border-0 border-radius-xl my-3 fixed-start ms-4" id="sidenav-main">
	<div class="sidenav-header">
		<i class="bi bi-x-lg p-3 cursor-pointer text-secondary opacity-5 position-absolute end-0 top-0 d-none d-xl-none" aria-hidden="true" id="iconSidenav"></i>
		<a class="navbar-brand m-0" href="<?= site_url('dashboard') ?>">
			<img src="<?= logo_url() ?>" class="navbar-brand-img h-100" alt="Logo Maharani Karya">
			<span class="ms-1 font-weight-bold">Maharani Karya</span>
		</a>
	</div>
	<hr class="horizontal dark mt-0">
	<div class="collapse navbar-collapse w-auto h-auto" id="sidenav-collapse-main">
		<ul class="navbar-nav">
		<?php foreach ($this->auth->menu_sidebar() as $kelompok): ?>
			<li class="nav-item mt-3"><h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6"><?= html_escape($kelompok['judul']) ?></h6></li>
			<?php foreach ($kelompok['item'] as $m): ?>
			<li class="nav-item">
				<a href="<?= site_url($m['url']) ?>" class="nav-link<?= menu_aktif($m['url']) ? ' active' : '' ?>">
					<div class="icon icon-shape icon-sm border-radius-md text-center me-2 d-flex align-items-center justify-content-center"><i class="bi <?= html_escape($m['ikon']) ?> text-dark text-sm opacity-10"></i></div>
					<span class="nav-link-text ms-1"><?= html_escape($m['nama']) ?></span>
				</a>
			</li>
			<?php endforeach; ?>
		<?php endforeach; ?>
		</ul>
	</div>
</aside>

<main class="main-content position-relative border-radius-lg">
	<nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" data-scroll="false">
		<div class="container-fluid py-1 px-3">
			<nav aria-label="breadcrumb">
				<ol class="breadcrumb bg-transparent mb-0 pb-0 pt-1 px-0 me-sm-6 me-5">
					<li class="breadcrumb-item text-sm"><a class="opacity-5 text-white" href="<?= site_url('dashboard') ?>">Beranda</a></li>
					<?php foreach ($breadcrumb as $nama => $url): ?>
					<li class="breadcrumb-item text-sm"><a class="opacity-5 text-white" href="<?= site_url($url) ?>"><?= html_escape($nama) ?></a></li>
					<?php endforeach; ?>
					<li class="breadcrumb-item text-sm text-white active" aria-current="page"><?= html_escape($judul) ?></li>
				</ol>
				<h6 class="font-weight-bolder text-white mb-0"><?= html_escape($judul) ?></h6>
			</nav>
			<div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
				<ul class="navbar-nav ms-auto justify-content-end align-items-center">
					<?php if (can('stocks.view')): $nt = notif_stok(); ?>
				<li class="nav-item dropdown notif-stok">
					<a class="nav-link position-relative text-white" href="#" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Pemberitahuan stok: <?= (int) $nt['jumlah'] ?> kayu perlu perhatian">
						<i class="bi bi-bell fs-5"></i>
						<?php if ($nt['jumlah'] > 0): ?><span class="notif-angka"><?= $nt['jumlah'] > 99 ? '99+' : (int) $nt['jumlah'] ?></span><?php endif; ?>
					</a>
					<div class="dropdown-menu dropdown-menu-end notif-menu">
						<div class="notif-judul">Pemberitahuan stok</div>
						<?php if ($nt['jumlah'] === 0): ?>
							<div class="notif-kosong"><i class="bi bi-check-circle text-success"></i> Semua stok aman.</div>
						<?php else: foreach ($nt['daftar'] as $n): ?>
							<a class="notif-item" href="<?= site_url('stok/kartu/'.(int) $n['id']) ?>">
								<span class="notif-titik <?= $n['stock_status'] === 'habis' ? 'habis' : 'menipis' ?>"></span>
								<span class="flex-grow-1"><strong><?= html_escape($n['code']) ?></strong> <?= html_escape($n['wood_type']) ?>, <?= html_escape($n['size_label']) ?><br>
								<small><?= $n['stock_status'] === 'habis' ? 'Stok habis' : 'Tinggal '.angka($n['quantity']).' '.html_escape($n['unit']) ?></small></span>
							</a>
						<?php endforeach; endif; ?>
						<?php if ($nt['jumlah'] > 0): ?><a class="notif-semua" href="<?= site_url('stok?status=menipis') ?>">Lihat semua (<?= (int) $nt['jumlah'] ?>) di Stok Kayu</a><?php endif; ?>
					</div>
				</li>
				<?php endif; ?>
					<li class="nav-item dropdown px-3 d-flex align-items-center">
						<a href="#" class="nav-link text-white font-weight-bold px-0 d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
							<span class="avatar-inisial"><?= html_escape(inisial($pengguna['full_name'])) ?></span>
							<span class="d-sm-inline d-none"><?= html_escape($pengguna['full_name']) ?></span>
						</a>
						<ul class="dropdown-menu dropdown-menu-end px-2 py-3">
							<li class="px-3 pb-2"><div class="font-weight-bold text-sm"><?= html_escape($pengguna['full_name']) ?></div><div class="text-xs text-secondary"><?= html_escape($pengguna['role_name']) ?></div></li>
							<li><hr class="dropdown-divider"></li>
							<li><a class="dropdown-item border-radius-md" href="<?= site_url('ganti-password') ?>"><i class="bi bi-key me-2"></i> Kata sandi</a></li>
							<li><?= form_open('logout', array('class' => 'd-inline', 'data-konfirmasi' => 'Keluar dari aplikasi?', 'data-konfirmasi-tombol' => 'Ya, keluar')) ?>
								<button type="submit" class="dropdown-item border-radius-md"><i class="bi bi-box-arrow-right me-2"></i> Keluar</button>
							<?= form_close() ?></li>
						</ul>
					</li>
					<li class="nav-item d-xl-none ps-2 d-flex align-items-center">
						<a href="#" class="nav-link text-white p-0" id="iconNavbarSidenav" aria-label="Buka/tutup menu">
							<div class="sidenav-toggler-inner"><i class="sidenav-toggler-line bg-white"></i><i class="sidenav-toggler-line bg-white"></i><i class="sidenav-toggler-line bg-white"></i></div>
						</a>
					</li>
				</ul>
			</div>
		</div>
	</nav>
	<div class="container-fluid py-4">
