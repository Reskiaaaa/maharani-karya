<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Log aktivitas (hanya-baca): siapa melakukan apa dan kapan. */
class Log_aktivitas extends MY_Controller {

	const PER_HALAMAN = 50;

	public function __construct()
	{
		parent::__construct();
		$this->require_permission('activity_logs.view');
	}

	public function index()
	{
		$g = array();
		$tgl = function ($n) use (&$g)
		{
			$v = $this->input->get($n);
			if ($v === NULL OR $v === '') { return ''; }
			$d = DateTime::createFromFormat('!Y-m-d', (string) $v);
			if ( ! $d OR $d->format('Y-m-d') !== $v) { $g[$n] = 'Format tanggal tidak valid.'; return ''; }
			return $v;
		};
		$dari = $tgl('dari'); $sampai = $tgl('sampai');
		if ($dari && $sampai && $dari > $sampai) { $g['sampai'] = 'Tanggal akhir tidak boleh sebelum tanggal awal.'; }
		$pengguna = $this->input->get('pengguna'); $modul = $this->input->get('modul'); $cari = trim((string) $this->input->get('q')); $hal = $this->input->get('halaman');
		if ($pengguna !== NULL && $pengguna !== '' && ( ! ctype_digit((string) $pengguna) OR strlen($pengguna) > 10)) { $g['pengguna'] = 'Pengguna tidak valid.'; }
		if ($modul !== NULL && $modul !== '' && ! preg_match('/^[a-z_]{1,40}$/', $modul)) { $g['modul'] = 'Modul tidak valid.'; }
		if (mb_strlen($cari) > 60) { $g['q'] = 'Maksimal 60 karakter.'; }
		if ($hal !== NULL && $hal !== '' && ( ! ctype_digit((string) $hal) OR (int) $hal < 1 OR strlen($hal) > 6)) { $g['halaman'] = 'Halaman tidak valid.'; }
		$hal = max(1, (int) $hal);

		$total = 0; $baris = array();
		if ( ! $g)
		{
			$saring = function () use ($dari, $sampai, $pengguna, $modul, $cari)
			{
				if ($dari) { $this->db->where('l.created_at >=', $dari.' 00:00:00'); }
				if ($sampai) { $this->db->where('l.created_at <=', $sampai.' 23:59:59'); }
				if ($pengguna !== NULL && $pengguna !== '') { $this->db->where('l.user_id', (int) $pengguna); }
				if ($modul) { $this->db->where('l.module', $modul); }
				if ($cari !== '') { $this->db->group_start()->like('l.description', $cari)->or_like('l.action', $cari)->group_end(); }
			};
			$saring(); $total = $this->db->from('activity_logs l')->count_all_results();
			$saring();
			$baris = $this->db->select('l.id, l.created_at, l.action, l.module, l.description, l.ip_address, u.full_name, u.username, k.name AS kunci', FALSE)
				->from('activity_logs l')->join('users u', 'u.id = l.user_id', 'left')->join('api_keys k', 'k.id = l.api_key_id', 'left')
				->order_by('l.id', 'DESC')->limit(self::PER_HALAMAN, ($hal - 1) * self::PER_HALAMAN)->get()->result_array();
		}
		$query = http_build_query(array_filter(array('dari' => $dari, 'sampai' => $sampai, 'pengguna' => $pengguna, 'modul' => $modul, 'q' => $cari), function ($v) { return $v !== NULL && $v !== ''; }));
		$this->load->view('layouts/atas', array('judul' => 'Log Aktivitas', 'breadcrumb' => array('Pengaturan' => 'dashboard')));
		$this->load->view('log/index', array('baris' => $baris, 'total' => $total, 'hal' => $hal, 'per' => self::PER_HALAMAN, 'galat' => $g, 'query' => $query,
			'f' => array('dari' => $dari, 'sampai' => $sampai, 'pengguna' => (string) $pengguna, 'modul' => (string) $modul, 'q' => $cari),
			'daftar_pengguna' => $this->db->select('id, full_name')->order_by('full_name')->get('users')->result_array(),
			'daftar_modul' => array_column($this->db->query('SELECT DISTINCT module FROM activity_logs ORDER BY module')->result_array(), 'module')));
		$this->load->view('layouts/bawah');
	}
}
