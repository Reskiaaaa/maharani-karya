<?php defined('BASEPATH') OR exit('No direct script access allowed');
$keluar = ($tipe === 'keluar');
?>
<?= form_open($rute.'/simpan', array('class' => 'form-ajax', 'id' => 'form-transaksi', 'novalidate' => 'novalidate', 'data-tipe' => $tipe)) ?>
<div class="row g-3">
	<div class="col-lg-4">
		<div class="card kayu">
			<div class="card-header">Keterangan</div>
			<div class="card-body">
				<div class="mb-3"><label class="form-label fw-semibold" for="t-tanggal">Tanggal <?= $keluar ? 'keluar' : 'masuk' ?></label>
					<input type="date" class="form-control" id="t-tanggal" name="tanggal" value="<?= html_escape($hari_ini) ?>" max="<?= html_escape($hari_ini) ?>" min="<?= html_escape($terawal) ?>" required>
					<div class="form-text">Tidak boleh lebih dari hari ini.</div><div class="invalid-feedback" data-galat="tanggal"></div></div>
				<?php if ($keluar): ?>
				<div class="mb-3"><label class="form-label fw-semibold" for="t-tujuan">Tujuan pengiriman / pembeli</label>
					<input class="form-control" id="t-tujuan" name="tujuan" maxlength="255" placeholder="mis. Toko Bangunan Sinar, Makassar" autocomplete="off" required><div class="invalid-feedback" data-galat="tujuan"></div></div>
				<?php endif; ?>
				<div class="mb-0"><label class="form-label fw-semibold" for="t-catatan">Catatan <span class="text-secondary fw-normal">(opsional)</span></label>
					<textarea class="form-control" id="t-catatan" name="catatan" rows="2" maxlength="255" placeholder="<?= $keluar ? 'mis. No. pesanan toko online' : 'mis. Kiriman dari supplier' ?>"></textarea><div class="invalid-feedback" data-galat="catatan"></div></div>
			</div>
		</div>
		<?php if ($keluar): ?>
		<div class="alert alert-light border mt-3 small mb-0"><i class="bi bi-info-circle"></i> Semua kayu yang keluar dihitung sebagai <strong>terjual</strong>. Kayu rusak atau hilang jangan dicatat di sini.</div>
		<?php endif; ?>
	</div>

	<div class="col-lg-8">
		<div class="card kayu">
			<div class="card-header d-flex justify-content-between align-items-center"><span>Daftar kayu</span><button type="button" class="btn btn-outline-primary btn-sm" id="tambah-baris"><i class="bi bi-plus-lg"></i> Tambah baris</button></div>
			<div class="card-body">
				<div class="alert alert-danger py-2 d-none" id="galat-umum" role="alert"></div>
				<div class="invalid-feedback d-block mb-2" data-galat="umum"></div>
				<div id="baris-kayu"></div>
				<div class="d-flex justify-content-between align-items-center border-top pt-3 mt-3">
					<div class="fs-5">Total: <strong id="total-batang">0</strong> batang</div>
					<div class="d-flex gap-2"><a href="<?= site_url($rute) ?>" class="btn btn-light">Batal</a>
						<button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle"></i> Simpan <?= html_escape(strtolower($judul)) ?></button></div>
				</div>
			</div>
		</div>
	</div>
</div>
<?= form_close() ?>

<template id="tpl-baris">
	<div class="baris-kayu">
		<div class="row g-2 align-items-start">
			<div class="col-12 col-md-8">
				<select class="form-select pilih-kayu" name="stock_id[]" aria-label="Kayu">
					<option value="">Pilih kayu...</option>
					<?php foreach ($pilihan as $k): ?>
					<option value="<?= (int) $k['id'] ?>" data-stok="<?= (int) $k['quantity'] ?>"><?= html_escape($k['code'].' - '.$k['wood_type'].', '.$k['size_label'].' (stok '.angka($k['quantity']).')') ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-8 col-md-3"><div class="input-group"><input class="form-control jumlah-kayu text-end" name="jumlah[]" inputmode="numeric" placeholder="Jumlah" aria-label="Jumlah batang" autocomplete="off"><span class="input-group-text">btg</span></div></div>
			<div class="col-4 col-md-1 text-end"><button type="button" class="btn btn-outline-danger hapus-baris" title="Hapus baris" aria-label="Hapus baris"><i class="bi bi-x-lg"></i></button></div>
		</div>
		<div class="petunjuk-baris small mt-1"></div>
		<div class="invalid-feedback d-block galat-baris" data-galat=""></div>
	</div>
</template>
