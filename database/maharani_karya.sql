-- ============================================================
-- Sistem Informasi Manajemen Persediaan Kayu - Maharani Karya
-- Tahap 1: skema database + data awal
-- Kompatibel: MariaDB 10.4+ (XAMPP) dan MySQL 8.0.16+
-- Impor satu kali pada database yang masih kosong.
-- ============================================================
CREATE DATABASE IF NOT EXISTS db_maharani_karya
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_maharani_karya;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ---------- RBAC ----------
CREATE TABLE roles (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code        VARCHAR(30)  NOT NULL,
  name        VARCHAR(50)  NOT NULL,
  description VARCHAR(255) NULL,
  is_system   TINYINT(1)   NOT NULL DEFAULT 0,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_roles_code (code)
) ENGINE=InnoDB;

CREATE TABLE permissions (
  id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code   VARCHAR(60)  NOT NULL,
  name   VARCHAR(100) NOT NULL,
  module VARCHAR(40)  NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_permissions_code (code)
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
  role_id       INT UNSIGNED NOT NULL,
  permission_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_rp_permission FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE users (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  role_id              INT UNSIGNED NOT NULL,
  full_name            VARCHAR(100) NOT NULL,
  username             VARCHAR(50)  NOT NULL,
  email                VARCHAR(100) NULL,
  password_hash        VARCHAR(255) NOT NULL,
  is_active            TINYINT(1)   NOT NULL DEFAULT 1,
  must_change_password TINYINT(1)   NOT NULL DEFAULT 0,
  last_login_at        DATETIME     NULL,
  created_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_users_username (username),
  UNIQUE KEY uk_users_email (email),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;

-- ---------- MENU & AKSES MENU (RBAC berbasis menu, sesuai starterkit) ----------
CREATE TABLE menus (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  parent_id       INT UNSIGNED NULL,
  title           VARCHAR(60)  NOT NULL,
  icon            VARCHAR(40)  NULL,
  url_segment     VARCHAR(40)  NULL,
  permission_code VARCHAR(60)  NULL,
  sort_order      SMALLINT     NOT NULL DEFAULT 0,
  is_active       TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uk_menus_segment (url_segment),
  KEY idx_menus_parent (parent_id),
  CONSTRAINT fk_menus_parent FOREIGN KEY (parent_id) REFERENCES menus(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE role_access_menu (
  role_id INT UNSIGNED NOT NULL,
  menu_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, menu_id),
  CONSTRAINT fk_ram_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_ram_menu FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- MASTER KAYU ----------
CREATE TABLE wood_types (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code        VARCHAR(5)   NOT NULL,
  name        VARCHAR(60)  NOT NULL,
  description VARCHAR(255) NULL,
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_wood_types_code (code),
  UNIQUE KEY uk_wood_types_name (name)
) ENGINE=InnoDB;

CREATE TABLE wood_sizes (
  id         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  thickness  DECIMAL(8,2)  NOT NULL COMMENT 'tebal/tinggi (cm)',
  width      DECIMAL(8,2)  NOT NULL COMMENT 'lebar (cm)',
  length     DECIMAL(8,2)  NOT NULL COMMENT 'panjang (cm)',
  is_active  TINYINT(1)    NOT NULL DEFAULT 1,
  created_at DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME      NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_wood_sizes_dimension (thickness, width, length),
  CONSTRAINT chk_wood_sizes_positive CHECK (thickness > 0 AND width > 0 AND length > 0)
) ENGINE=InnoDB;

CREATE TABLE stocks (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code         VARCHAR(20)  NOT NULL COMMENT 'kode barang, mis. KMP-001',
  wood_type_id INT UNSIGNED NOT NULL,
  wood_size_id INT UNSIGNED NOT NULL,
  unit         VARCHAR(20)  NOT NULL DEFAULT 'batang',
  quantity     INT          NOT NULL DEFAULT 0,
  min_stock    INT          NULL COMMENT 'NULL = pakai batas default di settings',
  price_per_m3 DECIMAL(15,2) NULL COMMENT 'harga per kubik (Rp); NULL = belum diatur',
  image        VARCHAR(255) NULL COMMENT 'nama file foto di assets/uploads/stocks',
  note         VARCHAR(255) NULL,
  is_active    TINYINT(1)   NOT NULL DEFAULT 1,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_stocks_code (code),
  UNIQUE KEY uk_stocks_type_size (wood_type_id, wood_size_id),
  KEY idx_stocks_size (wood_size_id),
  CONSTRAINT fk_stocks_type FOREIGN KEY (wood_type_id) REFERENCES wood_types(id),
  CONSTRAINT fk_stocks_size FOREIGN KEY (wood_size_id) REFERENCES wood_sizes(id),
  CONSTRAINT chk_stocks_quantity CHECK (quantity >= 0),
  CONSTRAINT chk_stocks_min CHECK (min_stock IS NULL OR min_stock >= 0),
  CONSTRAINT chk_stocks_price CHECK (price_per_m3 IS NULL OR price_per_m3 >= 0)
) ENGINE=InnoDB;

-- ---------- TRANSAKSI ----------
CREATE TABLE stock_in (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  transaction_no   VARCHAR(20)  NOT NULL,
  transaction_date DATE         NOT NULL,
  note             VARCHAR(255) NULL,
  status           ENUM('posted','cancelled') NOT NULL DEFAULT 'posted',
  created_by       INT UNSIGNED NOT NULL,
  created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cancelled_by     INT UNSIGNED NULL,
  cancelled_at     DATETIME     NULL,
  cancel_reason    VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_stock_in_no (transaction_no),
  KEY idx_stock_in_date (transaction_date),
  CONSTRAINT fk_stock_in_creator FOREIGN KEY (created_by) REFERENCES users(id),
  CONSTRAINT fk_stock_in_canceller FOREIGN KEY (cancelled_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE stock_in_details (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  stock_in_id INT UNSIGNED NOT NULL,
  stock_id    INT UNSIGNED NOT NULL,
  quantity    INT          NOT NULL,
  note        VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_sid_item (stock_in_id, stock_id),
  KEY idx_sid_stock (stock_id),
  CONSTRAINT fk_sid_header FOREIGN KEY (stock_in_id) REFERENCES stock_in(id),
  CONSTRAINT fk_sid_stock FOREIGN KEY (stock_id) REFERENCES stocks(id),
  CONSTRAINT chk_sid_quantity CHECK (quantity > 0)
) ENGINE=InnoDB;

CREATE TABLE stock_out (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  transaction_no   VARCHAR(20)  NOT NULL,
  transaction_date DATE         NOT NULL,
  destination      VARCHAR(255) NOT NULL COMMENT 'tujuan pengiriman',
  note             VARCHAR(255) NULL,
  status           ENUM('posted','cancelled') NOT NULL DEFAULT 'posted',
  created_by       INT UNSIGNED NOT NULL,
  created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cancelled_by     INT UNSIGNED NULL,
  cancelled_at     DATETIME     NULL,
  cancel_reason    VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_stock_out_no (transaction_no),
  KEY idx_stock_out_date (transaction_date),
  CONSTRAINT fk_stock_out_creator FOREIGN KEY (created_by) REFERENCES users(id),
  CONSTRAINT fk_stock_out_canceller FOREIGN KEY (cancelled_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE stock_out_details (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  stock_out_id INT UNSIGNED NOT NULL,
  stock_id     INT UNSIGNED NOT NULL,
  quantity     INT          NOT NULL,
  note         VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_sod_item (stock_out_id, stock_id),
  KEY idx_sod_stock (stock_id),
  CONSTRAINT fk_sod_header FOREIGN KEY (stock_out_id) REFERENCES stock_out(id),
  CONSTRAINT fk_sod_stock FOREIGN KEY (stock_id) REFERENCES stocks(id),
  CONSTRAINT chk_sod_quantity CHECK (quantity > 0)
) ENGINE=InnoDB;

CREATE TABLE number_sequences (
  prefix      VARCHAR(5)   NOT NULL,
  seq_date    DATE         NOT NULL,
  last_number INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (prefix, seq_date)
) ENGINE=InnoDB;

-- ---------- API, LOG, PENGATURAN ----------
CREATE TABLE api_keys (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name         VARCHAR(100) NOT NULL,
  description  VARCHAR(255) NOT NULL,
  key_prefix   CHAR(8)      NOT NULL COMMENT 'penanda agar kunci bisa dikenali',
  key_hash     CHAR(64)     NOT NULL COMMENT 'SHA-256 dari API key',
  is_active    TINYINT(1)   NOT NULL DEFAULT 1,
  expires_at   DATETIME     NOT NULL,
  last_used_at DATETIME     NULL,
  revoked_at   DATETIME     NULL,
  revoked_by   INT UNSIGNED NULL,
  created_by   INT UNSIGNED NOT NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_api_keys_hash (key_hash),
  CONSTRAINT fk_api_keys_creator FOREIGN KEY (created_by) REFERENCES users(id),
  CONSTRAINT fk_api_keys_revoker FOREIGN KEY (revoked_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE api_key_scopes (
  api_key_id INT UNSIGNED NOT NULL,
  scope      ENUM('stocks.read','wood_types.read','stock_movements.read','prices.read') NOT NULL,
  PRIMARY KEY (api_key_id, scope),
  CONSTRAINT fk_scopes_key FOREIGN KEY (api_key_id) REFERENCES api_keys(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE api_rate_limits (
  api_key_id   INT UNSIGNED NOT NULL,
  window_start DATETIME     NOT NULL COMMENT 'awal menit',
  hits         INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (api_key_id, window_start),
  KEY idx_rate_window (window_start),
  CONSTRAINT fk_rate_key FOREIGN KEY (api_key_id) REFERENCES api_keys(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NULL,
  api_key_id  INT UNSIGNED NULL,
  action      VARCHAR(50)  NOT NULL,
  module      VARCHAR(40)  NOT NULL,
  record_id   INT UNSIGNED NULL,
  description VARCHAR(255) NULL,
  ip_address  VARCHAR(45)  NOT NULL,
  user_agent  VARCHAR(255) NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_logs_user (user_id, created_at),
  KEY idx_logs_created (created_at),
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_logs_api_key FOREIGN KEY (api_key_id) REFERENCES api_keys(id)
) ENGINE=InnoDB;

CREATE TABLE settings (
  setting_key   VARCHAR(60)  NOT NULL,
  setting_value VARCHAR(255) NOT NULL,
  description   VARCHAR(255) NULL,
  updated_by    INT UNSIGNED NULL,
  updated_at    DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key),
  CONSTRAINT fk_settings_user FOREIGN KEY (updated_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------- VIEW ----------
CREATE VIEW v_stocks AS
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

CREATE VIEW v_stock_movements AS
SELECT 'masuk' COLLATE utf8mb4_unicode_ci AS movement_type, h.id AS transaction_id, h.transaction_no, h.transaction_date,
       d.stock_id, d.quantity, NULL AS destination, h.created_by, h.created_at
FROM stock_in h JOIN stock_in_details d ON d.stock_in_id = h.id
WHERE h.status = 'posted'
UNION ALL
SELECT 'keluar' COLLATE utf8mb4_unicode_ci, h.id, h.transaction_no, h.transaction_date,
       d.stock_id, d.quantity, h.destination, h.created_by, h.created_at
FROM stock_out h JOIN stock_out_details d ON d.stock_out_id = h.id
WHERE h.status = 'posted';

-- ---------- DATA AWAL ----------
START TRANSACTION;

INSERT INTO roles (id, code, name, description, is_system) VALUES
 (1,'super_admin','Super Admin','Akses penuh seluruh fitur',1),
 (2,'admin_gudang','Admin Gudang','Mengelola data kayu, transaksi, dan laporan',1),
 (3,'petugas_gudang','Petugas Gudang','Mencatat dan melihat transaksi gudang',1);

INSERT INTO permissions (code, name, module) VALUES
 ('dashboard.view','Melihat dashboard','dashboard'),
 ('users.view','Melihat pengguna','users'),
 ('users.manage','Mengelola pengguna','users'),
 ('roles.manage','Mengatur role dan permission','roles'),
 ('wood_types.view','Melihat jenis kayu','wood_types'),
 ('wood_types.manage','Mengelola jenis kayu','wood_types'),
 ('wood_sizes.view','Melihat ukuran kayu','wood_sizes'),
 ('wood_sizes.manage','Mengelola ukuran kayu','wood_sizes'),
 ('stocks.view','Melihat stok','stocks'),
 ('stocks.manage','Mengelola variasi barang','stocks'),
 ('stocks.threshold','Mengatur batas stok menipis','stocks'),
 ('stock_in.view','Melihat barang masuk','stock_in'),
 ('stock_in.create','Mencatat barang masuk','stock_in'),
 ('stock_in.cancel','Membatalkan barang masuk','stock_in'),
 ('stock_out.view','Melihat barang keluar','stock_out'),
 ('stock_out.create','Mencatat barang keluar','stock_out'),
 ('stock_out.cancel','Membatalkan barang keluar','stock_out'),
 ('reports.view','Melihat laporan','reports'),
 ('reports.export','Mencetak dan mengekspor laporan','reports'),
 ('prices.view','Melihat harga kayu','prices'),
 ('prices.manage','Mengatur harga kayu','prices'),
 ('api_keys.manage','Mengelola API Key','api_keys'),
 ('activity_logs.view','Melihat aktivitas pengguna','activity_logs'),
 ('settings.manage','Mengelola konfigurasi sistem','settings');

INSERT INTO role_permissions (role_id, permission_id)
SELECT 1, id FROM permissions;

INSERT INTO role_permissions (role_id, permission_id)
SELECT 2, id FROM permissions WHERE code IN
 ('dashboard.view','wood_types.view','wood_types.manage','wood_sizes.view','wood_sizes.manage',
  'stocks.view','stocks.manage','stocks.threshold',
  'stock_in.view','stock_in.create','stock_in.cancel',
  'stock_out.view','stock_out.create','stock_out.cancel',
  'reports.view','reports.export','prices.view','prices.manage');

INSERT INTO role_permissions (role_id, permission_id)
SELECT 3, id FROM permissions WHERE code IN
 ('dashboard.view','stocks.view','stock_in.view','stock_in.create','stock_out.view','stock_out.create');

-- Menu sidebar: baris tanpa url_segment adalah judul kelompok
INSERT INTO menus (id, parent_id, title, icon, url_segment, permission_code, sort_order) VALUES
 (1,NULL,'Utama','',NULL,NULL,10),
 (2,1,'Dashboard','bi-speedometer2','dashboard','dashboard.view',11),
 (3,NULL,'Data Master','',NULL,NULL,20),
 (4,3,'Stok Kayu','bi-boxes','stok','stocks.view',21),
 (5,3,'Jenis Kayu','bi-tree','jenis-kayu','wood_types.view',22),
 (6,3,'Ukuran Kayu','bi-rulers','ukuran-kayu','wood_sizes.view',23),
 (7,NULL,'Transaksi','',NULL,NULL,30),
 (8,7,'Barang Masuk','bi-box-arrow-in-down','barang-masuk','stock_in.view',31),
 (9,7,'Barang Keluar','bi-box-arrow-up','barang-keluar','stock_out.view',32),
 (10,NULL,'Laporan','',NULL,NULL,40),
 (11,10,'Laporan','bi-file-earmark-bar-graph','laporan','reports.view',41),
 (12,NULL,'Pengaturan','',NULL,NULL,50),
 (13,12,'Pengguna','bi-people','pengguna','users.view',51),
 (14,12,'Manajemen Role','bi-shield-lock','role','roles.manage',52),
 (15,12,'API Key','bi-key','api-key','api_keys.manage',53),
 (16,12,'Log Aktivitas','bi-clock-history','log-aktivitas','activity_logs.view',54);

-- Akses menu awal = menu yang permission-nya dimiliki role tersebut
INSERT INTO role_access_menu (role_id, menu_id)
SELECT DISTINCT rp.role_id, m.id
FROM menus m
JOIN permissions p ON p.code = m.permission_code
JOIN role_permissions rp ON rp.permission_id = p.id;

-- Akun awal: admin@maharani.local (atau username superadmin) / Admin#12345 (wajib diganti saat login pertama)
INSERT INTO users (id, role_id, full_name, username, email, password_hash, must_change_password) VALUES
 (1, 1, 'Super Admin', 'superadmin', 'admin@maharani.local', '$2y$10$4P.P.wS40uTwNc95xYl6sefyKASZcq3m4z7Mx5xHY4jhjJsyTvaiq', 1);

INSERT INTO settings (setting_key, setting_value, description) VALUES
 ('low_stock_threshold','20','Batas default stok menipis');

INSERT INTO wood_types (id, code, name) VALUES
 (1,'KMP','Kamper'), (2,'BKR','Bengkirai'), (3,'KRG','Kruing');

INSERT INTO wood_sizes (id, thickness, width, length) VALUES
 (1,4,6,400), (2,5,10,400), (3,6,12,400);

-- Stok dimulai dari 0; stok awal dicatat lewat transaksi barang masuk.
INSERT INTO stocks (code, wood_type_id, wood_size_id, image) VALUES
 ('KMP-001',1,1,'contoh-kamper-4x6.jpg'), ('KMP-002',1,2,'contoh-kamper-5x10.jpg'),
 ('BKR-001',2,1,'contoh-bengkirai-4x6.jpg'), ('KRG-001',3,2,'contoh-kruing-5x10.jpg'),
 ('KMP-003',1,3,'contoh-kamper-6x12.jpg'), ('BKR-002',2,2,'contoh-bengkirai-5x10.jpg'),
 ('KRG-002',3,1,'contoh-kruing-4x6.jpg');

COMMIT;
