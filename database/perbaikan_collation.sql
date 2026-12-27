-- Perbaikan error 1267 (Illegal mix of collations). Jalankan sekali di phpMyAdmin pada database db_maharani_karya.
USE db_maharani_karya;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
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

CREATE OR REPLACE VIEW v_stock_movements AS
SELECT 'masuk' COLLATE utf8mb4_unicode_ci AS movement_type, h.id AS transaction_id, h.transaction_no, h.transaction_date,
       d.stock_id, d.quantity, NULL AS destination, h.created_by, h.created_at
FROM stock_in h JOIN stock_in_details d ON d.stock_in_id = h.id
WHERE h.status = 'posted'
UNION ALL
SELECT 'keluar' COLLATE utf8mb4_unicode_ci, h.id, h.transaction_no, h.transaction_date,
       d.stock_id, d.quantity, h.destination, h.created_by, h.created_at
FROM stock_out h JOIN stock_out_details d ON d.stock_out_id = h.id
WHERE h.status = 'posted';

