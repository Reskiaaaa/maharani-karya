<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Halaman Tidak Ditemukan - Maharani Karya</title>
<link rel="stylesheet" href="<?= config_item('base_url') ?>assets/vendor/argon/css/argon-dashboard.min.css">
<link rel="stylesheet" href="<?= config_item('base_url') ?>assets/css/app.css">
</head>
<body class="bg-gray-100">
<div class="container text-center" style="max-width:520px;padding-top:14vh">
	<div class="kode-besar">404</div>
	<h1 class="h3 mt-3">Halaman tidak ditemukan</h1>
	<p class="text-secondary">Alamat yang Anda buka tidak ada atau sudah dipindahkan.</p>
	<a class="btn btn-primary" href="<?= config_item('base_url').config_item('index_page') ?><?= config_item('index_page') === '' ? '' : '/' ?>dashboard">Kembali ke dashboard</a>
</div>
</body>
</html>
