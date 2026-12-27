-- Pembaruan database untuk Tahap 9 (REST API + API Key).
-- Jalankan SEKALI pada database yang sudah diimpor dari versi sebelumnya. Data tidak berubah.
USE db_maharani_karya;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Scope baru: prices.read (izin melihat harga lewat API)
ALTER TABLE api_key_scopes
  MODIFY scope ENUM('stocks.read','wood_types.read','stock_movements.read','prices.read') NOT NULL;

-- Penghitung batas permintaan per API Key per menit
CREATE TABLE IF NOT EXISTS api_rate_limits (
  api_key_id   INT UNSIGNED NOT NULL,
  window_start DATETIME     NOT NULL COMMENT 'awal menit',
  hits         INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (api_key_id, window_start),
  KEY idx_rate_window (window_start),
  CONSTRAINT fk_rate_key FOREIGN KEY (api_key_id) REFERENCES api_keys(id) ON DELETE CASCADE
) ENGINE=InnoDB;
