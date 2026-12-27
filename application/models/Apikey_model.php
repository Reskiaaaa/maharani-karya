<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * API Key: dibuat acak, hanya HASH (SHA-256) yang disimpan. Kunci asli ditampilkan satu kali saat dibuat.
 */
class Apikey_model extends MY_Model {

	const AWALAN = 'mk_';
	// scope => keterangan (untuk tampilan)
	public static $scope = array(
		'stocks.read'          => array('Baca stok', 'Melihat daftar dan stok kayu (jumlah, status, foto).'),
		'wood_types.read'      => array('Baca jenis & ukuran kayu', 'Melihat daftar jenis dan ukuran kayu.'),
		'stock_movements.read' => array('Baca riwayat barang masuk/keluar', 'Melihat riwayat pergerakan stok (tanpa nama pembeli).'),
		'prices.read'          => array('Baca harga', 'Menyertakan harga per kubik dan per batang pada data stok.'),
	);

	public function hash($kunci)
	{
		return hash('sha256', (string) $kunci);
	}

	/** @return array [kunci_asli, awalan, hash] */
	public function buat_kunci()
	{
		$kunci = self::AWALAN.bin2hex(random_bytes(24));   // 51 karakter, 192 bit acak
		return array($kunci, substr($kunci, 0, 8), $this->hash($kunci));
	}

	public function tambah($nama, $keterangan, array $scope, $kedaluwarsa, $user_id)
	{
		list($kunci, $awalan, $hash) = $this->buat_kunci();
		$this->db->trans_start();
		$this->db->insert('api_keys', array(
			'name' => $nama, 'description' => $keterangan, 'key_prefix' => $awalan, 'key_hash' => $hash,
			'expires_at' => $kedaluwarsa, 'created_by' => (int) $user_id,
		));
		$id = (int) $this->db->insert_id();
		foreach ($scope as $sc) { $this->db->insert('api_key_scopes', array('api_key_id' => $id, 'scope' => $sc)); }
		$this->db->trans_complete();
		return $this->db->trans_status() ? array($id, $kunci) : array(FALSE, NULL);
	}

	public function daftar()
	{
		$daftar = $this->db->query(
			"SELECT k.*, u.full_name AS pembuat,
			        (SELECT COALESCE(SUM(r.hits),0) FROM api_rate_limits r WHERE r.api_key_id = k.id AND r.window_start >= (NOW() - INTERVAL 24 HOUR)) AS permintaan_24j
			 FROM api_keys k JOIN users u ON u.id = k.created_by ORDER BY k.revoked_at IS NOT NULL, k.id DESC"
		)->result_array();
		$scopes = array();
		foreach ($this->db->get('api_key_scopes')->result_array() as $r) { $scopes[(int) $r['api_key_id']][] = $r['scope']; }
		foreach ($daftar as &$k) { $k['scopes'] = isset($scopes[(int) $k['id']]) ? $scopes[(int) $k['id']] : array(); }
		return $daftar;
	}

	public function ambil($id)
	{
		return $this->db->get_where('api_keys', array('id' => (int) $id))->row_array();
	}

	/** Cari kunci aktif berdasarkan kunci mentah. NULL bila tidak ada. */
	public function cari_kunci($kunci)
	{
		$k = $this->db->get_where('api_keys', array('key_hash' => $this->hash($kunci)))->row_array();
		if ($k)
		{
			$k['scopes'] = array_column($this->db->get_where('api_key_scopes', array('api_key_id' => (int) $k['id']))->result_array(), 'scope');
		}
		return $k ?: NULL;
	}

	public function ubah_status($id, $aktif)
	{
		$this->db->update('api_keys', array('is_active' => $aktif ? 1 : 0), array('id' => (int) $id, 'revoked_at' => NULL));
	}

	public function cabut($id, $user_id)
	{
		$this->db->update('api_keys', array('is_active' => 0, 'revoked_at' => date('Y-m-d H:i:s'), 'revoked_by' => (int) $user_id), array('id' => (int) $id, 'revoked_at' => NULL));
	}

	/**
	 * Hitung satu permintaan pada jendela menit berjalan; kembalikan jumlah permintaan menit ini.
	 * UPSERT atomik, jadi permintaan serentak tidak saling menimpa.
	 */
	public function catat_permintaan($id)
	{
		$this->db->query(
			"INSERT INTO api_rate_limits (api_key_id, window_start, hits) VALUES (?, DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:00'), 1)
			 ON DUPLICATE KEY UPDATE hits = hits + 1", array((int) $id));
		$r = $this->db->query("SELECT hits FROM api_rate_limits WHERE api_key_id = ? AND window_start = DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:00')", array((int) $id))->row_array();
		// bersih-bersih ringan: buang data lebih dari 8 hari (1 dari ~200 permintaan)
		if (mt_rand(1, 200) === 1) { $this->db->query("DELETE FROM api_rate_limits WHERE window_start < (NOW() - INTERVAL 8 DAY)"); }
		return $r ? (int) $r['hits'] : 1;
	}

	public function tandai_dipakai($id)
	{
		// cukup sekali per menit agar tidak menulis ke tabel utama di setiap permintaan
		$this->db->query("UPDATE api_keys SET last_used_at = NOW() WHERE id = ? AND (last_used_at IS NULL OR last_used_at < (NOW() - INTERVAL 1 MINUTE))", array((int) $id));
	}

	/** Gagal otentikasi dari IP ini dalam 15 menit terakhir (dicatat di activity_logs). */
	public function gagal_dari_ip($ip)
	{
		return (int) $this->db->query(
			"SELECT COUNT(*) AS n FROM activity_logs WHERE action = 'api_auth_gagal' AND ip_address = ? AND created_at >= (NOW() - INTERVAL 15 MINUTE)", array($ip))->row()->n;
	}

	public function catat_log($aksi, $api_key_id, $keterangan)
	{
		$this->db->insert('activity_logs', array(
			'user_id' => NULL, 'api_key_id' => $api_key_id, 'action' => $aksi, 'module' => 'api', 'record_id' => $api_key_id,
			'description' => mb_substr($keterangan, 0, 255), 'ip_address' => $this->input->ip_address(),
			'user_agent' => mb_substr((string) $this->input->user_agent(), 0, 255),
		));
	}
}
