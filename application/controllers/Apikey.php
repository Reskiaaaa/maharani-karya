<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Kelola API Key untuk toko online (khusus Super Admin). */
class Apikey extends MY_Controller {

	private static $masa = array('3' => '3 bulan', '6' => '6 bulan', '12' => '1 tahun', '24' => '2 tahun');

	public function __construct()
	{
		parent::__construct();
		$this->require_permission('api_keys.manage');
		$this->load->model('apikey_model');
	}

	public function index()
	{
		$this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
		$kunci_baru = $this->session->flashdata('kunci_baru');   // tampil satu kali saja
		$this->load->view('layouts/atas', array('judul' => 'Kelola API Key', 'breadcrumb' => array('Pengaturan' => 'dashboard')));
		$this->load->view('apikey/index', array('daftar' => $this->apikey_model->daftar(), 'scope' => Apikey_model::$scope, 'masa' => self::$masa, 'kunci_baru' => $kunci_baru));
		$this->load->view('layouts/bawah', array('skrip' => array('assets/js/master.js', 'assets/js/apikey.js')));
	}

	public function dokumentasi()
	{
		$this->load->view('layouts/atas', array('judul' => 'Dokumentasi API', 'breadcrumb' => array('API Key' => 'api-key')));
		$this->load->view('apikey/dokumentasi', array('akar' => rtrim(site_url('api/v1'), '/')));
		$this->load->view('layouts/bawah');
	}

	public function buat()
	{
		$this->wajib_post();
		$nama = trim((string) $this->input->post('name'));
		$ket  = trim((string) $this->input->post('description'));
		$masa = (string) $this->input->post('masa');
		$sc   = $this->input->post('scope');
		$sc   = is_array($sc) ? array_values(array_unique(array_filter($sc, 'is_string'))) : array();

		$g = array();
		if (mb_strlen($nama) < 3 OR mb_strlen($nama) > 100) { $g['name'] = 'Nama wajib 3 sampai 100 karakter, mis. "Toko Online Maharani".'; }
		if (mb_strlen($ket) < 3 OR mb_strlen($ket) > 255) { $g['description'] = 'Keterangan wajib 3 sampai 255 karakter.'; }
		if ( ! isset(self::$masa[$masa])) { $g['masa'] = 'Pilih masa berlaku.'; }
		if ( ! $sc) { $g['scope'] = 'Pilih minimal satu izin.'; }
		elseif (array_diff($sc, array_keys(Apikey_model::$scope))) { $g['scope'] = 'Izin tidak dikenal.'; }
		if ($g) { $this->galat_isian($g); }

		$exp = date('Y-m-d H:i:s', strtotime('+'.(int) $masa.' months'));
		list($id, $kunci) = $this->apikey_model->tambah($nama, $ket, $sc, $exp, (int) $this->pengguna['id']);
		if ( ! $id) { $this->json(500, 'Gagal membuat API Key.'); }

		$this->activity_model->log('tambah', 'api_keys', $id, 'Membuat API Key "'.$nama.'" (scope: '.implode(', ', $sc).')', (int) $this->pengguna['id']);
		$this->session->set_flashdata('kunci_baru', array('nama' => $nama, 'kunci' => $kunci));
		$this->json(200, 'API Key dibuat.', array('redirect' => site_url('api-key')));
	}

	public function status($id = 0)
	{
		$this->wajib_post();
		$k = $this->apikey_model->ambil((int) $id);
		if ( ! $k) { show_404(); }
		if ($k['revoked_at'] !== NULL) { flash_galat('API Key yang sudah dicabut tidak dapat diaktifkan lagi.'); redirect('api-key'); }
		$aktif = (int) $k['is_active'] !== 1;
		$this->apikey_model->ubah_status((int) $id, $aktif);
		$this->activity_model->log('ubah', 'api_keys', (int) $id, ($aktif ? 'Mengaktifkan' : 'Menonaktifkan').' API Key "'.$k['name'].'"', (int) $this->pengguna['id']);
		flash_sukses('API Key "'.$k['name'].'" '.($aktif ? 'diaktifkan.' : 'dinonaktifkan.'));
		redirect('api-key');
	}

	public function cabut($id = 0)
	{
		$this->wajib_post();
		$k = $this->apikey_model->ambil((int) $id);
		if ( ! $k) { show_404(); }
		if ($k['revoked_at'] === NULL)
		{
			$this->apikey_model->cabut((int) $id, (int) $this->pengguna['id']);
			$this->activity_model->log('hapus', 'api_keys', (int) $id, 'Mencabut API Key "'.$k['name'].'"', (int) $this->pengguna['id']);
		}
		flash_sukses('API Key "'.$k['name'].'" dicabut permanen.');
		redirect('api-key');
	}
}
