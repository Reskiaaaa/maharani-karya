<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Data ringkasan dashboard. Semua angka dihitung dari database (tidak disimpan ganda).
 * Barang keluar = barang terjual.
 */
class Dashboard_model extends MY_Model {

	/** Jumlah jenis kayu aktif, variasi aktif, total stok, dan jumlah stok menipis/habis. */
	public function stok()
	{
		$jenis = (int) $this->db->where('is_active', 1)->count_all_results('wood_types');

		$baris = $this->db->query(
			"SELECT COUNT(*) AS variasi,
			        COALESCE(SUM(quantity), 0) AS total,
			        COALESCE(SUM(stock_status = 'menipis'), 0) AS menipis,
			        COALESCE(SUM(stock_status = 'habis'), 0) AS habis
			 FROM v_stocks WHERE is_active = 1"
		)->row_array();

		return array(
			'jenis'   => $jenis,
			'variasi' => (int) $baris['variasi'],
			'total'   => (int) $baris['total'],
			'menipis' => (int) $baris['menipis'],
			'habis'   => (int) $baris['habis'],
		);
	}

	/** Total barang masuk dan keluar (seluruhnya dan bulan ini), tanpa transaksi yang dibatalkan. */
	public function pergerakan()
	{
		$bulan = date('Y-m');
		$hasil = array('masuk' => array('total' => 0, 'bulan' => 0), 'keluar' => array('total' => 0, 'bulan' => 0));

		$rows = $this->db->query(
			"SELECT movement_type, SUM(quantity) AS total,
			        COALESCE(SUM(CASE WHEN DATE_FORMAT(transaction_date, '%Y-%m') = ? THEN quantity ELSE 0 END), 0) AS bulan
			 FROM v_stock_movements GROUP BY movement_type", array($bulan)
		)->result_array();

		foreach ($rows as $r)
		{
			$hasil[$r['movement_type']] = array('total' => (int) $r['total'], 'bulan' => (int) $r['bulan']);
		}
		return $hasil;
	}

	/** Barang yang menipis atau habis, paling sedikit lebih dulu. */
	public function stok_menipis($batas = 8)
	{
		return $this->db
			->select('code, wood_type, size_label, quantity, unit, min_stock, stock_status')
			->where('is_active', 1)->where_in('stock_status', array('menipis', 'habis'))
			->order_by('quantity', 'ASC')->order_by('code', 'ASC')
			->limit((int) $batas)->get('v_stocks')->result_array();
	}

	/** Riwayat transaksi terbaru. $jenis: array berisi 'masuk' dan/atau 'keluar' sesuai hak akses. */
	public function transaksi_terbaru(array $jenis, $batas = 8)
	{
		if ( ! $jenis)
		{
			return array();
		}

		return $this->db
			->select('m.movement_type, m.transaction_no, m.transaction_date, m.quantity, m.destination, s.code, s.wood_type, s.size_label, s.unit, u.full_name AS petugas')
			->from('v_stock_movements m')
			->join('v_stocks s', 's.id = m.stock_id')
			->join('users u', 'u.id = m.created_by')
			->where_in('m.movement_type', $jenis)
			->order_by('m.transaction_date', 'DESC')->order_by('m.created_at', 'DESC')->order_by('m.transaction_no', 'DESC')
			->limit((int) $batas)->get()->result_array();
	}

	/** Persediaan per jenis kayu (untuk grafik donat). */
	public function stok_per_jenis()
	{
		return $this->db
			->select('wood_type AS nama, SUM(quantity) AS jumlah', FALSE)
			->where('is_active', 1)->group_by('wood_type')->order_by('jumlah', 'DESC')
			->get('v_stocks')->result_array();
	}

	/** Harga per variasi dan nilai persediaan. */
	public function harga()
	{
		return $this->db
			->select('code, wood_type, size_label, quantity, price_per_m3, price_per_piece, (quantity * price_per_piece) AS nilai', FALSE)
			->where('is_active', 1)->order_by('wood_type')->order_by('code')
			->get('v_stocks')->result_array();
	}

	public function aktivitas_terbaru($batas = 8)
	{
		return $this->db
			->select('l.action, l.module, l.description, l.ip_address, l.created_at, u.full_name')
			->from('activity_logs l')->join('users u', 'u.id = l.user_id', 'left')
			->order_by('l.id', 'DESC')->limit((int) $batas)->get()->result_array();
	}

	public function hitung_pengguna_aktif()
	{
		return (int) $this->db->where('is_active', 1)->count_all_results('users');
	}

	public function hitung_api_key_aktif()
	{
		return (int) $this->db->where('is_active', 1)->where('revoked_at IS NULL', NULL, FALSE)
			->where('expires_at > NOW()', NULL, FALSE)->count_all_results('api_keys');
	}

	/**
	 * Grafik per periode.
	 * @param string $periode harian (30 hari) | mingguan (12 minggu) | bulanan (12 bulan)
	 * @return array labels, masuk, keluar, stok (stok total di akhir tiap periode)
	 */
	public function grafik($periode)
	{
		$hari_ini = new DateTime('today');
		$slot = array(); // kunci => label

		if ($periode === 'harian')
		{
			$mulai = (clone $hari_ini)->modify('-29 days');
			for ($i = 0; $i < 30; $i++)
			{
				$d = (clone $mulai)->modify("+$i days");
				$slot[$d->format('Y-m-d')] = $d->format('j').' '.bulan_singkat($d->format('n'));
			}
			$kunci_sql = 'm.transaction_date';
		}
		elseif ($periode === 'mingguan')
		{
			$senin = (clone $hari_ini)->modify('monday this week');
			$mulai = (clone $senin)->modify('-11 weeks');
			for ($i = 0; $i < 12; $i++)
			{
				$d = (clone $mulai)->modify("+$i weeks");
				$slot[$d->format('Y-m-d')] = $d->format('j').' '.bulan_singkat($d->format('n'));
			}
			$kunci_sql = 'DATE_SUB(m.transaction_date, INTERVAL WEEKDAY(m.transaction_date) DAY)';
		}
		else
		{
			$mulai = new DateTime($hari_ini->format('Y-m-01'));
			$mulai->modify('-11 months');
			for ($i = 0; $i < 12; $i++)
			{
				$d = (clone $mulai)->modify("+$i months");
				$slot[$d->format('Y-m')] = bulan_singkat($d->format('n')).' '.$d->format('Y');
			}
			$kunci_sql = "DATE_FORMAT(m.transaction_date, '%Y-%m')";
		}

		$rows = $this->db->query(
			"SELECT $kunci_sql AS kunci, m.movement_type AS jenis, SUM(m.quantity) AS jumlah
			 FROM v_stock_movements m
			 WHERE m.transaction_date >= ? AND m.transaction_date <= ?
			 GROUP BY kunci, m.movement_type",
			array($mulai->format('Y-m-d'), $hari_ini->format('Y-m-d'))
		)->result_array();

		$masuk = array_fill_keys(array_keys($slot), 0);
		$keluar = $masuk;
		foreach ($rows as $r)
		{
			if (isset($masuk[$r['kunci']]))
			{
				${$r['jenis']}[$r['kunci']] = (int) $r['jumlah'];
			}
		}

		// Stok di akhir tiap periode = stok sekarang dikurangi mutasi bersih periode sesudahnya
		$sekarang = (int) $this->db->select_sum('quantity')->get('stocks')->row()->quantity;
		$stok = array();
		$kunci = array_keys($slot);
		$sisa = 0; // mutasi bersih periode-periode setelahnya
		for ($i = count($kunci) - 1; $i >= 0; $i--)
		{
			$stok[$i] = $sekarang - $sisa;
			$sisa += $masuk[$kunci[$i]] - $keluar[$kunci[$i]];
		}
		ksort($stok);

		return array(
			'labels' => array_values($slot),
			'masuk'  => array_values($masuk),
			'keluar' => array_values($keluar),
			'stok'   => array_values($stok),
		);
	}
}
