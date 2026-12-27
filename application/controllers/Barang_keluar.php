<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH.'core/Transaksi_controller.php';

class Barang_keluar extends Transaksi_controller {
	protected $tipe = 'keluar';
	protected $izin = 'stock_out';
	protected $rute = 'barang-keluar';
	protected $judul = 'Barang Keluar';
}
