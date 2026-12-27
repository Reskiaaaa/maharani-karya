<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Ukuran_model extends MY_Model {

	public function semua()
	{
		$daftar = $this->db->query(
			"SELECT z.*, (SELECT COUNT(*) FROM stocks s WHERE s.wood_size_id = z.id) AS jumlah_variasi,
			        (SELECT COALESCE(SUM(s.quantity),0) FROM stocks s WHERE s.wood_size_id = z.id) AS total_stok
			 FROM wood_sizes z ORDER BY z.is_active DESC, z.thickness, z.width, z.length"
		)->result_array();

		$item = array();
		foreach ($this->db->select('wood_size_id, code, wood_type, quantity, is_active')->order_by('code')->get('v_stocks')->result_array() as $r)
		{
			$item[(int) $r['wood_size_id']][] = $r;
		}
		foreach ($daftar as &$d) { $d['items'] = isset($item[(int) $d['id']]) ? $item[(int) $d['id']] : array(); }
		return $daftar;
	}

	public function ambil($id)
	{
		return $this->db->get_where('wood_sizes', array('id' => (int) $id))->row_array();
	}

	public function kembar($t, $w, $l, $kecuali = 0)
	{
		return $this->db->where('thickness', $t)->where('width', $w)->where('length', $l)
			->where('id <>', (int) $kecuali)->count_all_results('wood_sizes') > 0;
	}

	public function jumlah_variasi($id)
	{
		return $this->db->where('wood_size_id', (int) $id)->count_all_results('stocks');
	}

	public function simpan($id, array $data)
	{
		if ($id)
		{
			$this->db->update('wood_sizes', $data, array('id' => (int) $id));
			return (int) $id;
		}
		$this->db->insert('wood_sizes', $data);
		return (int) $this->db->insert_id();
	}

	public function ubah_status($id, $aktif)
	{
		$this->db->update('wood_sizes', array('is_active' => $aktif ? 1 : 0), array('id' => (int) $id));
	}

	public function hapus($id)
	{
		$this->db->delete('wood_sizes', array('id' => (int) $id));
	}
}
