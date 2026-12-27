<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pengguna_model extends MY_Model {

	public function semua()
	{
		return $this->db->query(
			"SELECT u.id, u.full_name, u.username, u.email, u.is_active, u.must_change_password, u.last_login_at, u.created_at, u.role_id, r.name AS role_name, r.code AS role_code
			 FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.is_active DESC, r.id, u.full_name"
		)->result_array();
	}

	public function peran() { return $this->db->order_by('id')->get('roles')->result_array(); }

	public function ambil($id) { return $this->db->get_where('users', array('id' => (int) $id))->row_array(); }

	public function peran_ada($id) { return $this->db->where('id', (int) $id)->count_all_results('roles') > 0; }

	public function username_dipakai($u, $kecuali = 0)
	{
		return $this->db->where('username', $u)->where('id <>', (int) $kecuali)->count_all_results('users') > 0;
	}

	public function email_dipakai($e, $kecuali = 0)
	{
		return $this->db->where('email', $e)->where('id <>', (int) $kecuali)->count_all_results('users') > 0;
	}

	public function jumlah_super_admin_aktif($kecuali = 0)
	{
		return (int) $this->db->query(
			"SELECT COUNT(*) AS n FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code = 'super_admin' AND u.is_active = 1 AND u.id <> ?", array((int) $kecuali)
		)->row()->n;
	}

	public function tambah($nama, $username, $email, $peran, $password)
	{
		$this->db->insert('users', array(
			'role_id' => (int) $peran, 'full_name' => $nama, 'username' => $username, 'email' => $email,
			'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'must_change_password' => 1,
		));
		return (int) $this->db->insert_id();
	}

	public function ubah($id, array $data) { $this->db->update('users', $data, array('id' => (int) $id)); }

	public function atur_password($id, $password)
	{
		$this->db->update('users', array('password_hash' => password_hash($password, PASSWORD_DEFAULT), 'must_change_password' => 1), array('id' => (int) $id));
	}
}
