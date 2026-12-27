# Sistem Informasi Manajemen Persediaan Kayu - Maharani Karya

Aplikasi web untuk mengelola stok kayu (Kamper, Bengkirai, Kruing), barang masuk, barang keluar (terjual), laporan, dan
REST API hanya-baca untuk toko online. Hak akses memakai RBAC berbasis menu (tabel `menus` dan `role_access_menu`)
ditambah izin aksi (tabel `permissions`).

**Teknologi:** CodeIgniter 3.1.13 (PHP 8.x), MySQL/MariaDB, Argon Dashboard 3 + Bootstrap 5.3, AJAX, REST API (JSON).

## Menjalankan di XAMPP (PHP 8.x)
1. Salin/ekstrak folder proyek ke `C:\xampp\htdocs\maharani_karya`.
2. Jalankan Apache dan MySQL di XAMPP Control Panel.
3. Impor `database/maharani_karya.sql` lewat phpMyAdmin (membuat database `db_maharani_karya`).
   - Database lama (sebelum revisi RBAC menu): jalankan `database/update_revisi_rbac.sql` sekali saja.
   - Opsional untuk mencoba dashboard: impor `database/data_contoh.sql` setelah langkah ini (data fiktif; jangan dipakai pada data asli).
4. Buka http://localhost/maharani_karya/ lalu login dengan akun awal di bawah. Anda langsung diminta mengganti kata sandi.

Jika `/login` menghasilkan "Not Found": ubah `$config['index_page'] = '';` menjadi `'index.php'` di `application/config/config.php`.

## Akun awal
| Role | Email | Kata sandi |
|------|-------|------------|
| Super Admin | `admin@maharani.local` (atau username `superadmin`) | `@#rskia1` (langsung login menggunakan akun dan password tersebut) |

Untuk pengujian/penilaian, impor `database/akun_uji.sql` (opsional) agar tersedia akun berikut:

| Role | Email | Kata sandi |
|------|-------|------------|
| Admin Gudang | `admin1@maharani.local` | `Admin123` |
| Petugas Gudang | `petugas1@maharni.local` | `Petugas123` |

Akun Admin Gudang dan Petugas Gudang pada sistem sebenarnya dibuat oleh Super Admin lewat menu **Pengguna**. Role baru dan hak aksesnya
diatur lewat menu **Manajemen Role** (matriks akses menu + izin aksi).

## Cara kerja RBAC
- `roles` - peran pengguna; `users.role_id` menunjuk ke satu role.
- `menus` - daftar menu sidebar (kelompok dan item, beserta segmen URL); `role_access_menu` - menu yang boleh dibuka tiap role.
- `permissions` + `role_permissions` - izin aksi di dalam halaman (tambah, ubah, batal, ekspor, lihat harga, dst.).
- `MY_Controller::check_access()` memeriksa menu pada setiap request; `require_permission()` memeriksa izin aksi.
  Menyembunyikan menu di sidebar bukan satu-satunya pengamanan: alamat yang diketik langsung tetap ditolak (HTTP 403).

## Struktur
    application/
      config/       config.php, database.php, routes.php, autoload.php
      controllers/  Login, Dashboard, Akun, Pengguna, Role, Stok, Jenis_kayu, Ukuran_kayu, Barang_masuk/keluar, Laporan, Apikey, Log_aktivitas, Api_v1
      core/         MY_Controller (login + check_access + require_permission), MY_Model
      models/       Role_model, Pengguna_model, Stok_model, Transaksi_model, Laporan_model, dst.
      libraries/    Auth (login email, menu, permission), Pdf_laporan, Xlsx_writer
      views/        layouts (head, atas, bawah), login, role, pengguna, stok, transaksi, laporan, dst.
    system/         inti CodeIgniter 3 (jangan diubah)
    assets/         css, js, img, vendor (Argon Dashboard, Bootstrap, ikon, SweetAlert2, Chart.js; semua lokal)
    database/       maharani_karya.sql, update_revisi_rbac.sql, data_contoh.sql (opsional)
    docs/           Panduan_Pengguna.pdf, Laporan_Pengujian.pdf

## Sebelum dipakai di server asli
Set `CI_ENV=production`, pakai HTTPS, buat user database khusus (bukan root tanpa kata sandi; atur lewat variabel
lingkungan `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`), dan ganti kata sandi akun awal.

## Pustaka bawaan (assets/vendor, MIT; lisensi di assets/vendor/licenses)
Argon Dashboard 3 (Creative Tim), Bootstrap 5.3.9, Bootstrap Icons 1.13.2, SweetAlert2 11.26.28, Chart.js 4.6.3,
font Source Sans 3. Tidak butuh internet.

## Tahap 6 - Data master
- **Jenis Kayu** (`/jenis-kayu`), **Ukuran Kayu** (`/ukuran-kayu`), **Stok Kayu / variasi barang** (`/stok`).
- Kode barang dibuat otomatis (KMP-001, KMP-002, ...). Jumlah stok TIDAK diisi di sini, hanya berubah lewat Barang Masuk/Keluar (Tahap 7).
- Foto variasi: JPG/PNG/WEBP maks. 2 MB, otomatis dikecilkan (maks. 1200 px) dan disimpan sebagai JPEG di `assets/uploads/stocks/`.
  Folder ini harus dapat ditulis (di XAMPP Windows biasanya sudah).
- Harga per kubik hanya tampil untuk yang punya izin `prices.view` dan hanya bisa diisi oleh yang punya `prices.manage`.
- Batas stok menipis: umum (tombol di halaman Stok, izin `stocks.threshold`) dan opsional per variasi.
- Data yang sudah dipakai tidak bisa dihapus (cukup dinonaktifkan); jenis/ukuran variasi tidak bisa diubah setelah dibuat.


## Tahap 7 - Barang Masuk dan Barang Keluar
- Menu **Barang Masuk** (`/barang-masuk`) dan **Barang Keluar** (`/barang-keluar`): daftar + filter (tanggal, status, pencarian) + halaman, form multi-baris, detail, cetak, dan pembatalan.
- Nomor otomatis per hari: `BM-20261221-0001` (masuk), `BK-20261221-0001` (keluar).
- Tanggal transaksi tidak boleh lebih dari hari ini. Barang Keluar mewajibkan tujuan; semua barang keluar dihitung sebagai terjual.
- Stok berubah otomatis dan **tidak pernah minus**: setiap simpan/batal berjalan dalam satu transaksi database dengan penguncian baris stok,
  sehingga dua petugas yang mencatat bersamaan tetap aman. Bila satu baris gagal, seluruh transaksi dibatalkan.
- Pembatalan (izin `stock_in.cancel` / `stock_out.cancel`, hanya Super Admin dan Admin Gudang) wajib beralasan, tidak menghapus data,
  mengembalikan stok, dan transaksi yang dibatalkan tidak dihitung di dashboard. Pembatalan Barang Masuk ditolak bila stok sekarang tidak cukup untuk dikurangi.
- Petugas Gudang dapat mencatat dan melihat, tetapi tidak dapat membatalkan, dan tidak melihat harga.


## Tahap 8 - Manajemen stok otomatis
- Penambahan/pengurangan stok otomatis, penolakan stok minus, dan status stok (tersedia/menipis/habis) sudah berjalan sejak Tahap 6-7.
- **Kartu stok** (`/stok/kartu/ID`, tombol *Riwayat* di tiap kayu): seluruh barang masuk/keluar satu kayu dengan saldo berjalan, filter periode, dan
  penanda apakah saldo cocok dengan hitungan ulang dari transaksi. Transaksi yang dibatalkan tampil tercoret dan tidak memengaruhi saldo.
- **Lonceng notifikasi** di bilah atas: jumlah kayu menipis/habis (kayu nonaktif tidak dihitung) dan daftar singkatnya.
- **Periksa konsistensi** (tombol di halaman Stok Kayu, izin `stocks.manage`): mencocokkan stok tersimpan dengan total masuk dikurangi total keluar. Hanya membaca, tidak mengubah data.

## Tahap 9 - REST API dan API Key

**Database lama:** impor `database/update_tahap9.sql` (menambah izin `prices.read` dan tabel `api_rate_limits`). Database baru cukup impor `maharani_karya.sql`.

**Membuat kunci:** login sebagai Super Admin, menu **API Key**, klik *Buat API Key*, pilih izin dan masa berlaku. Kunci tampil **satu kali**; salin dan simpan di server toko online. Database hanya menyimpan hash SHA-256.

**Memakai:** `curl -H "X-API-Key: mk_..." http://localhost/maharani_karya/api/v1/stocks`. Dokumentasi lengkap ada di menu API Key, tautan *Lihat dokumentasi*.

| Endpoint (GET) | Izin |
|---|---|
| `/api/v1/ping` | kunci valid |
| `/api/v1/stocks`, `/stocks/{id/kode}` | stocks.read (harga hanya bila prices.read) |
| `/api/v1/wood-types`, `/wood-sizes` | wood_types.read |
| `/api/v1/stock-movements` | stock_movements.read |

Keamanan: kunci hanya lewat header (tidak lewat URL), API hanya-baca (POST/PUT/DELETE ditolak 405), batas 120 permintaan per menit per kunci, IP dengan 20 kunci salah dalam 15 menit dikunci sementara, tanpa sesi/cookie, tanpa CORS (panggil dari server toko, bukan dari JavaScript browser), kunci dapat dinonaktifkan atau dicabut permanen, semua aksi tercatat di log aktivitas (tanpa kunci).

## Tahap 10 - Laporan, cetak, PDF dan Excel

Menu **Laporan** (Super Admin dan Admin Gudang; melihat = `reports.view`, cetak/PDF/Excel = `reports.export`). Tidak ada perubahan database.

| Laporan | Isi |
|---|---|
| Laporan Stok | Posisi stok sekarang, status, volume (m³); harga dan nilai persediaan hanya bila punya izin `prices.view` |
| Rekap Mutasi Stok | Per kayu: stok awal, masuk, keluar, stok akhir pada periode |
| Barang Masuk / Barang Keluar (Terjual) | Rincian per kayu per transaksi; keluar memuat tujuan |
| Ringkasan Harian / Bulanan | Total masuk dan keluar per hari atau per bulan |

Transaksi yang dibatalkan tidak dihitung. Filter: periode (dengan tombol Bulan ini / Bulan lalu / Tahun ini) dan jenis kayu.

- **PDF** memakai FPDF (`application/third_party/fpdf`, lisensi bebas pakai), tanpa Composer.
- **Excel (.xlsx)** dibuat sendiri dengan ekstensi PHP `zip` (aktif bawaan XAMPP). Teks selalu disimpan sebagai teks, sehingga isi seperti `=1+1` tidak pernah dijalankan sebagai rumus.
- **Cetak** membuka halaman bersih (A4 landscape) lalu memanggil dialog cetak browser.
- Layar menampilkan maksimal 300 baris; PDF dan Excel memuat semua (batas 20.000 baris, persempit periode bila lebih).

## Tahap 11 - Pengujian menyeluruh dan finalisasi

- Halaman **Pengguna** (tambah, ubah, atur ulang sandi, nonaktifkan; akun sendiri dan Super Admin terakhir dilindungi) dan **Log Aktivitas** (filter, paginasi, hanya-baca). Tanpa perubahan database.
- Mode galat bawaan kini `production` (detail kesalahan hanya di `application/logs`). Untuk debugging tambahkan `SetEnv CI_ENV development` di `.htaccess`.
- Batas piksel foto 16 juta. Folder `docs` tidak dapat diakses lewat browser.
- Dokumen: `docs/Panduan_Pengguna.pdf` (pemasangan, peran, pekerjaan harian, backup, daftar periksa go-live) dan `docs/Laporan_Pengujian.pdf` (1.107 pemeriksaan otomatis, temuan, batasan).
