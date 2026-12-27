<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Induk semua controller yang butuh login.
 *
 * - Otomatis menolak pengunjung yang belum login.
 * - Memaksa ganti password jika akun masih memakai password awal.
 * - Setiap method sensitif WAJIB memanggil $this->require_permission('kode').
 *   Menyembunyikan menu saja tidak cukup; pengecekan ini yang melindungi URL langsung.
 */
class MY_Controller extends CI_Controller {

	/** Controller yang boleh dibuka walau must_change_password = 1. */
	protected $boleh_saat_wajib_ganti_password = FALSE;

	protected $pengguna;

	public function __construct()
	{
		parent::__construct();

		$this->pengguna = $this->auth->user();

		if ($this->pengguna === NULL)
		{
			$this->belum_login();
		}

		if ((int) $this->pengguna['must_change_password'] === 1 && ! $this->boleh_saat_wajib_ganti_password)
		{
			redirect('ganti-password');
		}

		$this->check_access();
	}

	/** Gerbang menu: role harus punya akses ke menu (role_access_menu) untuk segmen URL ini. */
	protected function check_access()
	{
		$segmen = (string) $this->uri->segment(1);
		if ($segmen === '') { $segmen = 'dashboard'; }
		if ( ! $this->auth->check_access($segmen))
		{
			$this->activity_model->log('akses_ditolak', 'auth', NULL, 'Menu: '.$segmen.' | URL: '.$this->uri->uri_string(), (int) $this->pengguna['id']);
			$this->tolak('Role Anda tidak memiliki akses ke menu ini.');
		}
	}

	protected function require_permission($kode)
	{
		if ( ! $this->auth->can($kode))
		{
			$this->activity_model->log('akses_ditolak', 'auth', NULL, 'Permission: '.$kode.' | URL: '.$this->uri->uri_string(), (int) $this->pengguna['id']);
			$this->tolak('Anda tidak memiliki hak akses ke halaman ini.');
		}
	}

	protected function belum_login()
	{
		if ($this->input->is_ajax_request())
		{
			$this->json(401, 'Sesi berakhir. Silakan login kembali.');
		}

		// Simpan tujuan awal, hanya berupa path internal (bukan URL luar)
		$tujuan = trim($this->uri->uri_string(), '/');
		redirect('login'.($tujuan !== '' ? '?next='.rawurlencode($tujuan) : ''));
	}

	protected function tolak($pesan)
	{
		if ($this->input->is_ajax_request())
		{
			$this->json(403, $pesan);
		}

		set_status_header(403);
		$this->load->view('layouts/atas', array('judul' => 'Akses Ditolak'));
		$this->load->view('errors/html/akses_ditolak', array('pesan' => $pesan));
		$this->load->view('layouts/bawah');
		echo $this->output->get_output();
		exit;
	}

	protected function json($kode, $pesan, $data = NULL)
	{
		$this->output->set_status_header($kode)->set_content_type('application/json', 'utf-8');
		echo json_encode(array('status' => $kode < 400, 'message' => $pesan, 'data' => $data));
		exit;
	}

	/** Aksi yang mengubah data hanya boleh lewat POST. */
	protected function wajib_post()
	{
		if ($this->input->method() !== 'post')
		{
			$this->json(405, 'Metode tidak diizinkan.');
		}
	}

	/** Validasi gagal -> JSON 422 berisi galat per kolom. */
	protected function galat_isian(array $galat)
	{
		$this->json(422, 'Periksa kembali isian Anda.', $galat);
	}
}
