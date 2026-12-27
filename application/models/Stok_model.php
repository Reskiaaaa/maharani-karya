<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Stok_model extends MY_Model {

	public function daftar()
	{
		return $this->db->query(
			"SELECT v.*, s.min_stock AS min_stock_sendiri FROM v_stocks v JOIN stocks s ON s.id = v.id ORDER BY v.is_active DESC, v.wood_type, v.thickness, v.width, v.length"
		)->result_array();
	}

	public function ambil($id)
	{
		return $this->db->get_where('stocks', array('id' => (int) $id))->row_array();
	}

	public function pasangan_ada($jenis_id, $ukuran_id)
	{
		return $this->db->where('wood_type_id', (int) $jenis_id)->where('wood_size_id', (int) $ukuran_id)->count_all_results('stocks') > 0;
	}

	/** Dipakai transaksi (Tahap 7)? Variasi yang sudah punya riwayat tidak boleh dihapus. */
	public function punya_riwayat($id)
	{
		$a = $this->db->where('stock_id', (int) $id)->count_all_results('stock_in_details');
		$b = $this->db->where('stock_id', (int) $id)->count_all_results('stock_out_details');
		return ($a + $b) > 0;
	}

	/**
	 * Tambah variasi dengan kode otomatis (KMP-001, KMP-002, ...).
	 * Baris jenis dikunci selama proses agar dua pengguna tidak mendapat nomor sama.
	 * @return int|FALSE id baru
	 */
	public function tambah($jenis, $ukuran_id, array $data)
	{
		$this->db->trans_start();
		$j = $this->db->query('SELECT id, code FROM wood_types WHERE id = ? FOR UPDATE', array((int) $jenis))->row_array();
		if ( ! $j)
		{
			$this->db->trans_complete();
			return FALSE;
		}
		$awalan = $j['code'].'-';
		$maks = $this->db->query(
			"SELECT COALESCE(MAX(CAST(SUBSTRING(code, ?) AS UNSIGNED)), 0) AS m FROM stocks WHERE code LIKE ?",
			array(strlen($awalan) + 1, $this->db->escape_like_str($awalan).'%')
		)->row()->m;

		$data['code'] = $awalan.str_pad((string) ((int) $maks + 1), 3, '0', STR_PAD_LEFT);
		$data['wood_type_id'] = (int) $jenis;
		$data['wood_size_id'] = (int) $ukuran_id;
		$this->db->insert('stocks', $data);
		$id = (int) $this->db->insert_id();
		$this->db->trans_complete();

		return $this->db->trans_status() ? $id : FALSE;
	}

	public function ubah($id, array $data)
	{
		if (empty($data)) { return; }   // tidak ada kolom yang berubah
		$this->db->update('stocks', $data, array('id' => (int) $id));
	}

	public function hapus($id)
	{
		$this->db->delete('stocks', array('id' => (int) $id));
	}

	public function ambang_default()
	{
		$r = $this->db->select('setting_value')->get_where('settings', array('setting_key' => 'low_stock_threshold'))->row_array();
		return $r ? (int) $r['setting_value'] : 20;
	}

	public function simpan_ambang($nilai, $user_id)
	{
		$this->db->update('settings', array('setting_value' => (string) (int) $nilai, 'updated_by' => (int) $user_id), array('setting_key' => 'low_stock_threshold'));
	}

	public function aktif_untuk_pilihan()
	{
		return array(
			'jenis'  => $this->db->select('id, code, name')->where('is_active', 1)->order_by('name')->get('wood_types')->result_array(),
			'ukuran' => $this->db->select('id, thickness, width, length')->where('is_active', 1)->order_by('thickness, width, length')->get('wood_sizes')->result_array(),
		);
	}

	/** Seluruh pergerakan satu kayu (termasuk yang dibatalkan), urut waktu. */
	public function pergerakan($id)
	{
		return $this->db->query(
			"SELECT 'masuk' AS tipe, h.id AS trx_id, h.transaction_no AS no, h.transaction_date AS tgl, h.created_at, d.quantity AS jml, NULL AS tujuan, h.note, h.status
			   FROM stock_in_details d JOIN stock_in h ON h.id = d.stock_in_id WHERE d.stock_id = ?
			 UNION ALL
			 SELECT 'keluar', h.id, h.transaction_no, h.transaction_date, h.created_at, d.quantity, h.destination, h.note, h.status
			   FROM stock_out_details d JOIN stock_out h ON h.id = d.stock_out_id WHERE d.stock_id = ?
			 ORDER BY tgl, created_at, trx_id",
			array((int) $id, (int) $id)
		)->result_array();
	}

	public function ambil_v($id)
	{
		return $this->db->get_where('v_stocks', array('id' => (int) $id))->row_array();
	}

	/** Kayu yang saldonya tidak sama dengan (total masuk - total keluar) pada transaksi berstatus tercatat. */
	public function selisih_saldo()
	{
		return $this->db->query(
			"SELECT s.id, s.code, s.quantity AS tercatat,
			        COALESCE((SELECT SUM(d.quantity) FROM stock_in_details d JOIN stock_in h ON h.id = d.stock_in_id WHERE d.stock_id = s.id AND h.status = 'posted'), 0)
			      - COALESCE((SELECT SUM(d.quantity) FROM stock_out_details d JOIN stock_out h ON h.id = d.stock_out_id WHERE d.stock_id = s.id AND h.status = 'posted'), 0) AS seharusnya
			   FROM stocks s HAVING tercatat <> seharusnya ORDER BY s.code"
		)->result_array();
	}

	public function jumlah_kayu()
	{
		return (int) $this->db->count_all('stocks');
	}
}
