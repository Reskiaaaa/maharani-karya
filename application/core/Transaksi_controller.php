<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dasar bersama Barang Masuk dan Barang Keluar.
 * Subclass cukup mengisi $this->tipe ('masuk' | 'keluar').
 * Hak akses diperiksa di setiap method (bukan hanya menyembunyikan menu).
 */
abstract class Transaksi_controller extends MY_Controller {

	const PER_HALAMAN = 20;
	const TANGGAL_TERAWAL = '2020-01-01';

	protected $tipe;
	protected $izin;      // 'stock_in' atau 'stock_out'
	protected $rute;      // 'barang-masuk' atau 'barang-keluar'
	protected $judul;     // 'Barang Masuk'

	public function __construct()
	{
		parent::__construct();
		$this->require_permission($this->izin.'.view');
		$this->load->model('transaksi_model');
	}

	protected function cfg()
	{
		return array(
			'tipe' => $this->tipe, 'rute' => $this->rute, 'judul' => $this->judul,
			'bisa_catat' => can($this->izin.'.create'), 'bisa_batal' => can($this->izin.'.cancel'),
		);
	}

	private function _tanggal_valid($s)
	{
		$d = DateTime::createFromFormat('!Y-m-d', (string) $s);
		return ($d && $d->format('Y-m-d') === $s) ? $s : '';
	}

	public function index()
	{
		$f = array(
			'dari'   => $this->_tanggal_valid($this->input->get('dari', TRUE)),
			'sampai' => $this->_tanggal_valid($this->input->get('sampai', TRUE)),
			'status' => in_array($this->input->get('status'), array('posted', 'cancelled'), TRUE) ? $this->input->get('status') : '',
			'q'      => mb_substr(trim((string) $this->input->get('q', TRUE)), 0, 60),
		);
		$total   = $this->transaksi_model->hitung($this->tipe, $f);
		$halaman_total = max(1, (int) ceil($total / self::PER_HALAMAN));
		$halaman = min($halaman_total, max(1, (int) $this->input->get('hal')));

		$this->load->view('layouts/atas', array('judul' => $this->judul, 'breadcrumb' => array('Transaksi' => 'dashboard')));
		$this->load->view('transaksi/daftar', array_merge($this->cfg(), array(
			'daftar' => $this->transaksi_model->daftar($this->tipe, $f, self::PER_HALAMAN, ($halaman - 1) * self::PER_HALAMAN),
			'f' => $f, 'total' => $total, 'halaman' => $halaman, 'halaman_total' => $halaman_total,
		)));
		$this->load->view('layouts/bawah');
	}

	public function baru()
	{
		$this->require_permission($this->izin.'.create');
		$this->load->view('layouts/atas', array('judul' => 'Catat '.$this->judul, 'breadcrumb' => array($this->judul => $this->rute)));
		$this->load->view('transaksi/form', array_merge($this->cfg(), array(
			'pilihan' => $this->transaksi_model->pilihan_kayu(), 'hari_ini' => date('Y-m-d'), 'terawal' => self::TANGGAL_TERAWAL,
		)));
		$this->load->view('layouts/bawah', array('skrip' => array('assets/js/master.js', 'assets/js/transaksi.js')));
	}

	public function simpan()
	{
		$this->wajib_post();
		$this->require_permission($this->izin.'.create');

		$g = array();
		$tanggal = trim((string) $this->input->post('tanggal'));
		if ($this->_tanggal_valid($tanggal) === '') { $g['tanggal'] = 'Tanggal tidak valid.'; }
		elseif ($tanggal > date('Y-m-d')) { $g['tanggal'] = 'Tanggal tidak boleh lebih dari hari ini ('.date('d-m-Y').').'; }
		elseif ($tanggal < self::TANGGAL_TERAWAL) { $g['tanggal'] = 'Tanggal terlalu lama (paling awal 01-01-2020).'; }

		$catatan = trim((string) $this->input->post('catatan'));
		if (mb_strlen($catatan) > 255) { $g['catatan'] = 'Catatan maksimal 255 karakter.'; }

		$tujuan = '';
		if ($this->tipe === 'keluar')
		{
			$tujuan = trim((string) $this->input->post('tujuan'));
			$n = mb_strlen($tujuan);
			if ($n < 3 OR $n > 255) { $g['tujuan'] = 'Tujuan pengiriman wajib diisi (3 sampai 255 karakter).'; }
		}

		// Baris kayu
		$ids = $this->input->post('stock_id');
		$jml = $this->input->post('jumlah');
		$baris = array();
		if ( ! is_array($ids) OR ! is_array($jml) OR count($ids) !== count($jml) OR ! $ids)
		{
			$g['umum'] = 'Tambahkan minimal satu kayu.';
		}
		elseif (count($ids) > Transaksi_model::MAKS_BARIS)
		{
			$g['umum'] = 'Maksimal '.Transaksi_model::MAKS_BARIS.' baris kayu per transaksi.';
		}
		else
		{
			$terpakai = array();
			foreach (array_values($ids) as $i => $sid)
			{
				$j = isset($jml[$i]) ? trim((string) $jml[$i]) : '';
				$sid = trim((string) $sid);
				if ( ! preg_match('/^\d{1,10}$/', $sid) OR (int) $sid < 1) { $g['baris_'.$i] = 'Pilih kayu.'; continue; }
				if (isset($terpakai[(int) $sid])) { $g['baris_'.$i] = 'Kayu ini sudah ada di baris lain. Gabungkan jumlahnya.'; continue; }
				$terpakai[(int) $sid] = TRUE;
				if ( ! preg_match('/^\d{1,7}$/', $j) OR (int) $j < 1 OR (int) $j > Transaksi_model::MAKS_JUMLAH)
				{
					$g['baris_'.$i] = 'Jumlah wajib bilangan bulat 1 sampai '.number_format(Transaksi_model::MAKS_JUMLAH, 0, ',', '.').'.'; continue;
				}
				$baris[] = array('stock_id' => (int) $sid, 'jumlah' => (int) $j);
			}
		}
		if ($g) { $this->galat_isian($g); }

		$hasil = $this->transaksi_model->catat($this->tipe, $tanggal, $catatan, $tujuan, $baris, (int) $this->pengguna['id']);
		if ( ! $hasil['ok']) { $this->galat_isian($hasil['galat']); }

		$total = array_sum(array_column($baris, 'jumlah'));
		$this->activity_model->log('tambah', $this->izin, $hasil['id'], 'Mencatat '.strtolower($this->judul).' '.$hasil['no'].' ('.count($baris).' kayu, '.$total.' batang)', (int) $this->pengguna['id']);
		flash_sukses($this->judul.' '.$hasil['no'].' berhasil dicatat. Stok sudah diperbarui.');
		$this->json(200, 'Tersimpan.', array('redirect' => site_url($this->rute.'/detail/'.$hasil['id'])));
	}

	public function detail($id = 0)
	{
		$t = $this->transaksi_model->ambil($this->tipe, (int) $id);
		if ( ! $t) { show_404(); }

		$this->load->view('layouts/atas', array('judul' => $t['transaction_no'], 'breadcrumb' => array($this->judul => $this->rute)));
		$this->load->view('transaksi/detail', array_merge($this->cfg(), array('t' => $t)));
		$this->load->view('layouts/bawah');
	}

	public function batal($id = 0)
	{
		$this->wajib_post();
		$this->require_permission($this->izin.'.cancel');

		$alasan = trim((string) $this->input->post('alasan'));
		$n = mb_strlen($alasan);
		if ($n < 3 OR $n > 255)
		{
			flash_galat('Alasan pembatalan wajib diisi (3 sampai 255 karakter).');
			redirect($this->rute.'/detail/'.(int) $id);
		}
		$hasil = $this->transaksi_model->batalkan($this->tipe, (int) $id, $alasan, (int) $this->pengguna['id']);
		if ( ! $hasil['ok'])
		{
			flash_galat($hasil['galat']);
			redirect($this->rute.'/detail/'.(int) $id);
		}
		$this->activity_model->log('batal', $this->izin, (int) $id, 'Membatalkan '.strtolower($this->judul).' '.$hasil['no'].' - alasan: '.$alasan, (int) $this->pengguna['id']);
		flash_sukses($this->judul.' '.$hasil['no'].' dibatalkan dan stok dikembalikan.');
		redirect($this->rute.'/detail/'.(int) $id);
	}
}
