<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if ( ! function_exists('logo_url'))
{
	/** Logo perusahaan: pakai assets/img/logo.png bila ada, selain itu logo sementara. */
	function logo_url()
	{
		return base_url(is_file(FCPATH.'assets/img/logo.png') ? 'assets/img/logo.png' : 'assets/img/logo.svg');
	}
}

if ( ! function_exists('inisial'))
{
	function inisial($nama)
	{
		$kata = preg_split('/\s+/', trim((string) $nama), -1, PREG_SPLIT_NO_EMPTY);
		$hasil = '';
		foreach (array_slice($kata, 0, 2) as $k)
		{
			$hasil .= mb_strtoupper(mb_substr($k, 0, 1));
		}
		return $hasil !== '' ? $hasil : '?';
	}
}

if ( ! function_exists('menu_aktif'))
{
	function menu_aktif($url)
	{
		$segmen = get_instance()->uri->segment(1);
		$segmen = ($segmen === NULL OR $segmen === '') ? 'dashboard' : $segmen;
		return $segmen === $url;
	}
}

if ( ! function_exists('flash_sukses'))
{
	/** Notifikasi hijau (toast) yang tampil di halaman berikutnya. */
	function flash_sukses($pesan)
	{
		get_instance()->session->set_flashdata('sukses', $pesan);
	}
}

if ( ! function_exists('flash_galat'))
{
	function flash_galat($pesan)
	{
		get_instance()->session->set_flashdata('galat', $pesan);
	}
}

if ( ! function_exists('angka'))
{
	/** 12345.6 -> 12.345,6 (format Indonesia). */
	function angka($nilai, $desimal = 0)
	{
		return number_format((float) $nilai, $desimal, ',', '.');
	}
}

if ( ! function_exists('rupiah'))
{
	function rupiah($nilai)
	{
		return $nilai === NULL ? '-' : 'Rp '.number_format((float) $nilai, 0, ',', '.');
	}
}

if ( ! function_exists('bulan_singkat'))
{
	function bulan_singkat($nomor)
	{
		$nama = array(1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des');
		return $nama[(int) $nomor];
	}
}

if ( ! function_exists('bulan_nama'))
{
	function bulan_nama($nomor)
	{
		$nama = array(1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
		return $nama[(int) $nomor];
	}
}

if ( ! function_exists('teks_sel'))
{
	/** Nilai sel laporan -> teks tampilan (HTML dan PDF) menurut tipenya. */
	function teks_sel($nilai, $tipe)
	{
		if ($nilai === NULL || $nilai === '') { return '-'; }
		switch ($tipe)
		{
			case 'tgl':    return tanggal_indo($nilai);
			case 'int':    return angka($nilai);
			case 'dec':    return angka($nilai, 3);
			case 'rp':     return rupiah($nilai);
			case 'status': return $nilai === 'habis' ? 'Habis' : ($nilai === 'menipis' ? 'Menipis' : 'Tersedia');
		}
		return (string) $nilai;
	}
}

if ( ! function_exists('tanggal_indo'))
{
	/** 2026-12-18 -> 18 Des 2026 */
	function tanggal_indo($tanggal)
	{
		$t = strtotime($tanggal);
		return $t ? date('j', $t).' '.bulan_singkat(date('n', $t)).' '.date('Y', $t) : '-';
	}
}

if ( ! function_exists('lencana_stok'))
{
	/** Label status persediaan berwarna. */
	function lencana_stok($status)
	{
		$peta = array(
			'tersedia' => array('success', 'Tersedia'),
			'menipis'  => array('warning', 'Stok menipis'),
			'habis'    => array('danger', 'Stok habis'),
		);
		$p = isset($peta[$status]) ? $peta[$status] : array('secondary', $status);
		return '<span class="badge text-bg-'.$p[0].'">'.html_escape($p[1]).'</span>';
	}
}

if ( ! function_exists('ukuran_label'))
{
	/** 5.00, 10.00, 400.00 -> "5 x 10 x 400 cm" */
	function ukuran_label($tebal, $lebar, $panjang)
	{
		$f = function ($n) { return rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.'); };
		return $f($tebal).' x '.$f($lebar).' x '.$f($panjang).' cm';
	}
}

if ( ! function_exists('volume_m3'))
{
	function volume_m3($tebal, $lebar, $panjang)
	{
		return round((float) $tebal * (float) $lebar * (float) $panjang / 1000000, 6);
	}
}

if ( ! function_exists('notif_stok'))
{
	/** Stok menipis/habis (kayu aktif) untuk lonceng di bilah atas. Satu kali per permintaan. */
	function notif_stok()
	{
		static $hasil = NULL;
		if ($hasil === NULL)
		{
			$db = get_instance()->db;
			$jumlah = (int) $db->where('is_active', 1)->where_in('stock_status', array('menipis', 'habis'))->count_all_results('v_stocks');
			$daftar = $jumlah ? $db->select('id, code, wood_type, size_label, quantity, unit, stock_status')
				->where('is_active', 1)->where_in('stock_status', array('menipis', 'habis'))
				->order_by('quantity', 'ASC')->order_by('code', 'ASC')->limit(6)->get('v_stocks')->result_array() : array();
			$hasil = array('jumlah' => $jumlah, 'daftar' => $daftar);
		}
		return $hasil;
	}
}
