DROP DATABASE IF EXISTS warkop_soeharto;
CREATE DATABASE warkop_soeharto CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE warkop_soeharto;

CREATE TABLE cabang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_cabang VARCHAR(20) NOT NULL UNIQUE,
    nama_cabang VARCHAR(100) NOT NULL,
    alamat TEXT NOT NULL,
    aktif BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE kategori_menu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL UNIQUE,
    urutan INT NOT NULL,
    CONSTRAINT chk_kategori_urutan CHECK (urutan > 0)
) ENGINE=InnoDB;

CREATE TABLE supplier (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL UNIQUE,
    kontak VARCHAR(50) NULL,
    alamat TEXT NULL,
    aktif BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cabang_id INT NULL,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('owner', 'kasir', 'dapur_barista') NOT NULL,
    aktif BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_cabang FOREIGN KEY (cabang_id) REFERENCES cabang(id) ON DELETE RESTRICT,
    CONSTRAINT chk_users_cabang CHECK (role = 'owner' OR cabang_id IS NOT NULL)
) ENGINE=InnoDB;

CREATE TABLE meja (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cabang_id INT NOT NULL,
    nomor_meja VARCHAR(15) NOT NULL,
    area ENUM('indoor', 'outdoor') NOT NULL,
    kode_qr VARCHAR(100) NOT NULL UNIQUE,
    aktif BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_meja_cabang_nomor UNIQUE (cabang_id, nomor_meja),
    CONSTRAINT fk_meja_cabang FOREIGN KEY (cabang_id) REFERENCES cabang(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE menu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategori_id INT NOT NULL,
    nama_menu VARCHAR(100) NOT NULL UNIQUE,
    deskripsi TEXT NULL,
    harga DECIMAL(12,2) NOT NULL,
    foto_path VARCHAR(255) NULL,
    tersedia BOOLEAN NOT NULL DEFAULT TRUE,
    aktif BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_menu_kategori FOREIGN KEY (kategori_id) REFERENCES kategori_menu(id) ON DELETE RESTRICT,
    CONSTRAINT chk_menu_harga CHECK (harga >= 0)
) ENGINE=InnoDB;

CREATE TABLE akun_pembayaran (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cabang_id INT NOT NULL,
    metode ENUM('qris_statis') NOT NULL DEFAULT 'qris_statis',
    nama_merchant VARCHAR(100) NOT NULL,
    gambar_qris VARCHAR(255) NOT NULL,
    aktif BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_akun_pembayaran_cabang FOREIGN KEY (cabang_id) REFERENCES cabang(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE bahan_baku (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cabang_id INT NOT NULL,
    nama VARCHAR(100) NOT NULL,
    kategori ENUM('basah', 'kering') NOT NULL,
    satuan VARCHAR(20) NOT NULL,
    stok DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    batas_minimum DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    aktif BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_bahan_baku_cabang_nama UNIQUE (cabang_id, nama),
    CONSTRAINT fk_bahan_baku_cabang FOREIGN KEY (cabang_id) REFERENCES cabang(id) ON DELETE RESTRICT,
    CONSTRAINT chk_bahan_baku_stok CHECK (stok >= 0 AND batas_minimum >= 0)
) ENGINE=InnoDB;

CREATE TABLE shift_kasir (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cabang_id INT NOT NULL,
    kasir_id INT NOT NULL,
    waktu_buka DATETIME NOT NULL,
    waktu_tutup DATETIME NULL,
    modal_awal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_tunai_sistem DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_qris_sistem DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    kas_tunai_fisik DECIMAL(12,2) NULL,
    selisih_kas DECIMAL(12,2) NULL,
    status ENUM('buka', 'tutup') NOT NULL DEFAULT 'buka',
    catatan TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_shift_cabang FOREIGN KEY (cabang_id) REFERENCES cabang(id) ON DELETE RESTRICT,
    CONSTRAINT fk_shift_kasir FOREIGN KEY (kasir_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT chk_shift_nominal CHECK (modal_awal >= 0 AND total_tunai_sistem >= 0 AND total_qris_sistem >= 0 AND (kas_tunai_fisik IS NULL OR kas_tunai_fisik >= 0)),
    CONSTRAINT chk_shift_tutup CHECK ((status = 'buka' AND waktu_tutup IS NULL) OR (status = 'tutup' AND waktu_tutup IS NOT NULL AND kas_tunai_fisik IS NOT NULL AND waktu_tutup >= waktu_buka))
) ENGINE=InnoDB;

CREATE TABLE log_aktivitas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    aksi VARCHAR(80) NOT NULL,
    nama_tabel VARCHAR(60) NOT NULL,
    record_id INT NOT NULL,
    nilai_lama TEXT NULL,
    nilai_baru TEXT NULL,
    waktu_aksi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE mutasi_stok (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bahan_baku_id INT NOT NULL,
    supplier_id INT NULL,
    dicatat_oleh INT NOT NULL,
    jenis ENUM('masuk', 'keluar', 'penyesuaian') NOT NULL,
    jumlah DECIMAL(10,2) NOT NULL,
    harga_beli DECIMAL(12,2) NULL,
    keterangan TEXT NULL,
    waktu_mutasi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mutasi_bahan FOREIGN KEY (bahan_baku_id) REFERENCES bahan_baku(id) ON DELETE RESTRICT,
    CONSTRAINT fk_mutasi_supplier FOREIGN KEY (supplier_id) REFERENCES supplier(id) ON DELETE RESTRICT,
    CONSTRAINT fk_mutasi_user FOREIGN KEY (dicatat_oleh) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT chk_mutasi_harga CHECK (harga_beli IS NULL OR harga_beli >= 0),
    CONSTRAINT chk_mutasi_jenis CHECK ((jenis = 'masuk' AND jumlah > 0) OR (jenis = 'keluar' AND jumlah > 0 AND supplier_id IS NULL) OR (jenis = 'penyesuaian' AND jumlah <> 0 AND supplier_id IS NULL))
) ENGINE=InnoDB;

CREATE TABLE pesanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_pesanan VARCHAR(30) NOT NULL UNIQUE,
    no_antrean VARCHAR(15) NOT NULL,
    cabang_id INT NOT NULL,
    meja_id INT NULL,
    kasir_id INT NULL,
    asal_pesanan ENUM('qr_meja', 'kasir') NOT NULL,
    nama_pelanggan VARCHAR(100) NOT NULL,
    status ENUM('menunggu_pembayaran', 'dibayar', 'diproses', 'siap', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu_pembayaran',
    catatan TEXT NULL,
    waktu_pesan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    waktu_dibayar DATETIME NULL,
    waktu_diambil DATETIME NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_pesanan_cabang FOREIGN KEY (cabang_id) REFERENCES cabang(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pesanan_meja FOREIGN KEY (meja_id) REFERENCES meja(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pesanan_kasir FOREIGN KEY (kasir_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT chk_pesanan_qr_meja CHECK (asal_pesanan <> 'qr_meja' OR meja_id IS NOT NULL),
    CONSTRAINT chk_pesanan_waktu CHECK ((waktu_dibayar IS NULL OR waktu_dibayar >= waktu_pesan) AND (waktu_diambil IS NULL OR (waktu_dibayar IS NOT NULL AND waktu_diambil >= waktu_dibayar)))
) ENGINE=InnoDB;

CREATE TABLE detail_pesanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT NOT NULL,
    menu_id INT NOT NULL,
    jumlah INT NOT NULL,
    harga_satuan DECIMAL(12,2) NOT NULL,
    catatan_item VARCHAR(150) NULL,
    CONSTRAINT fk_detail_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE,
    CONSTRAINT fk_detail_menu FOREIGN KEY (menu_id) REFERENCES menu(id) ON DELETE RESTRICT,
    CONSTRAINT chk_detail_nilai CHECK (jumlah > 0 AND harga_satuan >= 0)
) ENGINE=InnoDB;

CREATE TABLE pembayaran (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT NOT NULL,
    shift_id INT NOT NULL,
    kasir_id INT NOT NULL,
    akun_pembayaran_id INT NULL,
    metode ENUM('tunai', 'qris_statis') NOT NULL,
    nominal_tagihan DECIMAL(12,2) NOT NULL,
    nominal_bayar DECIMAL(12,2) NOT NULL,
    kembalian DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    no_referensi VARCHAR(100) NULL,
    status ENUM('terverifikasi', 'gagal', 'dibatalkan') NOT NULL DEFAULT 'terverifikasi',
    waktu_bayar DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    catatan TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_pembayaran_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pembayaran_shift FOREIGN KEY (shift_id) REFERENCES shift_kasir(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pembayaran_kasir FOREIGN KEY (kasir_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pembayaran_akun FOREIGN KEY (akun_pembayaran_id) REFERENCES akun_pembayaran(id) ON DELETE RESTRICT,
    CONSTRAINT chk_pembayaran_nominal CHECK (nominal_tagihan > 0 AND nominal_bayar > 0 AND kembalian >= 0),
    CONSTRAINT chk_pembayaran_metode CHECK ((metode = 'tunai' AND akun_pembayaran_id IS NULL AND nominal_bayar >= nominal_tagihan AND kembalian = nominal_bayar - nominal_tagihan) OR (metode = 'qris_statis' AND akun_pembayaran_id IS NOT NULL AND nominal_bayar = nominal_tagihan AND kembalian = 0))
) ENGINE=InnoDB;

CREATE TABLE tiket_dapur (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT NOT NULL UNIQUE,
    ditangani_oleh INT NULL,
    status_tiket ENUM('baru', 'diproses', 'siap', 'diserahkan') NOT NULL DEFAULT 'baru',
    waktu_masuk DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    waktu_mulai_proses DATETIME NULL,
    waktu_siap DATETIME NULL,
    waktu_diserahkan DATETIME NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_tiket_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE RESTRICT,
    CONSTRAINT fk_tiket_user FOREIGN KEY (ditangani_oleh) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT chk_tiket_waktu CHECK ((waktu_mulai_proses IS NULL OR waktu_mulai_proses >= waktu_masuk) AND (waktu_siap IS NULL OR (waktu_mulai_proses IS NOT NULL AND waktu_siap >= waktu_mulai_proses)) AND (waktu_diserahkan IS NULL OR (waktu_siap IS NOT NULL AND waktu_diserahkan >= waktu_siap)))
) ENGINE=InnoDB;

CREATE TABLE panggilan_antrean (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tiket_dapur_id INT NOT NULL,
    dipanggil_oleh INT NOT NULL,
    kanal ENUM('layar_dan_notifikasi', 'wireless_mic', 'keduanya') NOT NULL,
    waktu_panggil DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status_tampil ENUM('aktif', 'diambil') NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_panggilan_tiket FOREIGN KEY (tiket_dapur_id) REFERENCES tiket_dapur(id) ON DELETE CASCADE,
    CONSTRAINT fk_panggilan_user FOREIGN KEY (dipanggil_oleh) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE VIEW v_pesanan_tagihan AS
SELECT
    p.id AS pesanan_id,
    p.no_pesanan,
    p.no_antrean,
    p.cabang_id,
    c.nama_cabang,
    p.meja_id,
    m.nomor_meja,
    m.area AS area_meja,
    p.kasir_id,
    p.asal_pesanan,
    p.nama_pelanggan,
    p.status,
    p.catatan,
    p.waktu_pesan,
    p.waktu_dibayar,
    p.waktu_diambil,
    COUNT(dp.id) AS jumlah_varian_menu,
    COALESCE(SUM(dp.jumlah), 0) AS total_porsi,
    COALESCE(SUM(dp.jumlah * dp.harga_satuan), 0.00) AS total_tagihan
FROM pesanan p
JOIN cabang c ON c.id = p.cabang_id
LEFT JOIN meja m ON m.id = p.meja_id
LEFT JOIN detail_pesanan dp ON dp.pesanan_id = p.id
GROUP BY
    p.id, p.no_pesanan, p.no_antrean, p.cabang_id, c.nama_cabang,
    p.meja_id, m.nomor_meja, m.area, p.kasir_id, p.asal_pesanan,
    p.nama_pelanggan, p.status, p.catatan, p.waktu_pesan,
    p.waktu_dibayar, p.waktu_diambil;

CREATE VIEW v_antrean_dapur AS
SELECT
    td.id AS tiket_id,
    td.pesanan_id,
    p.no_pesanan,
    p.no_antrean,
    p.cabang_id,
    c.nama_cabang,
    m.nomor_meja,
    m.area AS area_meja,
    p.asal_pesanan,
    p.nama_pelanggan,
    p.catatan AS catatan_pesanan,
    td.status_tiket,
    td.ditangani_oleh,
    u.nama AS nama_petugas_dapur,
    td.waktu_masuk,
    td.waktu_mulai_proses,
    td.waktu_siap,
    td.waktu_diserahkan
FROM tiket_dapur td
JOIN pesanan p ON p.id = td.pesanan_id
JOIN cabang c ON c.id = p.cabang_id
LEFT JOIN meja m ON m.id = p.meja_id
LEFT JOIN users u ON u.id = td.ditangani_oleh
WHERE td.status_tiket IN ('baru', 'diproses', 'siap');

CREATE VIEW v_layar_antrean_pelanggan AS
SELECT
    td.id AS tiket_id,
    p.id AS pesanan_id,
    p.cabang_id,
    c.nama_cabang,
    p.no_pesanan,
    p.no_antrean,
    p.nama_pelanggan,
    m.nomor_meja,
    m.area AS area_meja,
    td.status_tiket,
    td.waktu_mulai_proses,
    td.waktu_siap,
    (
        SELECT pa.kanal
        FROM panggilan_antrean pa
        WHERE pa.tiket_dapur_id = td.id AND pa.status_tampil = 'aktif'
        ORDER BY pa.waktu_panggil DESC
        LIMIT 1
    ) AS kanal_panggilan_aktif,
    (
        SELECT pa.waktu_panggil
        FROM panggilan_antrean pa
        WHERE pa.tiket_dapur_id = td.id AND pa.status_tampil = 'aktif'
        ORDER BY pa.waktu_panggil DESC
        LIMIT 1
    ) AS waktu_panggil_terakhir
FROM tiket_dapur td
JOIN pesanan p ON p.id = td.pesanan_id
JOIN cabang c ON c.id = p.cabang_id
LEFT JOIN meja m ON m.id = p.meja_id
WHERE td.status_tiket IN ('diproses', 'siap');

CREATE VIEW v_laporan_harian AS
SELECT
    p.cabang_id,
    c.nama_cabang,
    DATE(pb.waktu_bayar) AS tanggal,
    COUNT(pb.id) AS total_transaksi,
    COALESCE(SUM(CASE WHEN pb.metode = 'tunai' THEN pb.nominal_tagihan ELSE 0 END), 0.00) AS total_tunai,
    COALESCE(SUM(CASE WHEN pb.metode = 'qris_statis' THEN pb.nominal_tagihan ELSE 0 END), 0.00) AS total_qris,
    COALESCE(SUM(pb.nominal_tagihan), 0.00) AS total_omzet
FROM pembayaran pb
JOIN pesanan p ON p.id = pb.pesanan_id
JOIN cabang c ON c.id = p.cabang_id
WHERE pb.status = 'terverifikasi'
GROUP BY p.cabang_id, c.nama_cabang, DATE(pb.waktu_bayar);

CREATE VIEW v_laporan_bulanan AS
SELECT
    p.cabang_id,
    c.nama_cabang,
    YEAR(pb.waktu_bayar) AS tahun,
    MONTH(pb.waktu_bayar) AS bulan,
    COUNT(pb.id) AS total_transaksi,
    COALESCE(SUM(CASE WHEN pb.metode = 'tunai' THEN pb.nominal_tagihan ELSE 0 END), 0.00) AS total_tunai,
    COALESCE(SUM(CASE WHEN pb.metode = 'qris_statis' THEN pb.nominal_tagihan ELSE 0 END), 0.00) AS total_qris,
    COALESCE(SUM(pb.nominal_tagihan), 0.00) AS total_omzet
FROM pembayaran pb
JOIN pesanan p ON p.id = pb.pesanan_id
JOIN cabang c ON c.id = p.cabang_id
WHERE pb.status = 'terverifikasi'
GROUP BY p.cabang_id, c.nama_cabang, YEAR(pb.waktu_bayar), MONTH(pb.waktu_bayar);

CREATE VIEW v_menu_terlaris AS
SELECT
    p.cabang_id,
    c.nama_cabang,
    mn.id AS menu_id,
    mn.nama_menu,
    km.nama_kategori,
    COALESCE(SUM(dp.jumlah), 0) AS total_terjual,
    COALESCE(SUM(dp.jumlah * dp.harga_satuan), 0.00) AS total_pendapatan
FROM detail_pesanan dp
JOIN pesanan p ON p.id = dp.pesanan_id
JOIN cabang c ON c.id = p.cabang_id
JOIN menu mn ON mn.id = dp.menu_id
JOIN kategori_menu km ON km.id = mn.kategori_id
WHERE p.status NOT IN ('menunggu_pembayaran', 'dibatalkan')
GROUP BY p.cabang_id, c.nama_cabang, mn.id, mn.nama_menu, km.nama_kategori;

CREATE VIEW v_jam_ramai AS
SELECT
    p.cabang_id,
    c.nama_cabang,
    HOUR(p.waktu_pesan) AS jam,
    COUNT(DISTINCT p.id) AS jumlah_pesanan,
    COALESCE(SUM(dp.jumlah * dp.harga_satuan), 0.00) AS total_nilai_pesanan
FROM pesanan p
JOIN cabang c ON c.id = p.cabang_id
LEFT JOIN detail_pesanan dp ON dp.pesanan_id = p.id
WHERE p.status <> 'dibatalkan'
GROUP BY p.cabang_id, c.nama_cabang, HOUR(p.waktu_pesan);

CREATE VIEW v_stok_menipis AS
SELECT
    bb.id AS bahan_baku_id,
    bb.cabang_id,
    c.nama_cabang,
    bb.nama AS nama_bahan,
    bb.kategori,
    bb.satuan,
    bb.stok,
    bb.batas_minimum,
    (bb.batas_minimum - bb.stok) AS selisih_kurang
FROM bahan_baku bb
JOIN cabang c ON c.id = bb.cabang_id
WHERE bb.aktif = TRUE AND bb.stok <= bb.batas_minimum;

DELIMITER //

CREATE TRIGGER trg_pembayaran_before_insert
BEFORE INSERT ON pembayaran
FOR EACH ROW
BEGIN
    DECLARE v_status_shift VARCHAR(20);
    DECLARE v_sudah_bayar INT DEFAULT 0;
    DECLARE v_total_detail DECIMAL(12,2) DEFAULT 0.00;

    SELECT status INTO v_status_shift
    FROM shift_kasir
    WHERE id = NEW.shift_id;

    IF v_status_shift IS NULL OR v_status_shift <> 'buka' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Pembayaran ditolak: shift kasir tidak ditemukan atau sudah ditutup';
    END IF;

    IF NEW.status = 'terverifikasi' THEN
        SELECT COUNT(*) INTO v_sudah_bayar
        FROM pembayaran
        WHERE pesanan_id = NEW.pesanan_id AND status = 'terverifikasi';

        IF v_sudah_bayar > 0 THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Pembayaran ditolak: pesanan sudah memiliki pembayaran terverifikasi';
        END IF;
    END IF;

    SELECT COALESCE(SUM(jumlah * harga_satuan), 0.00) INTO v_total_detail
    FROM detail_pesanan
    WHERE pesanan_id = NEW.pesanan_id;

    IF NEW.nominal_tagihan <> v_total_detail THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Pembayaran ditolak: nominal_tagihan tidak sama dengan total detail_pesanan';
    END IF;
END //

CREATE TRIGGER trg_pembayaran_before_delete
BEFORE DELETE ON pembayaran
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Baris pembayaran tidak boleh dihapus demi auditabilitas';
END //

CREATE TRIGGER trg_mutasi_stok_before_insert
BEFORE INSERT ON mutasi_stok
FOR EACH ROW
BEGIN
    DECLARE v_stok_sekarang DECIMAL(10,2) DEFAULT 0.00;
    DECLARE v_stok_baru DECIMAL(10,2) DEFAULT 0.00;

    SELECT stok INTO v_stok_sekarang
    FROM bahan_baku
    WHERE id = NEW.bahan_baku_id
    FOR UPDATE;

    IF NEW.jenis = 'masuk' THEN
        SET v_stok_baru = v_stok_sekarang + NEW.jumlah;
    ELSEIF NEW.jenis = 'keluar' THEN
        SET v_stok_baru = v_stok_sekarang - NEW.jumlah;
    ELSE
        SET v_stok_baru = v_stok_sekarang + NEW.jumlah;
    END IF;

    IF v_stok_baru < 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Mutasi stok ditolak: stok bahan baku tidak mencukupi (negatif)';
    END IF;

    UPDATE bahan_baku
    SET stok = v_stok_baru
    WHERE id = NEW.bahan_baku_id;
END //

CREATE TRIGGER trg_mutasi_stok_no_delete
BEFORE DELETE ON mutasi_stok
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Riwayat mutasi stok bersifat append-only dan tidak boleh dihapus';
END //

CREATE TRIGGER trg_tiket_dapur_after_update
AFTER UPDATE ON tiket_dapur
FOR EACH ROW
BEGIN
    IF NEW.status_tiket <> OLD.status_tiket THEN
        IF NEW.status_tiket = 'diproses' THEN
            UPDATE pesanan
            SET status = 'diproses'
            WHERE id = NEW.pesanan_id;
        ELSEIF NEW.status_tiket = 'siap' THEN
            UPDATE pesanan
            SET status = 'siap'
            WHERE id = NEW.pesanan_id;
        ELSEIF NEW.status_tiket = 'diserahkan' THEN
            UPDATE pesanan
            SET status = 'selesai',
                waktu_diambil = COALESCE(NEW.waktu_diserahkan, NOW())
            WHERE id = NEW.pesanan_id;

            UPDATE panggilan_antrean
            SET status_tampil = 'diambil'
            WHERE tiket_dapur_id = NEW.id AND status_tampil = 'aktif';
        END IF;
    END IF;
END //

CREATE PROCEDURE sp_konfirmasi_pembayaran(
    IN p_pesanan_id INT,
    IN p_shift_id INT,
    IN p_kasir_id INT,
    IN p_akun_pembayaran_id INT,
    IN p_metode VARCHAR(20),
    IN p_nominal_bayar DECIMAL(12,2),
    IN p_no_referensi VARCHAR(100),
    IN p_catatan TEXT
)
BEGIN
    DECLARE v_status_pesanan VARCHAR(30);
    DECLARE v_tagihan DECIMAL(12,2) DEFAULT 0.00;
    DECLARE v_kembalian DECIMAL(12,2) DEFAULT 0.00;
    DECLARE v_pembayaran_id INT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT status INTO v_status_pesanan
    FROM pesanan
    WHERE id = p_pesanan_id
    FOR UPDATE;

    IF v_status_pesanan IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Pesanan tidak ditemukan';
    END IF;

    IF v_status_pesanan <> 'menunggu_pembayaran' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Status pesanan bukan menunggu_pembayaran';
    END IF;

    SELECT COALESCE(SUM(jumlah * harga_satuan), 0.00) INTO v_tagihan
    FROM detail_pesanan
    WHERE pesanan_id = p_pesanan_id;

    IF v_tagihan <= 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Pesanan tidak memiliki item detail';
    END IF;

    IF p_metode = 'tunai' THEN
        SET v_kembalian = p_nominal_bayar - v_tagihan;
    ELSE
        SET v_kembalian = 0.00;
    END IF;

    INSERT INTO pembayaran (
        pesanan_id, shift_id, kasir_id, akun_pembayaran_id,
        metode, nominal_tagihan, nominal_bayar, kembalian,
        no_referensi, status, waktu_bayar, catatan
    ) VALUES (
        p_pesanan_id, p_shift_id, p_kasir_id, p_akun_pembayaran_id,
        p_metode, v_tagihan, p_nominal_bayar, v_kembalian,
        p_no_referensi, 'terverifikasi', NOW(), p_catatan
    );

    SET v_pembayaran_id = LAST_INSERT_ID();

    UPDATE pesanan
    SET status = 'dibayar',
        kasir_id = p_kasir_id,
        waktu_dibayar = NOW()
    WHERE id = p_pesanan_id;

    INSERT INTO tiket_dapur (pesanan_id, status_tiket, waktu_masuk)
    VALUES (p_pesanan_id, 'baru', NOW());

    INSERT INTO log_aktivitas (
        user_id, aksi, nama_tabel, record_id, nilai_lama, nilai_baru, waktu_aksi
    ) VALUES (
        p_kasir_id,
        'KONFIRMASI_PEMBAYARAN',
        'pembayaran',
        v_pembayaran_id,
        'menunggu_pembayaran',
        CONCAT('dibayar | metode=', p_metode, ' | tagihan=', v_tagihan),
        NOW()
    );

    COMMIT;
END //

CREATE PROCEDURE sp_batalkan_pesanan(
    IN p_pesanan_id INT,
    IN p_user_id INT,
    IN p_alasan TEXT
)
BEGIN
    DECLARE v_status_lama VARCHAR(30);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT status INTO v_status_lama
    FROM pesanan
    WHERE id = p_pesanan_id
    FOR UPDATE;

    IF v_status_lama IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Pesanan tidak ditemukan';
    END IF;

    IF v_status_lama <> 'menunggu_pembayaran' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Hanya pesanan berstatus menunggu_pembayaran yang dapat dibatalkan';
    END IF;

    UPDATE pesanan
    SET status = 'dibatalkan',
        catatan = COALESCE(p_alasan, catatan)
    WHERE id = p_pesanan_id;

    INSERT INTO log_aktivitas (
        user_id, aksi, nama_tabel, record_id, nilai_lama, nilai_baru, waktu_aksi
    ) VALUES (
        p_user_id,
        'BATALKAN_PESANAN',
        'pesanan',
        p_pesanan_id,
        v_status_lama,
        CONCAT('dibatalkan | alasan=', COALESCE(p_alasan, '-')),
        NOW()
    );

    COMMIT;
END //

CREATE PROCEDURE sp_tutup_shift(
    IN p_shift_id INT,
    IN p_kas_tunai_fisik DECIMAL(12,2),
    IN p_catatan TEXT
)
BEGIN
    DECLARE v_kasir_id INT;
    DECLARE v_status_shift VARCHAR(20);
    DECLARE v_modal_awal DECIMAL(12,2) DEFAULT 0.00;
    DECLARE v_total_tunai DECIMAL(12,2) DEFAULT 0.00;
    DECLARE v_total_qris DECIMAL(12,2) DEFAULT 0.00;
    DECLARE v_selisih DECIMAL(12,2) DEFAULT 0.00;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT kasir_id, status, modal_awal
    INTO v_kasir_id, v_status_shift, v_modal_awal
    FROM shift_kasir
    WHERE id = p_shift_id
    FOR UPDATE;

    IF v_status_shift IS NULL OR v_status_shift <> 'buka' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Shift kasir tidak ditemukan atau sudah ditutup';
    END IF;

    SELECT COALESCE(SUM(nominal_tagihan), 0.00) INTO v_total_tunai
    FROM pembayaran
    WHERE shift_id = p_shift_id AND metode = 'tunai' AND status = 'terverifikasi';

    SELECT COALESCE(SUM(nominal_tagihan), 0.00) INTO v_total_qris
    FROM pembayaran
    WHERE shift_id = p_shift_id AND metode = 'qris_statis' AND status = 'terverifikasi';

    SET v_selisih = p_kas_tunai_fisik - (v_modal_awal + v_total_tunai);

    UPDATE shift_kasir
    SET waktu_tutup = NOW(),
        total_tunai_sistem = v_total_tunai,
        total_qris_sistem = v_total_qris,
        kas_tunai_fisik = p_kas_tunai_fisik,
        selisih_kas = v_selisih,
        status = 'tutup',
        catatan = p_catatan
    WHERE id = p_shift_id;

    INSERT INTO log_aktivitas (
        user_id, aksi, nama_tabel, record_id, nilai_lama, nilai_baru, waktu_aksi
    ) VALUES (
        v_kasir_id,
        'TUTUP_SHIFT',
        'shift_kasir',
        p_shift_id,
        'buka',
        CONCAT('tutup | tunai=', v_total_tunai, ' | qris=', v_total_qris, ' | selisih=', v_selisih),
        NOW()
    );

    COMMIT;
END //

DELIMITER ;

INSERT INTO cabang (kode_cabang, nama_cabang, alamat, aktif) VALUES
('WS-PWT-01', 'Warkop Soeharto Gelora Indah', 'Jl. Prof. Dr. Suharso, Gelora Indah, Purwokerto Timur, Kabupaten Banyumas', TRUE);

INSERT INTO kategori_menu (nama_kategori, urutan) VALUES
('Makanan', 1),
('Minuman', 2),
('Camilan', 3);

INSERT INTO meja (cabang_id, nomor_meja, area, kode_qr, aktif) VALUES
(1, 'IN-01', 'indoor', 'QR-WSPWT01-IN01', TRUE),
(1, 'IN-02', 'indoor', 'QR-WSPWT01-IN02', TRUE),
(1, 'OUT-01', 'outdoor', 'QR-WSPWT01-OUT01', TRUE),
(1, 'OUT-02', 'outdoor', 'QR-WSPWT01-OUT02', TRUE);

INSERT INTO bahan_baku (cabang_id, nama, kategori, satuan, stok, batas_minimum, aktif) VALUES
(1, 'Biji Kopi Robusta', 'kering', 'kg', 15.00, 3.00, TRUE),
(1, 'Susu Kental Manis', 'basah', 'kaleng', 24.00, 6.00, TRUE),
(1, 'Teh Tubruk Melati', 'kering', 'pack', 20.00, 5.00, TRUE),
(1, 'Telur Ayam', 'basah', 'kg', 10.00, 2.50, TRUE),
(1, 'Mie Instan Goreng', 'kering', 'dus', 8.00, 2.00, TRUE);