<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Halaman login dan logout. Sengaja tidak mewarisi MY_Controller (terbuka untuk umum).
 */
class Login extends CI_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->library('form_validation');
	}

	public function index()
	{
		if ($this->auth->check())
		{
			redirect('dashboard');
		}

		$data = array('galat' => NULL, 'info' => NULL, 'next' => $this->_tujuan_aman($this->input->get_post('next')));

		if ($this->input->get('keluar'))
		{
			$data['info'] = 'Anda telah keluar.';
		}

		if ($this->input->method() === 'post')
		{
			$this->form_validation->set_rules('username', 'Email', 'trim|required|max_length[100]', array('required' => 'Email wajib diisi.'));
			$this->form_validation->set_rules('password', 'Kata sandi', 'required|max_length[200]', array('required' => 'Kata sandi wajib diisi.'));

			if ($this->form_validation->run())
			{
				$hasil = $this->auth->attempt($this->input->post('username'), $this->input->post('password'));

				if ($hasil === 'ok')
				{
					redirect($data['next'] !== '' ? $data['next'] : 'dashboard');
				}

				if ($hasil === 'terkunci')
				{
					set_status_header(429);
					$data['galat'] = 'Terlalu banyak percobaan gagal. Coba lagi dalam '.Auth::MENIT_KUNCI.' menit.';
				}
				else
				{
					// Pesan sama untuk username salah, password salah, dan akun nonaktif
					$data['galat'] = 'Email atau kata sandi salah.';
				}
			}
			else
			{
				$data['galat'] = strip_tags(validation_errors(' ', ' '));
			}
		}

		$this->load->view('login/form', $data);
	}

	/** Logout hanya lewat POST (dilindungi CSRF), agar tidak bisa dipicu dari link/gambar pihak lain. */
	public function logout()
	{
		if ($this->input->method() !== 'post')
		{
			redirect('dashboard');
		}

		$this->auth->logout();
		redirect('login?keluar=1');
	}

	/** Hanya path internal sederhana; menolak URL luar (open redirect). */
	private function _tujuan_aman($next)
	{
		$next = trim((string) $next, '/');
		return preg_match('#^[A-Za-z0-9\-_/]{1,100}$#', $next) ? $next : '';
	}
}
