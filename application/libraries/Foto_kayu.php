<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Penanganan foto variasi kayu.
 * Foto divalidasi (ukuran, tipe asli, dimensi), lalu DIGAMBAR ULANG dengan GD menjadi JPEG
 * berukuran maks. 1200 px. Dengan begitu isi tersembunyi (kode, metadata EXIF/GPS) tidak ikut tersimpan.
 */
class Foto_kayu {

	const MAKS_BYTE  = 2097152;   // 2 MB (sama dengan batas bawaan PHP XAMPP)
	const MAKS_PIXEL = 16000000;  // cegah gambar raksasa yang menghabiskan memori
	const SISI_MAKS  = 1200;

	/** @return array [nama_file|NULL, galat|NULL] */
	public function proses($field)
	{
		if ( ! isset($_FILES[$field]) OR ! is_array($_FILES[$field]) OR is_array($_FILES[$field]['error']))
		{
			return array(NULL, NULL);
		}

		$f = $_FILES[$field];
		if ($f['error'] === UPLOAD_ERR_NO_FILE)
		{
			return array(NULL, NULL);
		}
		if ($f['error'] === UPLOAD_ERR_INI_SIZE OR $f['error'] === UPLOAD_ERR_FORM_SIZE)
		{
			return array(NULL, 'Ukuran foto maksimal 2 MB.');
		}
		if ($f['error'] !== UPLOAD_ERR_OK OR ! is_uploaded_file($f['tmp_name']))
		{
			return array(NULL, 'Foto gagal diunggah. Coba lagi.');
		}
		if ($f['size'] > self::MAKS_BYTE)
		{
			return array(NULL, 'Ukuran foto maksimal 2 MB.');
		}

		$info = @getimagesize($f['tmp_name']);
		$tipe_ok = array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP);
		if ($info === FALSE OR ! in_array($info[2], $tipe_ok, TRUE))
		{
			return array(NULL, 'Foto harus berformat JPG, PNG, atau WEBP.');
		}
		if ($info[0] < 1 OR $info[1] < 1 OR $info[0] * $info[1] > self::MAKS_PIXEL)
		{
			return array(NULL, 'Dimensi foto terlalu besar.');
		}

		$data = @file_get_contents($f['tmp_name']);
		$sumber = $data === FALSE ? FALSE : @imagecreatefromstring($data);
		if ($sumber === FALSE)
		{
			return array(NULL, 'Foto tidak dapat dibaca atau rusak.');
		}

		if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data'))
		{
			$exif = @exif_read_data($f['tmp_name']);
			$arah = is_array($exif) && isset($exif['Orientation']) ? (int) $exif['Orientation'] : 1;
			$sudut = array(3 => 180, 6 => -90, 8 => 90);
			if (isset($sudut[$arah]))
			{
				$putar = imagerotate($sumber, $sudut[$arah], 0);
				if ($putar !== FALSE) { $sumber = $putar; }
			}
		}

		$w = imagesx($sumber);
		$h = imagesy($sumber);
		$skala = min(1, self::SISI_MAKS / max($w, $h));
		$tw = max(1, (int) round($w * $skala));
		$th = max(1, (int) round($h * $skala));

		$kanvas = imagecreatetruecolor($tw, $th);
		imagefill($kanvas, 0, 0, imagecolorallocate($kanvas, 255, 255, 255));
		imagecopyresampled($kanvas, $sumber, 0, 0, 0, 0, $tw, $th, $w, $h);

		$nama = bin2hex(random_bytes(12)).'.jpg';
		$ok = imagejpeg($kanvas, FCPATH.'assets/uploads/stocks/'.$nama, 85);
		if ( ! $ok)
		{
			return array(NULL, 'Foto gagal disimpan. Pastikan folder assets/uploads/stocks dapat ditulis.');
		}
		return array($nama, NULL);
	}

	/** Hapus berkas foto (nama divalidasi agar tidak bisa keluar dari folder foto). */
	public function hapus($nama)
	{
		if ($nama && preg_match('/^[A-Za-z0-9._-]+$/', $nama))
		{
			$path = FCPATH.'assets/uploads/stocks/'.$nama;
			if (is_file($path)) { @unlink($path); }
		}
	}
}
