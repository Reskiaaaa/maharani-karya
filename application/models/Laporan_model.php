<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Menyusun data laporan dalam satu bentuk baku:
 * array('judul','kolom'=>[[kunci,label,tipe,bobot]],'baris'=>[...],'total'=>[kunci=>nilai],'ringkas'=>[label=>nilai])
 * tipe: teks | tgl | int | dec | rp | status
 * Hanya transaksi berstatus posted yang dihitung (yang dibatalkan tidak ikut).
 */
class Laporan_model extends MY_Model {

	const MAKS_BARIS = 20000;

	public static $jenis = array(
		'stok'      => array('Laporan Stok', 'Posisi stok kayu saat ini, termasuk status dan volumenya.', 'bi-boxes', FALSE),
		'mutasi'    => array('Rekap Mutasi Stok', 'Per kayu: stok awal, barang masuk, barang keluar, dan stok akhir pada periode.', 'bi-arrow-left-right', TRUE),
		'masuk'     => array('Laporan Barang Masuk', 'Rincian barang masuk pada periode.', 'bi-box-arrow-in-down', TRUE),
		'keluar'    => array('Laporan Barang Keluar (Terjual)', 'Rincian barang keluar pada periode beserta tujuannya.', 'bi-box-arrow-up', TRUE),
		'ringkasan' => array('Ringkasan Harian / Bulanan', 'Total barang masuk dan keluar per hari atau per bulan.', 'bi-calendar3', TRUE),
	);

	public function bangun($jenis, array $f, $lihat_harga)
	{
		switch ($jenis)
		{
			case 'stok':      return $this->stok($f, $lihat_harga);
			case 'mutasi':    return $this->mutasi($f);
			case 'masuk':     return $this->transaksi('masuk', $f);
			case 'keluar':    return $this->transaksi('keluar', $f);
			case 'ringkasan': return $this->ringkasan($f);
		}
		return NULL;
	}

	private function jenis_sql(array $f, $kolom)
	{
		return empty($f['jenis_kayu']) ? '' : ' AND '.$kolom.' = '.(int) $f['jenis_kayu'];
	}

	// ---------------------------------------------------------------- stok
	private function stok(array $f, $harga)
	{
		$sql = "SELECT code, wood_type, size_label, volume_m3, quantity, unit, stock_status, price_per_m3, price_per_piece
		        FROM v_stocks WHERE is_active = 1".$this->jenis_sql($f, 'wood_type_id');
		if ( ! empty($f['status'])) { $sql .= ' AND stock_status = '.$this->db->escape($f['status']); }
		$sql .= ' ORDER BY wood_type, thickness, width, length, code';

		$kolom = array(
			array('code', 'Kode', 'teks', 1.1), array('wood_type', 'Jenis kayu', 'teks', 1.5), array('size_label', 'Ukuran', 'teks', 1.8),
			array('quantity', 'Stok (batang)', 'int', 1.1), array('vol_total', 'Volume (m³)', 'dec', 1.1), array('status', 'Status', 'status', 1),
		);
		if ($harga)
		{
			$kolom[] = array('price_per_m3', 'Harga/m³', 'rp', 1.4); $kolom[] = array('price_per_piece', 'Harga/batang', 'rp', 1.3); $kolom[] = array('nilai', 'Nilai persediaan', 'rp', 1.6);
		}
		$baris = array(); $t = array('quantity' => 0, 'vol_total' => 0.0, 'nilai' => 0.0); $tdk_harga = 0;
		foreach ($this->db->query($sql)->result_array() as $r)
		{
			$vol = (float) $r['volume_m3'] * (int) $r['quantity'];
			$row = array('code' => $r['code'], 'wood_type' => $r['wood_type'], 'size_label' => $r['size_label'], 'quantity' => (int) $r['quantity'],
				'vol_total' => $vol, 'status' => $r['stock_status']);
			if ($harga)
			{
				$row['price_per_m3'] = $r['price_per_m3'] === NULL ? NULL : (float) $r['price_per_m3'];
				$row['price_per_piece'] = $r['price_per_piece'] === NULL ? NULL : (float) $r['price_per_piece'];
				$row['nilai'] = $row['price_per_m3'] === NULL ? NULL : $row['price_per_m3'] * $vol;
				if ($row['nilai'] === NULL) { $tdk_harga++; } else { $t['nilai'] += $row['nilai']; }
			}
			$t['quantity'] += $row['quantity']; $t['vol_total'] += $vol;
			$baris[] = $row;
		}
		if ( ! $harga) { unset($t['nilai']); }
		$ringkas = array('Jumlah kayu' => count($baris), 'Total stok' => $t['quantity'].' batang', 'Total volume' => angka($t['vol_total'], 3).' m³');
		if ($harga) { $ringkas['Nilai persediaan'] = rupiah($t['nilai']).($tdk_harga ? ' ('.$tdk_harga.' kayu belum berharga)' : ''); }
		return array('judul' => 'Laporan Stok Kayu', 'periode' => 'Per '.tanggal_indo(date('Y-m-d')).' '.date('H:i'), 'kolom' => $kolom, 'baris' => $baris, 'total' => $t, 'ringkas' => $ringkas);
	}

	// ---------------------------------------------------------------- masuk / keluar
	private function transaksi($tipe, array $f)
	{
		$h = $tipe === 'masuk' ? 'stock_in' : 'stock_out';
		$sql = "SELECT h.transaction_date, h.transaction_no, ".($tipe === 'keluar' ? 'h.destination, ' : '')."v.code, v.wood_type, v.size_label, d.quantity, v.volume_m3, COALESCE(NULLIF(h.note,''), '') AS note
		        FROM {$h} h JOIN {$h}_details d ON d.{$h}_id = h.id JOIN v_stocks v ON v.id = d.stock_id
		        WHERE h.status = 'posted' AND h.transaction_date BETWEEN ? AND ?".$this->jenis_sql($f, 'v.wood_type_id')."
		        ORDER BY h.transaction_date, h.id, v.code LIMIT ".(self::MAKS_BARIS + 1);
		$kolom = array(array('tgl', 'Tanggal', 'tgl', 1.1), array('no', 'No. transaksi', 'teks', 1.6));
		if ($tipe === 'keluar') { $kolom[] = array('tujuan', 'Tujuan', 'teks', 1.8); }
		$kolom = array_merge($kolom, array(array('code', 'Kode', 'teks', 1.1), array('wood_type', 'Jenis kayu', 'teks', 1.3), array('size_label', 'Ukuran', 'teks', 1.6),
			array('quantity', 'Jumlah (batang)', 'int', 1.1), array('vol', 'Volume (m³)', 'dec', 1.1), array('note', 'Catatan', 'teks', 1.6)));
		$baris = array(); $t = array('quantity' => 0, 'vol' => 0.0); $nos = array();
		foreach ($this->db->query($sql, array($f['dari'], $f['sampai']))->result_array() as $r)
		{
			$vol = (float) $r['volume_m3'] * (int) $r['quantity'];
			$row = array('tgl' => $r['transaction_date'], 'no' => $r['transaction_no']);
			if ($tipe === 'keluar') { $row['tujuan'] = $r['destination']; }
			$row += array('code' => $r['code'], 'wood_type' => $r['wood_type'], 'size_label' => $r['size_label'], 'quantity' => (int) $r['quantity'], 'vol' => $vol, 'note' => $r['note']);
			$t['quantity'] += $row['quantity']; $t['vol'] += $vol; $nos[$r['transaction_no']] = 1;
			$baris[] = $row;
		}
		$nama = $tipe === 'masuk' ? 'Laporan Barang Masuk' : 'Laporan Barang Keluar (Terjual)';
		return array('judul' => $nama, 'periode' => $this->teks_periode($f), 'kolom' => $kolom, 'baris' => $baris, 'total' => $t,
			'ringkas' => array('Jumlah transaksi' => count($nos), 'Total batang' => angka($t['quantity']), 'Total volume' => angka($t['vol'], 3).' m³'));
	}

	// ---------------------------------------------------------------- mutasi
	private function mutasi(array $f)
	{
		$sql = "SELECT v.code, v.wood_type, v.size_label, v.volume_m3,
		   COALESCE((SELECT SUM(CASE WHEN m.movement_type='masuk' THEN m.quantity ELSE -m.quantity END) FROM v_stock_movements m WHERE m.stock_id = v.id AND m.transaction_date < ?), 0) AS awal,
		   COALESCE((SELECT SUM(m.quantity) FROM v_stock_movements m WHERE m.stock_id = v.id AND m.movement_type='masuk' AND m.transaction_date BETWEEN ? AND ?), 0) AS masuk,
		   COALESCE((SELECT SUM(m.quantity) FROM v_stock_movements m WHERE m.stock_id = v.id AND m.movement_type='keluar' AND m.transaction_date BETWEEN ? AND ?), 0) AS keluar
		   FROM v_stocks v WHERE 1=1".$this->jenis_sql($f, 'v.wood_type_id')." ORDER BY v.wood_type, v.thickness, v.width, v.length, v.code";
		$kolom = array(array('code', 'Kode', 'teks', 1.1), array('wood_type', 'Jenis kayu', 'teks', 1.5), array('size_label', 'Ukuran', 'teks', 1.8),
			array('awal', 'Stok awal', 'int', 1), array('masuk', 'Masuk', 'int', 1), array('keluar', 'Keluar', 'int', 1), array('akhir', 'Stok akhir', 'int', 1), array('vol_akhir', 'Volume akhir (m³)', 'dec', 1.3));
		$baris = array(); $t = array('awal' => 0, 'masuk' => 0, 'keluar' => 0, 'akhir' => 0, 'vol_akhir' => 0.0);
		foreach ($this->db->query($sql, array($f['dari'], $f['dari'], $f['sampai'], $f['dari'], $f['sampai']))->result_array() as $r)
		{
			$aw = (int) $r['awal']; $ms = (int) $r['masuk']; $kl = (int) $r['keluar'];
			if ($aw === 0 && $ms === 0 && $kl === 0 && ! $this->punya_stok($r['code'])) { continue; }   // kayu tanpa riwayat & tanpa stok: tidak perlu tampil
			$ak = $aw + $ms - $kl; $vol = (float) $r['volume_m3'] * $ak;
			$baris[] = array('code' => $r['code'], 'wood_type' => $r['wood_type'], 'size_label' => $r['size_label'], 'awal' => $aw, 'masuk' => $ms, 'keluar' => $kl, 'akhir' => $ak, 'vol_akhir' => $vol);
			$t['awal'] += $aw; $t['masuk'] += $ms; $t['keluar'] += $kl; $t['akhir'] += $ak; $t['vol_akhir'] += $vol;
		}
		return array('judul' => 'Rekap Mutasi Stok', 'periode' => $this->teks_periode($f), 'kolom' => $kolom, 'baris' => $baris, 'total' => $t,
			'ringkas' => array('Stok awal' => angka($t['awal']), 'Masuk' => angka($t['masuk']), 'Keluar (terjual)' => angka($t['keluar']), 'Stok akhir' => angka($t['akhir'])));
	}

	private function punya_stok($kode)
	{
		return (int) $this->db->select('quantity')->get_where('stocks', array('code' => $kode))->row()->quantity > 0;
	}

	// ---------------------------------------------------------------- ringkasan harian/bulanan
	private function ringkasan(array $f)
	{
		$bulanan = $f['per'] === 'bulanan';
		$fmt = $bulanan ? '%Y-%m' : '%Y-%m-%d';
		$sql = "SELECT DATE_FORMAT(m.transaction_date, '{$fmt}') AS p,
		        COALESCE(SUM(CASE WHEN m.movement_type='masuk'  THEN m.quantity END),0) AS masuk,
		        COALESCE(SUM(CASE WHEN m.movement_type='keluar' THEN m.quantity END),0) AS keluar,
		        COALESCE(SUM(CASE WHEN m.movement_type='masuk'  THEN m.quantity * v.volume_m3 END),0) AS vmasuk,
		        COALESCE(SUM(CASE WHEN m.movement_type='keluar' THEN m.quantity * v.volume_m3 END),0) AS vkeluar,
		        COUNT(DISTINCT CASE WHEN m.movement_type='keluar' THEN m.transaction_no END) AS trx_keluar
		        FROM v_stock_movements m JOIN v_stocks v ON v.id = m.stock_id
		        WHERE m.transaction_date BETWEEN ? AND ?".$this->jenis_sql($f, 'v.wood_type_id')." GROUP BY p ORDER BY p";
		$kolom = array(array('p', $bulanan ? 'Bulan' : 'Tanggal', 'teks', 1.4), array('masuk', 'Masuk (batang)', 'int', 1.1), array('vmasuk', 'Masuk (m³)', 'dec', 1.1),
			array('keluar', 'Keluar/terjual (batang)', 'int', 1.3), array('vkeluar', 'Keluar (m³)', 'dec', 1.1), array('trx_keluar', 'Transaksi keluar', 'int', 1.1), array('selisih', 'Selisih (batang)', 'int', 1.1));
		$baris = array(); $t = array('masuk' => 0, 'vmasuk' => 0.0, 'keluar' => 0, 'vkeluar' => 0.0, 'trx_keluar' => 0, 'selisih' => 0);
		foreach ($this->db->query($sql, array($f['dari'], $f['sampai']))->result_array() as $r)
		{
			$p = $bulanan ? bulan_nama((int) substr($r['p'], 5, 2)).' '.substr($r['p'], 0, 4) : tanggal_indo($r['p']);
			$row = array('p' => $p, 'masuk' => (int) $r['masuk'], 'vmasuk' => (float) $r['vmasuk'], 'keluar' => (int) $r['keluar'], 'vkeluar' => (float) $r['vkeluar'], 'trx_keluar' => (int) $r['trx_keluar']);
			$row['selisih'] = $row['masuk'] - $row['keluar'];
			foreach ($t as $k => $_) { $t[$k] += $row[$k]; }
			$baris[] = $row;
		}
		return array('judul' => 'Ringkasan '.($bulanan ? 'Bulanan' : 'Harian'), 'periode' => $this->teks_periode($f), 'kolom' => $kolom, 'baris' => $baris, 'total' => $t,
			'ringkas' => array('Total masuk' => angka($t['masuk']).' batang', 'Total keluar (terjual)' => angka($t['keluar']).' batang', 'Jumlah '.($bulanan ? 'bulan' : 'hari').' ada transaksi' => count($baris)));
	}

	private function teks_periode(array $f)
	{
		$s = 'Periode '.tanggal_indo($f['dari']).' s.d. '.tanggal_indo($f['sampai']);
		if ( ! empty($f['jenis_kayu']))
		{
			$j = $this->db->select('name')->get_where('wood_types', array('id' => (int) $f['jenis_kayu']))->row();
			if ($j) { $s .= ' | Jenis: '.$j->name; }
		}
		return $s;
	}
}
