<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Penulis .xlsx sederhana tanpa pustaka luar (memakai ZipArchive bawaan PHP; aktif secara bawaan di XAMPP).
 * Teks ditulis sebagai inline string, jadi tidak pernah ditafsirkan sebagai rumus (aman dari CSV/formula injection).
 */
class Xlsx_writer {

	// gaya: 0 biasa, 1 header, 2 bulat, 3 desimal 3, 4 rupiah, 5 judul, 6 sub, 7 total teks, 8 total bulat, 9 total desimal, 10 total rupiah
	private static $gaya = array('teks' => 0, 'status' => 0, 'tgl' => 0, 'int' => 2, 'dec' => 3, 'rp' => 4);

	public static function tersedia() { return class_exists('ZipArchive'); }

	private static function x($s)
	{
		$s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $s);
		return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
	}

	private static function kol($i) { $s = ''; for ($i++; $i > 0; $i = intdiv($i - 1, 26)) { $s = chr(65 + ($i - 1) % 26).$s; } return $s; }

	private static function sel($ref, $nilai, $tipe, $gaya = NULL)
	{
		if ($nilai === NULL || $nilai === '') { return '<c r="'.$ref.'"'.($gaya !== NULL ? ' s="'.$gaya.'"' : '').'/>'; }
		if (in_array($tipe, array('int', 'dec', 'rp'), TRUE))
		{
			return '<c r="'.$ref.'" s="'.($gaya !== NULL ? $gaya : self::$gaya[$tipe]).'"><v>'.(0 + $nilai).'</v></c>';
		}
		if ($tipe === 'tgl') { $nilai = tanggal_indo($nilai); }
		elseif ($tipe === 'status') { $nilai = teks_sel($nilai, 'status'); }
		return '<c r="'.$ref.'" t="inlineStr" s="'.($gaya !== NULL ? $gaya : 0).'"><is><t xml:space="preserve">'.self::x($nilai).'</t></is></c>';
	}

	/** @return string isi berkas xlsx, atau NULL bila gagal */
	public static function buat(array $lap, $pembuat)
	{
		$kolom = $lap['kolom']; $n = count($kolom);
		$baris = array();
		$r = 1;
		$baris[] = '<row r="'.$r.'">'.self::sel('A'.$r, 'Maharani Karya - '.$lap['judul'], 'teks', 5).'</row>'; $r++;
		$baris[] = '<row r="'.$r.'">'.self::sel('A'.$r, $lap['periode'], 'teks', 6).'</row>'; $r++;
		$baris[] = '<row r="'.$r.'">'.self::sel('A'.$r, 'Dicetak '.date('d-m-Y H:i').' oleh '.$pembuat, 'teks', 6).'</row>'; $r++;
		foreach ($lap['ringkas'] as $k => $v)
		{
			$baris[] = '<row r="'.$r.'">'.self::sel('A'.$r, $k, 'teks', 7).self::sel('B'.$r, $v, 'teks', 0).'</row>'; $r++;
		}
		$r++;
		$awal = $r; $c = '';
		foreach ($kolom as $i => $k) { $c .= self::sel(self::kol($i).$r, $k[1], 'teks', 1); }
		$baris[] = '<row r="'.$r.'">'.$c.'</row>'; $r++;
		foreach ($lap['baris'] as $b)
		{
			$c = '';
			foreach ($kolom as $i => $k) { $c .= self::sel(self::kol($i).$r, isset($b[$k[0]]) ? $b[$k[0]] : NULL, $k[2]); }
			$baris[] = '<row r="'.$r.'">'.$c.'</row>'; $r++;
		}
		if ( ! empty($lap['total']) && $lap['baris'])
		{
			$c = self::sel('A'.$r, 'TOTAL', 'teks', 7);
			foreach ($kolom as $i => $k)
			{
				if ($i > 0 && isset($lap['total'][$k[0]])) { $c .= self::sel(self::kol($i).$r, $lap['total'][$k[0]], $k[2], array('int' => 8, 'dec' => 9, 'rp' => 10)[$k[2]]); }
			}
			$baris[] = '<row r="'.$r.'">'.$c.'</row>'; $r++;
		}
		$lebar = '';
		foreach ($kolom as $i => $k) { $lebar .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.round(max(11, $k[3] * 13), 1).'" customWidth="1"/>'; }

		$sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
			.'<sheetViews><sheetView workbookViewId="0"><pane ySplit="'.$awal.'" topLeftCell="A'.($awal + 1).'" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
			.'<cols>'.$lebar.'</cols><sheetData>'.implode('', $baris).'</sheetData>'
			.'<pageSetup orientation="landscape" paperSize="9" fitToWidth="1" fitToHeight="0"/></worksheet>';

		$styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
			.'<numFmts count="2"><numFmt numFmtId="164" formatCode="#,##0.000"/><numFmt numFmtId="165" formatCode="&quot;Rp&quot; #,##0"/></numFmts>'
			.'<fonts count="4"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
			.'<font><b/><sz val="14"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
			.'<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
			.'<fill><patternFill patternType="solid"><fgColor rgb="FF0F2A5C"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE8EEF9"/></patternFill></fill></fills>'
			.'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFCCCCCC"/></left><right style="thin"><color rgb="FFCCCCCC"/></right><top style="thin"><color rgb="FFCCCCCC"/></top><bottom style="thin"><color rgb="FFCCCCCC"/></bottom><diagonal/></border></borders>'
			.'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="11">'
			.'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'
			.'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
			.'<xf numFmtId="3" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
			.'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
			.'<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
			.'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
			.'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
			.'<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
			.'<xf numFmtId="3" fontId="3" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>'
			.'<xf numFmtId="164" fontId="3" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>'
			.'<xf numFmtId="165" fontId="3" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>'
			.'</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';

		$tmp = tempnam(sys_get_temp_dir(), 'mkx');
		$z = new ZipArchive();
		if ($z->open($tmp, ZipArchive::OVERWRITE) !== TRUE) { return NULL; }
		$z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
		$z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
		$z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Laporan" sheetId="1" r:id="rId1"/></sheets></workbook>');
		$z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
		$z->addFromString('xl/styles.xml', $styles);
		$z->addFromString('xl/worksheets/sheet1.xml', $sheet);
		$z->close();
		$isi = file_get_contents($tmp); @unlink($tmp);
		return $isi;
	}
}
