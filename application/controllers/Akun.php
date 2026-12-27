<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Ganti password milik sendiri. */
class Akun extends MY_Controller {

	protected $boleh_saat_wajib_ganti_password = TRUE;

	public function __construct()
	{
		parent::__construct();
		$this->load->library('form_validation');
	}

	public function password()
	{
		$wajib = (int) $this->pengguna['must_change_password'] === 1;
		$galat = NULL;

		if ($this->input->method() === 'post')
		{
			$pesan = array('required' => '{field} wajib diisi.');
			$this->form_validation->set_rules('lama', 'Kata sandi saat ini', 'required', $pesan);
			$this->form_validation->set_rules('baru', 'Kata sandi baru', 'required|min_length[8]|max_length[72]|callback__kuat', array_merge($pesan, array('min_length' => 'Kata sandi baru minimal 8 karakter.', 'max_length' => 'Kata sandi baru maksimal 72 karakter.')));
			$this->form_validation->set_rules('ulang', 'Ulangi kata sandi baru', 'required|matches[baru]', array_merge($pesan, array('matches' => 'Ulangi kata sandi baru tidak sama.')));

			if ($this->form_validation->run())
			{
				if ( ! $this->auth->verify_password($this->pengguna['id'], $this->input->post('lama')))
				{
					$galat = 'Kata sandi saat ini salah.';
				}
				elseif ($this->input->post('baru') === $this->input->post('lama'))
				{
					$galat = 'Kata sandi baru harus berbeda dari yang lama.';
				}
				else
				{
					$this->auth->change_password($this->pengguna['id'], $this->input->post('baru'));
					$this->session->sess_regenerate(TRUE);
					flash_sukses('Kata sandi berhasil diganti.');
					redirect('dashboard');
				}
			}
			else
			{
				$galat = strip_tags(validation_errors(' ', ' '));
			}
		}

		$this->load->view('layouts/atas', array('judul' => 'Ganti Kata Sandi'));
		$this->load->view('akun/password', array('wajib' => $wajib, 'galat' => $galat));
		$this->load->view('layouts/bawah');
	}

	/** Aturan kekuatan password: harus mengandung huruf dan angka. */
	public function _kuat($nilai)
	{
		if ( ! preg_match('/[A-Za-z]/', $nilai) OR ! preg_match('/\d/', $nilai))
		{
			$this->form_validation->set_message('_kuat', 'Kata sandi baru harus mengandung huruf dan angka.');
			return FALSE;
		}
		return TRUE;
	}
}
