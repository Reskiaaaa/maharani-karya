<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH.'core/Transaksi_controller.php';

class Barang_masuk extends Transaksi_controller {
	protected $tipe = 'masuk';
	protected $izin = 'stock_in';
	protected $rute = 'barang-masuk';
	protected $judul = 'Barang Masuk';
}
