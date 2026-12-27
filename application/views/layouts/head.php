<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token-name" content="<?= html_escape($this->security->get_csrf_token_name()) ?>">
<meta name="csrf-token" content="<?= html_escape($this->security->get_csrf_hash()) ?>">
<title><?= html_escape($judul) ?> - Maharani Karya</title>
<link rel="icon" href="<?= logo_url() ?>">
<link rel="stylesheet" href="<?= base_url('assets/vendor/argon/css/nucleo-icons.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/vendor/argon/css/nucleo-svg.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/vendor/argon/css/argon-dashboard.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/vendor/sweetalert2/sweetalert2.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
