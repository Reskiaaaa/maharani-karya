-- Pembaruan untuk database db_maharani_karya yang SUDAH diimpor dari Tahap 1.
-- Jalankan sekali di phpMyAdmin (tab SQL). Database baru cukup impor maharani_karya.sql.
USE db_maharani_karya;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE stocks
  ADD COLUMN price_per_m3 DECIMAL(15,2) NULL COMMENT 'harga per kubik (Rp); NULL = belum diatur' AFTER min_stock,
  ADD COLUMN image VARCHAR(255) NULL COMMENT 'nama file foto di assets/uploads/stocks' AFTER price_per_m3,
  ADD CONSTRAINT chk_stocks_price CHECK (price_per_m3 IS NULL OR price_per_m3 >= 0);

CREATE OR REPLACE VIEW v_stocks AS
SELECT s.id, s.code, s.wood_type_id, t.name AS wood_type, s.wood_size_id,
       z.thickness, z.width, z.length,
       CONCAT(TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM z.thickness)), ' x ',
              TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM z.width)), ' x ',
              TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM z.length)), ' cm') AS size_label,
       ROUND(z.thickness * z.width * z.length / 1000000, 6) AS volume_m3,
       s.price_per_m3,
       ROUND(s.price_per_m3 * z.thickness * z.width * z.length / 1000000, 2) AS price_per_piece,
       s.image, s.quantity, s.unit, s.note, s.is_active,
       COALESCE(s.min_stock, CAST(g.setting_value AS UNSIGNED)) AS min_stock,
       CASE
         WHEN s.quantity = 0 THEN 'habis' COLLATE utf8mb4_unicode_ci
         WHEN s.quantity <= COALESCE(s.min_stock, CAST(g.setting_value AS UNSIGNED)) THEN 'menipis' COLLATE utf8mb4_unicode_ci
         ELSE 'tersedia' COLLATE utf8mb4_unicode_ci
       END AS stock_status
FROM stocks s
JOIN wood_types t ON t.id = s.wood_type_id
JOIN wood_sizes z ON z.id = s.wood_size_id
LEFT JOIN settings g ON g.setting_key = 'low_stock_threshold';

INSERT INTO permissions (code, name, module) VALUES
 ('prices.view','Melihat harga kayu','prices'),
 ('prices.manage','Mengatur harga kayu','prices');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.code IN ('super_admin','admin_gudang') AND p.code IN ('prices.view','prices.manage');
