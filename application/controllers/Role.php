<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Manajemen Role dan Matriks Hak Akses (akses menu + izin aksi per role). */
class Role extends MY_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->require_permission('roles.manage');
		$this->load->model('role_model');
	}

	public function index()
	{
		$this->load->view('layouts/atas', array('judul' => 'Manajemen Role'));
		$this->load->view('role/index', array(
			'roles'  => $this->role_model->semua(),
			'menus'  => $this->role_model->menu_halaman(),
			'akses'  => $this->role_model->akses_menu_semua(),
		));
		$this->load->view('layouts/bawah');
	}

	private function validasi_isian(&$nama, &$ket, $id = 0)
	{
		$nama = trim(preg_replace('/\s+/', ' ', (string) $this->input->post('name')));
		$ket  = trim((string) $this->input->post('description'));
		if (mb_strlen($nama) < 3 OR mb_strlen($nama) > 50) { return 'Nama role wajib 3 sampai 50 karakter.'; }
		if (mb_strlen($ket) > 255) { return 'Deskripsi maksimal 255 karakter.'; }
		if ($this->role_model->nama_dipakai($nama, $id)) { return 'Nama role sudah dipakai.'; }
		return NULL;
	}

	public function simpan()
	{
		$this->wajib_post();
		$id = (int) $this->input->post('id');
		$lama = NULL;
		if ($id) { $lama = $this->role_model->ambil($id); if ( ! $lama) { show_404(); } }
		$galat = $this->validasi_isian($nama, $ket, $id);
		if ($galat) { flash_galat($galat); redirect('role'); }

		if ($lama)
		{
			$this->role_model->ubah($id, $nama, $ket);
			$this->activity_model->log('ubah', 'roles', $id, 'Mengubah role '.$lama['code'], (int) $this->pengguna['id']);
			flash_sukses('Role "'.$nama.'" diperbarui.');
			redirect('role');
		}
		$baru = $this->role_model->tambah($nama, $ket);
		$this->activity_model->log('tambah', 'roles', $baru, 'Membuat role '.$nama, (int) $this->pengguna['id']);
		flash_sukses('Role "'.$nama.'" dibuat. Atur menu dan izinnya di bawah ini.');
		redirect('role/akses/'.$baru);
	}

	public function hapus($id = 0)
	{
		$this->wajib_post();
		$r = $this->role_model->ambil((int) $id);
		if ( ! $r) { show_404(); }
		if ((int) $r['is_system'] === 1) { flash_galat('Role bawaan sistem tidak dapat dihapus.'); redirect('role'); }
		$pakai = $this->db->where('role_id', (int) $id)->count_all_results('users');
		if ($pakai > 0) { flash_galat('Role masih dipakai '.$pakai.' pengguna. Pindahkan penggunanya dulu.'); redirect('role'); }
		$this->role_model->hapus((int) $id);
		$this->activity_model->log('hapus', 'roles', (int) $id, 'Menghapus role '.$r['code'], (int) $this->pengguna['id']);
		flash_sukses('Role "'.$r['name'].'" dihapus.');
		redirect('role');
	}

	public function akses($id = 0)
	{
		$r = $this->role_model->ambil((int) $id);
		if ( ! $r) { show_404(); }
		$this->load->view('layouts/atas', array('judul' => 'Atur Akses: '.$r['name'], 'breadcrumb' => array('Manajemen Role' => 'role')));
		$this->load->view('role/akses', array(
			'role'      => $r,
			'terkunci'  => $r['code'] === 'super_admin',
			'menus'     => $this->role_model->menu_halaman(),
			'menu_role' => $this->role_model->menu_role($r['id']),
			'aksi'      => $this->role_model->izin_aksi(),
			'izin_role' => $this->role_model->izin_role($r['id']),
		));
		$this->load->view('layouts/bawah');
	}

	public function simpan_akses($id = 0)
	{
		$this->wajib_post();
		$r = $this->role_model->ambil((int) $id);
		if ( ! $r) { show_404(); }
		if ($r['code'] === 'super_admin') { flash_galat('Akses Super Admin dikunci agar sistem tidak terkunci.'); redirect('role'); }

		$menu_sah = array();
		foreach ($this->role_model->menu_halaman() as $m) { $menu_sah[(int) $m['id']] = TRUE; }
		$aksi_sah = array();
		foreach ($this->role_model->izin_aksi() as $p) { $aksi_sah[(int) $p['id']] = TRUE; }

		$menu = array(); $aksi = array();
		foreach ((array) $this->input->post('menu') as $v) { if (ctype_digit((string) $v) && isset($menu_sah[(int) $v])) { $menu[(int) $v] = (int) $v; } }
		foreach ((array) $this->input->post('izin') as $v) { if (ctype_digit((string) $v) && isset($aksi_sah[(int) $v])) { $aksi[(int) $v] = (int) $v; } }

		if ( ! $this->role_model->simpan_akses((int) $id, array_values($menu), array_values($aksi)))
		{
			flash_galat('Gagal menyimpan akses.'); redirect('role/akses/'.(int) $id);
		}
		$this->activity_model->log('atur_akses', 'roles', (int) $id, 'Mengatur akses role '.$r['code'].' ('.count($menu).' menu, '.count($aksi).' izin aksi)', (int) $this->pengguna['id']);
		flash_sukses('Akses role "'.$r['name'].'" disimpan. Berlaku langsung pada permintaan berikutnya.');
		redirect('role');
	}
}
