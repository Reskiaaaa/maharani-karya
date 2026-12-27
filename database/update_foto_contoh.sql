-- Menambah ukuran 6x12 dan 7 kayu contoh beserta fotonya (aman dijalankan berulang).
-- Berkas foto contoh-*.jpg harus ada di folder assets/uploads/stocks.
USE db_maharani_karya;
INSERT IGNORE INTO wood_sizes (thickness, width, length) VALUES (4,6,400), (5,10,400), (6,12,400);

INSERT INTO stocks (code, wood_type_id, wood_size_id)
SELECT CONCAT(t.code,'-',LPAD(IFNULL((SELECT MAX(CAST(SUBSTRING_INDEX(s2.code,'-',-1) AS UNSIGNED)) FROM stocks s2 WHERE s2.code LIKE CONCAT(t.code,'-%')),0)+1,3,'0')), t.id, z.id
FROM wood_types t JOIN wood_sizes z ON z.thickness=4 AND z.width=6 AND z.length=400
WHERE t.code='KMP' AND NOT EXISTS (SELECT 1 FROM stocks s WHERE s.wood_type_id=t.id AND s.wood_size_id=z.id);
UPDATE stocks s JOIN wood_types t ON t.id=s.wood_type_id JOIN wood_sizes z ON z.id=s.wood_size_id
SET s.image='contoh-kamper-4x6.jpg' WHERE s.image IS NULL AND t.code='KMP' AND z.thickness=4 AND z.width=6 AND z.length=400;
INSERT INTO stocks (code, wood_type_id, wood_size_id)
SELECT CONCAT(t.code,'-',LPAD(IFNULL((SELECT MAX(CAST(SUBSTRING_INDEX(s2.code,'-',-1) AS UNSIGNED)) FROM stocks s2 WHERE s2.code LIKE CONCAT(t.code,'-%')),0)+1,3,'0')), t.id, z.id
FROM wood_types t JOIN wood_sizes z ON z.thickness=5 AND z.width=10 AND z.length=400
WHERE t.code='KMP' AND NOT EXISTS (SELECT 1 FROM stocks s WHERE s.wood_type_id=t.id AND s.wood_size_id=z.id);
UPDATE stocks s JOIN wood_types t ON t.id=s.wood_type_id JOIN wood_sizes z ON z.id=s.wood_size_id
SET s.image='contoh-kamper-5x10.jpg' WHERE s.image IS NULL AND t.code='KMP' AND z.thickness=5 AND z.width=10 AND z.length=400;
INSERT INTO stocks (code, wood_type_id, wood_size_id)
SELECT CONCAT(t.code,'-',LPAD(IFNULL((SELECT MAX(CAST(SUBSTRING_INDEX(s2.code,'-',-1) AS UNSIGNED)) FROM stocks s2 WHERE s2.code LIKE CONCAT(t.code,'-%')),0)+1,3,'0')), t.id, z.id
FROM wood_types t JOIN wood_sizes z ON z.thickness=6 AND z.width=12 AND z.length=400
WHERE t.code='KMP' AND NOT EXISTS (SELECT 1 FROM stocks s WHERE s.wood_type_id=t.id AND s.wood_size_id=z.id);
UPDATE stocks s JOIN wood_types t ON t.id=s.wood_type_id JOIN wood_sizes z ON z.id=s.wood_size_id
SET s.image='contoh-kamper-6x12.jpg' WHERE s.image IS NULL AND t.code='KMP' AND z.thickness=6 AND z.width=12 AND z.length=400;
INSERT INTO stocks (code, wood_type_id, wood_size_id)
SELECT CONCAT(t.code,'-',LPAD(IFNULL((SELECT MAX(CAST(SUBSTRING_INDEX(s2.code,'-',-1) AS UNSIGNED)) FROM stocks s2 WHERE s2.code LIKE CONCAT(t.code,'-%')),0)+1,3,'0')), t.id, z.id
FROM wood_types t JOIN wood_sizes z ON z.thickness=4 AND z.width=6 AND z.length=400
WHERE t.code='BKR' AND NOT EXISTS (SELECT 1 FROM stocks s WHERE s.wood_type_id=t.id AND s.wood_size_id=z.id);
UPDATE stocks s JOIN wood_types t ON t.id=s.wood_type_id JOIN wood_sizes z ON z.id=s.wood_size_id
SET s.image='contoh-bengkirai-4x6.jpg' WHERE s.image IS NULL AND t.code='BKR' AND z.thickness=4 AND z.width=6 AND z.length=400;
INSERT INTO stocks (code, wood_type_id, wood_size_id)
SELECT CONCAT(t.code,'-',LPAD(IFNULL((SELECT MAX(CAST(SUBSTRING_INDEX(s2.code,'-',-1) AS UNSIGNED)) FROM stocks s2 WHERE s2.code LIKE CONCAT(t.code,'-%')),0)+1,3,'0')), t.id, z.id
FROM wood_types t JOIN wood_sizes z ON z.thickness=5 AND z.width=10 AND z.length=400
WHERE t.code='BKR' AND NOT EXISTS (SELECT 1 FROM stocks s WHERE s.wood_type_id=t.id AND s.wood_size_id=z.id);
UPDATE stocks s JOIN wood_types t ON t.id=s.wood_type_id JOIN wood_sizes z ON z.id=s.wood_size_id
SET s.image='contoh-bengkirai-5x10.jpg' WHERE s.image IS NULL AND t.code='BKR' AND z.thickness=5 AND z.width=10 AND z.length=400;
INSERT INTO stocks (code, wood_type_id, wood_size_id)
SELECT CONCAT(t.code,'-',LPAD(IFNULL((SELECT MAX(CAST(SUBSTRING_INDEX(s2.code,'-',-1) AS UNSIGNED)) FROM stocks s2 WHERE s2.code LIKE CONCAT(t.code,'-%')),0)+1,3,'0')), t.id, z.id
FROM wood_types t JOIN wood_sizes z ON z.thickness=4 AND z.width=6 AND z.length=400
WHERE t.code='KRG' AND NOT EXISTS (SELECT 1 FROM stocks s WHERE s.wood_type_id=t.id AND s.wood_size_id=z.id);
UPDATE stocks s JOIN wood_types t ON t.id=s.wood_type_id JOIN wood_sizes z ON z.id=s.wood_size_id
SET s.image='contoh-kruing-4x6.jpg' WHERE s.image IS NULL AND t.code='KRG' AND z.thickness=4 AND z.width=6 AND z.length=400;
INSERT INTO stocks (code, wood_type_id, wood_size_id)
SELECT CONCAT(t.code,'-',LPAD(IFNULL((SELECT MAX(CAST(SUBSTRING_INDEX(s2.code,'-',-1) AS UNSIGNED)) FROM stocks s2 WHERE s2.code LIKE CONCAT(t.code,'-%')),0)+1,3,'0')), t.id, z.id
FROM wood_types t JOIN wood_sizes z ON z.thickness=5 AND z.width=10 AND z.length=400
WHERE t.code='KRG' AND NOT EXISTS (SELECT 1 FROM stocks s WHERE s.wood_type_id=t.id AND s.wood_size_id=z.id);
UPDATE stocks s JOIN wood_types t ON t.id=s.wood_type_id JOIN wood_sizes z ON z.id=s.wood_size_id
SET s.image='contoh-kruing-5x10.jpg' WHERE s.image IS NULL AND t.code='KRG' AND z.thickness=5 AND z.width=10 AND z.length=400;
