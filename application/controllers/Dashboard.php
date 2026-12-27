<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dashboard untuk semua peran. Isinya menyesuaikan hak akses:
 * - Petugas Gudang : ringkasan stok, stok menipis, transaksi terbaru
 * - Admin Gudang   : + grafik, harga dan nilai persediaan
 * - Super Admin    : + pengguna, API Key, dan aktivitas terbaru
 */
class Dashboard extends MY_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->require_permission('dashboard.view');
		$this->load->model('dashboard_model');
	}

	public function index()
	{
		$m = $this->dashboard_model;
		$data = array('stok' => $m->stok(), 'izin' => $this->auth->permissions());

		$jenis = array();
		if (can('stock_in.view'))  { $jenis[] = 'masuk'; }
		if (can('stock_out.view')) { $jenis[] = 'keluar'; }

		$data['pergerakan'] = $m->pergerakan();
		$data['tampil_masuk'] = can('stock_in.view');
		$data['tampil_keluar'] = can('stock_out.view');
		$data['menipis'] = can('stocks.view') ? $m->stok_menipis() : array();
		$data['terbaru'] = $m->transaksi_terbaru($jenis);
		$data['grafik'] = can('reports.view');
		$data['per_jenis'] = $data['grafik'] ? $m->stok_per_jenis() : array();
		if (array_sum(array_column($data['per_jenis'], 'jumlah')) === 0)
		{
			$data['per_jenis'] = array(); // semua stok 0: tampilkan pesan kosong, bukan donat kosong
		}
		$data['harga'] = can('prices.view') ? $m->harga() : NULL;
		$data['aktivitas'] = can('activity_logs.view') ? $m->aktivitas_terbaru() : NULL;
		$data['pengguna_aktif'] = can('users.view') ? $m->hitung_pengguna_aktif() : NULL;
		$data['api_aktif'] = can('api_keys.manage') ? $m->hitung_api_key_aktif() : NULL;

		$skrip = $data['grafik'] ? array('assets/vendor/chartjs/chart.umd.min.js', 'assets/js/dashboard.js') : array('assets/js/dashboard.js');
		$this->load->view('layouts/atas', array('judul' => 'Dashboard'));
		$this->load->view('dashboard', $data);
		$this->load->view('layouts/bawah', array('skrip' => $skrip));
	}

	/** Data grafik (JSON) untuk AJAX. Butuh hak melihat laporan. */
	public function grafik()
	{
		$this->require_permission('reports.view');

		$periode = $this->input->get('periode');
		if ( ! in_array($periode, array('harian', 'mingguan', 'bulanan'), TRUE))
		{
			$this->json(400, 'Periode tidak valid.');
		}

		$this->json(200, 'Data grafik berhasil diambil', $this->dashboard_model->grafik($periode));
	}
}
