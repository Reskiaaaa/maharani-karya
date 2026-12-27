<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Master ukuran kayu (tebal x lebar x panjang, cm). Tidak ada ukuran yang ditulis mati di kode. */
class Ukuran_kayu extends MY_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->require_permission('wood_sizes.view');
		$this->load->model('ukuran_model');
	}

	public function index()
	{
		$this->load->view('layouts/atas', array('judul' => 'Ukuran Kayu', 'breadcrumb' => array('Data Master' => 'dashboard')));
		$this->load->view('ukuran_kayu/index', array(
			'daftar' => $this->ukuran_model->semua(),
			'kelola' => can('wood_sizes.manage'),
		));
		$this->load->view('layouts/bawah', array('skrip' => array('assets/js/master.js')));
	}

	/** Angka desimal positif, koma atau titik, maks. 2 desimal. Mengembalikan string baku atau NULL. */
	private function _dimensi($mentah)
	{
		$s = str_replace(',', '.', trim((string) $mentah));
		if ( ! preg_match('/^\d{1,4}(\.\d{1,2})?$/', $s)) { return NULL; }
		return ((float) $s) > 0 ? number_format((float) $s, 2, '.', '') : NULL;
	}

	public function simpan()
	{
		$this->wajib_post();
		$this->require_permission('wood_sizes.manage');

		$id = (int) $this->input->post('id');
		$lama = NULL;
		if ($id)
		{
			$lama = $this->ukuran_model->ambil($id);
			if ( ! $lama) { $this->json(404, 'Data tidak ditemukan.'); }
		}

		$d = array();
		$g = array();
		foreach (array('thickness' => 'Tebal', 'width' => 'Lebar', 'length' => 'Panjang') as $k => $nama)
		{
			$d[$k] = $this->_dimensi($this->input->post($k));
			if ($d[$k] === NULL) { $g[$k] = $nama.' wajib angka lebih dari 0 (maks. 9999,99 cm, 2 desimal).'; }
		}

		if ( ! $g && $this->ukuran_model->kembar($d['thickness'], $d['width'], $d['length'], $id))
		{
			$g['thickness'] = 'Ukuran dengan angka yang sama sudah ada.';
		}
		if ( ! $g && $lama && $this->ukuran_model->jumlah_variasi($id) > 0
			&& ((float) $lama['thickness'] !== (float) $d['thickness'] OR (float) $lama['width'] !== (float) $d['width'] OR (float) $lama['length'] !== (float) $d['length']))
		{
			$g['thickness'] = 'Angka ukuran tidak dapat diubah karena sudah dipakai kayu. Buat ukuran baru.';
		}
		if ($g) { $this->galat_isian($g); }

		$baru = $this->ukuran_model->simpan($id, $d);
		$label = ukuran_label($d['thickness'], $d['width'], $d['length']);
		$this->activity_model->log($id ? 'ubah' : 'tambah', 'wood_sizes', $baru, ($id ? 'Mengubah' : 'Menambah').' ukuran kayu '.$label, (int) $this->pengguna['id']);
		flash_sukses('Ukuran '.$label.' berhasil disimpan.');
		$this->json(200, 'Tersimpan.');
	}

	public function status($id = 0)
	{
		$this->wajib_post();
		$this->require_permission('wood_sizes.manage');
		$z = $this->ukuran_model->ambil($id);
		if ( ! $z) { $this->json(404, 'Data tidak ditemukan.'); }

		$aktif = (int) $z['is_active'] === 1 ? 0 : 1;
		$this->ukuran_model->ubah_status($id, $aktif);
		$label = ukuran_label($z['thickness'], $z['width'], $z['length']);
		$this->activity_model->log('status', 'wood_sizes', (int) $id, ($aktif ? 'Mengaktifkan' : 'Menonaktifkan').' ukuran '.$label, (int) $this->pengguna['id']);
		flash_sukses('Ukuran '.$label.' '.($aktif ? 'diaktifkan.' : 'dinonaktifkan.'));
		redirect('ukuran-kayu');
	}

	public function hapus($id = 0)
	{
		$this->wajib_post();
		$this->require_permission('wood_sizes.manage');
		$z = $this->ukuran_model->ambil($id);
		if ( ! $z) { $this->json(404, 'Data tidak ditemukan.'); }

		$label = ukuran_label($z['thickness'], $z['width'], $z['length']);
		if ($this->ukuran_model->jumlah_variasi($id) > 0)
		{
			flash_galat('Ukuran '.$label.' sudah dipakai kayu, tidak bisa dihapus. Nonaktifkan saja.');
			redirect('ukuran-kayu');
		}
		$this->ukuran_model->hapus($id);
		$this->activity_model->log('hapus', 'wood_sizes', (int) $id, 'Menghapus ukuran '.$label, (int) $this->pengguna['id']);
		flash_sukses('Ukuran '.$label.' dihapus.');
		redirect('ukuran-kayu');
	}
}
