<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH.'third_party/fpdf/fpdf.php';

/** Membuat PDF laporan (A4, otomatis landscape bila kolom banyak) memakai FPDF. */
class Pdf_laporan extends FPDF {

	private $lap; private $pembuat; private $lebar = array(); private $tinggi = 6.2;

	private static function l1($s)
	{
		$s = str_replace(array('³', '–', '—', '“', '”', '‘', '’'), array('3', '-', '-', '"', '"', "'", "'"), (string) $s);
		$t = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $s);
		return $t === FALSE ? preg_replace('/[^\x20-\x7E]/', '?', $s) : $t;
	}

	/** @return string isi PDF */
	public function buat(array $lap, $pembuat)
	{
		$this->lap = $lap; $this->pembuat = $pembuat;
		$orient = count($lap['kolom']) > 6 ? 'L' : 'P';
		$this->SetMargins(10, 10, 10); $this->SetAutoPageBreak(TRUE, 16);
		$this->SetTitle(self::l1($lap['judul']), FALSE); $this->SetAuthor('Maharani Karya', FALSE); $this->AliasNbPages();

		$area = ($orient === 'L' ? 297 : 210) - 20; $bobot = array_sum(array_column($lap['kolom'], 3));
		foreach ($lap['kolom'] as $k) { $this->lebar[] = $area * $k[3] / $bobot; }

		$this->AddPage($orient);
		// ringkasan
		$this->SetFont('Helvetica', '', 9);
		foreach ($lap['ringkas'] as $k => $v)
		{
			$this->SetFont('Helvetica', 'B', 9); $this->Cell(48, 5, self::l1($k), 0, 0); $this->SetFont('Helvetica', '', 9); $this->Cell(0, 5, self::l1(': '.$v), 0, 1);
		}
		$this->Ln(2); $this->kepala_tabel();
		$this->SetFont('Helvetica', '', 8.5); $this->SetTextColor(20);
		$zebra = FALSE;
		foreach ($lap['baris'] as $b)
		{
			if ($this->GetY() + $this->tinggi > $this->PageBreakTrigger) { $this->AddPage($orient); $this->kepala_tabel(); $this->SetFont('Helvetica', '', 8.5); $this->SetTextColor(20); }
			$this->SetFillColor(246, 248, 252);
			foreach ($lap['kolom'] as $i => $k) { $this->sel($i, isset($b[$k[0]]) ? teks_sel($b[$k[0]], $k[2]) : '-', $k[2], $zebra); }
			$this->Ln($this->tinggi); $zebra = ! $zebra;
		}
		if ( ! $lap['baris'])
		{
			$this->SetFont('Helvetica', 'I', 10); $this->Cell(0, 14, 'Tidak ada data pada periode / filter ini.', 1, 1, 'C');
		}
		elseif ( ! empty($lap['total']))
		{
			$this->SetFont('Helvetica', 'B', 8.5); $this->SetFillColor(232, 238, 249);
			foreach ($lap['kolom'] as $i => $k)
			{
				$isi = $i === 0 ? 'TOTAL' : (isset($lap['total'][$k[0]]) ? teks_sel($lap['total'][$k[0]], $k[2]) : '');
				$this->Cell($this->lebar[$i], $this->tinggi, self::l1($isi), 1, 0, in_array($k[2], array('int', 'dec', 'rp'), TRUE) ? 'R' : 'L', TRUE);
			}
			$this->Ln();
		}
		return $this->Output('S');
	}

	private function sel($i, $teks, $tipe, $zebra)
	{
		$teks = self::l1($teks); $maks = $this->lebar[$i] - 2;
		if ($this->GetStringWidth($teks) > $maks)
		{
			while ($teks !== '' && $this->GetStringWidth($teks.'...') > $maks) { $teks = substr($teks, 0, -1); }
			$teks .= '...';
		}
		$this->Cell($this->lebar[$i], $this->tinggi, $teks, 1, 0, in_array($tipe, array('int', 'dec', 'rp'), TRUE) ? 'R' : 'L', $zebra);
	}

	private function kepala_tabel()
	{
		$this->SetFont('Helvetica', 'B', 8.5); $this->SetFillColor(15, 42, 92); $this->SetTextColor(255);
		foreach ($this->lap['kolom'] as $i => $k) { $this->Cell($this->lebar[$i], 7, self::l1($k[1]), 1, 0, 'C', TRUE); }
		$this->Ln(); $this->SetTextColor(20);
	}

	public function Header()
	{
		$this->SetFont('Helvetica', 'B', 15); $this->SetTextColor(15, 42, 92); $this->Cell(0, 7, 'Maharani Karya', 0, 1);
		$this->SetFont('Helvetica', 'B', 12); $this->SetTextColor(20); $this->Cell(0, 6, self::l1($this->lap['judul']), 0, 1);
		$this->SetFont('Helvetica', '', 9); $this->SetTextColor(90); $this->Cell(0, 5, self::l1($this->lap['periode']), 0, 1);
		$this->SetDrawColor(15, 42, 92); $this->SetLineWidth(0.5); $this->Line(10, $this->GetY() + 1, $this->GetPageWidth() - 10, $this->GetY() + 1);
		$this->SetLineWidth(0.2); $this->SetDrawColor(190); $this->Ln(4); $this->SetTextColor(20);
	}

	public function Footer()
	{
		$this->SetY(-12); $this->SetFont('Helvetica', '', 8); $this->SetTextColor(110);
		$this->Cell(0, 5, self::l1('Dicetak '.date('d-m-Y H:i').' oleh '.$this->pembuat), 0, 0, 'L');
		$this->SetX(10); $this->Cell(0, 5, 'Halaman '.$this->PageNo().' dari {nb}', 0, 0, 'R');
	}
}
