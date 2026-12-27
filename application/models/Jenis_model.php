<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Jenis_model extends MY_Model {

	public function semua()
	{
		$daftar = $this->db->query(
			"SELECT t.*, (SELECT COUNT(*) FROM stocks s WHERE s.wood_type_id = t.id) AS jumlah_variasi,
			        (SELECT COALESCE(SUM(s.quantity),0) FROM stocks s WHERE s.wood_type_id = t.id) AS total_stok
			 FROM wood_types t ORDER BY t.is_active DESC, t.name"
		)->result_array();

		// Daftar item stok per jenis (untuk ditampilkan sebagai label agar jelas dipakai di mana)
		$item = array();
		foreach ($this->db->select('wood_type_id, code, size_label, quantity, is_active')->order_by('code')->get('v_stocks')->result_array() as $r)
		{
			$item[(int) $r['wood_type_id']][] = $r;
		}
		foreach ($daftar as &$d) { $d['items'] = isset($item[(int) $d['id']]) ? $item[(int) $d['id']] : array(); }
		return $daftar;
	}

	public function ambil($id)
	{
		return $this->db->get_where('wood_types', array('id' => (int) $id))->row_array();
	}

	public function kode_dipakai($kode, $kecuali = 0)
	{
		return $this->db->where('code', $kode)->where('id <>', (int) $kecuali)->count_all_results('wood_types') > 0;
	}

	public function nama_dipakai($nama, $kecuali = 0)
	{
		return $this->db->where('name', $nama)->where('id <>', (int) $kecuali)->count_all_results('wood_types') > 0;
	}

	public function jumlah_variasi($id)
	{
		return $this->db->where('wood_type_id', (int) $id)->count_all_results('stocks');
	}

	public function simpan($id, array $data)
	{
		if ($id)
		{
			$this->db->update('wood_types', $data, array('id' => (int) $id));
			return (int) $id;
		}
		$this->db->insert('wood_types', $data);
		return (int) $this->db->insert_id();
	}

	public function ubah_status($id, $aktif)
	{
		$this->db->update('wood_types', array('is_active' => $aktif ? 1 : 0), array('id' => (int) $id));
	}

	public function hapus($id)
	{
		$this->db->delete('wood_types', array('id' => (int) $id));
	}
}
