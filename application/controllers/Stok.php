<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Data kayu (variasi) = kombinasi jenis kayu + ukuran, lengkap dengan foto, harga per kubik, dan batas stok menipis.
 * Jumlah stok TIDAK diubah di sini; hanya berubah lewat Barang Masuk / Barang Keluar.
 */
class Stok extends MY_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->require_permission('stocks.view');
		$this->load->model('stok_model');
		$this->load->library('foto_kayu');
	}

	public function index()
	{
		$daftar = $this->stok_model->daftar();
		$lihat_harga = can('prices.view');
		if ( ! $lihat_harga)
		{
			// Harga tidak pernah dikirim ke browser pengguna yang tidak berhak
			foreach ($daftar as &$b) { $b['price_per_m3'] = NULL; $b['price_per_piece'] = NULL; }
			unset($b);
		}

		$this->load->view('layouts/atas', array('judul' => 'Stok Kayu', 'breadcrumb' => array('Data Master' => 'dashboard')));
		$this->load->view('stok/index', array(
			'daftar'      => $daftar,
			'pilihan'     => $this->stok_model->aktif_untuk_pilihan(),
			'kelola'      => can('stocks.manage'),
			'atur_harga'  => can('prices.manage'),
			'lihat_harga' => $lihat_harga,
			'atur_ambang' => can('stocks.threshold'),
			'ambang'      => $this->stok_model->ambang_default(),
		));
		$this->load->view('layouts/bawah', array('skrip' => array('assets/js/master.js', 'assets/js/stok.js')));
	}

	public function simpan()
	{
		$this->wajib_post();
		$this->require_permission('stocks.manage');

		$id = (int) $this->input->post('id');
		$lama = NULL;
		if ($id)
		{
			$lama = $this->stok_model->ambil($id);
			if ( ! $lama) { $this->json(404, 'Data tidak ditemukan.'); }
		}

		$g = array();
		$data = array();

		// Jenis & ukuran hanya ditentukan saat membuat; setelah itu terkunci
		$jenis_id = $ukuran_id = 0;
		if ( ! $lama)
		{
			$jenis_id  = (int) $this->input->post('wood_type_id');
			$ukuran_id = (int) $this->input->post('wood_size_id');
			$pil = $this->stok_model->aktif_untuk_pilihan();
			if ( ! in_array($jenis_id, array_map('intval', array_column($pil['jenis'], 'id')), TRUE)) { $g['wood_type_id'] = 'Pilih jenis kayu yang aktif.'; }
			if ( ! in_array($ukuran_id, array_map('intval', array_column($pil['ukuran'], 'id')), TRUE)) { $g['wood_size_id'] = 'Pilih ukuran yang aktif.'; }
			if ( ! $g && $this->stok_model->pasangan_ada($jenis_id, $ukuran_id)) { $g['wood_size_id'] = 'Kombinasi jenis dan ukuran ini sudah ada.'; }
		}

		// Batas stok menipis khusus kayu ini (kosong = ikut batas umum)
		// Pada ubah, kolom yang tidak dikirim dibiarkan apa adanya (tidak dianggap kosong)
		if ($this->input->post('min_stock') !== NULL)
		{
			$min = trim((string) $this->input->post('min_stock'));
			if ($min === '') { $data['min_stock'] = NULL; }
			elseif (preg_match('/^\d{1,7}$/', $min)) { $data['min_stock'] = (int) $min; }
			else { $g['min_stock'] = 'Batas stok menipis wajib bilangan bulat 0 atau lebih (atau kosongkan).'; }
		}

		if ($this->input->post('note') !== NULL)
		{
			$cat = trim((string) $this->input->post('note'));
			if (mb_strlen($cat) > 255) { $g['note'] = 'Catatan maksimal 255 karakter.'; }
			$data['note'] = $cat === '' ? NULL : $cat;
		}

		// Harga per kubik: hanya yang berhak mengatur harga; selain itu kolom diabaikan sepenuhnya
		$harga_berubah = FALSE;
		if (can('prices.manage') && $this->input->post('price_per_m3') !== NULL)
		{
			$h = str_replace(',', '.', trim((string) $this->input->post('price_per_m3')));
			if ($h === '') { $data['price_per_m3'] = NULL; }
			elseif (preg_match('/^\d{1,12}(\.\d{1,2})?$/', $h)) { $data['price_per_m3'] = $h; }
			else { $g['price_per_m3'] = 'Harga per kubik wajib angka 0 atau lebih (tanpa titik pemisah ribuan).'; }
			if ($lama && ! isset($g['price_per_m3']))
			{
				$harga_berubah = ((string) ($data['price_per_m3'] === NULL ? '' : (float) $data['price_per_m3'])) !== ((string) ($lama['price_per_m3'] === NULL ? '' : (float) $lama['price_per_m3']));
			}
		}

		// Foto
		$foto_baru = NULL;
		if ( ! $g)
		{
			list($foto_baru, $galat_foto) = $this->foto_kayu->proses('foto');
			if ($galat_foto) { $g['foto'] = $galat_foto; }
		}
		if ($g) { $this->galat_isian($g); }

		if ($foto_baru !== NULL)
		{
			$data['image'] = $foto_baru;
		}
		elseif ($lama && $this->input->post('hapus_foto') === '1')
		{
			$data['image'] = NULL;
		}

		if ($lama)
		{
			$this->stok_model->ubah($id, $data);
			if (array_key_exists('image', $data) && $lama['image'])
			{
				$this->foto_kayu->hapus($lama['image']);
			}
			$kode = $lama['code'];
			$rincian = $harga_berubah ? ' | harga/m3: '.($lama['price_per_m3'] === NULL ? '-' : (float) $lama['price_per_m3']).' -> '.($data['price_per_m3'] === NULL ? '-' : (float) $data['price_per_m3']) : '';
			$this->activity_model->log('ubah', 'stocks', $id, 'Mengubah kayu '.$kode.$rincian, (int) $this->pengguna['id']);
		}
		else
		{
			$baru = $this->stok_model->tambah($jenis_id, $ukuran_id, $data);
			if ($baru === FALSE)
			{
				$this->foto_kayu->hapus($foto_baru);
				$this->galat_isian(array('wood_size_id' => 'Gagal menyimpan (mungkin kombinasi ini baru saja dibuat pengguna lain). Muat ulang halaman.'));
			}
			$row = $this->stok_model->ambil($baru);
			$kode = $row['code'];
			$this->activity_model->log('tambah', 'stocks', $baru, 'Menambah kayu '.$kode, (int) $this->pengguna['id']);
		}

		flash_sukses('Kayu '.$kode.' berhasil disimpan.');
		$this->json(200, 'Tersimpan.');
	}

	public function status($id = 0)
	{
		$this->wajib_post();
		$this->require_permission('stocks.manage');
		$s = $this->stok_model->ambil($id);
		if ( ! $s) { $this->json(404, 'Data tidak ditemukan.'); }

		$aktif = (int) $s['is_active'] === 1 ? 0 : 1;
		if ( ! $aktif && (int) $s['quantity'] > 0)
		{
			flash_galat('Kayu '.$s['code'].' masih punya stok '.angka($s['quantity']).' '.$s['unit'].'. Keluarkan atau sesuaikan stoknya dulu sebelum dinonaktifkan.');
			redirect('stok');
		}
		$this->stok_model->ubah($id, array('is_active' => $aktif));
		$this->activity_model->log('status', 'stocks', (int) $id, ($aktif ? 'Mengaktifkan' : 'Menonaktifkan').' kayu '.$s['code'], (int) $this->pengguna['id']);
		flash_sukses('Kayu '.$s['code'].' '.($aktif ? 'diaktifkan.' : 'dinonaktifkan.'));
		redirect('stok');
	}

	public function hapus($id = 0)
	{
		$this->wajib_post();
		$this->require_permission('stocks.manage');
		$s = $this->stok_model->ambil($id);
		if ( ! $s) { $this->json(404, 'Data tidak ditemukan.'); }

		if ((int) $s['quantity'] > 0 OR $this->stok_model->punya_riwayat($id))
		{
			flash_galat('Kayu '.$s['code'].' sudah punya stok atau riwayat transaksi, tidak bisa dihapus. Nonaktifkan saja bila tidak dipakai lagi.');
			redirect('stok');
		}
		$this->stok_model->hapus($id);
		$this->foto_kayu->hapus($s['image']);
		$this->activity_model->log('hapus', 'stocks', (int) $id, 'Menghapus kayu '.$s['code'], (int) $this->pengguna['id']);
		flash_sukses('Kayu '.$s['code'].' dihapus.');
		redirect('stok');
	}

	/** Batas umum stok menipis (berlaku untuk kayu yang tidak punya batas sendiri). */
	public function ambang()
	{
		$this->wajib_post();
		$this->require_permission('stocks.threshold');

		$n = trim((string) $this->input->post('ambang'));
		if ( ! preg_match('/^\d{1,6}$/', $n))
		{
			flash_galat('Batas stok menipis wajib bilangan bulat 0 sampai 999999.');
			redirect('stok');
		}
		$lama = $this->stok_model->ambang_default();
		$this->stok_model->simpan_ambang((int) $n, (int) $this->pengguna['id']);
		$this->activity_model->log('ubah', 'settings', NULL, 'Batas stok menipis: '.$lama.' -> '.(int) $n, (int) $this->pengguna['id']);
		flash_sukses('Batas stok menipis diubah menjadi '.angka($n).'.');
		redirect('stok');
	}

	/** Kartu stok: riwayat masuk/keluar satu kayu dengan saldo berjalan. */
	public function kartu($id = 0)
	{
		$k = $this->stok_model->ambil_v((int) $id);
		if ( ! $k) { show_404(); }

		$valid = function ($v) { $d = DateTime::createFromFormat('!Y-m-d', (string) $v); return ($d && $d->format('Y-m-d') === $v) ? $v : ''; };
		$dari   = $valid($this->input->get('dari', TRUE));
		$sampai = $valid($this->input->get('sampai', TRUE));

		$saldo = 0; $awal = 0; $baris = array(); $tot_masuk = 0; $tot_keluar = 0; $dibatalkan = 0;
		foreach ($this->stok_model->pergerakan($id) as $r)
		{
			$efek = $r['status'] === 'posted' ? ($r['tipe'] === 'masuk' ? (int) $r['jml'] : -(int) $r['jml']) : 0;
			if ($r['status'] !== 'posted') { $dibatalkan++; }
			if ($dari !== '' && $r['tgl'] < $dari) { $awal += $efek; $saldo += $efek; continue; }
			if ($sampai !== '' && $r['tgl'] > $sampai) { $saldo += $efek; continue; }
			$saldo += $efek;
			$r['saldo'] = $saldo;
			if ($r['status'] === 'posted') { if ($r['tipe'] === 'masuk') { $tot_masuk += (int) $r['jml']; } else { $tot_keluar += (int) $r['jml']; } }
			$baris[] = $r;
		}
		// saldo akhir menurut transaksi (seluruh riwayat) dibandingkan dengan saldo tersimpan
		$semua = 0;
		foreach ($this->stok_model->pergerakan($id) as $r) { if ($r['status'] === 'posted') { $semua += $r['tipe'] === 'masuk' ? (int) $r['jml'] : -(int) $r['jml']; } }

		if ( ! can('prices.view')) { $k['price_per_m3'] = NULL; $k['price_per_piece'] = NULL; }

		$this->load->view('layouts/atas', array('judul' => 'Kartu Stok '.$k['code'], 'breadcrumb' => array('Stok Kayu' => 'stok')));
		$this->load->view('stok/kartu', array(
			'k' => $k, 'baris' => array_reverse($baris), 'awal' => $awal, 'dari' => $dari, 'sampai' => $sampai,
			'tot_masuk' => $tot_masuk, 'tot_keluar' => $tot_keluar, 'dibatalkan' => $dibatalkan,
			'cocok' => ($semua === (int) $k['quantity']), 'hitung' => $semua,
			'lihat_masuk' => can('stock_in.view'), 'lihat_keluar' => can('stock_out.view'),
		));
		$this->load->view('layouts/bawah');
	}

	/** Pemeriksa konsistensi: bandingkan saldo tersimpan dengan hasil hitung ulang dari seluruh transaksi. Hanya membaca, tidak mengubah data. */
	public function periksa()
	{
		$this->require_permission('stocks.manage');
		$selisih = $this->stok_model->selisih_saldo();
		$this->activity_model->log('periksa', 'stocks', NULL, 'Pemeriksaan konsistensi stok: '.($selisih ? count($selisih).' kayu tidak cocok' : 'semua cocok'), (int) $this->pengguna['id']);
		$this->json(200, $selisih ? 'Ditemukan selisih.' : 'Semua cocok.', array('jumlah_kayu' => $this->stok_model->jumlah_kayu(), 'selisih' => $selisih));
	}
}
