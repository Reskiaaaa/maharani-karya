<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Master jenis kayu (Kamper, Bengkirai, Kruing, dst.). */
class Jenis_kayu extends MY_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->require_permission('wood_types.view');
		$this->load->model('jenis_model');
	}

	public function index()
	{
		$this->load->view('layouts/atas', array('judul' => 'Jenis Kayu', 'breadcrumb' => array('Data Master' => 'dashboard')));
		$this->load->view('jenis_kayu/index', array(
			'daftar' => $this->jenis_model->semua(),
			'kelola' => can('wood_types.manage'),
		));
		$this->load->view('layouts/bawah', array('skrip' => array('assets/js/master.js')));
	}

	public function simpan()
	{
		$this->wajib_post();
		$this->require_permission('wood_types.manage');

		$id   = (int) $this->input->post('id');
		$kode = strtoupper(trim((string) $this->input->post('code')));
		$nama = trim((string) $this->input->post('name'));
		$ket  = trim((string) $this->input->post('description'));

		$lama = NULL;
		if ($id)
		{
			$lama = $this->jenis_model->ambil($id);
			if ( ! $lama) { $this->json(404, 'Data tidak ditemukan.'); }
		}

		$g = array();
		if ( ! preg_match('/^[A-Z]{2,5}$/', $kode)) { $g['code'] = 'Kode wajib 2 sampai 5 huruf (A-Z), tanpa angka atau spasi.'; }
		$n = mb_strlen($nama);
		if ($n < 2 OR $n > 60) { $g['name'] = 'Nama jenis kayu wajib 2 sampai 60 karakter.'; }
		if (mb_strlen($ket) > 255) { $g['description'] = 'Keterangan maksimal 255 karakter.'; }

		if ( ! isset($g['code']) && $this->jenis_model->kode_dipakai($kode, $id)) { $g['code'] = 'Kode sudah dipakai jenis kayu lain.'; }
		if ( ! isset($g['name']) && $this->jenis_model->nama_dipakai($nama, $id)) { $g['name'] = 'Nama sudah dipakai jenis kayu lain.'; }
		if ($lama && ! isset($g['code']) && $kode !== $lama['code'] && $this->jenis_model->jumlah_variasi($id) > 0)
		{
			$g['code'] = 'Kode tidak dapat diubah karena sudah dipakai kayu (kode barang memakai awalan ini).';
		}
		if ($g) { $this->galat_isian($g); }

		$baru = $this->jenis_model->simpan($id, array('code' => $kode, 'name' => $nama, 'description' => $ket === '' ? NULL : $ket));
		$this->activity_model->log($id ? 'ubah' : 'tambah', 'wood_types', $baru, ($id ? 'Mengubah' : 'Menambah').' jenis kayu '.$kode.' - '.$nama, (int) $this->pengguna['id']);
		flash_sukses('Jenis kayu "'.$nama.'" berhasil disimpan.');
		$this->json(200, 'Tersimpan.');
	}

	public function status($id = 0)
	{
		$this->wajib_post();
		$this->require_permission('wood_types.manage');
		$j = $this->jenis_model->ambil($id);
		if ( ! $j) { $this->json(404, 'Data tidak ditemukan.'); }

		$aktif = (int) $j['is_active'] === 1 ? 0 : 1;
		$this->jenis_model->ubah_status($id, $aktif);
		$this->activity_model->log('status', 'wood_types', (int) $id, ($aktif ? 'Mengaktifkan' : 'Menonaktifkan').' jenis kayu '.$j['name'], (int) $this->pengguna['id']);
		flash_sukses('Jenis kayu "'.$j['name'].'" '.($aktif ? 'diaktifkan.' : 'dinonaktifkan.'));
		redirect('jenis-kayu');
	}

	public function hapus($id = 0)
	{
		$this->wajib_post();
		$this->require_permission('wood_types.manage');
		$j = $this->jenis_model->ambil($id);
		if ( ! $j) { $this->json(404, 'Data tidak ditemukan.'); }

		if ($this->jenis_model->jumlah_variasi($id) > 0)
		{
			flash_galat('Jenis kayu "'.$j['name'].'" sudah dipakai kayu, tidak bisa dihapus. Nonaktifkan saja.');
			redirect('jenis-kayu');
		}
		$this->jenis_model->hapus($id);
		$this->activity_model->log('hapus', 'wood_types', (int) $id, 'Menghapus jenis kayu '.$j['code'].' - '.$j['name'], (int) $this->pengguna['id']);
		flash_sukses('Jenis kayu "'.$j['name'].'" dihapus.');
		redirect('jenis-kayu');
	}
}
