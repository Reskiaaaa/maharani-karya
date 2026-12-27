-- Akun uji OPSIONAL untuk pengujian/penilaian (kata sandi: Gudang2026x).
-- Impor SESUDAH maharani_karya.sql. Jangan dipakai pada sistem yang sebenarnya.
USE db_maharani_karya;
INSERT INTO users (role_id, full_name, username, email, password_hash, must_change_password) VALUES
 (2, 'Dewi Lestari', 'admin1',    'admin1@maharani.local',    '$2y$10$ZVmGcpal4JSbiXf4UAlUWuNaz85h3sxprbTNoDBW/YKhsCU0Bc.Fy', 0),
 (3, 'Andi Pratama', 'petugas1',  'petugas1@maharani.local',  '$2y$10$ZVmGcpal4JSbiXf4UAlUWuNaz85h3sxprbTNoDBW/YKhsCU0Bc.Fy', 0);
