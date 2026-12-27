<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Autentikasi dan otorisasi (RBAC).
 *
 * - Login memakai password_verify() dan session (ID sesi diganti saat login).
 * - Hak akses diambil dari database pada SETIAP request, sehingga perubahan
 *   role/permission atau penonaktifan akun langsung berlaku.
 * - Tidak ada pengecualian untuk Super Admin: semua dicek lewat tabel permission.
 */
class Auth {

	const MAKS_GAGAL_AKUN = 5;   // gagal per kombinasi IP + username
	const MAKS_GAGAL_IP   = 20;  // gagal per IP
	const MENIT_KUNCI     = 15;  // jendela waktu penghitungan

	// Hash palsu: password_verify tetap dijalankan walau username tidak ada,
	// supaya waktu respons tidak membocorkan username yang valid.
	const HASH_PALSU = '$2y$10$PV/eHuR.LXDtX30y.bmZ4urmAy7GDwsI5gOU2ifGUXKKLcy9hc6R.';

	protected $CI;
	protected $user = FALSE;   // FALSE = belum dimuat, NULL = belum login
	protected $izin = NULL;
	protected $segmen = NULL;

	public function __construct()
	{
		$this->CI =& get_instance();
		// Samakan zona waktu sesi MySQL dengan PHP agar NOW() dan created_at konsisten
		$this->CI->db->query("SET time_zone = '".date('P')."'");
		$this->CI->load->model('activity_model');
	}

	/** Data pengguna yang sedang login (NULL jika belum / akun nonaktif). */
	public function user()
	{
		if ($this->user !== FALSE)
		{
			return $this->user;
		}

		$this->user = NULL;
		$id = (int) $this->CI->session->userdata('user_id');

		if ($id > 0)
		{
			$baris = $this->CI->db
				->select('u.id, u.role_id, u.full_name, u.username, u.must_change_password, r.code AS role_code, r.name AS role_name')
				->from('users u')
				->join('roles r', 'r.id = u.role_id')
				->where('u.id', $id)
				->where('u.is_active', 1)
				->get()->row_array();

			if ($baris)
			{
				$this->user = $baris;
			}
			else
			{
				$this->CI->session->unset_userdata('user_id');
			}
		}

		return $this->user;
	}

	public function check()
	{
		return $this->user() !== NULL;
	}

	/** Daftar permission milik role pengguna: array kode => nama. */
	public function permissions()
	{
		if ($this->izin !== NULL)
		{
			return $this->izin;
		}

		$this->izin = array();
		$user = $this->user();

		if ($user)
		{
			$hasil = $this->CI->db
				->select('p.code, p.name')
				->from('role_permissions rp')
				->join('permissions p', 'p.id = rp.permission_id')
				->where('rp.role_id', $user['role_id'])
				->order_by('p.module, p.code')
				->get()->result_array();

			foreach ($hasil as $baris)
			{
				$this->izin[$baris['code']] = $baris['name'];
			}
		}

		return $this->izin;
	}

	/** Segmen URL menu (kolom menus.url_segment) yang boleh dibuka role pengguna. */
	public function segmen_menu()
	{
		if ($this->segmen !== NULL) { return $this->segmen; }
		$this->segmen = array();
		$user = $this->user();
		if ($user)
		{
			$h = $this->CI->db->select('m.url_segment')->from('role_access_menu ram')
				->join('menus m', 'm.id = ram.menu_id')
				->where('ram.role_id', $user['role_id'])->where('m.is_active', 1)->where('m.url_segment IS NOT NULL', NULL, FALSE)
				->get()->result_array();
			foreach ($h as $b) { $this->segmen[$b['url_segment']] = TRUE; }
		}
		return $this->segmen;
	}

	/**
	 * Pemeriksaan akses menu (inti RBAC berbasis menu).
	 * Segmen yang terdaftar di tabel menus hanya boleh dibuka role yang punya barisnya di role_access_menu.
	 * Segmen yang tidak terdaftar sebagai menu (mis. ganti-password) tidak dibatasi di sini.
	 */
	public function check_access($segmen)
	{
		$terdaftar = $this->CI->db->where('url_segment', $segmen)->where('is_active', 1)->count_all_results('menus') > 0;
		return ! $terdaftar OR isset($this->segmen_menu()[$segmen]);
	}

	/** Pohon menu sidebar: kelompok -> item, hanya yang boleh diakses role pengguna. */
	public function menu_sidebar()
	{
		$boleh = $this->segmen_menu();
		$semua = $this->CI->db->where('is_active', 1)->order_by('sort_order')->get('menus')->result_array();
		$pohon = array();
		foreach ($semua as $m) { if ($m['parent_id'] === NULL) { $pohon[$m['id']] = array('judul' => $m['title'], 'item' => array()); } }
		foreach ($semua as $m)
		{
			if ($m['parent_id'] !== NULL && $m['url_segment'] !== NULL && isset($boleh[$m['url_segment']]) && isset($pohon[$m['parent_id']]))
			{
				$pohon[$m['parent_id']]['item'][] = array('nama' => $m['title'], 'ikon' => $m['icon'], 'url' => $m['url_segment']);
			}
		}
		return array_filter($pohon, function ($g) { return ! empty($g['item']); });
	}

	public function can($kode)
	{
		return array_key_exists($kode, $this->permissions());
	}

	/**
	 * @return string 'ok' | 'gagal' | 'terkunci'
	 */
	public function attempt($username, $password)
	{
		$username = mb_substr(trim($username), 0, 100);

		if ($this->terkunci($username))
		{
			$this->CI->activity_model->log('login_terkunci', 'auth', NULL, 'Username: '.$username);
			return 'terkunci';
		}

		// Login dengan email (juga menerima nama pengguna)
		$baris = $this->CI->db->group_start()->where('email', $username)->or_where('username', $username)->group_end()->get('users')->row_array();
		$cocok = password_verify($password, $baris ? $baris['password_hash'] : self::HASH_PALSU);

		if ( ! $baris OR ! $cocok OR (int) $baris['is_active'] !== 1)
		{
			$this->CI->activity_model->log('login_gagal', 'auth', NULL, 'Username: '.$username);
			return 'gagal';
		}

		if (password_needs_rehash($baris['password_hash'], PASSWORD_DEFAULT))
		{
			$this->CI->db->update('users', array('password_hash' => password_hash($password, PASSWORD_DEFAULT)), array('id' => $baris['id']));
		}

		// Ganti ID sesi dan hapus sesi lama (mencegah session fixation)
		$this->CI->session->sess_regenerate(TRUE);
		$this->CI->session->set_userdata('user_id', (int) $baris['id']);
		$this->CI->db->update('users', array('last_login_at' => date('Y-m-d H:i:s')), array('id' => $baris['id']));
		$this->CI->activity_model->log('login', 'auth', (int) $baris['id'], 'Login berhasil', (int) $baris['id']);

		$this->user = FALSE;
		$this->izin = NULL;
		$this->segmen = NULL;
		return 'ok';
	}

	public function logout()
	{
		$user = $this->user();
		if ($user)
		{
			$this->CI->activity_model->log('logout', 'auth', (int) $user['id'], 'Logout', (int) $user['id']);
		}

		$this->CI->session->sess_destroy();
		$this->user = NULL;
		$this->izin = array();
	}

	public function change_password($user_id, $password_baru)
	{
		$this->CI->db->update('users', array(
			'password_hash'        => password_hash($password_baru, PASSWORD_DEFAULT),
			'must_change_password' => 0,
		), array('id' => (int) $user_id));

		$this->CI->activity_model->log('ganti_password', 'auth', (int) $user_id, 'Password diganti', (int) $user_id);
		$this->user = FALSE;
	}

	/** Cocokkan password saat ini (untuk form ganti password). */
	public function verify_password($user_id, $password)
	{
		$baris = $this->CI->db->select('password_hash')->get_where('users', array('id' => (int) $user_id))->row_array();
		return $baris && password_verify($password, $baris['password_hash']);
	}

	protected function terkunci($username)
	{
		$ip     = $this->CI->input->ip_address();
		$jendela = '(NOW() - INTERVAL '.(int) self::MENIT_KUNCI.' MINUTE)';

		$per_ip = $this->CI->db
			->where('action', 'login_gagal')->where('ip_address', $ip)
			->where('created_at >= '.$jendela, NULL, FALSE)
			->count_all_results('activity_logs');

		if ($per_ip >= self::MAKS_GAGAL_IP)
		{
			return TRUE;
		}

		$per_akun = $this->CI->db
			->where('action', 'login_gagal')->where('ip_address', $ip)
			->where('description', 'Username: '.$username)
			->where('created_at >= '.$jendela, NULL, FALSE)
			->count_all_results('activity_logs');

		return $per_akun >= self::MAKS_GAGAL_AKUN;
	}
}
