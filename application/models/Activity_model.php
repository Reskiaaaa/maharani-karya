<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pencatat aktivitas pengguna ke tabel activity_logs.
 */
class Activity_model extends MY_Model {

	/**
	 * @param string   $action      mis. login, login_gagal, logout, akses_ditolak
	 * @param string   $module      mis. auth, users, stocks
	 * @param int|null $record_id   ID data yang terkait
	 * @param string   $description keterangan singkat
	 * @param int|null $user_id     pelaku (NULL = belum login)
	 */
	public function log($action, $module, $record_id = NULL, $description = NULL, $user_id = NULL)
	{
		$this->db->insert('activity_logs', array(
			'user_id'     => $user_id,
			'action'      => $action,
			'module'      => $module,
			'record_id'   => $record_id,
			'description' => $description === NULL ? NULL : mb_substr($description, 0, 255),
			'ip_address'  => $this->input->ip_address(),
			'user_agent'  => mb_substr((string) $this->input->user_agent(), 0, 255),
		));
	}
}
