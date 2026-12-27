-- Untuk database yang sudah berjalan (sebelum revisi RBAC berbasis menu)
USE db_maharani_karya;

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

UPDATE users SET email='admin@maharani.local' WHERE username='superadmin' AND email IS NULL;
