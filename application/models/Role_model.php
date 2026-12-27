<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Data role, menu, dan akses menu / permission per role (Manajemen Role & Matriks Hak Akses). */
class Role_model extends MY_Model {

	public function semua()
	{
		return $this->db->query(
			"SELECT r.id, r.code, r.name, r.description, r.is_system,
			        (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) AS jml_pengguna,
			        (SELECT COUNT(*) FROM role_access_menu ram WHERE ram.role_id = r.id) AS jml_menu,
			        (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS jml_izin
			 FROM roles r ORDER BY r.id")->result_array();
	}

	public function ambil($id)
	{
		return $this->db->get_where('roles', array('id' => (int) $id))->row_array();
	}

	/** Menu yang punya halaman (bukan judul kelompok), diurutkan seperti sidebar, beserta nama kelompoknya. */
	public function menu_halaman()
	{
		return $this->db->query(
			"SELECT m.id, m.title, m.icon, m.url_segment, m.permission_code, g.title AS kelompok
			 FROM menus m JOIN menus g ON g.id = m.parent_id
			 WHERE m.url_segment IS NOT NULL AND m.is_active = 1 ORDER BY g.sort_order, m.sort_order")->result_array();
	}

	/** Pasangan role_id => [menu_id => TRUE] untuk matriks. */
	public function akses_menu_semua()
	{
		$h = array();
		foreach ($this->db->get('role_access_menu')->result_array() as $b) { $h[(int) $b['role_id']][(int) $b['menu_id']] = TRUE; }
		return $h;
	}

	public function menu_role($role_id)
	{
		$h = array();
		foreach ($this->db->get_where('role_access_menu', array('role_id' => (int) $role_id))->result_array() as $b) { $h[(int) $b['menu_id']] = TRUE; }
		return $h;
	}

	public function izin_role($role_id)
	{
		$h = array();
		foreach ($this->db->select('permission_id')->get_where('role_permissions', array('role_id' => (int) $role_id))->result_array() as $b) { $h[(int) $b['permission_id']] = TRUE; }
		return $h;
	}

	/** Permission aksi = semua permission yang bukan izin "buka menu" (itu diatur lewat kotak menu). */
	public function izin_aksi()
	{
		return $this->db->query(
			"SELECT p.id, p.code, p.name, p.module FROM permissions p
			 WHERE p.code NOT IN (SELECT permission_code FROM menus WHERE permission_code IS NOT NULL)
			 ORDER BY p.module, p.code")->result_array();
	}

	public function nama_dipakai($nama, $kecuali = 0)
	{
		return $this->db->where('LOWER(name) = ', mb_strtolower($nama))->where('id <>', (int) $kecuali)->count_all_results('roles') > 0;
	}

	public function buat_kode($nama)
	{
		$dasar = trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nama))), '_');
		$dasar = substr($dasar !== '' ? $dasar : 'role', 0, 24);
		$kode = $dasar; $n = 1;
		while ($this->db->where('code', $kode)->count_all_results('roles') > 0) { $n++; $kode = $dasar.'_'.$n; }
		return $kode;
	}

	public function tambah($nama, $deskripsi)
	{
		$this->db->insert('roles', array('code' => $this->buat_kode($nama), 'name' => $nama, 'description' => $deskripsi === '' ? NULL : $deskripsi, 'is_system' => 0));
		return (int) $this->db->insert_id();
	}

	public function ubah($id, $nama, $deskripsi)
	{
		$this->db->update('roles', array('name' => $nama, 'description' => $deskripsi === '' ? NULL : $deskripsi), array('id' => (int) $id));
	}

	public function hapus($id)
	{
		$this->db->delete('roles', array('id' => (int) $id));
	}

	/** Simpan akses menu + izin aksi satu role (izin "buka menu" ikut dari kotak menu). */
	public function simpan_akses($role_id, array $menu_ids, array $izin_aksi_ids)
	{
		$role_id = (int) $role_id;
		$this->db->trans_start();
		$this->db->delete('role_access_menu', array('role_id' => $role_id));
		$this->db->delete('role_permissions', array('role_id' => $role_id));
		foreach ($menu_ids as $mid)
		{
			$this->db->insert('role_access_menu', array('role_id' => $role_id, 'menu_id' => (int) $mid));
		}
		if ($menu_ids)
		{
			$this->db->query("INSERT INTO role_permissions (role_id, permission_id)
				SELECT ?, p.id FROM menus m JOIN permissions p ON p.code = m.permission_code WHERE m.id IN (".implode(',', array_map('intval', $menu_ids)).")", array($role_id));
		}
		foreach ($izin_aksi_ids as $pid)
		{
			$this->db->insert('role_permissions', array('role_id' => $role_id, 'permission_id' => (int) $pid));
		}
		$this->db->trans_complete();
		return $this->db->trans_status();
	}
}
