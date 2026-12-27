<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * REST API v1 (hanya-baca). Dipakai toko online untuk memeriksa stok.
 *
 * Aturan keamanan:
 *  - Otentikasi HANYA lewat API Key di header (X-API-Key atau Authorization: Bearer). Tidak menerima kunci di URL (bocor ke log).
 *  - Yang tersimpan di database hanya hash SHA-256 kunci. Kunci dapat dicabut / kedaluwarsa.
 *  - Setiap endpoint meminta scope tertentu; harga hanya muncul bila kunci punya scope prices.read.
 *  - Hanya GET. Batas permintaan per kunci per menit. IP yang berulang kali memakai kunci salah dikunci sementara.
 *  - Tanpa sesi dan tanpa cookie; tanpa header CORS (browser pihak lain tidak bisa memakainya, sehingga kunci
 *    tidak boleh ditaruh di JavaScript halaman toko, hanya di server toko).
 */
class Api_v1 extends CI_Controller {

	const LIMIT_PER_MENIT = 120;
	const MAKS_PER_HALAMAN = 100;
	const GAGAL_MAKS_IP = 20;

	private $kunci;

	public function __construct()
	{
		parent::__construct();
		$this->load->model('apikey_model');
		$this->db->query("SET time_zone = '".date('P')."'");
	}

	// ------------------------------------------------------------------ keluaran

	private function _kirim($status, array $isi, array $header = array())
	{
		header_remove('Set-Cookie');   // tanpa cookie sesi / CSRF pada API
		http_response_code($status);
		header('Content-Type: application/json; charset=utf-8');
		header('Cache-Control: no-store');
		header('X-Content-Type-Options: nosniff');
		foreach ($header as $k => $v) { header($k.': '.$v); }
		echo json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
		exit;
	}

	private function _galat($status, $kode, $pesan, $rincian = NULL, array $header = array())
	{
		$g = array('code' => $kode, 'message' => $pesan);
		if ($rincian) { $g['details'] = $rincian; }
		$this->_kirim($status, array('status' => FALSE, 'error' => $g), $header);
	}

	// ------------------------------------------------------------------ otentikasi

	private function _ambil_kunci()
	{
		$k = $this->input->get_request_header('X-API-Key');
		if ($k === NULL OR $k === '')
		{
			$a = $this->input->get_request_header('Authorization');
			if ($a !== NULL && preg_match('/^Bearer\s+(\S+)$/i', $a, $m)) { $k = $m[1]; }
		}
		return ($k === NULL OR $k === '') ? NULL : trim($k);
	}

	private function _otentikasi()
	{
		if ($this->apikey_model->gagal_dari_ip($this->input->ip_address()) >= self::GAGAL_MAKS_IP)
		{
			$this->_galat(429, 'too_many_failures', 'Terlalu banyak percobaan API Key yang salah dari alamat ini. Coba lagi beberapa menit lagi.', NULL, array('Retry-After' => '900'));
		}

		$mentah = $this->_ambil_kunci();
		if ($mentah === NULL)
		{
			$this->_galat(401, 'missing_key', 'API Key tidak ditemukan. Kirim lewat header X-API-Key atau Authorization: Bearer.', NULL, array('WWW-Authenticate' => 'Bearer realm="Maharani Karya API"'));
		}

		$k = preg_match('/^mk_[0-9a-f]{48}$/', $mentah) ? $this->apikey_model->cari_kunci($mentah) : NULL;
		if ( ! $k)
		{
			$this->apikey_model->catat_log('api_auth_gagal', NULL, 'API Key tidak dikenal (awalan '.mb_substr(preg_replace('/[^A-Za-z0-9_]/', '', $mentah), 0, 8).')');
			$this->_galat(401, 'invalid_key', 'API Key tidak valid.', NULL, array('WWW-Authenticate' => 'Bearer realm="Maharani Karya API", error="invalid_token"'));
		}

		$alasan = NULL;
		if ($k['revoked_at'] !== NULL) { $alasan = array('key_revoked', 'API Key sudah dicabut.'); }
		elseif ((int) $k['is_active'] !== 1) { $alasan = array('key_inactive', 'API Key sedang dinonaktifkan.'); }
		elseif (strtotime($k['expires_at']) < time()) { $alasan = array('key_expired', 'API Key sudah kedaluwarsa.'); }
		if ($alasan)
		{
			$this->apikey_model->catat_log('api_ditolak', (int) $k['id'], $alasan[1].' ('.$k['name'].')');
			$this->_galat(401, $alasan[0], $alasan[1]);
		}

		// batas permintaan
		$hits = $this->apikey_model->catat_permintaan((int) $k['id']);
		$sisa_detik = 60 - (int) date('s');
		$this->_hdr_limit = array('X-RateLimit-Limit' => (string) self::LIMIT_PER_MENIT, 'X-RateLimit-Remaining' => (string) max(0, self::LIMIT_PER_MENIT - $hits));
		if ($hits > self::LIMIT_PER_MENIT)
		{
			$this->_galat(429, 'rate_limited', 'Batas '.self::LIMIT_PER_MENIT.' permintaan per menit terlampaui.', NULL, array_merge($this->_hdr_limit, array('Retry-After' => (string) max(1, $sisa_detik))));
		}
		$this->apikey_model->tandai_dipakai((int) $k['id']);
		$this->kunci = $k;
	}

	private $_hdr_limit = array();

	private function _wajib_scope($scope)
	{
		if ( ! in_array($scope, $this->kunci['scopes'], TRUE))
		{
			$this->apikey_model->catat_log('api_ditolak', (int) $this->kunci['id'], 'Scope '.$scope.' tidak dimiliki ('.$this->kunci['name'].')');
			$this->_galat(403, 'insufficient_scope', 'API Key ini tidak memiliki izin (scope) '.$scope.'.', array('required_scope' => $scope), $this->_hdr_limit);
		}
	}

	private function _ok($data, array $meta = NULL)
	{
		$o = array('status' => TRUE, 'data' => $data);
		if ($meta !== NULL) { $o['meta'] = $meta; }
		$this->_kirim(200, $o, $this->_hdr_limit);
	}

	// ------------------------------------------------------------------ pemetaan

	private function _mulai_dari_param()
	{
		$g = array();
		$page = $this->input->get('page');
		$per = $this->input->get('per_page');
		$halaman = 1; $per_halaman = 25;
		if ($page !== NULL) { if (preg_match('/^\d{1,6}$/', $page) && (int) $page >= 1) { $halaman = (int) $page; } else { $g['page'] = 'Harus bilangan bulat 1 atau lebih.'; } }
		if ($per !== NULL) { if (preg_match('/^\d{1,3}$/', $per) && (int) $per >= 1 && (int) $per <= self::MAKS_PER_HALAMAN) { $per_halaman = (int) $per; } else { $g['per_page'] = 'Harus bilangan bulat 1 sampai '.self::MAKS_PER_HALAMAN.'.'; } }
		return array($halaman, $per_halaman, $g);
	}

	private function _meta($halaman, $per, $total)
	{
		return array('page' => $halaman, 'per_page' => $per, 'total' => (int) $total, 'total_pages' => max(1, (int) ceil($total / $per)));
	}

	private function _tgl($nama, array &$g)
	{
		$v = $this->input->get($nama);
		if ($v === NULL OR $v === '') { return NULL; }
		$d = DateTime::createFromFormat('!Y-m-d', (string) $v);
		if ( ! $d OR $d->format('Y-m-d') !== $v) { $g[$nama] = 'Format tanggal harus YYYY-MM-DD.'; return NULL; }
		return $v;
	}

	private function _bentuk_stok(array $r, $boleh_harga)
	{
		$o = array(
			'id' => (int) $r['id'], 'code' => $r['code'],
			'wood_type' => array('id' => (int) $r['wood_type_id'], 'code' => $r['wood_type_code'], 'name' => $r['wood_type']),
			'size' => array('id' => (int) $r['wood_size_id'], 'thickness_cm' => (float) $r['thickness'], 'width_cm' => (float) $r['width'], 'length_cm' => (float) $r['length'],
				'label' => $r['size_label'], 'volume_m3' => (float) $r['volume_m3']),
			'quantity' => (int) $r['quantity'], 'unit' => $r['unit'], 'min_stock' => (int) $r['min_stock'],
			'status' => $r['stock_status'], 'is_active' => (int) $r['is_active'] === 1,
			'image_url' => $r['image'] ? base_url('assets/uploads/stocks/'.rawurlencode($r['image'])) : NULL,
			'updated_at' => date('c', strtotime($r['updated_at'] ?: $r['created_at'])),
		);
		if ($boleh_harga)
		{
			$o['price_per_m3'] = $r['price_per_m3'] === NULL ? NULL : (float) $r['price_per_m3'];
			$o['price_per_piece'] = $r['price_per_piece'] === NULL ? NULL : (float) $r['price_per_piece'];
			$o['currency'] = 'IDR';
		}
		return $o;
	}

	private function _dasar_stok()
	{
		return $this->db->select('v.*, t.code AS wood_type_code, s.updated_at, s.created_at', FALSE)
			->from('v_stocks v')->join('stocks s', 's.id = v.id')->join('wood_types t', 't.id = v.wood_type_id');
	}

	// ------------------------------------------------------------------ rute

	public function rute()
	{
		header_remove('Set-Cookie');
		$metode = strtoupper($this->input->server('REQUEST_METHOD'));
		if ($metode !== 'GET' && $metode !== 'HEAD')
		{
			$this->_galat(405, 'method_not_allowed', 'API ini hanya-baca. Gunakan GET.', NULL, array('Allow' => 'GET, HEAD'));
		}

		$this->_otentikasi();

		$seg = array_slice($this->uri->segment_array(), 1);   // buang "api"
		if (empty($seg) OR $seg[0] !== 'v1') { $this->_galat(404, 'not_found', 'Versi API tidak dikenal. Gunakan /api/v1/.', NULL, $this->_hdr_limit); }
		$seg = array_slice($seg, 1);
		$a = isset($seg[0]) ? $seg[0] : '';
		$id = isset($seg[1]) ? $seg[1] : NULL;
		if (count($seg) > 2) { $this->_galat(404, 'not_found', 'Endpoint tidak ditemukan.', NULL, $this->_hdr_limit); }

		switch ($a)
		{
			case '':             return $this->_indeks();
			case 'ping':         if ($id !== NULL) { break; } return $this->_ping();
			case 'stocks':       return $id === NULL ? $this->_stok_daftar() : $this->_stok_satu($id);
			case 'wood-types':   return $id === NULL ? $this->_jenis_daftar() : $this->_jenis_satu($id);
			case 'wood-sizes':   if ($id !== NULL) { break; } return $this->_ukuran_daftar();
			case 'stock-movements': if ($id !== NULL) { break; } return $this->_pergerakan();
		}
		$this->_galat(404, 'not_found', 'Endpoint tidak ditemukan.', NULL, $this->_hdr_limit);
	}

	private function _indeks()
	{
		$this->_ok(array('name' => 'Maharani Karya API', 'version' => 'v1', 'endpoints' => array(
			'GET /api/v1/ping', 'GET /api/v1/stocks', 'GET /api/v1/stocks/{id|kode}', 'GET /api/v1/wood-types', 'GET /api/v1/wood-types/{id|kode}',
			'GET /api/v1/wood-sizes', 'GET /api/v1/stock-movements')));
	}

	private function _ping()
	{
		$this->_ok(array('key_name' => $this->kunci['name'], 'scopes' => $this->kunci['scopes'], 'expires_at' => date('c', strtotime($this->kunci['expires_at'])), 'server_time' => date('c')));
	}

	// ---- stok
	private function _stok_daftar()
	{
		$this->_wajib_scope('stocks.read');
		list($hal, $per, $g) = $this->_mulai_dari_param();

		$jenis = $this->input->get('wood_type');
		$status = $this->input->get('status');
		$q = $this->input->get('q');
		$semua = $this->input->get('include_inactive');
		if ($status !== NULL && ! in_array($status, array('tersedia', 'menipis', 'habis'), TRUE)) { $g['status'] = 'Pilihan: tersedia, menipis, habis.'; }
		if ($jenis !== NULL && ! preg_match('/^([A-Za-z]{2,5}|\d{1,10})$/', $jenis)) { $g['wood_type'] = 'Isi dengan kode jenis (mis. KMP) atau ID.'; }
		if ($q !== NULL && mb_strlen($q) > 60) { $g['q'] = 'Maksimal 60 karakter.'; }
		if ($semua !== NULL && ! in_array($semua, array('0', '1'), TRUE)) { $g['include_inactive'] = 'Isi 0 atau 1.'; }
		if ($g) { $this->_galat(422, 'validation_error', 'Parameter tidak valid.', $g, $this->_hdr_limit); }

		$saring = function ($db) use ($jenis, $status, $q, $semua)
		{
			if ($semua !== '1') { $db->where('v.is_active', 1); }
			if ($status !== NULL) { $db->where('v.stock_status', $status); }
			if ($jenis !== NULL) { if (ctype_digit($jenis)) { $db->where('v.wood_type_id', (int) $jenis); } else { $db->where('t.code', strtoupper($jenis)); } }
			if ($q !== NULL && $q !== '') { $db->group_start()->like('v.code', $q)->or_like('v.wood_type', $q)->group_end(); }
		};

		$h = $this->_dasar_stok(); $saring($h); $total = $h->count_all_results();
		$b = $this->_dasar_stok(); $saring($b);
		$baris = $b->order_by('v.code')->limit($per, ($hal - 1) * $per)->get()->result_array();

		$harga = in_array('prices.read', $this->kunci['scopes'], TRUE);
		$this->_ok(array_map(function ($r) use ($harga) { return $this->_bentuk_stok($r, $harga); }, $baris), $this->_meta($hal, $per, $total));
	}

	private function _stok_satu($id)
	{
		$this->_wajib_scope('stocks.read');
		$b = $this->_dasar_stok();
		if (ctype_digit($id) && strlen($id) <= 10) { $b->where('v.id', (int) $id); }
		elseif (preg_match('/^[A-Za-z]{2,5}-\d{3,6}$/', $id)) { $b->where('v.code', strtoupper($id)); }
		else { $this->_galat(422, 'validation_error', 'ID harus angka atau kode seperti KMP-001.', NULL, $this->_hdr_limit); }
		$r = $b->get()->row_array();
		if ( ! $r) { $this->_galat(404, 'not_found', 'Data kayu tidak ditemukan.', NULL, $this->_hdr_limit); }
		$this->_ok($this->_bentuk_stok($r, in_array('prices.read', $this->kunci['scopes'], TRUE)));
	}

	// ---- jenis & ukuran
	private function _bentuk_jenis(array $r)
	{
		return array('id' => (int) $r['id'], 'code' => $r['code'], 'name' => $r['name'], 'description' => $r['description'], 'is_active' => (int) $r['is_active'] === 1);
	}

	private function _jenis_daftar()
	{
		$this->_wajib_scope('wood_types.read');
		$semua = $this->input->get('include_inactive');
		if ($semua !== NULL && ! in_array($semua, array('0', '1'), TRUE)) { $this->_galat(422, 'validation_error', 'Parameter tidak valid.', array('include_inactive' => 'Isi 0 atau 1.'), $this->_hdr_limit); }
		if ($semua !== '1') { $this->db->where('is_active', 1); }
		$this->_ok(array_map(array($this, '_bentuk_jenis'), $this->db->order_by('name')->get('wood_types')->result_array()));
	}

	private function _jenis_satu($id)
	{
		$this->_wajib_scope('wood_types.read');
		if (ctype_digit($id) && strlen($id) <= 10) { $this->db->where('id', (int) $id); }
		elseif (preg_match('/^[A-Za-z]{2,5}$/', $id)) { $this->db->where('code', strtoupper($id)); }
		else { $this->_galat(422, 'validation_error', 'ID harus angka atau kode jenis (mis. KMP).', NULL, $this->_hdr_limit); }
		$r = $this->db->get('wood_types')->row_array();
		if ( ! $r) { $this->_galat(404, 'not_found', 'Jenis kayu tidak ditemukan.', NULL, $this->_hdr_limit); }
		$this->_ok($this->_bentuk_jenis($r));
	}

	private function _ukuran_daftar()
	{
		$this->_wajib_scope('wood_types.read');
		$semua = $this->input->get('include_inactive');
		if ($semua !== NULL && ! in_array($semua, array('0', '1'), TRUE)) { $this->_galat(422, 'validation_error', 'Parameter tidak valid.', array('include_inactive' => 'Isi 0 atau 1.'), $this->_hdr_limit); }
		if ($semua !== '1') { $this->db->where('is_active', 1); }
		$out = array();
		foreach ($this->db->order_by('thickness, width, length')->get('wood_sizes')->result_array() as $r)
		{
			$out[] = array('id' => (int) $r['id'], 'thickness_cm' => (float) $r['thickness'], 'width_cm' => (float) $r['width'], 'length_cm' => (float) $r['length'],
				'label' => ukuran_label($r['thickness'], $r['width'], $r['length']), 'volume_m3' => volume_m3($r['thickness'], $r['width'], $r['length']), 'is_active' => (int) $r['is_active'] === 1);
		}
		$this->_ok($out);
	}

	// ---- riwayat
	private function _pergerakan()
	{
		$this->_wajib_scope('stock_movements.read');
		list($hal, $per, $g) = $this->_mulai_dari_param();
		$tipe = $this->input->get('type');
		$kayu = $this->input->get('stock');
		$dari = $this->_tgl('from', $g);
		$sampai = $this->_tgl('to', $g);
		if ($tipe !== NULL && ! in_array($tipe, array('masuk', 'keluar'), TRUE)) { $g['type'] = 'Pilihan: masuk, keluar.'; }
		if ($kayu !== NULL && ! preg_match('/^(\d{1,10}|[A-Za-z]{2,5}-\d{3,6})$/', $kayu)) { $g['stock'] = 'Isi ID atau kode (mis. KMP-001).'; }
		if ($dari && $sampai && $dari > $sampai) { $g['to'] = 'Tanggal akhir tidak boleh sebelum tanggal awal.'; }
		if ($g) { $this->_galat(422, 'validation_error', 'Parameter tidak valid.', $g, $this->_hdr_limit); }

		$saring = function ($db) use ($tipe, $kayu, $dari, $sampai)
		{
			if ($tipe !== NULL) { $db->where('m.movement_type', $tipe); }
			if ($kayu !== NULL) { if (ctype_digit($kayu)) { $db->where('m.stock_id', (int) $kayu); } else { $db->where('v.code', strtoupper($kayu)); } }
			if ($dari) { $db->where('m.transaction_date >=', $dari); }
			if ($sampai) { $db->where('m.transaction_date <=', $sampai); }
		};
		$h = $this->db->from('v_stock_movements m')->join('v_stocks v', 'v.id = m.stock_id'); $saring($h); $total = $h->count_all_results();
		$b = $this->db->select('m.movement_type, m.transaction_no, m.transaction_date, m.created_at, m.quantity, v.id AS stock_id, v.code, v.wood_type, v.size_label, v.unit', FALSE)
			->from('v_stock_movements m')->join('v_stocks v', 'v.id = m.stock_id'); $saring($b);
		$baris = $b->order_by('m.transaction_date', 'DESC')->order_by('m.created_at', 'DESC')->order_by('m.transaction_id', 'DESC')->limit($per, ($hal - 1) * $per)->get()->result_array();

		$this->_ok(array_map(function ($r)
		{
			return array('type' => $r['movement_type'], 'transaction_no' => $r['transaction_no'], 'date' => $r['transaction_date'], 'recorded_at' => date('c', strtotime($r['created_at'])),
				'stock_id' => (int) $r['stock_id'], 'stock_code' => $r['code'], 'wood_type' => $r['wood_type'], 'size' => $r['size_label'], 'quantity' => (int) $r['quantity'], 'unit' => $r['unit']);
		}, $baris), $this->_meta($hal, $per, $total));
	}
}
