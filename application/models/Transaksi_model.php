<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Transaksi barang masuk (stock_in) dan barang keluar (stock_out).
 *
 * Setiap pencatatan / pembatalan berjalan dalam SATU transaksi database:
 *  - baris stok dikunci (SELECT ... FOR UPDATE, urut id agar tidak deadlock),
 *  - saldo diperiksa di dalam kunci (stok tidak mungkin minus walau dua petugas mencatat bersamaan),
 *  - header, rincian, nomor urut, dan saldo stok diubah bersama; bila satu gagal, semuanya dibatalkan.
 */
class Transaksi_model extends MY_Model {

	const MAKS_BARIS = 50;
	const MAKS_JUMLAH = 1000000;
	const MAKS_SALDO = 2000000000;

	private $peta = array(
		'masuk'  => array('h' => 'stock_in',  'd' => 'stock_in_details',  'fk' => 'stock_in_id',  'awalan' => 'BM'),
		'keluar' => array('h' => 'stock_out', 'd' => 'stock_out_details', 'fk' => 'stock_out_id', 'awalan' => 'BK'),
	);

	private function p($tipe)
	{
		if ( ! isset($this->peta[$tipe])) { show_error('Jenis transaksi tidak dikenal.', 500); }
		return $this->peta[$tipe];
	}

	// ------------------------------------------------------------------ daftar

	private function _saring($tipe, array $f)
	{
		$p = $this->p($tipe);
		if ( ! empty($f['dari']))   { $this->db->where('h.transaction_date >=', $f['dari']); }
		if ( ! empty($f['sampai'])) { $this->db->where('h.transaction_date <=', $f['sampai']); }
		if ( ! empty($f['status'])) { $this->db->where('h.status', $f['status']); }
		if ( ! empty($f['q']))
		{
			$this->db->group_start()->like('h.transaction_no', $f['q']);
			if ($tipe === 'keluar') { $this->db->or_like('h.destination', $f['q']); }
			$this->db->or_like('h.note', $f['q'])->group_end();
		}
		return $p;
	}

	public function hitung($tipe, array $f)
	{
		$p = $this->_saring($tipe, $f);
		return $this->db->from($p['h'].' h')->count_all_results();
	}

	public function daftar($tipe, array $f, $batas, $mulai)
	{
		$p = $this->_saring($tipe, $f);
		return $this->db
			->select('h.*, u.full_name AS pencatat', FALSE)
			->select('(SELECT COUNT(*) FROM '.$p['d'].' d WHERE d.'.$p['fk'].' = h.id) AS jumlah_item', FALSE)
			->select('(SELECT COALESCE(SUM(d.quantity),0) FROM '.$p['d'].' d WHERE d.'.$p['fk'].' = h.id) AS total', FALSE)
			->from($p['h'].' h')->join('users u', 'u.id = h.created_by')
			->order_by('h.transaction_date', 'DESC')->order_by('h.id', 'DESC')
			->limit((int) $batas, (int) $mulai)->get()->result_array();
	}

	public function ambil($tipe, $id)
	{
		$p = $this->p($tipe);
		$h = $this->db
			->select('h.*, u.full_name AS pencatat, c.full_name AS pembatal', FALSE)
			->from($p['h'].' h')->join('users u', 'u.id = h.created_by')->join('users c', 'c.id = h.cancelled_by', 'left')
			->where('h.id', (int) $id)->get()->row_array();
		if ( ! $h) { return NULL; }

		$h['items'] = $this->db
			->select('d.id AS detail_id, d.quantity AS jumlah, s.id, s.code, s.wood_type, s.size_label, s.unit, s.image', FALSE)
			->from($p['d'].' d')->join('v_stocks s', 's.id = d.stock_id')
			->where('d.'.$p['fk'], (int) $id)->order_by('s.code')->get()->result_array();
		return $h;
	}

	/** Kayu aktif untuk pilihan pada form (beserta stok saat ini). */
	public function pilihan_kayu()
	{
		return $this->db->select('id, code, wood_type, size_label, quantity, unit')->where('is_active', 1)
			->order_by('wood_type')->order_by('thickness')->order_by('width')->order_by('length')->get('v_stocks')->result_array();
	}

	// ------------------------------------------------------------------ simpan

	/**
	 * @param array $baris  [ ['stock_id'=>int, 'jumlah'=>int], ... ]  (sudah divalidasi bentuknya oleh controller)
	 * @return array ['ok'=>TRUE,'id'=>,'no'=>] atau ['ok'=>FALSE,'galat'=>array kolom=>pesan]
	 */
	public function catat($tipe, $tanggal, $catatan, $tujuan, array $baris, $user_id)
	{
		$p = $this->p($tipe);
		$galat = array();
		$ids = array_map(function ($b) { return (int) $b['stock_id']; }, $baris);
		sort($ids);

		$debug = $this->db->db_debug;
		$this->db->db_debug = FALSE;
		$this->db->trans_begin();

		// 1. kunci semua baris stok yang dipakai
		$kunci = array();
		foreach ($this->db->query('SELECT id, code, quantity, is_active, unit FROM stocks WHERE id IN ('.implode(',', $ids).') ORDER BY id FOR UPDATE')->result_array() as $r)
		{
			$kunci[(int) $r['id']] = $r;
		}

		// 2. periksa di dalam kunci
		foreach ($baris as $i => $b)
		{
			$s = isset($kunci[(int) $b['stock_id']]) ? $kunci[(int) $b['stock_id']] : NULL;
			if ( ! $s) { $galat['baris_'.$i] = 'Kayu tidak ditemukan.'; continue; }
			if ((int) $s['is_active'] !== 1) { $galat['baris_'.$i] = $s['code'].' tidak aktif, tidak bisa dipakai transaksi baru.'; continue; }
			if ($tipe === 'keluar' && (int) $b['jumlah'] > (int) $s['quantity'])
			{
				$galat['baris_'.$i] = 'Stok '.$s['code'].' hanya '.number_format((int) $s['quantity'], 0, ',', '.').' '.$s['unit'].'; tidak cukup untuk '.number_format((int) $b['jumlah'], 0, ',', '.').'.';
			}
			if ($tipe === 'masuk' && (int) $s['quantity'] + (int) $b['jumlah'] > self::MAKS_SALDO)
			{
				$galat['baris_'.$i] = 'Jumlah stok '.$s['code'].' akan melebihi batas sistem.';
			}
		}
		if ($galat)
		{
			$this->db->trans_rollback();
			$this->db->db_debug = $debug;
			return array('ok' => FALSE, 'galat' => $galat);
		}

		// 3. nomor urut harian (baris dikunci oleh penulisan ini sampai commit)
		$this->db->query('INSERT INTO number_sequences (prefix, seq_date, last_number) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE last_number = last_number + 1', array($p['awalan'], $tanggal));
		$urut = (int) $this->db->query('SELECT last_number FROM number_sequences WHERE prefix = ? AND seq_date = ?', array($p['awalan'], $tanggal))->row()->last_number;
		$no = $p['awalan'].'-'.date('Ymd', strtotime($tanggal)).'-'.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);

		// 4. header, rincian, saldo
		$header = array('transaction_no' => $no, 'transaction_date' => $tanggal, 'note' => $catatan === '' ? NULL : $catatan, 'status' => 'posted', 'created_by' => (int) $user_id);
		if ($tipe === 'keluar') { $header['destination'] = $tujuan; }
		$this->db->insert($p['h'], $header);
		$id = (int) $this->db->insert_id();

		foreach ($baris as $b)
		{
			$this->db->insert($p['d'], array($p['fk'] => $id, 'stock_id' => (int) $b['stock_id'], 'quantity' => (int) $b['jumlah']));
			$this->db->query('UPDATE stocks SET quantity = quantity '.($tipe === 'masuk' ? '+' : '-').' ? WHERE id = ?', array((int) $b['jumlah'], (int) $b['stock_id']));
		}

		if ($this->db->trans_status() === FALSE)
		{
			$this->db->trans_rollback();
			$this->db->db_debug = $debug;
			return array('ok' => FALSE, 'galat' => array('umum' => 'Transaksi gagal disimpan dan dibatalkan seluruhnya. Tidak ada stok yang berubah. Coba lagi.'));
		}
		$this->db->trans_commit();
		$this->db->db_debug = $debug;
		return array('ok' => TRUE, 'id' => $id, 'no' => $no);
	}

	// ------------------------------------------------------------------ batal

	public function batalkan($tipe, $id, $alasan, $user_id)
	{
		$p = $this->p($tipe);
		$debug = $this->db->db_debug;
		$this->db->db_debug = FALSE;
		$this->db->trans_begin();

		$h = $this->db->query('SELECT id, transaction_no, status FROM '.$p['h'].' WHERE id = ? FOR UPDATE', array((int) $id))->row_array();
		if ( ! $h) { $this->db->trans_rollback(); $this->db->db_debug = $debug; return array('ok' => FALSE, 'galat' => 'Transaksi tidak ditemukan.'); }
		if ($h['status'] !== 'posted') { $this->db->trans_rollback(); $this->db->db_debug = $debug; return array('ok' => FALSE, 'galat' => 'Transaksi ini sudah dibatalkan sebelumnya.'); }

		$rinci = $this->db->query('SELECT stock_id, quantity FROM '.$p['d'].' WHERE '.$p['fk'].' = ? ORDER BY stock_id', array((int) $id))->result_array();
		$ids = array_map(function ($r) { return (int) $r['stock_id']; }, $rinci);
		$kunci = array();
		foreach ($this->db->query('SELECT id, code, quantity, unit FROM stocks WHERE id IN ('.implode(',', $ids).') ORDER BY id FOR UPDATE')->result_array() as $r) { $kunci[(int) $r['id']] = $r; }

		foreach ($rinci as $r)
		{
			$s = $kunci[(int) $r['stock_id']];
			if ($tipe === 'masuk' && (int) $s['quantity'] < (int) $r['quantity'])
			{
				$this->db->trans_rollback(); $this->db->db_debug = $debug;
				return array('ok' => FALSE, 'galat' => 'Tidak bisa dibatalkan: stok '.$s['code'].' sekarang '.number_format((int) $s['quantity'], 0, ',', '.').' '.$s['unit'].', kurang dari '.number_format((int) $r['quantity'], 0, ',', '.').' yang harus dikurangi (sebagian sudah keluar).');
			}
			if ($tipe === 'keluar' && (int) $s['quantity'] + (int) $r['quantity'] > self::MAKS_SALDO)
			{
				$this->db->trans_rollback(); $this->db->db_debug = $debug;
				return array('ok' => FALSE, 'galat' => 'Tidak bisa dibatalkan: jumlah stok '.$s['code'].' akan melebihi batas sistem.');
			}
		}

		foreach ($rinci as $r)
		{
			$this->db->query('UPDATE stocks SET quantity = quantity '.($tipe === 'masuk' ? '-' : '+').' ? WHERE id = ?', array((int) $r['quantity'], (int) $r['stock_id']));
		}
		$this->db->update($p['h'], array('status' => 'cancelled', 'cancelled_by' => (int) $user_id, 'cancelled_at' => date('Y-m-d H:i:s'), 'cancel_reason' => $alasan), array('id' => (int) $id));

		if ($this->db->trans_status() === FALSE)
		{
			$this->db->trans_rollback(); $this->db->db_debug = $debug;
			return array('ok' => FALSE, 'galat' => 'Pembatalan gagal dan dikembalikan seluruhnya. Tidak ada stok yang berubah.');
		}
		$this->db->trans_commit();
		$this->db->db_debug = $debug;
		return array('ok' => TRUE, 'no' => $h['transaction_no']);
	}
}
