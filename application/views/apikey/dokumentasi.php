<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="panduan mb-3">
	<div class="panduan-judul"><i class="bi bi-book"></i> Dokumentasi REST API v1 (hanya-baca)</div>
	<p class="mb-1">Untuk pembuat toko online. Alamat dasar: <code><?= html_escape($akar) ?></code>. Semua respons berformat JSON.</p>
	<a href="<?= site_url('api-key') ?>" class="small"><i class="bi bi-arrow-left"></i> Kembali ke Kelola API Key</a>
</div>

<div class="card mb-3"><div class="card-header">1. Otentikasi</div><div class="card-body">
	<p>Kirim API Key lewat header. Kunci <strong>tidak</strong> diterima di URL.</p>
<pre class="p-3 bg-light border rounded"><code>curl -H "X-API-Key: mk_xxxxxxxx..." <?= html_escape($akar) ?>/stocks
# atau
curl -H "Authorization: Bearer mk_xxxxxxxx..." <?= html_escape($akar) ?>/stocks</code></pre>
	<div class="alert alert-danger small mb-0"><strong>Penting:</strong> panggil API dari <em>server</em> toko online (PHP, Node, dsb.), jangan dari JavaScript di browser pengunjung, karena kunci akan terlihat oleh siapa pun. API ini sengaja tidak memberi izin CORS.</div>
</div></div>

<div class="card mb-3"><div class="card-header">2. Endpoint</div><div class="table-responsive">
<table class="table align-middle mb-0 tabel-rapi"><thead><tr><th>Endpoint</th><th>Izin</th><th>Keterangan</th></tr></thead><tbody>
<tr><td><code>GET /ping</code></td><td>kunci valid</td><td>Cek kunci: nama, izin, masa berlaku, waktu server.</td></tr>
<tr><td><code>GET /stocks</code></td><td>stocks.read</td><td>Daftar kayu dan jumlah stok. Filter: <code>wood_type</code> (kode/ID), <code>status</code> (tersedia/menipis/habis), <code>q</code>, <code>include_inactive</code> (0/1), <code>page</code>, <code>per_page</code> (maks 100).</td></tr>
<tr><td><code>GET /stocks/{id atau kode}</code></td><td>stocks.read</td><td>Satu kayu, mis. <code>/stocks/KMP-001</code>.</td></tr>
<tr><td><code>GET /wood-types</code>, <code>/wood-types/{id atau kode}</code></td><td>wood_types.read</td><td>Jenis kayu.</td></tr>
<tr><td><code>GET /wood-sizes</code></td><td>wood_types.read</td><td>Ukuran kayu (cm) dan volumenya (m³).</td></tr>
<tr><td><code>GET /stock-movements</code></td><td>stock_movements.read</td><td>Riwayat masuk/keluar yang sah (yang dibatalkan tidak ikut). Filter: <code>type</code> (masuk/keluar), <code>stock</code>, <code>from</code>, <code>to</code> (YYYY-MM-DD), <code>page</code>, <code>per_page</code>. Tanpa nama pembeli/tujuan.</td></tr>
</tbody></table></div>
<div class="card-body border-top small text-secondary">Harga (<code>price_per_m3</code>, <code>price_per_piece</code>, <code>currency</code>) hanya muncul pada data stok bila kunci memiliki izin <strong>prices.read</strong>.</div></div>

<div class="card mb-3"><div class="card-header">3. Contoh respons</div><div class="card-body">
<pre class="p-3 bg-light border rounded"><code>GET /stocks?per_page=1

{
  "status": true,
  "data": [{
    "id": 1, "code": "KMP-001",
    "wood_type": {"id": 1, "code": "KMP", "name": "Kamper"},
    "size": {"id": 3, "thickness_cm": 5, "width_cm": 10, "length_cm": 400, "label": "5 x 10 x 400 cm", "volume_m3": 0.02},
    "quantity": 120, "unit": "batang", "min_stock": 20, "status": "tersedia",
    "is_active": true, "image_url": null, "updated_at": "2026-12-22T10:00:00+08:00"
  }],
  "meta": {"page": 1, "per_page": 1, "total": 7, "total_pages": 7}
}</code></pre></div></div>

<div class="card mb-3"><div class="card-header">4. Kode galat</div><div class="table-responsive">
<table class="table mb-0 tabel-rapi"><thead><tr><th>HTTP</th><th>code</th><th>Arti</th></tr></thead><tbody>
<tr><td>401</td><td>missing_key, invalid_key, key_inactive, key_expired, key_revoked</td><td>Kunci tidak dikirim / salah / nonaktif / kedaluwarsa / dicabut.</td></tr>
<tr><td>403</td><td>insufficient_scope</td><td>Kunci tidak punya izin untuk endpoint ini.</td></tr>
<tr><td>404</td><td>not_found</td><td>Endpoint atau data tidak ada.</td></tr>
<tr><td>405</td><td>method_not_allowed</td><td>Hanya GET yang diizinkan.</td></tr>
<tr><td>422</td><td>validation_error</td><td>Parameter tidak valid; rincian ada di <code>error.details</code>.</td></tr>
<tr><td>429</td><td>rate_limited, too_many_failures</td><td>Terlalu banyak permintaan (maks 120 per menit per kunci) atau terlalu banyak kunci salah dari satu alamat. Lihat header <code>Retry-After</code>.</td></tr>
</tbody></table></div>
<div class="card-body border-top"><pre class="mb-0 p-3 bg-light border rounded"><code>{"status": false, "error": {"code": "insufficient_scope", "message": "...", "details": {"required_scope": "stocks.read"}}}</code></pre></div></div>

<div class="card mb-3"><div class="card-header">5. Saran penggunaan</div><div class="card-body"><ul class="mb-0">
<li>Simpan kunci di variabel lingkungan/konfigurasi server, bukan di kode sumber yang dibagikan.</li>
<li>Simpan hasil (cache) beberapa detik atau menit di sisi toko agar tidak melewati batas permintaan.</li>
<li>Stok di sistem ini adalah sumber kebenaran. Toko online tidak mengurangi stok lewat API; admin mencatat Barang Keluar.</li>
<li>Jika kunci bocor, cabut di halaman Kelola API Key lalu buat kunci baru.</li>
</ul></div></div>
