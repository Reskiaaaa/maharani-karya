<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Kelola akun pengguna (khusus Super Admin). */
class Pengguna extends MY_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->require_permission('users.view');
		$this->load->model('pengguna_model');
	}

	public function index()
	{
		$this->output->set_header('Cache-Control: no-store');
		$this->load->view('layouts/atas', array('judul' => 'Kelola Pengguna', 'breadcrumb' => array('Pengaturan' => 'dashboard')));
		$this->load->view('pengguna/index', array('daftar' => $this->pengguna_model->semua(), 'peran' => $this->pengguna_model->peran(), 'kelola' => can('users.manage'), 'saya' => (int) $this->pengguna['id']));
		$this->load->view('layouts/bawah', array('skrip' => array('assets/js/master.js')));
	}

	private function cek_password($p, array &$g, $kolom = 'password')
	{
		$n = strlen((string) $p);
		if ($n < 8 OR $n > 72) { $g[$kolom] = 'Kata sandi 8 sampai 72 karakter.'; }
		elseif ( ! preg_match('/[A-Za-z]/', $p) OR ! preg_match('/\d/', $p)) { $g[$kolom] = 'Kata sandi harus mengandung huruf dan angka.'; }
	}

	public function simpan()
	{
		$this->wajib_post();
		$this->require_permission('users.manage');
		$id = (int) $this->input->post('id');
		$nama = trim((string) $this->input->post('full_name'));
		$email = trim((string) $this->input->post('email'));
		$peran = (int) $this->input->post('role_id');
		$m = $this->pengguna_model;

		$lama = NULL;
		if ($id) { $lama = $m->ambil($id); if ( ! $lama) { $this->json(404, 'Pengguna tidak ditemukan.'); } }

		$g = array();
		$n = mb_strlen($nama);
		if ($n < 2 OR $n > 100) { $g['full_name'] = 'Nama lengkap wajib 2 sampai 100 karakter.'; }
		if ($email === '') { $g['email'] = 'Email wajib diisi (dipakai untuk login).'; }
		else
		{
			if (mb_strlen($email) > 100 OR ! filter_var($email, FILTER_VALIDATE_EMAIL)) { $g['email'] = 'Format email tidak valid.'; }
			elseif ($m->email_dipakai($email, $id)) { $g['email'] = 'Email sudah dipakai pengguna lain.'; }
		}
		if ( ! $m->peran_ada($peran)) { $g['role_id'] = 'Pilih peran.'; }

		if ( ! $lama)
		{
			$username = strtolower(trim((string) $this->input->post('username')));
			if ( ! preg_match('/^[a-z0-9._]{3,30}$/', $username)) { $g['username'] = 'Nama pengguna 3 sampai 30 karakter: huruf kecil, angka, titik, atau garis bawah.'; }
			elseif ($m->username_dipakai($username)) { $g['username'] = 'Nama pengguna sudah dipakai.'; }
			$pw = (string) $this->input->post('password');
			$this->cek_password($pw, $g);
			if ($pw !== (string) $this->input->post('password2')) { $g['password2'] = 'Ulangi kata sandi tidak sama.'; }
		}
		elseif ( ! isset($g['role_id']))
		{
			$super_lama = $this->peran_kode((int) $lama['role_id']) === 'super_admin';
			if ($id === (int) $this->pengguna['id'] && $peran !== (int) $lama['role_id']) { $g['role_id'] = 'Anda tidak bisa mengubah peran akun Anda sendiri.'; }
			elseif ($super_lama && (int) $lama['is_active'] === 1 && $this->peran_kode($peran) !== 'super_admin' && $m->jumlah_super_admin_aktif($id) < 1)
			{
				$g['role_id'] = 'Harus tersisa minimal satu Super Admin aktif.';
			}
		}
		if ($g) { $this->galat_isian($g); }

		if ($lama)
		{
			$m->ubah($id, array('full_name' => $nama, 'email' => $email === '' ? NULL : $email, 'role_id' => $peran));
			$this->activity_model->log('ubah', 'users', $id, 'Mengubah pengguna '.$lama['username'].' (peran: '.$this->peran_kode($peran).')', (int) $this->pengguna['id']);
		}
		else
		{
			$baru = $m->tambah($nama, $username, $email === '' ? NULL : $email, $peran, $pw);
			$this->activity_model->log('tambah', 'users', $baru, 'Membuat pengguna '.$username.' (peran: '.$this->peran_kode($peran).')', (int) $this->pengguna['id']);
		}
		flash_sukses('Pengguna "'.$nama.'" berhasil disimpan.'.($lama ? '' : ' Saat login pertama, pengguna diminta mengganti kata sandi.'));
		$this->json(200, 'Tersimpan.');
	}

	private function peran_kode($id)
	{
		$r = $this->db->select('code')->get_where('roles', array('id' => (int) $id))->row();
		return $r ? $r->code : '';
	}

	public function status($id = 0)
	{
		$this->wajib_post();
		$this->require_permission('users.manage');
		$u = $this->pengguna_model->ambil((int) $id);
		if ( ! $u) { show_404(); }
		$aktif = (int) $u['is_active'] !== 1;
		if ( ! $aktif)
		{
			if ((int) $u['id'] === (int) $this->pengguna['id']) { flash_galat('Anda tidak bisa menonaktifkan akun Anda sendiri.'); redirect('pengguna'); }
			if ($this->peran_kode($u['role_id']) === 'super_admin' && $this->pengguna_model->jumlah_super_admin_aktif((int) $u['id']) < 1) { flash_galat('Harus tersisa minimal satu Super Admin aktif.'); redirect('pengguna'); }
		}
		$this->pengguna_model->ubah((int) $id, array('is_active' => $aktif ? 1 : 0));
		$this->activity_model->log('status', 'users', (int) $id, ($aktif ? 'Mengaktifkan' : 'Menonaktifkan').' pengguna '.$u['username'], (int) $this->pengguna['id']);
		flash_sukses('Pengguna "'.$u['full_name'].'" '.($aktif ? 'diaktifkan.' : 'dinonaktifkan. Sesi yang sedang berjalan langsung berakhir.'));
		redirect('pengguna');
	}

	public function reset($id = 0)
	{
		$this->wajib_post();
		$this->require_permission('users.manage');
		$u = $this->pengguna_model->ambil((int) $id);
		if ( ! $u) { $this->json(404, 'Pengguna tidak ditemukan.'); }
		if ((int) $u['id'] === (int) $this->pengguna['id']) { $this->json(422, 'Untuk akun Anda sendiri, gunakan menu Ganti Kata Sandi.'); }
		$g = array(); $pw = (string) $this->input->post('password');
		$this->cek_password($pw, $g);
		if ($pw !== (string) $this->input->post('password2')) { $g['password2'] = 'Ulangi kata sandi tidak sama.'; }
		if ($g) { $this->galat_isian($g); }
		$this->pengguna_model->atur_password((int) $id, $pw);
		$this->activity_model->log('reset_password', 'users', (int) $id, 'Mengatur ulang kata sandi pengguna '.$u['username'], (int) $this->pengguna['id']);
		flash_sukses('Kata sandi "'.$u['full_name'].'" diatur ulang. Sampaikan kata sandi sementara ini secara langsung; pengguna wajib menggantinya saat login.');
		$this->json(200, 'OK');
	}
}
