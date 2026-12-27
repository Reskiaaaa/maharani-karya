<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Laporan stok, barang masuk/keluar, mutasi, dan ringkasan periode. Ekspor PDF, Excel, dan cetak. */
class Laporan extends MY_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->require_permission('reports.view');
		$this->load->model('laporan_model');
	}

	/** Baca dan validasi filter dari query string. @return array [jenis, filter, galat] */
	private function filter($paksa = NULL)
	{
		$g = array();
		$jenis = $paksa !== NULL ? (string) $paksa : (string) $this->input->get('jenis');
		if ($jenis === '') { $jenis = 'stok'; }
		if ( ! isset(Laporan_model::$jenis[$jenis])) { $g['jenis'] = 'Jenis laporan tidak dikenal.'; $jenis = 'stok'; }

		$tgl = function ($nama, $bawaan) use (&$g)
		{
			$v = $this->input->get($nama);
			if ($v === NULL OR $v === '') { return $bawaan; }
			$d = DateTime::createFromFormat('!Y-m-d', (string) $v);
			if ( ! $d OR $d->format('Y-m-d') !== $v) { $g[$nama] = 'Format tanggal tidak valid.'; return $bawaan; }
			return $v;
		};
		$f = array('dari' => $tgl('dari', date('Y-m-01')), 'sampai' => $tgl('sampai', date('Y-m-d')), 'jenis_kayu' => '', 'status' => '', 'per' => 'harian');
		if ($f['dari'] > $f['sampai']) { $g['sampai'] = 'Tanggal akhir tidak boleh sebelum tanggal awal.'; }
		elseif ((strtotime($f['sampai']) - strtotime($f['dari'])) / 86400 > 3660) { $g['sampai'] = 'Rentang maksimal 10 tahun.'; }

		$jk = $this->input->get('jenis_kayu');
		if ($jk !== NULL && $jk !== '')
		{
			if ( ! ctype_digit((string) $jk) OR strlen($jk) > 10) { $g['jenis_kayu'] = 'Jenis kayu tidak valid.'; } else { $f['jenis_kayu'] = (int) $jk; }
		}
		$st = $this->input->get('status');
		if ($st !== NULL && $st !== '')
		{
			if ( ! in_array($st, array('tersedia', 'menipis', 'habis'), TRUE)) { $g['status'] = 'Status tidak valid.'; } else { $f['status'] = $st; }
		}
		$per = $this->input->get('per');
		if ($per !== NULL && $per !== '')
		{
			if ( ! in_array($per, array('harian', 'bulanan'), TRUE)) { $g['per'] = 'Pilihan: harian atau bulanan.'; } else { $f['per'] = $per; }
		}
		return array($jenis, $f, $g);
	}

	public function index()
	{
		list($jenis, $f, $g) = $this->filter();
		$lap = NULL; $dipotong = FALSE;
		if ( ! $g)
		{
			$lap = $this->laporan_model->bangun($jenis, $f, can('prices.view'));
			if (count($lap['baris']) > Laporan_model::MAKS_BARIS) { $g['sampai'] = 'Data terlalu banyak (lebih dari '.angka(Laporan_model::MAKS_BARIS).' baris). Persempit periode.'; $lap = NULL; }
			elseif (count($lap['baris']) > 300) { $dipotong = count($lap['baris']); $lap['baris'] = array_slice($lap['baris'], 0, 300); }
		}
		$this->load->view('layouts/atas', array('judul' => 'Laporan'));
		$this->load->view('laporan/index', array(
			'jenis' => $jenis, 'f' => $f, 'galat' => $g, 'lap' => $lap, 'dipotong' => $dipotong,
			'daftar_jenis' => Laporan_model::$jenis, 'jenis_kayu' => $this->db->order_by('name')->get('wood_types')->result_array(),
			'boleh_ekspor' => can('reports.export'),
			'query' => http_build_query(array_filter(array('dari' => $f['dari'], 'sampai' => $f['sampai'], 'jenis_kayu' => $f['jenis_kayu'], 'status' => $f['status'], 'per' => $f['per']), function ($v) { return $v !== ''; })),
		));
		$this->load->view('layouts/bawah', array('skrip' => array('assets/js/laporan.js')));
	}

	/** laporan/unduh/{jenis}/{pdf|xlsx|cetak}?filter... */
	public function unduh($jenis = '', $format = '')
	{
		$this->require_permission('reports.export');
		if ( ! in_array($format, array('pdf', 'xlsx', 'cetak'), TRUE)) { show_404(); }
		list($j, $f, $g) = $this->filter($jenis);
		if ($j !== $jenis OR $g)
		{
			set_status_header(422);
			show_error('Parameter laporan tidak valid: '.html_escape(implode(' ', $g ?: array('jenis laporan'))), 422, 'Laporan tidak dapat dibuat');
		}
		$lap = $this->laporan_model->bangun($jenis, $f, can('prices.view'));
		if (count($lap['baris']) > Laporan_model::MAKS_BARIS) { show_error('Data terlalu banyak. Persempit periode laporan.', 422, 'Laporan tidak dapat dibuat'); }

		$nama = $this->pengguna['full_name'];
		$berkas = 'laporan-'.$jenis.'-'.date('Ymd-His');
		$this->activity_model->log('ekspor', 'reports', NULL, 'Laporan '.$jenis.' ('.$format.'), '.$lap['periode'], (int) $this->pengguna['id']);
		$this->output->set_header('Cache-Control: no-store');

		if ($format === 'cetak')
		{
			$this->load->view('laporan/cetak', array('lap' => $lap, 'pembuat' => $nama));
			return;
		}
		if ($format === 'pdf')
		{
			$this->load->library('pdf_laporan');
			$isi = $this->pdf_laporan->buat($lap, $nama);
			$this->output->set_content_type('application/pdf')->set_header('Content-Disposition: inline; filename="'.$berkas.'.pdf"')->set_output($isi);
			return;
		}
		$this->load->library('xlsx_writer');
		if ( ! Xlsx_writer::tersedia()) { show_error('Ekstensi PHP "zip" belum aktif. Aktifkan extension=zip di php.ini lalu restart Apache.', 500, 'Excel tidak tersedia'); }
		$isi = Xlsx_writer::buat($lap, $nama);
		if ($isi === NULL) { show_error('Gagal membuat berkas Excel.', 500); }
		$this->output->set_content_type('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
			->set_header('Content-Disposition: attachment; filename="'.$berkas.'.xlsx"')->set_header('X-Content-Type-Options: nosniff')->set_output($isi);
	}
}
